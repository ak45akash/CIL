<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\Crm\MessageTemplate;
use App\Models\User;

/** CRM sections stay Super Admin only for now, like Leads. */
class MessageTemplatePolicy
{
    private function allowed(User $actor): bool
    {
        return $actor->hasRole(StaffRole::SuperAdmin->value);
    }

    public function viewAny(User $actor): bool { return $this->allowed($actor); }
    public function view(User $actor, MessageTemplate $record): bool { return $this->allowed($actor); }
    public function create(User $actor): bool { return $this->allowed($actor); }
    public function update(User $actor, MessageTemplate $record): bool { return $this->allowed($actor); }
    public function delete(User $actor, MessageTemplate $record): bool { return $this->allowed($actor); }
    public function deleteAny(User $actor): bool { return $this->allowed($actor); }
}
