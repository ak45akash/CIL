<?php

namespace App\Filament\Pages;

use App\Enums\StaffRole;
use App\Models\System\PackageUpdateReport;
use App\Support\Health\HealthChecks;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteHealthPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'System Health';

    protected static ?string $title = 'System Health';

    protected static ?string $slug = 'health';

    protected string $view = 'filament.pages.site-health';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(StaffRole::SuperAdmin->value) ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Live checks run each time this page loads. “Not configured” means the check cannot be measured here, not that it is fine.';
    }

    public function results(): array
    {
        return collect(app(HealthChecks::class)->run())->groupBy('group')->all();
    }

    /** Latest stored package update / security check (Super Admin only page). */
    public function packageReport(): ?PackageUpdateReport
    {
        return PackageUpdateReport::latestReport();
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('refresh')->label('Run checks again')->icon(Heroicon::OutlinedArrowPath)->color('gray')->action(fn () => null)];
    }
}
