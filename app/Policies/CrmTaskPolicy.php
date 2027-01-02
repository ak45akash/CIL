<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\Crm\CrmTask;
use App\Models\User;

/** CRM sections stay Super Admin only for now, like Leads. */
class CrmTaskPolicy
{
    private function allowed(User $actor): bool
    {
        return $actor->hasRole(StaffRole::SuperAdmin->value);
    }

    public function viewAny(User $actor): bool { return $this->allowed($actor); }
    public function view(User $actor, CrmTask $record): bool { return $this->allowed($actor); }
    public function create(User $actor): bool { return $this->allowed($actor); }
    public function update(User $actor, CrmTask $record): bool { return $this->allowed($actor); }
    public function delete(User $actor, CrmTask $record): bool { return $this->allowed($actor); }
    public function deleteAny(User $actor): bool { return $this->allowed($actor); }
}
