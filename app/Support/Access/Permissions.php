<?php

namespace App\Support\Access;

/**
 * Single source of truth for every permission in the system.
 *
 * Permission names follow "{module}.{ability}". Adding a permission here and
 * re-running RolesAndPermissionsSeeder makes it available in the role editor.
 * Authorization is always checked server-side through policies/gates.
 */
final class Permissions
{
    /**
     * Module => [ability => human label].
     *
     * @var array<string, array{label: string, abilities: array<string, string>}>
     */
    public const MODULES = [
        'certificates' => [
            'label' => 'Certificates & reports',
            'abilities' => [
                'view' => 'View records',
                'create' => 'Create records',
                'update' => 'Edit records',
                'publish' => 'Publish / unpublish',
                'delete' => 'Archive / delete (Admin only by default)',
                'request_delete' => 'Request deletion (unpublishes for Admin review)',
                'import' => 'Bulk import',
            ],
        ],
        'videography' => [
            'label' => 'Videography',
            'abilities' => [
                'view' => 'View records',
                'create' => 'Create records',
                'update' => 'Edit records',
                'publish' => 'Publish / unpublish',
                'delete' => 'Archive / delete (Admin only by default)',
                'request_delete' => 'Request deletion (unpublishes for Admin review)',
                'import' => 'CSV import',
            ],
        ],
        'blog' => [
            'label' => 'Blog',
            'abilities' => [
                'view' => 'View posts',
                'create' => 'Create posts',
                'update' => 'Edit posts',
                'publish' => 'Publish / schedule',
                'delete' => 'Archive / delete',
            ],
        ],
        'pages' => [
            'label' => 'Website pages',
            'abilities' => [
                'view' => 'View pages',
                'update' => 'Edit pages',
                'publish' => 'Publish changes',
            ],
        ],
        'media' => [
            'label' => 'Media library',
            'abilities' => [
                'view' => 'Browse media',
                'upload' => 'Upload files',
                'update' => 'Edit metadata',
                'delete' => 'Replace / delete files',
            ],
        ],
        'leads' => [
            'label' => 'Leads (CRM)',
            'abilities' => [
                'view' => 'View leads',
                'create' => 'Add leads',
                'update' => 'Edit leads, status, follow-ups and comments',
                'import' => 'Import leads from Excel / CSV',
                'export' => 'Download leads as Excel',
                'delete' => 'Delete leads',
            ],
        ],
        'enquiries' => [
            'label' => 'Contact enquiries',
            'abilities' => [
                'view' => 'View enquiries',
                'delete' => 'Delete enquiries',
            ],
        ],
        'staff' => [
            'label' => 'Staff accounts',
            'abilities' => [
                'view' => 'View staff',
                'create' => 'Add staff',
                'update' => 'Edit staff details',
                'deactivate' => 'Activate / deactivate staff',
                'delete' => 'Remove / restore staff',
            ],
        ],
        'roles' => [
            'label' => 'Roles & permissions',
            'abilities' => [
                'view' => 'View roles',
            ],
        ],
        'activity' => [
            'label' => 'Activity log',
            'abilities' => [
                'view' => 'View activity log',
            ],
        ],
        'system' => [
            'label' => 'System',
            'abilities' => [
                'health' => 'View website health',
                'seo' => 'View SEO checklist',
                'settings' => 'Manage site settings',
            ],
        ],
    ];

    /** @return list<string> */
    public static function all(): array
    {
        $names = [];

        foreach (self::MODULES as $module => $definition) {
            foreach (array_keys($definition['abilities']) as $ability) {
                $names[] = "{$module}.{$ability}";
            }
        }

        return $names;
    }

    /**
     * All permissions of the given modules, optionally limited to abilities.
     *
     * @param  list<string>  $modules
     * @param  list<string>|null  $abilities
     * @return list<string>
     */
    public static function for(array $modules, ?array $abilities = null): array
    {
        return array_values(array_filter(
            self::all(),
            function (string $permission) use ($modules, $abilities): bool {
                [$module, $ability] = explode('.', $permission, 2);

                return in_array($module, $modules, true)
                    && ($abilities === null || in_array($ability, $abilities, true));
            },
        ));
    }

    /** Read-only permissions across every module (leads stay private to CRM roles). */
    public static function readOnly(): array
    {
        return array_values(array_filter(
            self::all(),
            fn (string $permission): bool => (str_ends_with($permission, '.view') && $permission !== 'leads.view')
                || in_array($permission, ['system.health', 'system.seo'], true),
        ));
    }

    public static function label(string $permission): string
    {
        [$module, $ability] = explode('.', $permission, 2);

        return self::MODULES[$module]['abilities'][$ability] ?? $permission;
    }

    /** @return array<string, array<string, string>> Module label => [permission => ability label] */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::MODULES as $module => $definition) {
            foreach ($definition['abilities'] as $ability => $label) {
                $groups[$definition['label']]["{$module}.{$ability}"] = $label;
            }
        }

        return $groups;
    }
}
