<?php

namespace App\Policies;

use App\Enums\CertificateStatus;
use App\Models\Certificates\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('certificates.view');
    }

    public function view(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('certificates.create');
    }

    /** Changing a published certificate changes what the public sees, so it needs publish rights too. */
    public function update(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.update')
            && ! $certificate->trashed()
            && ($certificate->status !== CertificateStatus::Published || $actor->can('certificates.publish'));
    }

    public function publish(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.publish') && ! $certificate->trashed();
    }

    /** Codes are printed on cards and QR codes; changing one needs both rights. */
    public function changeCode(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.update') && $actor->can('certificates.publish') && ! $certificate->trashed();
    }

    public function import(User $actor): bool
    {
        return $actor->can('certificates.import');
    }

    /** Managers without delete rights can request deletion; the record is unpublished for Admin review. */
    public function requestDelete(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.request_delete') && ! $certificate->trashed();
    }

    public function delete(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, Certificate $certificate): bool
    {
        return $actor->can('certificates.delete');
    }

    public function restoreAny(User $actor): bool
    {
        return false;
    }

    /** Never: codes must stay reserved so they are not reused. */
    public function forceDelete(User $actor, Certificate $certificate): bool
    {
        return false;
    }

    public function forceDeleteAny(User $actor): bool
    {
        return false;
    }
}
