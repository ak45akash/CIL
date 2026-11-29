<?php

namespace App\Filament\Resources\SitePages\Schemas;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Support\Pages\PageSections;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class SitePageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs([
                    Tab::make('Top of page')->schema([
                        TextInput::make('title')->label('Page name')->required()->maxLength(191)
                            ->helperText('Used in the browser tab and search results unless an SEO title is set.'),
                        TextInput::make('hero_eyebrow')->label('Small label above the heading')->maxLength(100),
                        TextInput::make('hero_title')->label('Main heading')->maxLength(191),
                        Textarea::make('hero_intro')->label('Introduction')->rows(3)->maxLength(600),
                        MediaPicker::make('hero_media_id')->label('Image (optional)')->kinds([MediaKind::Image]),
                    ]),
                    Tab::make('Sections')->schema([PageSections::builder()]),
                    Tab::make('Search & sharing')->schema([
                        Section::make()->schema([
                            TextInput::make('seo_title')->label('SEO title')->maxLength(191)
                                ->placeholder(fn (Get $get) => $get('title'))
                                ->hint(fn (?string $state) => mb_strlen((string) $state).' / ~60'),
                            Textarea::make('meta_description')->rows(2)->maxLength(320)
                                ->hint(fn (?string $state) => mb_strlen((string) $state).' / ~155'),
                            MediaPicker::make('social_media_id')->label('Social sharing image')->kinds([MediaKind::Image])
                                ->helperText('Defaults to the page image, then the CIL mark. Ideal size 1200×630.'),
                            Toggle::make('noindex')->label('Hide from search engines (noindex)'),
                        ]),
                        Section::make('SEO checklist')
                            ->visible(fn () => auth()->user()?->can('system.seo') ?? false)
                            ->schema([View::make('filament.seo.record-checklist')]),
                    ]),
                ]),
            ]);
    }
}
