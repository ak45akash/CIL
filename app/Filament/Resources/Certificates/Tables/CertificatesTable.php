<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Enums\CertificateStatus;
use App\Models\Certificates\Certificate;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('reportMedia'))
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
                    ->formatStateUsing(fn (CertificateStatus $state) => $state->label())
                    ->color(fn (CertificateStatus $state) => $state->color()),
                IconColumn::make('report_media_id')->label('File')->boolean()->state(fn (Certificate $r) => $r->report_media_id !== null),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(CertificateStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Filter::make('issue_date')
                    ->schema([DatePicker::make('from')->label('Issued from'), DatePicker::make('until')->label('Issued until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('issue_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('issue_date', '<=', $d))),
                TernaryFilter::make('has_file')->label('Report file')
                    ->trueLabel('Has a file')->falseLabel('No file yet')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('report_media_id'), false: fn (Builder $query) => $query->whereNull('report_media_id')),
                SelectFilter::make('import_run_id')->label('From import')
                    ->options(fn () => \App\Models\Imports\ImportRun::where('type', 'certificates')->latest()->limit(20)->get()
                        ->mapWithKeys(fn ($r) => [$r->id => "#{$r->id} {$r->original_filename} (".$r->created_at->format('d M').')'])),
                TrashedFilter::make()->label('Deleted'),
            ])
            ->recordActions([
                EditAction::make()->label(fn (Certificate $r) => auth()->user()->can('update', $r) ? 'Edit' : 'View'),
                DeleteAction::make()
                    ->visible(fn (Certificate $r) => ! $r->trashed() && auth()->user()->can('delete', $r))
                    ->modalHeading(fn (Certificate $r) => "Are you sure you want to delete this certificate ({$r->code})?")
                    ->modalDescription('The certificate is hidden everywhere and moved to “Deleted”, where it can be restored. Its code is never reused.'),
                RestoreAction::make(),
            ]);
    }
}
