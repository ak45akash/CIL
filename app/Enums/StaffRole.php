<?php

namespace App\Enums;

use App\Support\Access\Permissions;

/**
 * Built-in staff roles. Their default permissions are applied by
 * RolesAndPermissionsSeeder; a Super Admin can adjust every role except
 * Super Admin itself, which always holds every permission.
 */
enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case CertificateManager = 'certificate_manager';
    case VideographyManager = 'videography_manager';
    case BlogEditor = 'blog_editor';
    case ContentEditor = 'content_editor';
    case MediaManager = 'media_manager';
    case Auditor = 'auditor';
    case HelpDesk = 'help_desk';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::CertificateManager => 'Certificate Manager',
            self::VideographyManager => 'Videography / Product Manager',
            self::BlogEditor => 'Blog Editor',
            self::ContentEditor => 'Website Content Editor',
            self::MediaManager => 'Media Manager',
            self::Auditor => 'Viewer / Auditor',
            self::HelpDesk => 'Help Desk',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full access, including staff, roles and permissions.',
            self::Admin => 'Every permission except System Health and Leads, which stay Super Admin only for now. Cannot see or touch Super Admin accounts, or change roles.',
            self::CertificateManager => 'Creates, edits and publishes certificate/report records. Delete only requests deletion (unpublishes for Admin review).',
            self::VideographyManager => 'Manages videography records, product details and CSV imports. Delete only requests deletion (unpublishes for Admin review).',
            self::BlogEditor => 'Writes, edits and publishes blog posts.',
            self::ContentEditor => 'Edits website pages and reads contact enquiries.',
            self::MediaManager => 'Manages the media library, including replacement and deletion.',
            self::Auditor => 'Read-only access to records, activity, health and SEO.',
            self::HelpDesk => 'For the help desk team. Leads (CRM) access is switched on for this role only when Akash says so; until then it sees nothing.',
        };
    }

    /** @return list<string> */
    public function defaultPermissions(): array
    {
        $mediaContributor = Permissions::for(['media'], ['view', 'upload', 'update']);

        return array_values(array_unique(match ($this) {
            self::SuperAdmin => Permissions::all(),
            // Everything except System Health (the health page also checks the
            // Super Admin role itself, so this can never be granted by mistake).
            self::Admin => array_values(array_diff(Permissions::all(), ['system.health', ...Permissions::for(['leads'], ['view', 'create', 'update', 'import', 'delete'])])), // Leads section is Super Admin only for now; Admin keeps only the download permission, ready for when Akash opens it.
            self::CertificateManager => [...array_diff(Permissions::for(['certificates']), ['certificates.delete']), ...$mediaContributor, 'system.seo'],
            self::VideographyManager => [...array_diff(Permissions::for(['videography']), ['videography.delete']), ...$mediaContributor, 'system.seo'],
            self::BlogEditor => [...Permissions::for(['blog']), ...$mediaContributor, 'system.seo'],
            self::ContentEditor => [...Permissions::for(['pages']), ...$mediaContributor, 'enquiries.view', 'system.seo'],
            self::MediaManager => Permissions::for(['media']),
            self::Auditor => Permissions::readOnly(),
            self::HelpDesk => [], // Role ready, but Leads stay Super Admin only until Akash says to open them.
        }));
    }

    public static function isSystemRole(string $name): bool
    {
        return self::tryFrom($name) !== null;
    }
}
