<?php

namespace Tests\Feature\Crm;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\StaffRole;
use App\Enums\SubFirm;
use App\Filament\Pages\LeadSourcesPage;
use App\Filament\Resources\CrmCallsMeetings\Pages\ListCrmCallsMeetings;
use App\Filament\Resources\CrmTasks\Pages\ListCrmTasks;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\MessageTemplates\Pages\ListMessageTemplates;
use App\Models\Crm\CrmCallMeeting;
use App\Models\Crm\CrmTask;
use App\Models\Crm\Lead;
use App\Models\Crm\MessageTemplate;
use App\Support\Crm\CrmStats;
use Database\Seeders\CrmSectionsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrmSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function lead(string $name, string $phone, LeadSource $source = LeadSource::ExcelList): Lead
    {
        return Lead::create([
            'firm_name' => $name, 'phone' => $phone,
            'city' => 'Ludhiana', 'state' => 'Punjab', 'source' => $source,
        ]);
    }

    public function test_tasks_add_complete_overdue_first_and_super_admin_only(): void
    {
        $lead = $this->lead('Demo Jewellers Ludhiana', '9000000001');
        $overdue = CrmTask::create(['title' => 'Overdue task', 'lead_id' => $lead->id, 'firm' => SubFirm::Smj, 'due_at' => now()->subDay()]);
        $today = CrmTask::create(['title' => 'Today task', 'due_at' => now()->setTime(23, 0)]);
        $done = CrmTask::create(['title' => 'Done task', 'due_at' => now()->subDays(2), 'status' => 'completed']);

        $this->assertTrue($overdue->isOverdue());
        $this->assertNotNull($done->completed_at);
        $this->assertSame([$overdue->id, $today->id], app(CrmStats::class)->dueTasks()->pluck('id')->all());

        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        Livewire::actingAs($superAdmin)->test(ListCrmTasks::class)
            ->assertCanSeeTableRecords([$overdue, $today, $done])
            ->callTableAction('complete', $overdue);
        $this->assertSame('completed', $overdue->fresh()->status);
        $this->assertNotNull($overdue->fresh()->completed_at);

        $this->actingAs($superAdmin)->get('/admin/tasks')->assertOk()->assertSee('Tasks');
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/tasks')->assertForbidden();
        $this->actingAs($this->staff(StaffRole::HelpDesk))->get('/admin/tasks')->assertForbidden();
    }

    public function test_calls_meetings_schedule_dashboard_and_outcome(): void
    {
        $lead = $this->lead('Demo Gold House Amritsar', '9000000002');
        $call = CrmCallMeeting::create([
            'type' => 'call', 'lead_id' => $lead->id, 'firm' => SubFirm::Smj,
            'scheduled_at' => now()->addDay()->setTime(10, 30),
        ]);
        CrmCallMeeting::create([
            'type' => 'meeting', 'lead_id' => $lead->id, 'firm' => SubFirm::CilIndia,
            'scheduled_at' => now()->addDays(2), 'status' => 'completed', 'notes' => 'Rates discussed',
        ]);

        $upcoming = app(CrmStats::class)->upcomingCallsMeetings();
        $this->assertSame([$call->id], $upcoming->pluck('id')->all());

        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $this->actingAs($superAdmin)->get('/admin/crm-dashboard')
            ->assertOk()->assertSee('Upcoming calls')->assertSee('Demo Gold House Amritsar');
        Livewire::actingAs($superAdmin)->test(ListCrmCallsMeetings::class)
            ->callTableAction('complete', $call);
        $this->assertSame('completed', $call->fresh()->status);
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/calls-meetings')->assertForbidden();
    }

    public function test_lead_sources_counts_convert_rate_and_filter(): void
    {
        $excel = $this->lead('Excel Jewellers', '9000000011', LeadSource::ExcelList);
        $excel->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Converted]);
        $this->lead('Excel Two', '9000000012', LeadSource::ExcelList);
        $reference = $this->lead('Reference Jewellers', '9000000013', LeadSource::Reference);
        $reference->firmState(SubFirm::CilIndia)->update(['status' => LeadStatus::Converted]);

        $rows = collect((new LeadSourcesPage)->rows())->keyBy(fn ($r) => $r['source']->value);
        $this->assertSame(2, $rows['excel_list']['total']);
        $this->assertSame(1, $rows['excel_list']['converted']['smj']);
        $this->assertSame(50.0, $rows['excel_list']['rate']['smj']);
        $this->assertSame(0, $rows['excel_list']['converted']['cil_india']);
        $this->assertSame(100.0, $rows['reference']['rate']['cil_india']);

        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $this->actingAs($superAdmin)->get('/admin/lead-sources')
            ->assertOk()->assertSee('Lead Sources')->assertSee('Excel list')->assertSee('50%');
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/lead-sources')->assertForbidden();

        Livewire::actingAs($superAdmin)->test(ListLeads::class)
            ->filterTable('source', LeadSource::Reference->value)
            ->assertCanSeeTableRecords([$reference])
            ->assertCanNotSeeTableRecords([$excel]);
    }

    public function test_message_template_renders_names_and_whatsapp_url(): void
    {
        $lead = $this->lead('Demo Jewellers Ludhiana', '9000000001');
        $template = MessageTemplate::create([
            'name' => 'Follow-up', 'channel' => 'whatsapp', 'purpose' => 'follow_up',
            'body' => 'Namaste {{lead_name}} ji, {{firm}} se follow-up. {{city}} mein kab milen?',
        ]);

        $this->assertSame(
            'Namaste Demo Jewellers Ludhiana ji, SMJ se follow-up. Ludhiana mein kab milen?',
            $template->render($lead, SubFirm::Smj),
        );
        $url = $template->whatsappUrl($lead, SubFirm::Smj);
        $this->assertStringStartsWith('https://wa.me/919000000001?text=', $url);
        $this->assertStringContainsString(rawurlencode('SMJ se follow-up'), $url);

        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        Livewire::actingAs($superAdmin)->test(ListMessageTemplates::class)
            ->assertCanSeeTableRecords([$template]);
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/message-templates')->assertForbidden();
    }

    public function test_customers_show_converted_per_firm_and_follow_up_again(): void
    {
        $lead = $this->lead('Demo Pearl Jewellers Bathinda', '9000000007');
        $lead->firmState(SubFirm::Smj)->update(['status' => LeadStatus::Converted]);
        $lead->comments()->create(['firm' => SubFirm::Smj, 'body' => 'Deal done']);
        $other = $this->lead('Not Converted Jewellers', '9000000014');

        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $smjState = $lead->firmState(SubFirm::Smj);
        Livewire::actingAs($superAdmin)->test(ListCustomers::class)
            ->assertCanSeeTableRecords([$smjState])
            ->assertSee('Demo Pearl Jewellers Bathinda')
            ->callTableAction('follow_up', $smjState, ['follow_up_at' => now()->addDays(7)->format('Y-m-d H:i:s')]);

        $this->assertSame(LeadStatus::FollowUp, $smjState->fresh()->status);
        $this->assertSame(LeadStatus::New, $lead->firmState(SubFirm::CilIndia)->status);
        $this->actingAs($this->staff(StaffRole::Admin))->get('/admin/customers')->assertForbidden();
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->lead('Demo Jewellers Ludhiana', '9000000001');
        $this->lead('Demo Gold House Amritsar', '9000000002');

        (new CrmSectionsDemoSeeder)->run();
        (new CrmSectionsDemoSeeder)->run();

        $this->assertSame(4, MessageTemplate::count());
        $this->assertSame(2, CrmTask::count());
        $this->assertSame(2, CrmCallMeeting::count());
    }
}
