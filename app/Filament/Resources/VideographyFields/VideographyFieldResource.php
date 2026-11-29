<?php

namespace App\Filament\Resources\VideographyFields;

use App\Filament\Resources\VideographyFields\Pages\ManageVideographyFields;
use App\Models\Videography\VideographyField;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class VideographyFieldResource extends Resource
{
    protected static ?string $model = VideographyField::class;

    protected static ?string $slug = 'videography/fields';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Records';

    protected static ?string $navigationLabel = 'Video product fields';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label')->required()->maxLength(120)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, ?VideographyField $record) => $record ? null : $set('key', Str::snake(Str::ascii((string) $state)))),
            TextInput::make('key')
                ->label('CSV column name')
                ->required()->maxLength(64)
                ->regex('/^[a-z][a-z0-9_]*$/')
                ->unique(ignoreRecord: true)
                ->disabled(fn (?VideographyField $record) => $record !== null)
                ->helperText('Lowercase letters, numbers and underscores. Used as the column heading in CSV imports; cannot be changed later.'),
            Select::make('type')->options(VideographyField::TYPES)->default('text')->required()->selectablePlaceholder(false),
            TextInput::make('unit')->maxLength(20)->helperText('Optional, shown after numbers, e.g. “g” or “ct”.'),
            Toggle::make('is_public')->label('Shown to the public')->default(true)
                ->helperText('Default for new videos. Off = staff only. Each video can also hide individual fields.'),
            Toggle::make('is_active')->label('In use')->default(true)
                ->helperText('Turning this off hides the field everywhere but keeps any values already saved.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->paginated(false)
            ->columns([
                TextColumn::make('label')->description(fn (VideographyField $r) => $r->key),
                TextColumn::make('type')->formatStateUsing(fn (string $state) => VideographyField::TYPES[$state] ?? $state)->color('gray'),
                TextColumn::make('unit')->placeholder('—'),
                IconColumn::make('is_public')->label('Public')->boolean(),
                IconColumn::make('is_active')->label('In use')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVideographyFields::route('/')];
    }
}
