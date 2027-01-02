<?php

namespace App\Filament\Pages;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\StaffRole;
use App\Enums\SubFirm;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Crm\Lead;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Where leads come from and which source actually converts,
 * counted separately for CIL India and SMJ.
 */
class LeadSourcesPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $navigationLabel = 'Lead Sources';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Lead Sources / Campaigns';

    protected static ?string $slug = 'lead-sources';

    protected string $view = 'filament.pages.lead-sources';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(StaffRole::SuperAdmin->value) ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Which source brings leads that convert. Set the source on each lead; Excel imports count as Excel list.';
    }

    /**
     * @return list<array{source: LeadSource, total: int, converted: array<string, int>, rate: array<string, float>}>
     */
    public function rows(): array
    {
        $rows = [];
        foreach (LeadSource::cases() as $source) {
            $total = Lead::where('source', $source->value)->count();
            $converted = [];
            $rate = [];
            foreach (SubFirm::cases() as $firm) {
                $converted[$firm->value] = Lead::where('source', $source->value)
                    ->whereHas('firmStates', fn ($query) => $query
                        ->where('firm', $firm->value)
                        ->where('status', LeadStatus::Converted->value))
                    ->count();
                $rate[$firm->value] = $total > 0 ? round($converted[$firm->value] / $total * 100, 1) : 0.0;
            }
            $rows[] = ['source' => $source, 'total' => $total, 'converted' => $converted, 'rate' => $rate];
        }

        return $rows;
    }

    public function leadsUrl(LeadSource $source): string
    {
        return LeadResource::getUrl('index', [
            'tableFilters' => ['source' => ['value' => $source->value]],
        ]);
    }
}
