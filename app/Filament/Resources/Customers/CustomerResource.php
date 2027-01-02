<?php

namespace App\Filament\Resources\Customers;

use App\Enums\LeadStatus;
use App\Enums\SubFirm;
use App\Filament\Resources\CrmTasks\CrmTaskResource;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Crm\LeadFirmState;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Converted leads, one row per sub-firm that converted them. A lead
 * converted by SMJ is an SMJ customer; CIL India sees it only if it
 * converted the lead separately.
 */
class CustomerResource extends Resource
{
    protected static ?string $model = LeadFirmState::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $slug = 'customers';

    protected static ?int $navigationSort = 6;

    public static function table(Table $table): Table
    {
        return $table
            ->heading('Customers')
            ->description('Leads that converted, per sub-firm. Create a follow-up or task to stay in touch.')
            ->defaultSort('converted_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->where('status', LeadStatus::Converted->value)
                ->whereHas('lead')
                ->with(['lead.assignee', 'lead.comments']))
            ->columns([
                TextColumn::make('lead.firm_name')->label('Customer')->weight('bold')->searchable()
                    ->description(fn (LeadFirmState $record) => $record->lead?->phone),
                TextColumn::make('firm')->label('Sub-firm')->badge()
                    ->formatStateUsing(fn (SubFirm $state) => $state->label()),
                TextColumn::make('lead.city')->label('City')->placeholder('—')->searchable(),
                TextColumn::make('lead.state')->label('State')->placeholder('—'),
                TextColumn::make('lead.source')->label('Source')->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')->toggleable(),
                TextColumn::make('converted_at')->label('Converted on')->date('d M Y')->sortable()->placeholder('—'),
                TextColumn::make('last_contact')->label('Last contact')
                    ->state(fn (LeadFirmState $record) => $record->lead?->comments
                        ->firstWhere('firm', $record->firm)?->created_at)
                    ->dateTime('d M Y, h:i A')->placeholder('—'),
                TextColumn::make('lead.assignee.name')->label('Assigned to')->placeholder('Not assigned'),
            ])
            ->filters([
                SelectFilter::make('firm')->label('Sub-firm')->options(SubFirm::options()),
                SelectFilter::make('city')->label('City')
                    ->options(fn () => LeadFirmState::where('status', LeadStatus::Converted->value)
                        ->join('leads', 'leads.id', '=', 'lead_firm_states.lead_id')
                        ->whereNotNull('leads.city')->where('leads.city', '!=', '')
                        ->distinct()->orderBy('leads.city')->pluck('leads.city', 'leads.city')->all())
                    ->query(fn (Builder $query, array $data) => ($data['value'] ?? null)
                        ? $query->whereHas('lead', fn (Builder $query) => $query->where('city', $data['value']))
                        : $query),
            ])
            ->recordActions([
                Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->url(fn (LeadFirmState $record) => $record->lead?->whatsappUrl())->openUrlInNewTab(),
                Action::make('follow_up')->label('Set follow-up')->icon(Heroicon::OutlinedArrowPath)
                    ->modalHeading(fn (LeadFirmState $record) => 'Follow-up — '.$record->lead?->firm_name.' ('.$record->firm->label().')')
                    ->modalDescription('The lead goes back to Follow-up for this sub-firm and a reminder email is sent at that time.')
                    ->schema([
                        DateTimePicker::make('follow_up_at')->label('Follow-up date and time')
                            ->seconds(false)->timezone(config('app.timezone'))->required(),
                    ])
                    ->action(function (LeadFirmState $record, array $data) {
                        $record->update([
                            'status' => LeadStatus::FollowUp,
                            'follow_up_at' => $data['follow_up_at'],
                        ]);
                        Notification::make()->success()->title('Follow-up set')
                            ->body($record->lead?->firm_name.' — '.$record->firm->label())->send();
                    }),
                Action::make('create_task')->label('Create task')->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->url(fn (LeadFirmState $record) => CrmTaskResource::getUrl('create', [
                        'lead' => $record->lead_id,
                        'firm' => $record->firm->value,
                        'title' => 'Follow up with '.$record->lead?->firm_name,
                    ])),
                Action::make('open_lead')->label('Open lead')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (LeadFirmState $record) => LeadResource::getUrl('edit', [
                        'record' => $record->lead_id, 'firm' => $record->firm->value,
                    ])),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }
        $count = LeadFirmState::where('status', LeadStatus::Converted->value)->whereHas('lead')->count();

        return $count ? (string) $count : null;
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomers::route('/')];
    }
}
