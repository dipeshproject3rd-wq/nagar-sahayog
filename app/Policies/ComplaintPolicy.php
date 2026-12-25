<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /** Municipal users see every complaint; citizens see the ones they filed or follow. */
    public function view(User $user, Complaint $complaint): bool
    {
        if ($user->isMunicipal()) {
            return true;
        }

        return $complaint->isOwnedBy($user)
            || $complaint->supporters()->where('users.id', $user->id)->exists();
    }

    /** Admins update any complaint; staff only the ones assigned to them. */
    public function updateStatus(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin()
            || ($user->isStaff() && $complaint->assigned_to === $user->id);
    }

    public function assign(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin();
    }
}
