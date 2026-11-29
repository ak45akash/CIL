<?php

namespace App\Filament\Support;

use App\Enums\StaffRole;
use App\Support\Access\Permissions;
use Spatie\Permission\Models\Role;

final class AccessOptions
{
    /** @return array<string, string> role name => label */
    public static function roles(): array
    {
        return Role::query()->orderBy('id')->pluck('name')
            ->mapWithKeys(fn (string $name) => [$name => self::roleLabel($name)])
            ->all();
    }

    /** @return array<string, string> */
    public static function roleDescriptions(): array
    {
        return collect(StaffRole::cases())
            ->mapWithKeys(fn (StaffRole $role) => [$role->value => $role->description()])
            ->all();
    }

    public static function roleLabel(string $name): string
    {
        return StaffRole::tryFrom($name)?->label() ?? str($name)->headline()->toString();
    }

    /** @return array<string, string> permission => "Module — ability" */
    public static function permissions(): array
    {
        $options = [];

        foreach (Permissions::grouped() as $module => $abilities) {
            foreach ($abilities as $permission => $label) {
                $options[$permission] = "{$module} — {$label}";
            }
        }

        return $options;
    }
}
