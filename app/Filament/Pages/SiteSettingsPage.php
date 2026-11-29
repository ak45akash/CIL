<?php

namespace App\Filament\Pages;

use App\Support\SiteSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Contact details and social links shown on the website. */
class SiteSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    protected static ?string $slug = 'settings';

    /** @var array<string, ?string> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.settings') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(app(SiteSettings::class)->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Contact details')
                ->description('Only fill these in once CIL has approved them. Empty fields are simply not shown on the website.')
                ->columns(2)
                ->schema([
                    TextInput::make('contact_email')->label('Public contact email')->email()->maxLength(191),
                    TextInput::make('contact_phone')->label('Public phone number')->tel()->maxLength(40),
                    TextInput::make('contact_whatsapp')->label('WhatsApp number')->tel()->maxLength(40)->helperText('International format, e.g. +91 98765 43210'),
                    TextInput::make('contact_hours')->label('Opening hours')->maxLength(191),
                    Textarea::make('contact_address')->label('Address')->rows(3)->maxLength(500)->columnSpanFull(),
                    TextInput::make('map_url')->label('Map link')->url()->maxLength(500)->columnSpanFull(),
                ]),
            Section::make('Enquiries')
                ->schema([
                    TextInput::make('enquiry_notify_email')->label('Email new enquiries to')->email()->maxLength(191)
                        ->helperText('Optional. Enquiries are always saved in the admin; this also emails a copy once outgoing mail is configured.'),
                ]),
            Section::make('Videography')
                ->schema([
                    Textarea::make('videography_disclaimer')->label('Default disclaimer under product videos')->rows(4)->maxLength(2000)
                        ->helperText('Leave empty until CIL approves the wording. Individual videos can override it.'),
                ]),
            Section::make('Social media')
                ->columns(2)
                ->schema([
                    TextInput::make('social_instagram')->label('Instagram')->url()->maxLength(500),
                    TextInput::make('social_facebook')->label('Facebook')->url()->maxLength(500),
                    TextInput::make('social_linkedin')->label('LinkedIn')->url()->maxLength(500),
                    TextInput::make('social_youtube')->label('YouTube')->url()->maxLength(500),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save settings')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        app(SiteSettings::class)->save($data);

        activity('settings')->causedBy(auth()->user())->event('updated')
            ->withProperties(['fields' => array_keys(array_filter($data))])
            ->log('Site settings updated');

        Notification::make()->success()->title('Settings saved')->send();
    }
}
