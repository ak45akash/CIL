<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\Blog\BlogPost;
use App\Models\User;
use App\Support\Blog\BlogContent;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogPostForm
{
    /** Slugs that would clash with blog routes. */
    public const RESERVED_SLUGS = ['category', 'tag', 'feed', 'preview', 'page', 'rss'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make()->schema([
                        Hidden::make('slug_touched')->dehydrated(false),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(191)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state, ?BlogPost $record) {
                                // Only auto-fill the slug for posts that have never been published.
                                if ($record?->published_at === null && ! $get('slug_touched')) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(191)
                            ->alphaDash()
                            ->notIn(self::RESERVED_SLUGS)
                            ->unique(ignoreRecord: true)
                            ->prefix(fn () => rtrim(route('blog.index'), '/').'/')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set) => $set('slug_touched', true))
                            ->helperText(fn (?BlogPost $record) => $record?->published_at
                                ? 'Changing the address of a published post keeps the old address working (it redirects).'
                                : null),
                        Textarea::make('excerpt')
                            ->rows(3)
                            ->maxLength(300)
                            ->helperText('Short summary for the blog list and search results. Leave empty to use the opening of the post.'),
                        RichEditor::make('body')
                            ->label('Content')
                            ->json()
                            ->customBlocks(BlogContent::customBlocks())
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['blockquote', 'bulletList', 'orderedList'],
                                ['table', 'customBlocks'],
                                ['undo', 'redo'],
                            ])
                            ->fileAttachments(false)
                            ->linkProtocols(['http', 'https', 'mailto', 'tel'])
                            ->stickyToolbar()
                            ->extraInputAttributes(['style' => 'min-height: 24rem'])
                            ->helperText('Use “Image from library” or “Video from library” (the + button) to insert media.'),
                    ]),

                    Section::make('Search & sharing')
                        ->description('How the post appears in Google and when shared. All optional: sensible defaults are used.')
                        ->collapsible()
                        ->schema([
                            TextInput::make('seo_title')
                                ->label('SEO title')
                                ->maxLength(191)
                                ->placeholder(fn (Get $get) => $get('title'))
                                ->hint(fn (?string $state) => mb_strlen((string) $state).' / ~60')
                                ->helperText('Shown as the headline in search results. Aim for 60 characters or fewer.'),
                            Textarea::make('meta_description')
                                ->rows(2)
                                ->maxLength(320)
                                ->hint(fn (?string $state) => mb_strlen((string) $state).' / ~155')
                                ->helperText('The snippet under the headline in search results. Aim for 120–155 characters.'),
                            TextInput::make('canonical_url')
                                ->label('Canonical URL')
                                ->url()
                                ->maxLength(500)
                                ->helperText('Only if this article was first published elsewhere. Otherwise leave empty.'),
                            Toggle::make('noindex')
                                ->label('Hide from search engines (noindex)'),
                            MediaPicker::make('social_media_id')
                                ->label('Social sharing image')
                                ->kinds([MediaKind::Image])
                                ->helperText('Shown when the post is shared on WhatsApp, LinkedIn, etc. Defaults to the featured image. Ideal size 1200×630.'),
                        ]),
                    Section::make('SEO checklist')
                        ->collapsed()
                        ->visible(fn (?BlogPost $record) => $record !== null && (auth()->user()?->can('system.seo') ?? false))
                        ->schema([View::make('filament.seo.record-checklist')]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make('Status')
                        ->visible(fn (?BlogPost $record) => $record !== null)
                        ->schema([
                            Text::make(fn (?BlogPost $record) => $record?->state()->label())
                                ->badge()
                                ->color(fn (?BlogPost $record) => $record?->state()->color()),
                            Text::make(fn (?BlogPost $record) => match (true) {
                                $record?->published_at === null => 'Not published yet.',
                                $record->published_at->isFuture() => 'Goes live '.$record->published_at->format('d M Y, H:i'),
                                default => 'Published '.$record->published_at->format('d M Y, H:i'),
                            })->color('gray'),
                            Text::make('Use the buttons at the top of the page to publish, schedule, unpublish or archive.')->color('gray')->size('xs'),
                        ]),
                    Section::make('Details')->schema([
                        Select::make('author_id')
                            ->label('Author')
                            ->options(fn () => User::permission(['blog.create', 'blog.update'])->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->default(fn () => auth()->id())
                            ->searchable()
                            ->required(),
                        Select::make('categories')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->createOptionForm(self::taxonomyFields(withDescription: true)),
                        Select::make('tags')
                            ->relationship('tags', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->createOptionForm(self::taxonomyFields()),
                    ]),
                    Section::make('Featured image')->schema([
                        MediaPicker::make('featured_media_id')
                            ->hiddenLabel()
                            ->kinds([MediaKind::Image])
                            ->helperText('Shown at the top of the post and in the blog list.'),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    private static function taxonomyFields(bool $withDescription = false): array
    {
        return array_filter([
            TextInput::make('name')->required()->maxLength(100)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->required()->maxLength(120)->alphaDash(),
            $withDescription ? Textarea::make('description')->rows(2)->maxLength(1000) : null,
        ]);
    }
}
