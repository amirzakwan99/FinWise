<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

final class Passwords implements ResetsUserPasswords
{
    public const RULES = ['required', 'string', 'min:12', 'max:128', 'confirmed'];

    /** @param array<string,mixed> $input */
    public function reset(User $user, array $input): void
    {
        $password = Validator::make($input, ['password' => self::RULES])->validate()['password'];
        $this->replace($user, $password, 'password.reset');
    }

    public function replace(User $user, string $password, string $action): void
    {
        DB::transaction(function () use ($user, $password, $action) {
            $user->password = Hash::make($password);
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::record($user, $action, $action === 'operator.recovered' ? 'operator' : 'user');
        });
    }
}
