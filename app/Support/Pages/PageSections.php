<?php

namespace App\Support\Pages;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Support\Blog\BlogContent;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;

/**
 * The building blocks staff can stack on a website page. Each block type has a
 * Blade view at resources/views/components/sections/{type}.blade.php.
 */
final class PageSections
{
    public const TYPES = ['rich_text', 'features', 'steps', 'media_text', 'sample_documents', 'faq', 'cta', 'verify_search', 'action_cards', 'marquee', 'stats', 'fee_cta'];

    /** Line icons staff can pick for feature/service cards. */
    public const ICONS = [
        'gem' => 'Diamond', 'ring' => 'Jewellery ring', 'eye' => 'Eye (GemView)',
        'video' => 'Video (JewelView)', 'shield' => 'Shield / trust', 'tag' => 'Price tag',
        'tool' => 'Tools', 'lab' => 'Laboratory', 'check' => 'Checkmark',
        'award' => 'Award / ISO', 'doc' => 'Document', 'search' => 'Search', 'send' => 'Send request',
        'stone' => 'Gemstone', 'phone' => 'Phone', 'chat' => 'Chat / WhatsApp',
    ];

    public static function builder(string $name = 'sections'): Builder
    {
        return Builder::make($name)
            ->label('Page sections')
            ->blocks(self::blocks())
            ->blockNumbers(false)
            ->collapsible()
            ->cloneable()
            ->reorderableWithButtons()
            ->addActionLabel('Add a section')
            ->blockPickerColumns(2);
    }

    /** @return list<Block> */
    public static function blocks(): array
    {
        return [
            Block::make('rich_text')
                ->label('Text')
                ->icon(Heroicon::OutlinedDocumentText)
                ->schema([
                    TextInput::make('heading')->maxLength(150),
                    RichEditor::make('body')
                        ->json()
                        ->customBlocks(BlogContent::customBlocks())
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['table', 'customBlocks'], ['undo', 'redo']])
                        ->fileAttachments(false)
                        ->linkProtocols(['http', 'https', 'mailto', 'tel']),
                ]),

            Block::make('features')
                ->label('Feature grid')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->schema([
                    ...self::headingFields(),
                    Select::make('tone')->options(['light' => 'White', 'ivory' => 'Off-white', 'dark' => 'Charcoal'])->default('light')->selectablePlaceholder(false),
                    Repeater::make('items')
                        ->schema([
                            TextInput::make('title')->required()->maxLength(100),
                            Textarea::make('text')->rows(3)->maxLength(500),
                            Grid::make(3)->schema([
                                Select::make('icon')->options(self::ICONS)->placeholder('No icon'),
                                TextInput::make('link_label')->label('Link text')->maxLength(40)->placeholder('Learn more'),
                                TextInput::make('link_url')->label('Link')->maxLength(500)->rule(self::linkRule())
                                    ->helperText('A page on this site, e.g. /videography'),
                            ]),
                        ])
                        ->minItems(1)->maxItems(9)->columns(1)->collapsible()
                        ->itemLabel(fn (array $state) => $state['title'] ?? null),
                ]),

            Block::make('steps')
                ->label('Process steps')
                ->icon(Heroicon::OutlinedQueueList)
                ->schema([
                    ...self::headingFields(),
                    Repeater::make('items')
                        ->label('Steps')
                        ->schema([
                            TextInput::make('title')->required()->maxLength(100),
                            Textarea::make('text')->rows(3)->maxLength(500),
                        ])
                        ->minItems(1)->maxItems(10)->collapsible()
                        ->itemLabel(fn (array $state) => $state['title'] ?? null),
                ]),

            Block::make('media_text')
                ->label('Image or video with text')
                ->icon(Heroicon::OutlinedPhoto)
                ->schema([
                    ...self::headingFields(intro: false),
                    Textarea::make('text')->rows(5)->maxLength(3000)->helperText('Separate paragraphs with a blank line.'),
                    MediaPicker::make('media_id')->label('Image or video')->kinds([MediaKind::Image, MediaKind::Video]),
                    Grid::make(2)->schema([
                        TextInput::make('image')->label('Or site image path')->maxLength(300)->placeholder('images/v4/lab-grading.webp')
                            ->helperText('A built-in image under public/, used when no library media is picked.'),
                        TextInput::make('image_alt')->label('Image description (alt text)')->maxLength(200),
                    ]),
                    Select::make('media_position')->options(['right' => 'Media on the right', 'left' => 'Media on the left'])->default('right')->selectablePlaceholder(false),
                    ...self::buttonFields(),
                ]),

            Block::make('sample_documents')
                ->label('Sample documents')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->schema([
                    ...self::headingFields(),
                    Repeater::make('items')
                        ->label('Documents')
                        ->helperText('Every document here is shown with a “Sample” label. Files must be public in the media library.')
                        ->schema([
                            TextInput::make('title')->required()->maxLength(120),
                            Textarea::make('description')->rows(2)->maxLength(400),
                            MediaPicker::make('media_id')->label('File (PDF or image)')->kinds([MediaKind::Pdf, MediaKind::Image])->required(),
                        ])
                        ->minItems(1)->maxItems(12)->collapsible()
                        ->itemLabel(fn (array $state) => $state['title'] ?? null),
                ]),

            Block::make('faq')
                ->label('Questions & answers')
                ->icon(Heroicon::OutlinedQuestionMarkCircle)
                ->schema([
                    ...self::headingFields(),
                    Repeater::make('items')
                        ->label('Questions')
                        ->schema([
                            TextInput::make('question')->required()->maxLength(200),
                            Textarea::make('answer')->required()->rows(3)->maxLength(2000),
                        ])
                        ->minItems(1)->maxItems(20)->collapsible()
                        ->itemLabel(fn (array $state) => $state['question'] ?? null),
                ]),

            Block::make('cta')
                ->label('Call to action')
                ->icon(Heroicon::OutlinedMegaphone)
                ->schema([
                    TextInput::make('heading')->required()->maxLength(150),
                    Textarea::make('text')->rows(2)->maxLength(400),
                    ...self::buttonFields(required: true),
                ]),

            Block::make('verify_search')
                ->label('Report / video search box')
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->schema(self::headingFields()),

            Block::make('action_cards')
                ->label('Quick request + search cards')
                ->icon(Heroicon::OutlinedBolt)
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('request_heading')->label('Request card heading')->maxLength(80)->placeholder('Quick Service Request'),
                        TextInput::make('search_heading')->label('Search card heading')->maxLength(80)->placeholder('Search Certificate/Video'),
                    ]),
                    Grid::make(2)->schema([
                        Textarea::make('request_text')->label('Request card text')->rows(2)->maxLength(300),
                        Textarea::make('search_text')->label('Search card text')->rows(2)->maxLength(300),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('request_button_label')->label('Request button')->maxLength(40)->placeholder('Request a service'),
                        TextInput::make('request_button_url')->label('Request button link')->maxLength(500)->rule(self::linkRule())->placeholder('/contact'),
                    ]),
                ]),

            Block::make('marquee')
                ->label('Scrolling strip')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->schema([
                    Repeater::make('items')
                        ->label('Words in the strip')
                        ->schema([TextInput::make('title')->required()->maxLength(60)])
                        ->minItems(2)->maxItems(12)->collapsible()
                        ->itemLabel(fn (array $state) => $state['title'] ?? null),
                ]),

            Block::make('fee_cta')
                ->label('Fee band (WhatsApp + call from Site settings)')
                ->icon(Heroicon::OutlinedPhone)
                ->schema([
                    ...self::headingFields(),
                    Grid::make(2)->schema([
                        TextInput::make('whatsapp_label')->label('WhatsApp button')->maxLength(40)->placeholder('Chat with us on WhatsApp'),
                        TextInput::make('call_label')->label('Call button')->maxLength(40)->placeholder('Call Us Now'),
                    ]),
                ]),

            Block::make('stats')
                ->label('Homepage numbers (counters)')
                ->icon(Heroicon::OutlinedChartBar)
                ->schema([
                    ...self::headingFields(),
                ]),
        ];
    }

    private static function headingFields(bool $intro = true): array
    {
        return array_filter([
            Grid::make(2)->schema([
                TextInput::make('eyebrow')->label('Small label above heading')->maxLength(60),
                TextInput::make('heading')->maxLength(150),
            ]),
            $intro ? Textarea::make('intro')->rows(2)->maxLength(600) : null,
        ]);
    }

    private static function buttonFields(bool $required = false): array
    {
        return [
            Grid::make(2)->schema([
                TextInput::make('button_label')->maxLength(40)->required($required),
                TextInput::make('button_url')
                    ->label('Button link')
                    ->maxLength(500)
                    ->required($required)
                    ->rule(self::linkRule())
                    ->helperText('A page on this site (e.g. /contact) or a full https:// address.'),
            ]),
        ];
    }

    /** Links must be site-relative paths or http(s)/mailto/tel URLs — never javascript: etc. */
    public static function linkRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (filled($value) && ! self::isSafeLink((string) $value)) {
                $fail('Use a path starting with “/”, or an https://, mailto: or tel: link.');
            }
        };
    }

    public static function isSafeLink(string $url): bool
    {
        $url = trim($url);

        return (str_starts_with($url, '/') && ! str_starts_with($url, '//'))
            || preg_match('#^(https?://|mailto:|tel:)#i', $url) === 1;
    }

    /**
     * Media IDs referenced by sections (for usage tracking).
     *
     * @return list<int>
     */
    public static function mediaIds(array $sections): array
    {
        $ids = [];

        foreach ($sections as $section) {
            $data = $section['data'] ?? [];

            match ($section['type'] ?? null) {
                'media_text' => $ids[] = $data['media_id'] ?? null,
                'sample_documents' => array_push($ids, ...array_column($data['items'] ?? [], 'media_id')),
                'rich_text' => array_push($ids, ...BlogContent::mediaIds(is_array($data['body'] ?? null) ? $data['body'] : json_decode((string) ($data['body'] ?? ''), true) ?? [])),
                default => null,
            };
        }

        return array_values(array_unique(array_filter(array_map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) ?: null, $ids))));
    }

    /**
     * Load media used by sections in one query, keyed by id.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Media\MediaFile>
     */
    public static function loadMedia(array $sections)
    {
        return \App\Models\Media\MediaFile::with('derivatives')
            ->whereIn('id', self::mediaIds($sections))
            ->where('is_public', true)
            ->get()
            ->keyBy('id');
    }
}
