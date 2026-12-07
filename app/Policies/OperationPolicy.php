<?php

namespace App\Policies;

use App\Models\Operation;
use App\Models\User;

/** Journal entries belong to institutions: only their own staff write them; supervisors read. */
class OperationPolicy
{
    public function view(User $user, Operation $operation): bool
    {
        return $user->isSupervisor() || $user->institution_id === $operation->institution_id;
    }

    public function create(User $user): bool
    {
        return $user->institution_id !== null && (bool) $user->primaryRole()?->isInstitutionRole();
    }

    public function cancel(User $user, Operation $operation): bool
    {
        return $operation->cancelled_at === null
            && $user->institution_id === $operation->institution_id
            && (bool) $user->primaryRole()?->isInstitutionRole();
    }
}
