<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Audit;
use App\Http\Requests\ProfileRequest;
use App\Models\Workspace;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class WorkspaceController
{
    public function show(Request $request): \Inertia\Response
    {
        $user = $request->user();
        $settings = DB::table('user_settings')->where('user_id', $user->id)->firstOrFail();
        $workspace = $request->attributes->get('personalWorkspace');

        return Inertia::render('identity', [
            'screen' => 'workspace',
            'locale' => $settings->locale,
            'profile' => [
                'name' => $user->name, 'email' => $user->email, 'timezone' => $settings->timezone,
                'workspace_name' => $workspace->name, 'workspace_id' => $workspace->id,
                'mfa' => $user->hasEnabledTwoFactorAuthentication(),
                'other_sessions' => DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())
                    ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp)->count(),
            ],
            'zones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(ProfileRequest $request): Response
    {
        $user = $request->user();
        $fields = $request->validated();
        $emailChanged = $user->email !== $fields['email'];
        DB::transaction(function () use ($fields, $request, $user, $emailChanged) {
            /** @var Workspace $workspace */
            $workspace = $request->attributes->get('personalWorkspace');
            $workspace->update(['name' => $fields['workspace_name']]);
            DB::table('user_settings')->where('user_id', $user->id)->update(['locale' => $fields['locale'], 'timezone' => $fields['timezone']]);
            if ($emailChanged) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
                $user->email_verified_at = null;
                $user->email = $fields['email'];
            }
            $user->name = $fields['name'];
            $user->save();
            Audit::record($user, $emailChanged ? 'email.changed' : 'profile.updated');
        });
        if ($emailChanged) {
            $request->session()->regenerate(true);
            $user->sendEmailVerificationNotification();
        }

        return response()->noContent();
    }
}
