<?php

namespace App\Policies;

use App\Models\Certificates\CertificateField;
use App\Models\User;

/** The list of certificate fields (and which are public) is a site setting: Super Admin only. */
class CertificateFieldPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('certificates.view');
    }

    public function view(User $actor, CertificateField $field): bool
    {
        return $actor->can('certificates.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('system.settings');
    }

    public function update(User $actor, CertificateField $field): bool
    {
        return $actor->can('system.settings');
    }

    public function delete(User $actor, CertificateField $field): bool
    {
        return false; // deactivate instead, so existing certificate data keeps its meaning
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function reorder(User $actor): bool
    {
        return $actor->can('system.settings');
    }
}
