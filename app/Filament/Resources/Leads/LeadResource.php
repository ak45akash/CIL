<?php

namespace App\Filament\Resources\Leads;

use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\SubFirm;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\RelationManagers\LeadCommentsRelationManager;
use App\Filament\Resources\CrmCallsMeetings\CrmCallMeetingResource;
use App\Filament\Resources\CrmTasks\CrmTaskResource;
use App\Filament\Resources\Leads\RelationManagers\LeadTimelineRelationManager;
use App\Models\Crm\Lead;
use App\Models\Crm\LeadFirmState;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoneArrowUpRight;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'Leads';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'firm_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Lead details')->columns(2)->components([
                TextInput::make('firm_name')
                    ->label('Firm name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Phone number')
                    ->tel()
                    ->required()
                    ->maxLength(32)
                    ->unique(
                        table: 'leads',
                        column: 'phone_normalized',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where(
                            'phone_normalized',
                            Lead::normalizePhone((string) $get('phone')),
                        ),
                    )
                    ->validationMessages(['unique' => 'A lead with this phone number already exists.'])
                    ->live(onBlur: true)
                    ->helperText(function (Get $get, ?Lead $record) {
                        $duplicate = Lead::duplicateForPhone((string) $get('phone'), $record?->id);

                        return $duplicate
                            ? '⚠ Duplicate: this phone number already belongs to '.$duplicate->firm_name.($duplicate->city ? ' ('.$duplicate->city.')' : '').'. Saving will be blocked.'
                            : null;
                    }),
                TextInput::make('email')
                    ->label('Email (optional)')
                    ->email()
                    ->maxLength(255),
                TextInput::make('city')
                    ->maxLength(120),
                TextInput::make('state')
                    ->maxLength(120),
                Select::make('priority')
                    ->label('Priority')
                    ->options(LeadPriority::options())
                    ->default(LeadPriority::Medium->value)
                    ->required(),
                Select::make('source')
                    ->label('Lead source')
                    ->options(LeadSource::options())
                    ->default(LeadSource::ExcelList->value)
                    ->required(),
                Select::make('assigned_to')
                    ->label('Assigned to')
                    ->options(fn () => User::where('is_active', true)
                        ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', ['help_desk', 'admin', 'super_admin']))
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->placeholder('Not assigned'),
            ]),
            Section::make('Sub-firm contact')
                ->description('CIL India and SMJ contact the same lead separately, with their own status, follow-up and comments. The firm is picked once, in the Select firm dropdown above the leads list — it cannot be changed inside a lead. To see the other firm, go back to the list and pick it there.')
                ->columns(2)
                ->components([
                    // Disabled on purpose: the firm comes from the main
                    // dropdown above the leads list, never from inside a lead.
                    Select::make('sub_firm')
                        ->label('Firm (selected in the leads list)')
                        ->options(SubFirm::options())
                        ->default(SubFirm::CilIndia->value)
                        ->required()
                        ->disabled()
                        ->dehydrated(false)
                        ->helperText('This shows whose information you are viewing. It cannot be changed here.'),
                    Select::make('status')
                        ->label(fn (Get $get) => 'Status — '.(SubFirm::tryFrom((string) $get('sub_firm'))?->label() ?? 'CIL India'))
                        ->options(LeadStatus::options())
                        ->default(LeadStatus::New->value)
                        ->required()
                        ->dehydrated(false)
                        ->live(),
                    Select::make('follow_up_preset')
                        ->label('Follow up after')
                        ->options([
                            '1' => '1 day',
                            '2' => '2 days',
                            '3' => '3 days',
                            '7' => '1 week',
                        ])
                        ->placeholder('Choose, or set the date and time below')
                        ->dehydrated(false)
                        ->visible(fn (Get $get) => $get('status') === LeadStatus::FollowUp->value)
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?string $state) {
                            if ($state) {
                                $set('follow_up_at', now()->addDays((int) $state)->setTime(10, 0)->format('Y-m-d H:i:s'));
                            }
                        }),
                    DateTimePicker::make('follow_up_at')
                        ->label(fn (Get $get) => 'Follow-up date and time — '.(SubFirm::tryFrom((string) $get('sub_firm'))?->label() ?? 'CIL India'))
                        ->seconds(false)
                        ->timezone(config('app.timezone'))
                        ->dehydrated(false)
                        ->visible(fn (Get $get) => $get('status') === LeadStatus::FollowUp->value)
                        ->required(fn (Get $get) => $get('status') === LeadStatus::FollowUp->value)
                        ->helperText('A reminder email is sent to the assigned person at this time, naming this firm.'),
                ]),
        ]);
    }

    /**
     * Writes the selected firm's status/follow-up from the form state.
     * Only that firm is touched; the other firm's record never changes here.
     */
    public static function saveFirmStates(Lead $lead, array $formState): void
    {
        $firm = SubFirm::tryFrom((string) ($formState['sub_firm'] ?? '')) ?? SubFirm::CilIndia;
        $status = $formState['status'] ?? LeadStatus::New->value;

        $lead->firmState($firm)->update([
            'status' => $status,
            'follow_up_at' => $status === LeadStatus::FollowUp->value
                ? ($formState['follow_up_at'] ?? null)
                : null,
        ]);
    }

    /** The sub-firm picked in the big dropdown above the leads list. */
    public static function selectedFirm($livewire): SubFirm
    {
        if (is_object($livewire) && method_exists($livewire, 'selectedFirm')) {
            return $livewire->selectedFirm();
        }

        return SubFirm::tryFrom((string) request('firm')) ?? SubFirm::CilIndia;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading(fn ($livewire) => 'Leads — '.static::selectedFirm($livewire)->label())
            ->description(fn ($livewire) => 'Status, follow-up and latest comment are for '.static::selectedFirm($livewire)->label().'. Switch the sub-firm above to see the other one.')
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['firmStates', 'comments.author']))
            ->columns([
                TextColumn::make('firm_name')
                    ->label('Firm')
                    ->searchable(['firm_name', 'phone', 'email'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Lead $record) => $record->email),
                TextColumn::make('phone')->label('Phone')->searchable(),
                TextColumn::make('city')->searchable()->sortable()->placeholder('—'),
                TextColumn::make('state')->searchable()->sortable()->placeholder('—'),
                // One status column only — for the sub-firm picked above.
                TextColumn::make('status')
                    ->label(fn ($livewire) => 'Status — '.static::selectedFirm($livewire)->label())
                    ->badge()
                    ->state(fn (Lead $record, $livewire) => $record->firmStates
                        ->firstWhere('firm', static::selectedFirm($livewire))?->status ?? LeadStatus::New)
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => $state->color()),
                TextColumn::make('follow_up')
                    ->label(fn ($livewire) => 'Follow-up — '.static::selectedFirm($livewire)->label())
                    ->state(fn (Lead $record, $livewire) => $record->firmStates
                        ->firstWhere('firm', static::selectedFirm($livewire)))
                    ->formatStateUsing(fn (?LeadFirmState $state) => $state?->status === LeadStatus::FollowUp && $state->follow_up_at
                        ? $state->follow_up_at->format('d M Y, h:i A')
                        : '—')
                    ->color(fn (?LeadFirmState $state) => $state?->status === LeadStatus::FollowUp && $state->follow_up_at?->isPast() ? 'danger' : null),
                TextColumn::make('latest_comment')
                    ->label(fn ($livewire) => 'Latest comment — '.static::selectedFirm($livewire)->label())
                    ->state(fn (Lead $record, $livewire) => $record->comments
                        ->firstWhere('firm', static::selectedFirm($livewire))?->body)
                    ->limit(80)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('source')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn (?LeadSource $state) => ($state ?? LeadSource::ExcelList)->label())
                    ->toggleable(),
                TextColumn::make('priority')
                    ->badge()
                    ->formatStateUsing(fn (LeadPriority $state) => $state->label())
                    ->color(fn (LeadPriority $state) => $state->color())
                    ->sortable(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Not assigned'),
                TextColumn::make('created_at')->label('Added')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Status always means the sub-firm picked in the dropdown above.
                SelectFilter::make('status')
                    ->label(fn ($livewire) => 'Contact status — '.static::selectedFirm($livewire)->label())
                    ->options(LeadStatus::options())
                    ->query(function (Builder $query, array $data, $livewire) {
                        $status = $data['value'] ?? null;
                        if (! $status) {
                            return $query;
                        }

                        return $query->whereHas('firmStates', fn (Builder $query) => $query
                            ->where('firm', static::selectedFirm($livewire)->value)
                            ->where('status', $status));
                    }),
                SelectFilter::make('state')
                    ->options(fn () => Lead::query()->whereNotNull('state')->where('state', '!=', '')
                        ->distinct()->orderBy('state')->pluck('state', 'state')->all())
                    ->searchable(),
                SelectFilter::make('city')
                    ->options(fn () => Lead::query()->whereNotNull('city')->where('city', '!=', '')
                        ->distinct()->orderBy('city')->pluck('city', 'city')->all())
                    ->searchable(),
                SelectFilter::make('source')
                    ->label('Lead source')
                    ->options(LeadSource::options()),
                SelectFilter::make('priority')
                    ->options(LeadPriority::options()),
                SelectFilter::make('assigned_to')
                    ->label('Assigned to')
                    ->options(fn () => User::whereHas('roles', fn (Builder $query) => $query->whereIn('name', ['help_desk', 'admin', 'super_admin']))
                        ->orderBy('name')->pluck('name', 'id')->all()),
                TrashedFilter::make()->label('Deleted'),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('success')
                    ->url(fn (Lead $record) => $record->whatsappUrl())
                    ->openUrlInNewTab(),
                Action::make('create_task')->label('Task')->icon(Heroicon::OutlinedClipboardDocumentList)->color('gray')
                    ->url(fn (Lead $record, $livewire) => CrmTaskResource::getUrl('create', [
                        'lead' => $record->id, 'firm' => static::selectedFirm($livewire)->value,
                    ])),
                Action::make('schedule_call')->label('Call / Meeting')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('gray')
                    ->url(fn (Lead $record, $livewire) => CrmCallMeetingResource::getUrl('create', [
                        'lead' => $record->id, 'firm' => static::selectedFirm($livewire)->value,
                    ])),
                EditAction::make()->label('Open')
                    ->url(fn (Lead $record, $livewire) => static::getUrl('edit', [
                        'record' => $record,
                        'firm' => static::selectedFirm($livewire)->value,
                    ])),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LeadCommentsRelationManager::class,
            LeadTimelineRelationManager::class,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $due = LeadFirmState::where('status', LeadStatus::FollowUp->value)
            ->where('follow_up_at', '<=', now())
            ->count();

        return $due ? (string) $due : null;
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'create' => CreateLead::route('/create'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }
}
