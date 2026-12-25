<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

final class CreateUser implements CreatesNewUsers
{
    /** @param array<string,mixed> $input */
    public function create(array $input): User
    {
        return $this->provision($input, false);
    }

    /** @param array<string,mixed> $input */
    public function provision(array $input, bool $owner): User
    {
        $fields = Validator::make($input, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'lowercase', 'unique:users,email'],
            'password' => Passwords::RULES,
        ])->validate();

        return DB::transaction(function () use ($fields, $owner) {
            $user = new User(['name' => $fields['name'], 'email' => $fields['email'], 'password' => Hash::make($fields['password'])]);
            if ($owner) {
                $user->email_verified_at = now();
            }
            $user->save();
            $workspace = new Workspace(['name' => $user->name]);
            $workspace->owner_id = $user->id;
            $workspace->save();
            DB::table('workspace_members')->insert(['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'owner']);
            DB::table('user_settings')->insert(['user_id' => $user->id]);
            Audit::record($user, 'membership.created', $owner ? 'operator' : 'user');

            return $user;
        });
    }
}
