<?php

namespace App\Filament\Resources\Enquiries;

use App\Models\Site\Enquiry;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class EnquiryActions
{
    public static function markHandled(): Action
    {
        return Action::make('markHandled')
            ->label('Mark handled')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Enquiry $record) => $record->status !== 'handled' && auth()->user()->can('update', $record))
            ->schema([Textarea::make('staff_notes')->label('Internal note (optional)')->rows(3)->maxLength(2000)])
            ->fillForm(fn (Enquiry $record) => ['staff_notes' => $record->staff_notes])
            ->action(fn (Enquiry $record, array $data) => self::setStatus($record, 'handled', $data['staff_notes'] ?? null));
    }

    public static function markSpam(): Action
    {
        return Action::make('markSpam')
            ->label('Spam')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->visible(fn (Enquiry $record) => $record->status !== 'spam' && auth()->user()->can('update', $record))
            ->action(fn (Enquiry $record) => self::setStatus($record, 'spam'));
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (Enquiry $record) => $record->status !== 'new' && auth()->user()->can('update', $record))
            ->action(fn (Enquiry $record) => self::setStatus($record, 'new'));
    }

    private static function setStatus(Enquiry $record, string $status, ?string $notes = null): void
    {
        $record->forceFill([
            'status' => $status,
            'handled_by' => $status === 'new' ? null : auth()->id(),
            'handled_at' => $status === 'new' ? null : now(),
            'staff_notes' => $notes ?? $record->staff_notes,
        ])->save();

        activity('enquiries')->performedOn($record)->event("marked_{$status}")->log("Enquiry marked {$status}");
        Notification::make()->success()->title('Enquiry updated')->send();
    }
}
