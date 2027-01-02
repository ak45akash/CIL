<?php

namespace App\Filament\Resources\CrmCallsMeetings;

use App\Enums\SubFirm;
use App\Filament\Resources\CrmCallsMeetings\Pages\CreateCrmCallsMeeting;
use App\Filament\Resources\CrmCallsMeetings\Pages\EditCrmCallsMeeting;
use App\Filament\Resources\CrmCallsMeetings\Pages\ListCrmCallsMeetings;
use App\Models\Crm\CrmCallMeeting;
use App\Models\Crm\Lead;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CrmCallMeetingResource extends Resource
{
    protected static ?string $model = CrmCallMeeting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'Calls & Meetings';

    protected static ?string $slug = 'calls-meetings';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Call / meeting')->columns(2)->components([
                Select::make('type')->options(CrmCallMeeting::TYPES)->default('call')->required(),
                Select::make('lead_id')->label('Lead')
                    ->options(fn () => Lead::orderBy('firm_name')->pluck('firm_name', 'id'))
                    ->searchable()->required(),
                Select::make('firm')->label('Sub-firm')->options(SubFirm::options())
                    ->default(SubFirm::CilIndia->value)->required(),
                DateTimePicker::make('scheduled_at')->label('Date and time')->seconds(false)
                    ->timezone(config('app.timezone'))->required(),
                Select::make('status')->options(CrmCallMeeting::STATUSES)->default('scheduled')->required(),
                Select::make('assigned_to')->label('Assigned to')
                    ->options(fn () => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->placeholder('Not assigned'),
                Textarea::make('notes')->label('Notes — what was discussed')
                    ->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading('Calls & Meetings')
            ->description('Scheduled calls and meetings, soonest first. Mark the outcome after it happens.')
            ->defaultSort(fn (Builder $query) => $query
                ->orderByRaw("case when status = 'scheduled' then 0 else 1 end")
                ->orderBy('scheduled_at'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lead', 'assignee']))
            ->columns([
                TextColumn::make('type')->badge()
                    ->formatStateUsing(fn (string $state) => CrmCallMeeting::TYPES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'meeting' ? 'primary' : 'info'),
                TextColumn::make('lead.firm_name')->label('Lead')->weight('bold')->searchable()
                    ->description(fn (CrmCallMeeting $record) => $record->lead?->phone),
                TextColumn::make('firm')->label('Sub-firm')->badge()
                    ->formatStateUsing(fn (SubFirm $state) => $state->label()),
                TextColumn::make('scheduled_at')->label('When')->dateTime('d M Y, h:i A')->sortable()
                    ->color(fn (CrmCallMeeting $record) => $record->status === 'scheduled' && $record->scheduled_at->isPast() ? 'danger' : null),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => CrmCallMeeting::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'completed' => 'success', 'cancelled' => 'gray', 'no_answer' => 'danger', default => 'warning',
                    }),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Not assigned'),
                TextColumn::make('notes')->label('What was discussed')->limit(80)->wrap()->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(CrmCallMeeting::TYPES),
                SelectFilter::make('status')->options(CrmCallMeeting::STATUSES),
                SelectFilter::make('firm')->label('Sub-firm')->options(SubFirm::options()),
                SelectFilter::make('assigned_to')->label('Assigned to')
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->url(fn (CrmCallMeeting $record) => $record->lead?->whatsappUrl())->openUrlInNewTab(),
                Action::make('complete')->label('Mark completed')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (CrmCallMeeting $record) => $record->status === 'scheduled')
                    ->action(fn (CrmCallMeeting $record) => $record->update(['status' => 'completed'])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }
        $due = CrmCallMeeting::where('status', 'scheduled')
            ->where('scheduled_at', '<=', now()->endOfDay())->count();

        return $due ? (string) $due : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmCallsMeetings::route('/'),
            'create' => CreateCrmCallsMeeting::route('/create'),
            'edit' => EditCrmCallsMeeting::route('/{record}/edit'),
        ];
    }
}
