<?php

namespace App\Filament\Resources\Roles\Pages\Concerns;

use App\Support\Access\Permissions;

trait MapsPermissionFields
{
    /** @param list<string> $permissions */
    protected function permissionsToFields(array $permissions): array
    {
        $fields = [];

        foreach (array_keys(Permissions::MODULES) as $module) {
            $fields["permissions_{$module}"] = array_values(array_filter(
                $permissions,
                fn (string $p): bool => str_starts_with($p, "{$module}."),
            ));
        }

        return $fields;
    }

    /** @return list<string> */
    protected function fieldsToPermissions(array $data): array
    {
        $permissions = [];

        foreach (array_keys(Permissions::MODULES) as $module) {
            $permissions = [...$permissions, ...($data["permissions_{$module}"] ?? [])];
        }

        return array_values(array_unique($permissions));
    }
}
