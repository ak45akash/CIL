<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Enums\SubFirm;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Comments for the firm picked in the Select firm dropdown above the leads
 * list. The firm is fixed inside a lead; it is never changed here.
 */
class LeadCommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    protected static ?string $recordTitleAttribute = 'body';

    public string $firm = 'cil_india';

    public function mount(): void
    {
        // Start on the sub-firm that was picked in the leads list. This
        // component loads lazily in a separate Livewire request, so the
        // ?firm= query string is not on the request itself: check the
        // referring page URL, then the firm remembered by the edit page.
        $refererFirm = null;
        $referer = (string) request()->headers->get('referer');
        if ($referer !== '') {
            parse_str((string) parse_url($referer, PHP_URL_QUERY), $query);
            $refererFirm = $query['firm'] ?? null;
        }

        $this->firm = SubFirm::tryFrom((string) request('firm'))?->value
            ?? SubFirm::tryFrom((string) $refererFirm)?->value
            ?? SubFirm::tryFrom((string) session('lead_firm'))?->value
            ?? SubFirm::CilIndia->value;
    }

    protected static ?string $title = 'Comments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')
                ->label('Comment')
                ->placeholder('What was said on the call?')
                ->required()
                ->rows(4)
                ->maxLength(5000),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => 'Comments — '.(SubFirm::tryFrom($this->firm)?->label() ?? 'CIL India'))
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('firm', $this->firm)->with('author'))
            ->columns([
                TextColumn::make('body')
                    ->label('Comment')
                    ->wrap()
                    ->description(fn ($record) => ($record->author?->name ?? 'Removed staff')
                        .' · '.$record->created_at->format('d M Y, h:i A')),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(fn () => 'Add comment — '.(SubFirm::tryFrom($this->firm)?->label() ?? 'CIL India'))
                    ->modalHeading(fn () => 'Add comment — '.(SubFirm::tryFrom($this->firm)?->label() ?? 'CIL India'))
                    ->modalSubmitActionLabel('Save comment')
                    ->mutateDataUsing(fn (array $data) => [...$data, 'user_id' => auth()->id(), 'firm' => $this->firm]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
