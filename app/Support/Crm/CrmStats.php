<?php

namespace App\Support\Crm;

use App\Enums\LeadStatus;
use App\Enums\SubFirm;
use App\Models\Crm\Lead;
use App\Models\Crm\CrmCallMeeting;
use App\Models\Crm\CrmTask;
use App\Models\Crm\LeadFirmState;
use Illuminate\Support\Collection;

/** Real CRM numbers for the dashboard, follow-up list and report. */
class CrmStats
{
    public function totalLeads(): int
    {
        return Lead::count();
    }

    /** @return array<string, array<string, int>> firm value => status value => count */
    public function statusCountsByFirm(): array
    {
        $counts = [];
        foreach (SubFirm::cases() as $firm) {
            foreach (LeadStatus::cases() as $status) {
                $counts[$firm->value][$status->value] = 0;
            }
        }

        LeadFirmState::query()
            ->whereHas('lead')
            ->selectRaw('firm, status, count(*) as total')
            ->groupBy('firm', 'status')
            ->get()
            ->each(function ($row) use (&$counts) {
                $counts[$row->firm->value][$row->status->value] = (int) $row->total;
            });

        return $counts;
    }

    private function followUps()
    {
        return LeadFirmState::with(['lead.assignee'])
            ->where('status', LeadStatus::FollowUp->value)
            ->whereNotNull('follow_up_at')
            ->whereHas('lead')
            ->orderBy('follow_up_at');
    }

    public function overdueFollowUps(): Collection
    {
        return $this->followUps()->where('follow_up_at', '<', now()->startOfDay())->get();
    }

    public function todaysFollowUps(): Collection
    {
        return $this->followUps()
            ->whereBetween('follow_up_at', [now()->startOfDay(), now()->endOfDay()])
            ->get();
    }

    /** Tomorrow up to 7 days ahead, so nothing coming up is a surprise. */
    public function upcomingFollowUps(): Collection
    {
        return $this->followUps()
            ->whereBetween('follow_up_at', [now()->addDay()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->get();
    }

    /** Converted since Monday of this week, per firm. @return array<string, int> */
    public function convertedThisWeekByFirm(): array
    {
        $counts = [];
        foreach (SubFirm::cases() as $firm) {
            $counts[$firm->value] = LeadFirmState::where('firm', $firm->value)
                ->where('status', LeadStatus::Converted->value)
                ->where('converted_at', '>=', now()->startOfWeek())
                ->whereHas('lead')
                ->count();
        }

        return $counts;
    }

    /** Scheduled calls/meetings from today, soonest first. */
    public function upcomingCallsMeetings(int $limit = 10): Collection
    {
        return CrmCallMeeting::upcoming()->with(['lead', 'assignee'])
            ->orderBy('scheduled_at')->limit($limit)->get();
    }

    /** Pending tasks due today or overdue, earliest first. */
    public function dueTasks(int $limit = 10): Collection
    {
        return CrmTask::pending()->whereNotNull('due_at')
            ->where('due_at', '<=', now()->endOfDay())
            ->with(['lead', 'assignee'])->orderBy('due_at')->limit($limit)->get();
    }

    /** @return Collection<int, object{city: string, total: int}> */
    public function topCities(int $limit = 5): Collection
    {
        return Lead::query()
            ->whereNotNull('city')->where('city', '!=', '')
            ->selectRaw('city, count(*) as total')
            ->groupBy('city')
            ->orderByDesc('total')->orderBy('city')
            ->limit($limit)
            ->get();
    }

    /**
     * Report rows: one per firm + status + city that has leads.
     *
     * @return list<array{firm: string, status: string, city: string, total: int}>
     */
    public function reportRows(): array
    {
        return LeadFirmState::query()
            ->join('leads', 'leads.id', '=', 'lead_firm_states.lead_id')
            ->whereNull('leads.deleted_at')
            ->selectRaw("lead_firm_states.firm, lead_firm_states.status, coalesce(nullif(leads.city, ''), '—') as city, count(*) as total")
            ->groupBy('lead_firm_states.firm', 'lead_firm_states.status', 'city')
            ->orderBy('lead_firm_states.firm')->orderBy('lead_firm_states.status')->orderBy('city')
            ->get()
            ->map(fn ($row) => [
                'firm' => $row->firm->label(),
                'status' => $row->status->label(),
                'city' => $row->city,
                'total' => (int) $row->total,
            ])
            ->all();
    }
}
