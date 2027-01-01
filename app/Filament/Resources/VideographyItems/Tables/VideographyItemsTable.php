<?php

namespace App\Filament\Resources\VideographyItems\Tables;

use App\Actions\Videography\VideographyManager;
use App\Enums\VideographyStatus;
use App\Models\Imports\ImportRun;
use App\Models\Videography\VideographyItem;
use App\Support\Records\RecordLookup;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VideographyItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50, 100])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['videoMedia.derivatives', 'posterMedia.derivatives', 'deletionRequester']))
            ->columns([
                ImageColumn::make('thumbnail')->label('')
                    ->state(fn (VideographyItem $r) => $r->posterMedia?->thumbnailUrl() ?? $r->videoMedia?->thumbnailUrl())
                    ->defaultImageUrl(asset('images/admin/placeholder-video.svg'))
                    ->imageHeight(44)->imageWidth(64)->extraImgAttributes(['class' => 'object-cover rounded', 'alt' => '']),
                TextColumn::make('video_code')->label('Code')->fontFamily('mono')->weight('semibold')->copyable()->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                        ->where('video_code', 'like', "%{$search}%")
                        ->orWhere('video_id', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('details', 'like', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('display_title')->label('Title')->state(fn (VideographyItem $r) => $r->displayTitle())->limit(40),
                TextColumn::make('video_id')->label('Video ID')->placeholder('—')->toggleable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (VideographyStatus $state, VideographyItem $r) => $r->deletionRequested() ? 'Deletion requested' : $state->label())
                    ->color(fn (VideographyStatus $state, VideographyItem $r) => $r->deletionRequested() ? 'warning' : $state->color()),
                TextColumn::make('deletion_requested_at')->label('Deletion requested')
                    ->state(fn (VideographyItem $r) => $r->deletionRequested()
                        ? trim(($r->deletionRequester?->name ?? 'Staff').' · '.$r->deletion_requested_at->format('d M Y, h:i A'))
                        : null)
                    ->placeholder('—')->toggleable(),
                IconColumn::make('has_video')->label('Video')->boolean()->state(fn (VideographyItem $r) => $r->video_media_id !== null),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(VideographyStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Filter::make('deletion_requested')->label('Deletion requested')
                    ->query(fn (Builder $query) => $query->whereNotNull('deletion_requested_at')),
                TernaryFilter::make('has_video')->label('Video file')
                    ->trueLabel('Has a video')->falseLabel('No video yet')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('video_media_id'), false: fn (Builder $query) => $query->whereNull('video_media_id')),
                SelectFilter::make('import_run_id')->label('From import')
                    ->options(fn () => ImportRun::where('type', 'videography')->latest()->limit(20)->get()
                        ->mapWithKeys(fn ($r) => [$r->id => "#{$r->id} {$r->original_filename} (".$r->created_at->format('d M').')'])),
                TrashedFilter::make()->label('Deleted'),
            ])
            ->recordActions([
                EditAction::make()->label(fn (VideographyItem $r) => auth()->user()->can('update', $r) ? 'Edit' : 'Details'),
                Action::make('viewFrontend')
                    ->label('View')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (VideographyItem $r) => RecordLookup::videoUrl($r), shouldOpenInNewTab: true)
                    ->visible(fn (VideographyItem $r) => $r->isPubliclyVisible()),
                DeleteAction::make()
                    ->visible(fn (VideographyItem $r) => ! $r->trashed() && auth()->user()->can('delete', $r))
                    ->modalHeading(fn (VideographyItem $r) => "Are you sure you want to delete this video ({$r->video_code})?")
                    ->modalDescription('The video is hidden everywhere and moved to “Deleted”, where it can be restored. Its code is never reused.'),
                // Without delete rights, Delete only unpublishes and asks an Admin to review.
                Action::make('requestDelete')
                    ->label('Delete')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (VideographyItem $r) => ! $r->trashed() && ! $r->deletionRequested()
                        && auth()->user()->cannot('delete', $r) && auth()->user()->can('requestDelete', $r))
                    ->modalHeading(fn (VideographyItem $r) => "Are you sure you want to delete this video ({$r->video_code})?")
                    ->modalDescription('You cannot delete videos directly. This will unpublish the video at once and send it to an Admin, who will delete it or publish it again.')
                    ->action(function (VideographyItem $r) {
                        app(VideographyManager::class)->requestDeletion(auth()->user(), $r);
                        Notification::make()->success()->title('Deletion requested')
                            ->body('The video is unpublished and waiting for an Admin to review.')->send();
                    }),
                RestoreAction::make(),
            ]);
    }
}
