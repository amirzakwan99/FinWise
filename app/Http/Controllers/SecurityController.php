<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Audit;
use App\Domain\Identity\Passwords;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;

final class SecurityController
{
    public function forgot(Request $request): Response
    {
        // Do not disclose whether the requested account exists.
        Password::sendResetLink(['email' => strtolower($request->string('email')->toString())]);

        return response()->noContent();
    }

    public function password(Request $request, Passwords $passwords): Response
    {
        $fields = $request->validate(['current_password' => 'required|string|current_password', 'password' => Passwords::RULES]);
        $passwords->replace($request->user(), $fields['password'], 'password.changed');
        $request->session()->regenerate(true);

        return response()->noContent();
    }

    public function revoke(Request $request): Response
    {
        $request->validate(['current_password' => 'required|string|current_password']);
        $this->removeOtherSessions($request);
        Audit::record($request->user(), 'sessions.revoked');

        return response()->noContent();
    }

    private function removeOtherSessions(Request $request): void
    {
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
    }

    public function factor(Request $request, string $operation): JsonResponse
    {
        $request->validate(['current_password' => 'required|string|current_password']);

        return DB::transaction(function () use ($request, $operation) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $enabled = $user->hasEnabledTwoFactorAuthentication();
            abort_unless($enabled === in_array($operation, ['disable', 'regenerate'], true), 409);
            $data = [];
            switch ($operation) {
                case 'enable':
                    app(EnableTwoFactorAuthentication::class)($user, true);
                    $data = ['secret' => Fortify::currentEncrypter()->decrypt($user->two_factor_secret)];
                    break;
                case 'confirm':
                    $fields = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);
                    app(ConfirmTwoFactorAuthentication::class)($user, $fields['code']);
                    $data = ['codes' => $user->recoveryCodes()];
                    break;
                case 'disable':
                    app(DisableTwoFactorAuthentication::class)($user);
                    break;
                case 'regenerate':
                    app(GenerateNewRecoveryCodes::class)($user);
                    $data = ['codes' => $user->recoveryCodes()];
                    break;
            }
            Audit::record($user, 'totp.'.$operation);
            if ($operation !== 'enable') {
                $this->removeOtherSessions($request);
            }

            return response()->json($data)->header('Cache-Control', 'no-store');
        });
    }
}
