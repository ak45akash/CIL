<?php

namespace App\Filament\Resources\BlogPosts\Tables;

use App\Enums\BlogPostState;
use App\Models\Blog\BlogPost;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BlogPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable(['title', 'slug'])
                    ->sortable()
                    ->wrap()
                    ->description(fn (BlogPost $record) => '/blog/'.$record->slug),
                TextColumn::make('state')
                    ->label('Status')
                    ->badge()
                    ->state(fn (BlogPost $record) => $record->state()->label())
                    ->color(fn (BlogPost $record) => $record->state()->color()),
                TextColumn::make('categories.name')->label('Categories')->badge()->color('gray')->limitList(2),
                TextColumn::make('author.name')->label('Author')->toggleable(),
                TextColumn::make('published_at')->label('Publish date')->dateTime('d M Y, H:i')->sortable()->placeholder('—'),
                TextColumn::make('updated_at')->label('Last edited')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label('Status')
                    ->options(collect(BlogPostState::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->inState(BlogPostState::from($data['value']))
                        : $query),
                SelectFilter::make('categories')->relationship('categories', 'name')->multiple()->preload(),
                SelectFilter::make('tags')->relationship('tags', 'name')->multiple()->preload(),
                SelectFilter::make('author_id')->label('Author')
                    ->options(fn () => User::withTrashed()->whereIn('id', BlogPost::withTrashed()->select('author_id'))->orderBy('name')->pluck('name', 'id')),
                TrashedFilter::make()->label('Deleted posts'),
            ])
            ->recordActions([
                EditAction::make()->label(fn (BlogPost $record) => auth()->user()?->can('update', $record) ? 'Edit' : 'View'),
                RestoreAction::make(),
            ]);
    }
}
