<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Ends a user's other sessions after a password change, reset or deactivation. */
class UserSessions
{
    public function endAll(User $user, ?string $exceptSessionId = null): void
    {
        // Any remember-me cookie issued before now stops working.
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->delete();
    }
}
