<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

final class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $workspace->owner_id === $user->id && DB::table('workspace_members')
            ->where(['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'owner'])->exists();
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->view($user, $workspace);
    }
}
