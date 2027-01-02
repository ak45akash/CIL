<?php

namespace App\Filament\Resources\CrmTasks;

use App\Enums\LeadPriority;
use App\Enums\SubFirm;
use App\Filament\Resources\CrmTasks\Pages\CreateCrmTask;
use App\Filament\Resources\CrmTasks\Pages\EditCrmTask;
use App\Filament\Resources\CrmTasks\Pages\ListCrmTasks;
use App\Models\Crm\CrmTask;
use App\Models\Crm\Lead;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CrmTaskResource extends Resource
{
    protected static ?string $model = CrmTask::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'Tasks';

    protected static ?string $slug = 'tasks';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Task')->columns(2)->components([
                TextInput::make('title')->label('What needs to be done')->required()->maxLength(255)->columnSpanFull(),
                Select::make('lead_id')->label('Lead (optional)')
                    ->options(fn () => Lead::orderBy('firm_name')->pluck('firm_name', 'id'))
                    ->searchable()->placeholder('No lead'),
                Select::make('firm')->label('Sub-firm')
                    ->options(SubFirm::options())->placeholder('Both / not firm-specific'),
                DateTimePicker::make('due_at')->label('Due date and time')->seconds(false)
                    ->timezone(config('app.timezone')),
                Select::make('priority')->options(LeadPriority::options())
                    ->default(LeadPriority::Medium->value)->required(),
                Select::make('assigned_to')->label('Assigned to')
                    ->options(fn () => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->placeholder('Not assigned'),
                Select::make('status')->options(['pending' => 'Pending', 'completed' => 'Completed'])
                    ->default('pending')->required(),
                Textarea::make('notes')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading('Tasks')
            ->description('Overdue and today\'s tasks come first. Mark a task done from the list.')
            // Pending first, then earliest due — overdue naturally on top.
            ->defaultSort(fn (Builder $query) => $query
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")
                ->orderByRaw('due_at is null')->orderBy('due_at'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lead', 'assignee']))
            ->columns([
                TextColumn::make('title')->weight('bold')->searchable()->wrap()
                    ->description(fn (CrmTask $record) => $record->notes),
                TextColumn::make('lead.firm_name')->label('Lead')->placeholder('—')->searchable(),
                TextColumn::make('firm')->label('Sub-firm')->badge()->placeholder('—')
                    ->formatStateUsing(fn (?SubFirm $state) => $state?->label()),
                TextColumn::make('due_at')->label('Due')->dateTime('d M Y, h:i A')->sortable()->placeholder('—')
                    ->color(fn (CrmTask $record) => $record->isOverdue() ? 'danger' : null)
                    ->description(fn (CrmTask $record) => $record->isOverdue() ? 'Overdue'
                        : ($record->status === 'pending' && $record->due_at?->isToday() ? 'Today' : null)),
                TextColumn::make('priority')->badge()
                    ->formatStateUsing(fn (LeadPriority $state) => $state->label())
                    ->color(fn (LeadPriority $state) => $state->color()),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Not assigned'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => $state === 'completed' ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pending' => 'Pending', 'completed' => 'Completed']),
                SelectFilter::make('firm')->label('Sub-firm')->options(SubFirm::options()),
                SelectFilter::make('priority')->options(LeadPriority::options()),
                SelectFilter::make('assigned_to')->label('Assigned to')
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('complete')->label('Mark done')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (CrmTask $record) => $record->status === 'pending')
                    ->action(fn (CrmTask $record) => $record->update(['status' => 'completed'])),
                Action::make('reopen')->label('Reopen')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->visible(fn (CrmTask $record) => $record->status === 'completed')
                    ->action(fn (CrmTask $record) => $record->update(['status' => 'pending'])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }
        $due = CrmTask::pending()->where('due_at', '<=', now()->endOfDay())->count();

        return $due ? (string) $due : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmTasks::route('/'),
            'create' => CreateCrmTask::route('/create'),
            'edit' => EditCrmTask::route('/{record}/edit'),
        ];
    }
}
