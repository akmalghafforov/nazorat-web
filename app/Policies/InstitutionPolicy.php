<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSupervisor();
    }

    public function view(User $user, Institution $institution): bool
    {
        return $user->isSupervisor() || $user->institution_id === $institution->id;
    }

    public function create(User $user): bool
    {
        return $user->isSupervisor();
    }

    /** Supervisors, or the head of the institution (to keep its requisites current). */
    public function update(User $user, Institution $institution): bool
    {
        return $user->isSupervisor()
            || ($user->activeInstitution()?->id === $institution->id && $user->hasRole(Role::InstitutionHead->value));
    }

    public function delete(User $user, Institution $institution): bool
    {
        return $user->isSuperAdmin();
    }
}
