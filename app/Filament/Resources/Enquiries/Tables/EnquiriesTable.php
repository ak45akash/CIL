<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Filament\Resources\Enquiries\EnquiryActions;
use App\Models\Site\Enquiry;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->description(fn (Enquiry $r) => $r->email)->searchable(['name', 'email', 'company', 'message'])->weight(fn (Enquiry $r) => $r->status === 'new' ? 'bold' : null),
                TextColumn::make('topic')->formatStateUsing(fn (string $state) => Enquiry::TOPICS[$state] ?? $state),
                TextColumn::make('message')->limit(70)->color('gray')->wrap(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'new' => 'warning', 'handled' => 'success', default => 'gray',
                })->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextColumn::make('created_at')->label('Received')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['new' => 'New', 'handled' => 'Handled', 'spam' => 'Spam'])->default('new'),
                SelectFilter::make('topic')->options(Enquiry::TOPICS),
                TrashedFilter::make()->label('Deleted'),
            ])
            ->recordActions([
                ViewAction::make(),
                EnquiryActions::markHandled(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }
}
