<?php

namespace App\Filament\Resources\MediaFiles\Tables;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Filament\Resources\MediaFiles\Actions\MediaRecordActions;
use App\Models\Media\MediaFile;
use App\Models\Media\MediaFolder;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class MediaFilesTable
{
    public static function configure(Table $table): Table
    {
        $grid = ($table->getLivewire()->viewMode ?? 'grid') === 'grid';

        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([24, 48, 96])
            ->defaultPaginationPageOption(24)
            ->columns($grid ? self::gridColumns() : self::listColumns())
            ->contentGrid($grid ? ['default' => 2, 'md' => 3, 'xl' => 4, '2xl' => 6] : null)
            ->filters([
                SelectFilter::make('kind')->options(collect(MediaKind::cases())->mapWithKeys(fn ($k) => [$k->value => $k->label()])),
                SelectFilter::make('folder_id')->label('Folder')->options(fn () => MediaFolder::orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('processing_status')->label('Processing')
                    ->options(collect(MediaProcessingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                TernaryFilter::make('is_public')->label('Visibility')->trueLabel('Public')->falseLabel('Private'),
                SelectFilter::make('uploaded_by')->label('Uploaded by')
                    ->options(fn () => User::withTrashed()->whereIn('id', MediaFile::withTrashed()->select('uploaded_by'))->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('uploaded_month')
                    ->label('Upload month')
                    ->options(fn () => MediaFile::withTrashed()
                        ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month")
                        ->distinct()
                        ->orderByDesc('month')
                        ->pluck('month')
                        ->mapWithKeys(fn ($month) => [$month => \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y')])
                        ->all())
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn ($q, $month) => $q
                            ->whereYear('created_at', substr($month, 0, 4))
                            ->whereMonth('created_at', substr($month, 5, 2)),
                    )),
                Filter::make('uploaded')
                    ->schema([DatePicker::make('from')->label('Uploaded from'), DatePicker::make('until')->label('Uploaded until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
                Filter::make('in_use')->label('Not used anywhere')->toggle()->query(fn (Builder $query) => $query->doesntHave('usages')),
                TrashedFilter::make()->label('Trash'),
            ])
            ->recordActions([
                EditAction::make()->label('Details'),
                MediaRecordActions::trash(),
                MediaRecordActions::restore(),
                MediaRecordActions::purge(),
            ]);
    }

    private static function thumbnail(): ImageColumn
    {
        return ImageColumn::make('thumbnail')
            ->label('')
            ->state(fn (MediaFile $record) => $record->thumbnailUrl())
            ->defaultImageUrl(fn (MediaFile $record) => asset('images/admin/placeholder-'.match ($record->kind) {
                MediaKind::Pdf => 'pdf',
                MediaKind::Video => 'video',
                default => 'file',
            }.'.svg'));
    }

    private static function gridColumns(): array
    {
        return [
            Stack::make([
                self::thumbnail()
                    ->imageHeight(150)
                    ->extraImgAttributes(['class' => 'w-full object-cover rounded-md', 'loading' => 'lazy', 'alt' => ''])
                    ->extraAttributes(['class' => 'w-full']),
                TextColumn::make('title')->weight('medium')->limit(40)->searchable(['title', 'original_filename', 'alt_text'])->sortable(),
                TextColumn::make('meta')
                    ->state(fn (MediaFile $record) => collect([
                        $record->kind->label(),
                        Number::fileSize($record->size_bytes, precision: 1),
                        $record->width ? "{$record->width}×{$record->height}" : null,
                    ])->filter()->implode(' · '))
                    ->color('gray')->size('xs'),
                // Only shown while something needs attention (waiting, processing, failed).
                TextColumn::make('status_attention')->badge()
                    ->state(fn (MediaFile $record) => in_array($record->processing_status, [MediaProcessingStatus::Ready, MediaProcessingStatus::NotRequired], true)
                        ? null
                        : $record->processing_status->label())
                    ->color(fn (MediaFile $record) => $record->processing_status->color()),
            ])->space(2),
        ];
    }

    private static function listColumns(): array
    {
        return [
            self::thumbnail()->imageHeight(48)->imageWidth(64)->extraImgAttributes(['class' => 'object-cover rounded', 'loading' => 'lazy', 'alt' => '']),
            TextColumn::make('title')
                ->description(fn (MediaFile $record) => $record->original_filename)
                ->searchable(['title', 'original_filename', 'alt_text'])
                ->sortable()
                ->wrap(),
            TextColumn::make('kind')->badge()->formatStateUsing(fn (MediaKind $state) => $state->label())->sortable(),
            TextColumn::make('size_bytes')->label('Size')->formatStateUsing(fn (int $state) => Number::fileSize($state, precision: 1))->sortable(),
            TextColumn::make('dimensions')->label('Dimensions')
                ->state(fn (MediaFile $record) => $record->width ? "{$record->width}×{$record->height}" : null)
                ->placeholder('—'),
            TextColumn::make('processing_status')->label('Processing')->badge()
                ->formatStateUsing(fn (MediaProcessingStatus $state) => $state->label())
                ->color(fn (MediaProcessingStatus $state) => $state->color()),
            IconColumn::make('is_public')->label('Public')->boolean(),
            TextColumn::make('usages_count')->label('Used in')->sortable()->formatStateUsing(fn (int $state) => $state ?: '—'),
            TextColumn::make('uploader.name')->label('Uploaded by')->toggleable(),
            TextColumn::make('created_at')->label('Uploaded')->dateTime('d M Y')->sortable(),
        ];
    }
}
