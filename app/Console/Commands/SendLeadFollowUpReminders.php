<?php

namespace App\Console\Commands;

use App\Enums\LeadStatus;
use App\Enums\StaffRole;
use App\Mail\LeadFollowUpReminder;
use App\Models\Crm\Lead;
use App\Models\Crm\LeadFirmState;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the assigned person when a lead follow-up time arrives, per
 * sub-firm. Runs every minute from the scheduler; each follow-up is
 * emailed once (follow_up_reminded_at is stamped, and cleared when the
 * time changes).
 */
class SendLeadFollowUpReminders extends Command
{
    protected $signature = 'cil:send-lead-follow-up-reminders';

    protected $description = 'Email lead follow-up reminders that are due';

    public function handle(): int
    {
        $due = LeadFirmState::with('lead')
            ->where('status', LeadStatus::FollowUp->value)
            ->whereNotNull('follow_up_at')
            ->where('follow_up_at', '<=', now())
            ->whereNull('follow_up_reminded_at')
            ->whereHas('lead', fn ($query) => $query->whereNull('deleted_at'))
            ->get();

        foreach ($due as $state) {
            foreach ($this->recipients($state->lead) as $recipient) {
                Mail::to($recipient->email)->send(new LeadFollowUpReminder($state));
            }

            $state->forceFill(['follow_up_reminded_at' => now()])->saveQuietly();
        }

        $this->info("Lead follow-up reminders sent for {$due->count()} lead(s).");

        return self::SUCCESS;
    }

    /** @return list<User> the assigned person, else every active Help Desk user */
    private function recipients(Lead $lead): array
    {
        $assignee = $lead->assignee;

        if ($assignee && $assignee->is_active && ! $assignee->trashed()) {
            return [$assignee];
        }

        return User::where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', StaffRole::HelpDesk->value))
            ->get()
            ->all();
    }
}
