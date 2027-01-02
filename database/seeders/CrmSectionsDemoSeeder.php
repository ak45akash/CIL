<?php

namespace Database\Seeders;

use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\SubFirm;
use App\Models\Crm\CrmCallMeeting;
use App\Models\Crm\CrmTask;
use App\Models\Crm\Lead;
use App\Models\Crm\MessageTemplate;
use Illuminate\Database\Seeder;

/**
 * Demo rows for the CRM sections so Akash can test them. Idempotent:
 * running it again does not duplicate. Demo names say "Demo" clearly.
 */
class CrmSectionsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Demo — Introduction (WhatsApp)',
                'channel' => 'whatsapp', 'purpose' => 'introduction', 'firm' => null,
                'body' => "Namaste {{lead_name}} ji, main {{firm}} se bol raha hoon. Hum {{city}} ke jewellers ke liye diamond aur gemstone identification ki service dete hain. Kya main aapko detail bhej dun?",
            ],
            [
                'name' => 'Demo — Follow-up (WhatsApp)',
                'channel' => 'whatsapp', 'purpose' => 'follow_up', 'firm' => null,
                'body' => "Namaste {{lead_name}} ji, {{firm}} ki taraf se follow-up kar raha hoon. Aapne kaha tha is hafte baat karenge — kya aaj shaam ko 5 baje call kar lun?",
            ],
            [
                'name' => 'Demo — Send rates (WhatsApp)',
                'channel' => 'whatsapp', 'purpose' => 'rates', 'firm' => null,
                'body' => "Namaste {{lead_name}} ji, {{firm}} ki rate list bhej raha hoon. Koi sawal ho to yahi number par poochh lijiye, hum turant jawab denge.",
            ],
            [
                'name' => 'Demo — Introduction (Email)',
                'channel' => 'email', 'purpose' => 'introduction', 'firm' => null,
                'subject' => '{{firm}} — diamond & gemstone identification for {{lead_name}}',
                'body' => "Dear {{lead_name}},\n\n{{firm}} provides diamond, gemstone and jewellery identification services for jewellers in {{city}} and across Punjab.\n\nWe would be glad to explain how certification and videography can help your store. Please reply to this email or call us.\n\nRegards,\nTeam {{firm}}",
            ],
        ];
        foreach ($templates as $template) {
            MessageTemplate::firstOrCreate(['name' => $template['name']], $template + ['is_active' => true]);
        }

        $lead = Lead::where('firm_name', 'like', 'Demo %')->orderBy('id')->first();
        $second = Lead::where('firm_name', 'like', 'Demo %')->orderBy('id')->skip(1)->first();

        // Give demo leads varied sources so Lead Sources shows real spread.
        $sources = [LeadSource::ExcelList, LeadSource::Reference, LeadSource::WebsiteEnquiry, LeadSource::WalkIn];
        Lead::where('firm_name', 'like', 'Demo %')->orderBy('id')->get()
            ->each(fn (Lead $demo, int $i) => $demo->update(['source' => $sources[$i % count($sources)]]));

        CrmTask::firstOrCreate(
            ['title' => 'Demo task — Call Ludhiana jewellers about rates'],
            [
                'notes' => 'Demo task for testing. Mark it done from the Tasks list.',
                'lead_id' => $lead?->id, 'firm' => SubFirm::Smj,
                'due_at' => now()->setTime(17, 0), 'priority' => LeadPriority::High,
                'status' => 'pending', 'assigned_to' => $lead?->assigned_to,
            ],
        );
        CrmTask::firstOrCreate(
            ['title' => 'Demo task — Send rate list on WhatsApp'],
            [
                'notes' => 'Demo task for testing.',
                'lead_id' => $second?->id, 'firm' => SubFirm::CilIndia,
                'due_at' => now()->addDay()->setTime(11, 0), 'priority' => LeadPriority::Medium,
                'status' => 'pending', 'assigned_to' => $second?->assigned_to,
            ],
        );

        if ($lead) {
            CrmCallMeeting::firstOrCreate(
                ['lead_id' => $lead->id, 'type' => 'call', 'firm' => SubFirm::Smj->value, 'status' => 'scheduled'],
                ['scheduled_at' => now()->addDay()->setTime(10, 30), 'notes' => 'Demo call for testing.', 'assigned_to' => $lead->assigned_to],
            );
        }
        if ($second) {
            CrmCallMeeting::firstOrCreate(
                ['lead_id' => $second->id, 'type' => 'meeting', 'firm' => SubFirm::CilIndia->value, 'status' => 'scheduled'],
                ['scheduled_at' => now()->addDays(2)->setTime(12, 0), 'notes' => 'Demo meeting for testing.', 'assigned_to' => $second->assigned_to],
            );
        }
    }
}
