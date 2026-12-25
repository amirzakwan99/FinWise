<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function record(User $user, string $action, string $actor = 'user', ?string $subject = null): void
    {
        DB::table('security_events')->insert([
            'workspace_id' => $user->personalWorkspace()->id, 'user_id' => $user->id,
            'subject_id' => $subject, 'actor' => $actor, 'action' => $action,
        ]);
    }
}
