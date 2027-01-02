<?php

namespace Tests\Feature\Crm;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\StaffRole;
use App\Enums\SubFirm;
use App\Filament\Pages\CrmDashboardPage;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Crm\Lead;
use App\Support\Crm\CrmReportExporter;
use App\Support\Crm\CrmStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\TestCase;

class MiniCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function demoLeads(): array
    {
        $ludhiana = Lead::create(['firm_name' => 'Demo Jewellers Ludhiana', 'phone' => '9000000001', 'city' => 'Ludhiana', 'state' => 'Punjab', 'priority' => LeadPriority::High]);
        $ludhiana->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Interested]);
        $amritsar = Lead::create(['firm_name' => 'Demo Gold House Amritsar', 'phone' => '9000000002', 'city' => 'Amritsar', 'state' => 'Punjab']);
        $amritsar->firmState(SubFirm::CilIndia)->update(['status' => LeadStatus::FollowUp, 'follow_up_at' => now()->addDays(2)->setTime(11, 0)]);
        $jalandhar = Lead::create(['firm_name' => 'Demo Royal Jewellers Jalandhar', 'phone' => '9000000005', 'city' => 'Jalandhar', 'state' => 'Punjab']);
        $jalandhar->firmState(SubFirm::Smj)->update(['status' => LeadStatus::FollowUp, 'follow_up_at' => now()->addDay()->setTime(10, 30)]);
        $bathinda = Lead::create(['firm_name' => 'Demo Pearl Jewellers Bathinda', 'phone' => '9000000007', 'city' => 'Bathinda', 'state' => 'Punjab']);
        $bathinda->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Converted]);

        return compact('ludhiana', 'amritsar', 'jalandhar', 'bathinda');
    }

    public function test_dashboard_counts_match_leads_and_is_super_admin_only(): void
    {
        $this->demoLeads();
        $stats = app(CrmStats::class);

        $this->assertSame(4, $stats->totalLeads());
        $counts = $stats->statusCountsByFirm();
        $this->assertSame(1, $counts['smj']['interested']);
        $this->assertSame(1, $counts['smj']['converted']);
        $this->assertSame(1, $counts['smj']['follow_up']);
        $this->assertSame(1, $counts['cil_india']['follow_up']);
        $this->assertSame(3, $counts['cil_india']['new']);
        $this->assertSame(1, $stats->convertedThisWeekByFirm()['smj']);
        $this->assertSame(0, $stats->convertedThisWeekByFirm()['cil_india']);
        $this->assertSame('Amritsar', $stats->topCities()->first()->city);

        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $this->actingAs($superAdmin)->get('/admin/crm-dashboard')
            ->assertOk()->assertSee('CRM Dashboard')->assertSee('SMJ')->assertSee('CIL India')
            ->assertSee('Demo Royal Jewellers Jalandhar')->assertSee('Demo Gold House Amritsar');
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/crm-dashboard')->assertForbidden();
        $this->actingAs($this->staff(StaffRole::HelpDesk))->get('/admin/crm-dashboard')->assertForbidden();
    }

    public function test_follow_up_list_has_overdue_today_and_coming_up_with_firm_names(): void
    {
        ['amritsar' => $amritsar, 'jalandhar' => $jalandhar] = $this->demoLeads();
        $overdue = Lead::create(['firm_name' => 'Overdue Jewellers', 'phone' => '9000000099', 'city' => 'Patiala', 'state' => 'Punjab']);
        $overdue->firmState(SubFirm::Smj)->update(['status' => LeadStatus::FollowUp, 'follow_up_at' => now()->subDay()]);
        $today = Lead::create(['firm_name' => 'Today Jewellers', 'phone' => '9000000098', 'city' => 'Mohali', 'state' => 'Punjab']);
        $today->firmState(SubFirm::CilIndia)->update(['status' => LeadStatus::FollowUp, 'follow_up_at' => now()->setTime(23, 0)]);

        $stats = app(CrmStats::class);
        $this->assertSame(['Overdue Jewellers'], $stats->overdueFollowUps()->map(fn ($i) => $i->lead->firm_name)->all());
        $this->assertSame(['Today Jewellers'], $stats->todaysFollowUps()->map(fn ($i) => $i->lead->firm_name)->all());
        // Tomorrow (Jalandhar, SMJ) and day after (Amritsar, CIL India) both come up.
        $upcoming = $stats->upcomingFollowUps();
        $this->assertSame([$jalandhar->id, $amritsar->id], $upcoming->map(fn ($i) => $i->lead_id)->all());
        $this->assertSame(['SMJ', 'CIL India'], $upcoming->map(fn ($i) => $i->firm->label())->all());
    }

    public function test_assign_priority_whatsapp_and_duplicate_warning(): void
    {
        ['ludhiana' => $ludhiana] = $this->demoLeads();
        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $helpDesk = $this->staff(StaffRole::HelpDesk);

        $ludhiana->update(['assigned_to' => $helpDesk->id]);
        $this->assertSame($helpDesk->id, $ludhiana->fresh()->assignee->id);
        $this->assertSame('https://wa.me/919000000001', $ludhiana->whatsappUrl());
        $this->assertSame($ludhiana->id, Lead::duplicateForPhone('+91 90000 00001')->id);
        $this->assertNull(Lead::duplicateForPhone('9000000001', $ludhiana->id));

        // List filters: assigned person and priority.
        Livewire::actingAs($superAdmin)->test(ListLeads::class)
            ->filterTable('assigned_to', $helpDesk->id)
            ->assertCanSeeTableRecords([$ludhiana])
            ->filterTable('priority', LeadPriority::High->value)
            ->assertCanSeeTableRecords([$ludhiana]);

        // Duplicate warning shows on the add-lead form before saving.
        Livewire::actingAs($superAdmin)->test(CreateLead::class)
            ->fillForm(['firm_name' => 'Copy Jewellers', 'phone' => '+91 9000000001'])
            ->assertSee('Duplicate: this phone number already belongs to Demo Jewellers Ludhiana');
    }

    public function test_timeline_records_status_comment_follow_up_assignment_and_priority(): void
    {
        ['ludhiana' => $ludhiana] = $this->demoLeads();
        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $this->actingAs($superAdmin);

        $ludhiana->update(['assigned_to' => $superAdmin->id, 'priority' => LeadPriority::Low]);
        $ludhiana->comments()->create(['firm' => SubFirm::Smj, 'user_id' => $superAdmin->id, 'body' => 'Interested, call again']);
        $ludhiana->firmState(SubFirm::Smj)->update(['status' => LeadStatus::FollowUp, 'follow_up_at' => now()->addDays(3)]);

        $descriptions = $ludhiana->activities()->pluck('description')->all();
        $this->assertContains('Lead added', $descriptions);
        $this->assertContains('Status changed to Interested', $descriptions);
        $this->assertContains('Assigned to '.$superAdmin->name, $descriptions);
        $this->assertContains('Priority set to Low', $descriptions);
        $this->assertTrue(collect($descriptions)->contains(fn ($d) => str_starts_with($d, 'Comment: Interested')));
        $this->assertTrue(collect($descriptions)->contains(fn ($d) => str_starts_with($d, 'Follow-up set for')));
        // Comment/status entries carry their sub-firm.
        $this->assertSame('smj', $ludhiana->activities()->where('type', 'comment')->first()->firm->value);
    }

    public function test_report_rows_and_excel_download(): void
    {
        $this->demoLeads();
        $rows = collect(app(CrmStats::class)->reportRows());
        $this->assertSame(1, $rows->firstWhere(fn ($r) => $r['firm'] === 'SMJ' && $r['status'] === 'Interested' && $r['city'] === 'Ludhiana')['total']);
        $this->assertSame(1, $rows->firstWhere(fn ($r) => $r['firm'] === 'CIL India' && $r['status'] === 'Follow-up' && $r['city'] === 'Amritsar')['total']);

        $path = app(CrmReportExporter::class)->export();
        $reader = new XlsxReader;
        $reader->open($path);
        $sheet = null;
        foreach ($reader->getSheetIterator() as $sheet) {
            break;
        }
        $values = [];
        foreach ($sheet->getRowIterator() as $row) {
            $values[] = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
        }
        $reader->close();
        @unlink($path);
        $this->assertSame(['Sub-firm', 'Status', 'City', 'Leads'], $values[0]);
        $this->assertContains(['SMJ', 'Converted', 'Bathinda', 1], $values);
    }
}
