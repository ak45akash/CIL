<?php

namespace App\Filament\Pages;

use App\Support\SiteSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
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
                    TextInput::make('contact_whatsapp')->label('WhatsApp number')->tel()->maxLength(40)->helperText('International format, e.g. +91 98765 43210. Drives the floating WhatsApp button and fee band — currently a dummy number until the real one is supplied.'),
                    TextInput::make('contact_hours')->label('Opening hours')->maxLength(191),
                    Textarea::make('contact_address')->label('Address')->rows(3)->maxLength(500)->columnSpanFull(),
                    TextInput::make('map_url')->label('Map link')->url()->maxLength(500)->columnSpanFull(),
                ]),
            Section::make('Enquiries')
                ->columns(2)
                ->schema([
                    TextInput::make('enquiry_notify_email')->label('Email new enquiries to')->email()->maxLength(191)
                        ->helperText('Optional. Enquiries are always saved in the admin; this also emails a copy once outgoing mail is configured.')
                        ->columnSpanFull(),
                    TextInput::make('enquiry_notify_cc')->label('CC enquiry emails to')->maxLength(500)
                        ->rule('regex:/^[^@\s,]+@[^@\s,]+\.[^@\s,]+(\s*,\s*[^@\s,]+@[^@\s,]+\.[^@\s,]+)*$/')
                        ->helperText('Optional copy recipients, visible to the main recipient. Separate multiple addresses with commas.'),
                    TextInput::make('enquiry_notify_bcc')->label('BCC enquiry emails to')->maxLength(500)
                        ->rule('regex:/^[^@\s,]+@[^@\s,]+\.[^@\s,]+(\s*,\s*[^@\s,]+@[^@\s,]+\.[^@\s,]+)*$/')
                        ->helperText('Optional hidden copy recipients. Separate multiple addresses with commas.'),
                ]),
            Section::make('Certificates')
                ->schema([
                    Toggle::make('certificate_details_enabled')
                        ->label('Show certificate details fields and CSV bulk import')
                        ->helperText('Off (default): adding a certificate is just uploading its JPEG image or PDF file. On: details fields and CSV import also appear in Certificates.'),
                    Textarea::make('certificate_terms')->label('Default Terms & Conditions beside certificates')->rows(12)->maxLength(5000)
                        ->helperText('Shown on the right of every public certificate page. Seeded with the Terms from the old CIL website; individual certificates can override it.'),
                ]),
            Section::make('Videography')
                ->schema([
                    Textarea::make('videography_disclaimer')->label('Default Terms & Conditions under product videos')->rows(12)->maxLength(5000)
                        ->helperText('Seeded with the video Terms from the old CIL website. Individual videos can override it.'),
                ]),
            Section::make('Homepage numbers')
                ->description('Counters shown on the homepage (years, reports, certificates, customers). Only enter figures CIL has approved — leave a field empty or 0 and that counter is simply not shown. The website never invents numbers.')
                ->columns(2)
                ->schema([
                    TextInput::make('stat_years')->label('Years and still going')->numeric()->minValue(0)->maxValue(200),
                    TextInput::make('stat_reports')->label('Reports produced')->numeric()->minValue(0),
                    TextInput::make('stat_certificates')->label('Certificates produced')->numeric()->minValue(0),
                    TextInput::make('stat_customers')->label('Happy customers')->numeric()->minValue(0),
                ]),
            Section::make('Homepage hero slides')
                ->description('Headlines 2 and 3 of the rotating homepage hero (slide 1 is the Home page hero). Leave empty to use the built-in wording.')
                ->schema([
                    TextInput::make('hero_slide_2_title')->label('Slide 2 heading')->maxLength(150),
                    Textarea::make('hero_slide_2_intro')->label('Slide 2 text')->rows(2)->maxLength(400),
                    TextInput::make('hero_slide_3_title')->label('Slide 3 heading')->maxLength(150),
                    Textarea::make('hero_slide_3_intro')->label('Slide 3 text')->rows(2)->maxLength(400),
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
