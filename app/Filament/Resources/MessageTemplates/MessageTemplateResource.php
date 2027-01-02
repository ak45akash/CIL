<?php

namespace App\Filament\Resources\MessageTemplates;

use App\Enums\SubFirm;
use App\Filament\Resources\MessageTemplates\Pages\CreateMessageTemplate;
use App\Filament\Resources\MessageTemplates\Pages\EditMessageTemplate;
use App\Filament\Resources\MessageTemplates\Pages\ListMessageTemplates;
use App\Models\Crm\Lead;
use App\Models\Crm\MessageTemplate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MessageTemplateResource extends Resource
{
    protected static ?string $model = MessageTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'Message Templates';

    protected static ?string $slug = 'message-templates';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Template')->columns(2)->components([
                TextInput::make('name')->required()->maxLength(255),
                Select::make('channel')->options(MessageTemplate::CHANNELS)->default('whatsapp')->required(),
                Select::make('purpose')->options(MessageTemplate::PURPOSES)->default('follow_up')->required(),
                Select::make('firm')->label('Sub-firm')
                    ->options(SubFirm::options())->placeholder('Both firms'),
                TextInput::make('subject')->label('Email subject (email only)')->maxLength(255)->columnSpanFull(),
                Textarea::make('body')->label('Message')->required()->rows(6)->columnSpanFull()
                    ->helperText('Use {{lead_name}}, {{firm}}, {{city}} and {{phone}} — they fill in automatically for each lead.'),
                Toggle::make('is_active')->label('Active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading('Message Templates')
            ->description('Ready WhatsApp and email messages. Pick a lead on a template to send it on WhatsApp with the names filled in.')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('channel')->badge()
                    ->formatStateUsing(fn (string $state) => MessageTemplate::CHANNELS[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'whatsapp' ? 'success' : 'info'),
                TextColumn::make('purpose')->badge()
                    ->formatStateUsing(fn (string $state) => MessageTemplate::PURPOSES[$state] ?? $state),
                TextColumn::make('firm')->label('Sub-firm')->badge()->placeholder('Both firms')
                    ->formatStateUsing(fn (?SubFirm $state) => $state?->label()),
                TextColumn::make('preview')->label('Preview')
                    ->state(fn (MessageTemplate $record) => $record->render())
                    ->limit(100)->wrap(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('channel')->options(MessageTemplate::CHANNELS),
                SelectFilter::make('purpose')->options(MessageTemplate::PURPOSES),
                SelectFilter::make('firm')->label('Sub-firm')->options(SubFirm::options()),
            ])
            ->recordActions([
                Action::make('send_whatsapp')->label('Send on WhatsApp')
                    ->icon(Heroicon::OutlinedPaperAirplane)->color('success')
                    ->visible(fn (MessageTemplate $record) => $record->channel === 'whatsapp' && $record->is_active)
                    ->modalHeading(fn (MessageTemplate $record) => 'Send "'.$record->name.'" on WhatsApp')
                    ->modalDescription('Pick the lead. WhatsApp opens with the message filled in for that lead — you press send there.')
                    ->modalSubmitActionLabel('Open WhatsApp')
                    ->schema([
                        Select::make('lead_id')->label('Lead')
                            ->options(fn () => Lead::orderBy('firm_name')->pluck('firm_name', 'id'))
                            ->searchable()->required(),
                        Select::make('firm')->label('Sub-firm')
                            ->options(SubFirm::options())
                            ->default(fn (MessageTemplate $record) => $record->firm?->value ?? SubFirm::CilIndia->value)
                            ->required(),
                    ])
                    ->action(function (MessageTemplate $record, array $data, $livewire) {
                        $lead = Lead::findOrFail($data['lead_id']);
                        $url = $record->whatsappUrl($lead, SubFirm::from($data['firm']));
                        $livewire->js("window.open(".json_encode($url).", '_blank')");
                    }),
                Action::make('preview')->label('Preview')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->modalHeading(fn (MessageTemplate $record) => $record->name)
                    ->modalContent(fn (MessageTemplate $record) => view('filament.crm.template-preview', ['template' => $record]))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Close'),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessageTemplates::route('/'),
            'create' => CreateMessageTemplate::route('/create'),
            'edit' => EditMessageTemplate::route('/{record}/edit'),
        ];
    }
}
