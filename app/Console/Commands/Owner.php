<?php

namespace App\Console\Commands;

use App\Domain\Identity\CreateUser;
use App\Domain\Identity\Passwords;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

final class Owner extends Command
{
    protected $signature = 'finwise:owner {--recover : Verify an existing owner and replace credentials}';

    protected $description = 'Create the first personal owner or recover a verified operator-selected identity';

    public function handle(CreateUser $creator, Passwords $passwords): int
    {
        $recover = $this->option('recover');
        if (! $recover && User::exists()) {
            $this->error('An owner already exists.');

            return self::FAILURE;
        }
        $email = strtolower(trim((string) $this->ask('Owner email')));
        $name = $recover ? null : trim((string) $this->ask('Display name'));
        if ($recover && ! $this->confirm('Identity checked offline? Revoke all sessions, reset the password and clear two-factor authentication?')) {
            return self::FAILURE;
        }
        $input = ['name' => $name, 'email' => $email, 'password' => $this->secret('New password (12–128 characters)', false), 'password_confirmation' => $this->secret('Repeat password', false)];
        try {
            DB::transaction(function () use ($recover, $input, $creator, $passwords) {
                DB::statement('LOCK TABLE users IN SHARE ROW EXCLUSIVE MODE');
                if (! $recover) {
                    if (User::exists()) {
                        throw ValidationException::withMessages(['owner' => 'An owner already exists.']);
                    }
                    $creator->provision($input, true);

                    return;
                }
                $user = User::where('email', $input['email'])->first();
                if (! $user) {
                    throw ValidationException::withMessages(['email' => 'Owner not found.']);
                }
                Validator::make($input, ['password' => Passwords::RULES])->validate();
                $user->email_verified_at = now();
                app(DisableTwoFactorAuthentication::class)($user);
                $passwords->replace($user, $input['password'], 'operator.recovered');
            });
        } catch (ValidationException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
        $this->info($recover ? 'Owner recovered. Enroll two-factor authentication again.' : 'Owner created.');

        return self::SUCCESS;
    }
}
