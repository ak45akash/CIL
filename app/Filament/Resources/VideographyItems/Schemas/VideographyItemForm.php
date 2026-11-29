<?php

namespace App\Filament\Resources\VideographyItems\Schemas;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Videography\VideographyField;
use App\Models\Videography\VideographyItem;
use App\Support\SiteSettings;
use App\Support\Videography\VideoCode;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class VideographyItemForm
{
    public static function configure(Schema $schema): Schema
    {
        $fields = VideographyField::activeFields();

        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Video')->schema([
                        MediaPicker::make('video_media_id')
                            ->label('Video file')
                            ->kinds([MediaKind::Video])
                            ->helperText('Pick from the media library or upload (+). Needed before publishing.'),
                        MediaPicker::make('poster_media_id')
                            ->label('Poster / thumbnail (optional)')
                            ->kinds([MediaKind::Image])
                            ->helperText('Shown before the video plays. If empty, the frame captured automatically from the video is used.'),
                        TextInput::make('title')->maxLength(255)->helperText('Optional. Defaults to the Article, then the video code.'),
                        Textarea::make('description')->rows(3)->maxLength(5000),
                    ]),
                    Section::make('Product details')
                        ->description('All optional. Leave a field empty and it is simply not shown.')
                        ->columns(2)
                        ->schema([
                            ...self::detailFields($fields),
                            CheckboxList::make('hidden_fields')
                                ->label('Hide on this video')
                                ->helperText('Tick details that should stay staff-only for this video, even if they are normally public.')
                                ->options($fields->where('is_public', true)->pluck('label', 'key')->all())
                                ->columns(3)
                                ->columnSpanFull(),
                        ]),
                    Section::make('Terms / disclaimer')
                        ->collapsible()
                        ->schema([
                            Textarea::make('terms')
                                ->hiddenLabel()
                                ->rows(3)
                                ->maxLength(2000)
                                ->placeholder(fn () => app(SiteSettings::class)->get('videography_disclaimer') ?? 'No default disclaimer set yet (System → Site settings).')
                                ->helperText('Leave empty to use the default disclaimer from Site settings.'),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make('Video code')->schema([
                        Radio::make('code_mode')
                            ->label('Public video code')
                            ->options(['generate' => 'Generate automatically', 'manual' => 'Enter a code'])
                            ->default('generate')
                            ->live()
                            ->visibleOn('create'),
                        DatePicker::make('code_date')
                            ->label('Date for the code')
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->required(fn (Get $get) => $get('code_mode') !== 'manual')
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('code_mode') !== 'manual')
                            ->helperText('Generated codes look like '.config('videography.code_prefix').now()->format('Ymd').'01.'),
                        TextInput::make('manual_code')
                            ->label('Video code')
                            ->maxLength(32)
                            ->required(fn (Get $get) => $get('code_mode') === 'manual')
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('code_mode') === 'manual')
                            ->rule(fn () => self::codeRule()),
                        Text::make(fn (?VideographyItem $record) => $record?->video_code)
                            ->size('lg')->weight('bold')->fontFamily('mono')->copyable()->visibleOn('edit'),
                        TextInput::make('video_id')
                            ->label('Video ID (CIL)')
                            ->maxLength(64)
                            ->unique(ignoreRecord: true)
                            ->helperText('Your own Video ID. Kept separate from the Certification ID. Lets CSV imports update this video.'),
                        Text::make(function (?VideographyItem $record) {
                            $certificate = $record?->matchingCertificate();

                            return $certificate
                                ? new HtmlString('Certification ID matches certificate <a class="underline" href="'.e(CertificateResource::getUrl('edit', ['record' => $certificate])).'">'.e($certificate->code).'</a> (for reference only; the video does not depend on it).')
                                : '';
                        })->visible(fn (?VideographyItem $record) => $record?->matchingCertificate() !== null)->color('gray'),
                    ]),
                    Section::make('Internal')->schema([
                        Textarea::make('internal_notes')->label('Internal notes (never public)')->rows(3)->maxLength(5000),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function codeRule(): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) {
            if (blank($value)) {
                return;
            }
            try {
                $code = VideoCode::validateManual((string) $value);
            } catch (\App\Exceptions\VideoCodeException $e) {
                $fail($e->getMessage());

                return;
            }
            if (VideoCode::isTaken($code)) {
                $fail('This video code is already used.');
            }
        };
    }

    private static function detailFields($fields): array
    {
        return $fields->map(function (VideographyField $field) {
            $component = match ($field->type) {
                'textarea' => Textarea::make("details.{$field->key}")->rows(3)->maxLength(2000)->columnSpanFull(),
                'number' => TextInput::make("details.{$field->key}")->numeric()->inputMode('decimal')->minValue(0)->step('any'),
                default => TextInput::make("details.{$field->key}")->maxLength(255),
            };

            if ($component instanceof TextInput && $field->unit) {
                $component->suffix($field->unit);
            }

            return $component->label($field->label)
                ->hint($field->is_public ? null : 'Staff only')
                ->hintColor('warning');
        })->all();
    }
}
