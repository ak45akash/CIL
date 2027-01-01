<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Actions\Certificates\CertificateManager;
use App\Enums\CertificateStatus;
use App\Models\Certificates\Certificate;
use App\Support\Records\RecordLookup;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\URL;

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'desc')
            // Every record ever issued is in this list, newest first; the
            // search box finds any old code, however far back it sits.
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50, 100])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['reportMedia', 'deletionRequester']))
            ->columns([
                TextColumn::make('code')
                    ->fontFamily('mono')->weight('semibold')->copyable()->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('details', 'like', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('summary')->label('Item')->state(fn (Certificate $r) => $r->summary())->limit(40),
                TextColumn::make('reference')->toggleable()->placeholder('—'),
                TextColumn::make('issue_date')->date('d M Y')->sortable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (CertificateStatus $state, Certificate $r) => $r->deletionRequested() ? 'Deletion requested' : $state->label())
                    ->color(fn (CertificateStatus $state, Certificate $r) => $r->deletionRequested() ? 'warning' : $state->color()),
                TextColumn::make('deletion_requested_at')->label('Deletion requested')
                    ->state(fn (Certificate $r) => $r->deletionRequested()
                        ? trim(($r->deletionRequester?->name ?? 'Staff').' · '.$r->deletion_requested_at->format('d M Y, h:i A'))
                        : null)
                    ->placeholder('—')->toggleable(),
                // Imported legacy certificates keep their file as the item
                // image, new uploads as the report file: either one counts.
                IconColumn::make('report_media_id')->label('File')->boolean()
                    ->state(fn (Certificate $r) => $r->report_media_id !== null || $r->image_media_id !== null),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(CertificateStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Filter::make('deletion_requested')->label('Deletion requested')
                    ->query(fn (Builder $query) => $query->whereNotNull('deletion_requested_at')),
                Filter::make('issue_date')
                    ->schema([DatePicker::make('from')->label('Issued from'), DatePicker::make('until')->label('Issued until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('issue_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('issue_date', '<=', $d))),
                TernaryFilter::make('has_file')->label('Report file')
                    ->trueLabel('Has a file')->falseLabel('No file yet')
                    ->queries(
                        true: fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNotNull('report_media_id')->orWhereNotNull('image_media_id')),
                        false: fn (Builder $query) => $query->whereNull('report_media_id')->whereNull('image_media_id'),
                    ),
                SelectFilter::make('import_run_id')->label('From import')
                    ->options(fn () => \App\Models\Imports\ImportRun::where('type', 'certificates')->latest()->limit(20)->get()
                        ->mapWithKeys(fn ($r) => [$r->id => "#{$r->id} {$r->original_filename} (".$r->created_at->format('d M').')'])),
                TrashedFilter::make()->label('Deleted'),
            ])
            ->recordActions([
                EditAction::make()->label(fn (Certificate $r) => auth()->user()->can('update', $r) ? 'Edit' : 'Details'),
                Action::make('viewCertificate')
                    ->label('View certificate')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Certificate $r) => $r->isPubliclyVisible()
                        ? RecordLookup::certificateUrl($r)
                        : URL::temporarySignedRoute('records.certificate.preview', now()->addHour(), ['certificate' => $r->id]), shouldOpenInNewTab: true)
                    ->visible(fn (Certificate $r) => ! $r->trashed()),
                DeleteAction::make()
                    ->visible(fn (Certificate $r) => ! $r->trashed() && auth()->user()->can('delete', $r))
                    ->modalHeading(fn (Certificate $r) => "Are you sure you want to delete this certificate ({$r->code})?")
                    ->modalDescription('The certificate is hidden everywhere and moved to “Deleted”, where it can be restored. Its code is never reused.'),
                // Without delete rights, Delete only unpublishes and asks an Admin to review.
                Action::make('requestDelete')
                    ->label('Delete')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Certificate $r) => ! $r->trashed() && ! $r->deletionRequested()
                        && auth()->user()->cannot('delete', $r) && auth()->user()->can('requestDelete', $r))
                    ->modalHeading(fn (Certificate $r) => "Are you sure you want to delete this certificate ({$r->code})?")
                    ->modalDescription('You cannot delete certificates directly. This will unpublish the certificate at once and send it to an Admin, who will delete it or publish it again.')
                    ->action(function (Certificate $r) {
                        app(CertificateManager::class)->requestDeletion(auth()->user(), $r);
                        Notification::make()->success()->title('Deletion requested')
                            ->body('The certificate is unpublished and waiting for an Admin to review.')->send();
                    }),
                RestoreAction::make(),
            ]);
    }
}
