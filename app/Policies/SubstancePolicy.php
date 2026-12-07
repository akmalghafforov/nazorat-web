<?php

namespace App\Policies;

use App\Models\Substance;
use App\Models\User;

class SubstancePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSupervisor();
    }

    public function update(User $user, Substance $substance): bool
    {
        return $user->isSupervisor();
    }

    public function delete(User $user, Substance $substance): bool
    {
        return $user->isSuperAdmin();
    }
}
