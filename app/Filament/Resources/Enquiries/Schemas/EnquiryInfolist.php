<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Models\Site\Enquiry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make('Message')->columnSpan(['lg' => 2])->schema([
                TextEntry::make('topic')->formatStateUsing(fn (string $state) => Enquiry::TOPICS[$state] ?? $state),
                TextEntry::make('message')->hiddenLabel()->prose()->formatStateUsing(fn (string $state) => nl2br(e($state)))->html(),
            ]),
            Section::make('From')->columnSpan(['lg' => 1])->schema([
                TextEntry::make('name'),
                TextEntry::make('email')->copyable()->url(fn (Enquiry $r) => 'mailto:'.$r->email),
                TextEntry::make('phone')->placeholder('—')->copyable(),
                TextEntry::make('company')->placeholder('—'),
                TextEntry::make('created_at')->label('Received')->dateTime('d M Y, H:i'),
                TextEntry::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextEntry::make('handler.name')->label('Handled by')->placeholder('—'),
                TextEntry::make('staff_notes')->label('Internal note')->placeholder('—'),
            ]),
        ]);
    }
}
