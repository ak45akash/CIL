<?php

namespace App\Filament\Resources\VideographyItems;

use App\Filament\Resources\VideographyItems\Pages\CreateVideographyItem;
use App\Filament\Resources\VideographyItems\Pages\EditVideographyItem;
use App\Filament\Resources\VideographyItems\Pages\ImportVideography;
use App\Filament\Resources\VideographyItems\Pages\ListVideographyItems;
use App\Filament\Resources\VideographyItems\Schemas\VideographyItemForm;
use App\Filament\Resources\VideographyItems\Tables\VideographyItemsTable;
use App\Models\Videography\VideographyItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class VideographyItemResource extends Resource
{
    protected static ?string $model = VideographyItem::class;

    protected static ?string $slug = 'videography';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|UnitEnum|null $navigationGroup = 'Records';

    protected static ?string $navigationLabel = 'Videography';

    protected static ?string $modelLabel = 'video';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'video_code';

    public static function form(Schema $schema): Schema
    {
        return VideographyItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VideographyItemsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['video_code', 'video_id', 'title'];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVideographyItems::route('/'),
            'create' => CreateVideographyItem::route('/create'),
            'import' => ImportVideography::route('/import'),
            'edit' => EditVideographyItem::route('/{record}/edit'),
        ];
    }
}
