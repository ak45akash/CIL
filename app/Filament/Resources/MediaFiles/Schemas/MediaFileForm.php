<?php

namespace App\Filament\Resources\MediaFiles\Schemas;

use App\Filament\Resources\MediaFiles\Actions\MediaUploadFields;
use App\Models\Media\MediaFile;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class MediaFileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 5])
            ->components([
                Group::make([
                    Section::make('Preview')
                        ->schema([View::make('filament.media.preview')]),
                    Section::make('Where it is used')
                        ->schema([View::make('filament.media.usage')]),
                    Section::make('Earlier versions')
                        ->description('Kept automatically whenever the file is replaced.')
                        ->visible(fn (?MediaFile $record) => $record?->versions()->exists())
                        ->collapsed()
                        ->schema([View::make('filament.media.versions')]),
                ])->columnSpan(['lg' => 3]),

                Group::make([
                    Section::make('Details')
                        ->schema([
                            TextInput::make('title')->required()->maxLength(255),
                            Textarea::make('alt_text')
                                ->label('Alternative text')
                                ->rows(2)
                                ->maxLength(500)
                                ->helperText('Describe the image for people using screen readers and for search engines. Leave empty for purely decorative images.')
                                ->visible(fn (?MediaFile $record) => $record?->isImage() || $record?->isVideo()),
                            Textarea::make('caption')->rows(2)->maxLength(1000),
                            Textarea::make('description')->rows(3)->maxLength(5000),
                            MediaUploadFields::folder(),
                            Toggle::make('is_public')
                                ->label('Public')
                                ->helperText('Public files can be shown on the website. Private files are visible to staff only.'),
                        ]),
                    Section::make('File information')
                        ->schema([View::make('filament.media.details')]),
                ])->columnSpan(['lg' => 2]),
            ]);
    }
}
