<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

/**
 * Staff avatar from the person's initials, drawn locally as an SVG.
 * Filament's default provider loads ui-avatars.com, which showed as
 * "unavailable" in the top bar; this never leaves the server.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $initials = self::initials((string) ($record->getAttribute('name') ?? ''));

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96">'
            .'<rect width="96" height="96" rx="48" fill="#8B6105"/>'
            .'<text x="48" y="60" font-family="Arial, Helvetica, sans-serif" font-size="36" font-weight="600" fill="#FFFFFF" text-anchor="middle">'
            .htmlspecialchars($initials, ENT_QUOTES, 'UTF-8')
            .'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $letters = [];

        foreach ($parts as $part) {
            $clean = preg_replace('/^[^\p{L}\p{N}]+/u', '', $part);
            if ($clean !== null && $clean !== '') {
                $letters[] = mb_strtoupper(mb_substr($clean, 0, 1));
            }
            if (count($letters) === 2) {
                break;
            }
        }

        return $letters ? implode('', $letters) : '?';
    }
}
