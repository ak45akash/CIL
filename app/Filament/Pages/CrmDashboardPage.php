<?php

namespace App\Filament\Pages;

use App\Enums\StaffRole;
use App\Filament\Resources\Leads\LeadResource;
use App\Support\Crm\CrmReportExporter;
use App\Support\Crm\CrmStats;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Mini CRM dashboard: totals, both sub-firms side by side, follow-ups
 * that need attention, top cities and the firm/status/city report.
 * Super Admin only for now, like the rest of the CRM.
 */
class CrmDashboardPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'CRM Dashboard';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'CRM Dashboard';

    protected static ?string $slug = 'crm-dashboard';

    protected string $view = 'filament.pages.crm-dashboard';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(StaffRole::SuperAdmin->value) ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Both sub-firms side by side. The same leads are contacted separately by CIL India and SMJ, so their status and follow-ups are counted separately.';
    }

    public function stats(): CrmStats
    {
        return app(CrmStats::class);
    }

    public function leadEditUrl(int $leadId, string $firm): string
    {
        return LeadResource::getUrl('edit', ['record' => $leadId, 'firm' => $firm]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_report')
                ->label('Download report (Excel)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn () => auth()->user()?->can('leads.export') ?? false)
                ->action(function () {
                    abort_unless(auth()->user()?->can('leads.export'), 403);
                    $path = app(CrmReportExporter::class)->export();

                    return response()->download($path, 'crm-report-'.now()->format('Y-m-d-His').'.xlsx')
                        ->deleteFileAfterSend();
                }),
            Action::make('open_leads')
                ->label('Open leads')
                ->icon(Heroicon::OutlinedPhoneArrowUpRight)
                ->url(fn () => LeadResource::getUrl()),
        ];
    }
}
