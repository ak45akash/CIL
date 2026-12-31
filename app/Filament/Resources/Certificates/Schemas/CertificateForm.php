<?php

namespace App\Filament\Resources\Certificates\Schemas;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\Certificates\Certificate;
use App\Models\Certificates\CertificateField;
use App\Support\Certificates\CertificateCode;
use App\Support\SiteSettings;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        $detailsEnabled = app(SiteSettings::class)->certificateDetailsEnabled();

        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Certificate details')
                        ->description('Fields marked “staff only” never appear on the public page. A Super Admin can change the list under Certificate fields.')
                        ->columns(2)
                        ->schema(self::detailFields()),
                    Section::make('Terms & Conditions')
                        ->description('Shown on the right of the public certificate page, beside the certificate itself.')
                        ->collapsible()
                        ->schema([
                            Textarea::make('terms')
                                ->hiddenLabel()
                                ->rows(3)
                                ->maxLength(2000)
                                ->placeholder(fn () => app(SiteSettings::class)->get('certificate_terms') ?? 'No default Terms & Conditions set yet (System → Site settings).')
                                ->helperText('Leave empty to use the default Terms & Conditions from Site settings.'),
                        ]),
                    Section::make('Internal')
                        ->schema([
                            Textarea::make('internal_notes')->label('Internal notes (never public)')->rows(3)->maxLength(5000),
                        ]),
                ])->columnSpan(['lg' => 2])->visible($detailsEnabled),

                Group::make([
                    Section::make('Code')->schema([
                        // Create: generate or enter an existing code.
                        Radio::make('code_mode')
                            ->label('Certificate code')
                            ->options([
                                'generate' => 'Generate the next code automatically',
                                'existing' => 'Enter an existing code (already printed / legacy)',
                            ])
                            ->default('generate')
                            ->live()
                            ->visible(fn (string $operation) => $operation === 'create' && $detailsEnabled),
                        Text::make('Just upload the certificate JPEG image or PDF file. The code comes from the file name when it is a valid unused code, otherwise the next code for today is generated automatically.')
                            ->color('gray')
                            ->visible(fn (string $operation) => $operation === 'create' && ! $detailsEnabled),
                        DatePicker::make('issue_date')
                            ->label('Issue date')
                            ->default(now())
                            ->maxDate(now()->addDay())
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->required(fn (Get $get) => $get('code_mode') === 'generate')
                            ->visible(fn (Get $get, string $operation) => $detailsEnabled && $operation === 'create' && $get('code_mode') !== 'existing')
                            ->helperText('The code is the issue date plus the next free number for that day, e.g. 2026082219.'),
                        TextInput::make('existing_code')
                            ->label('Existing code')
                            ->placeholder('YYYYMMDDNN')
                            ->length(10)
                            ->required(fn (Get $get) => $get('code_mode') === 'existing')
                            ->visible(fn (Get $get, string $operation) => $detailsEnabled && $operation === 'create' && $get('code_mode') === 'existing')
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                if (blank($value)) {
                                    return;
                                }
                                if (! CertificateCode::isValid((string) $value)) {
                                    $fail('Enter 10 digits: a real date (YYYYMMDD) then a 2-digit number from 01.');
                                } elseif (CertificateCode::isTaken((string) $value)) {
                                    $fail('This code is already used.');
                                }
                            }),
                        // Edit: show the code.
                        Text::make(fn (?Certificate $record) => $record?->code)
                            ->size('lg')->weight('bold')->fontFamily('mono')->copyable()
                            ->visibleOn('edit'),
                        Text::make(fn (?Certificate $record) => $record ? 'Issued '.$record->issue_date->format('d M Y').' · number '.str_pad((string) $record->sequence, 2, '0', STR_PAD_LEFT).' of that day' : '')
                            ->color('gray')->visibleOn('edit'),
                        Text::make(fn (?Certificate $record) => $record && $record->aliases->isNotEmpty() ? 'Old codes that still work: '.$record->aliases->pluck('alias')->implode(', ') : '')
                            ->color('gray')->visible(fn (?Certificate $record) => $record?->aliases->isNotEmpty()),
                        TextInput::make('reference')
                            ->label('CIL reference (optional)')
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->helperText('Your own job or reference number. Also lets CSV imports update this record.')
                            ->visible($detailsEnabled),
                    ]),
                    Section::make('Report file & image')->schema([
                        MediaPicker::make('report_media_id')
                            ->label('Certificate JPEG image or PDF file')
                            ->kinds([MediaKind::Pdf, MediaKind::Image])
                            ->required(fn (string $operation) => $operation === 'create' && ! $detailsEnabled)
                            ->helperText('Upload the certificate file (+). That is all that is needed; it is published straight away.'),
                        Toggle::make('report_public')
                            ->label('Visitors can view and download the report file')
                            ->default(true)
                            ->helperText('Only while the certificate is published. The file itself stays private in the media library.')
                            ->visible($detailsEnabled),
                        MediaPicker::make('image_media_id')->label('Item photo (optional)')->kinds([MediaKind::Image])->visible($detailsEnabled),
                    ]),
                ])->columnSpan(['lg' => $detailsEnabled ? 1 : 3]),
            ]);
    }

    private static function detailFields(): array
    {
        return CertificateField::activeFields()->map(function (CertificateField $field) {
            $component = match ($field->type) {
                'textarea' => Textarea::make("details.{$field->key}")->rows(3)->maxLength(2000)->columnSpanFull(),
                'number' => TextInput::make("details.{$field->key}")->numeric()->inputMode('decimal')->minValue(0)->step('any'),
                default => TextInput::make("details.{$field->key}")->maxLength(255),
            };

            if ($component instanceof TextInput && $field->unit) {
                $component->suffix($field->unit);
            }

            return $component
                ->label($field->label)
                ->hint($field->is_public ? null : 'Staff only')
                ->hintColor('warning');
        })->all();
    }
}
