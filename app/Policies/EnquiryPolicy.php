<?php

namespace App\Policies;

use App\Models\Site\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('enquiries.view');
    }

    public function view(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can('enquiries.view');
    }

    public function create(User $actor): bool
    {
        return false; // enquiries only come from the public form
    }

    /** Mark handled / spam and add internal notes. */
    public function update(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can('enquiries.view') && ! $enquiry->trashed();
    }

    public function delete(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can('enquiries.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return $actor->can('enquiries.delete');
    }

    public function restore(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can('enquiries.delete');
    }

    public function forceDelete(User $actor, Enquiry $enquiry): bool
    {
        return false;
    }
}
