<?php

namespace App\Policies;

use App\Models\Operation;
use App\Models\User;

/** Journal entries belong to institutions: only the staff of an active institution write them; supervisors read. */
class OperationPolicy
{
    public function view(User $user, Operation $operation): bool
    {
        return $user->isSupervisor() || $user->institution_id === $operation->institution_id;
    }

    public function create(User $user): bool
    {
        return $user->canWriteForInstitution();
    }

    public function cancel(User $user, Operation $operation): bool
    {
        return $operation->cancelled_at === null && $user->canWriteForInstitution($operation->institution_id);
    }
}
