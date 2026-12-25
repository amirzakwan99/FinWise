<?php

namespace Tests\Feature;

use App\Domain\Identity\CreateUser;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;
use Tests\TestCase;

final class IdentityTest extends TestCase
{
    use DatabaseTransactions;

    private const SECRET = 'example word sequence';

    private const NEW_SECRET = 'different test phrase';

    private function input(string $email = 'alice@example.test'): array
    {
        return ['name' => 'Alice', 'email' => $email, 'password' => self::SECRET, 'password_confirmation' => self::SECRET];
    }

    private function owner(string $email = 'alice@example.test'): User
    {
        return app(CreateUser::class)->provision($this->input($email), true);
    }

    private function settings(User $user): array
    {
        return ['name' => 'Updated', 'workspace_name' => 'Personal', 'email' => $user->email, 'locale' => 'ms', 'timezone' => 'Asia/Kuching'];
    }

    public function test_registration_provisions_and_requires_signed_verification(): void
    {
        Notification::fake();
        $this->postJson('/register', $this->input() + ['owner_id' => Str::uuid()])->assertCreated();
        $user = User::sole();
        $this->assertSame('argon2id', password_get_info($user->password)['algoName']);
        $this->assertDatabaseHas('workspace_members', ['workspace_id' => $user->personalWorkspace()->id, 'user_id' => $user->id, 'role' => 'owner']);
        $this->assertDatabaseHas('user_settings', ['user_id' => $user->id, 'locale' => 'en', 'timezone' => 'Asia/Kuala_Lumpur']);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/workspace')->assertRedirect('/email/verify');
        $url = Notification::sent($user, VerifyEmail::class)->sole()->toMail($user)->actionUrl;
        $this->assertStringStartsWith(config('app.url').'/email/verify/', $url);
        $this->travel(61)->minutes();
        $this->get($url)->assertForbidden();
        $this->travelBack();
        $this->get($url.'x')->assertForbidden();
        $this->get($url)->assertRedirect();
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->assertDatabaseHas('security_events', ['user_id' => $user->id, 'action' => 'email.verified']);
    }

    public function test_atomic_workspace_creation_rolls_back_on_failure(): void
    {
        Workspace::created(static function () {
            throw new RuntimeException('rollback fixture');
        });
        try {
            $this->owner();
            $this->fail('expected a failure');
        } catch (RuntimeException $e) {
            $this->assertSame('rollback fixture', $e->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('workspaces', 0);
    }

    public function test_workspace_is_scoped_for_reads_and_writes_and_missing_membership(): void
    {
        $alice = $this->owner();
        $bob = $this->owner('bob@example.test');
        $other = $bob->personalWorkspace();
        $own = $alice->personalWorkspace();
        $this->getJson('/workspace')->assertUnauthorized();
        $this->actingAs($alice)->withoutVite();
        $this->get('/workspace/'.$own->id)->assertOk()->assertDontSee($bob->email)->assertDontSee($alice->password);
        $this->get('/workspace/'.$other->id)->assertNotFound();
        $this->putJson('/workspace/'.$other->id, $this->settings($alice))->assertNotFound();
        $this->assertFalse($alice->can('view', $other));
        $this->assertFalse($alice->can('update', $other));
        $this->putJson('/workspace/'.$own->id, $this->settings($alice) + ['workspace_id' => $other->id, 'user_id' => $bob->id])->assertUnprocessable();
        $this->assertSame('Alice', $other->refresh()->name);
        DB::table('workspace_members')->where('user_id', $alice->id)->update(['role' => 'removed']);
        $this->get('/workspace')->assertForbidden();
        $this->putJson('/workspace/'.$own->id, $this->settings($alice))->assertForbidden();
    }

    public function test_preferences_and_email_changes_require_validation(): void
    {
        Notification::fake();
        $user = $this->owner();
        $path = '/workspace/'.$user->personalWorkspace()->id;
        $this->actingAs($user);
        $this->putJson($path, ['locale' => 'xy', 'timezone' => 'invalid'] + $this->settings($user))->assertJsonValidationErrors(['locale', 'timezone']);
        $this->putJson($path, $this->settings($user))->assertNoContent();
        $this->assertDatabaseHas('user_settings', ['locale' => 'ms', 'timezone' => 'Asia/Kuching']);
        $changed = ['email' => 'other@example.test'] + $this->settings($user);
        $this->putJson($path, $changed)->assertJsonValidationErrors('current_password');
        $this->putJson($path, $changed + ['current_password' => self::SECRET])->assertNoContent();
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_login_throttle(): void
    {
        $this->owner();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['password' => 'wrong'] + $this->input())->assertUnprocessable();
        }
        $this->postJson('/login', $this->input())->assertTooManyRequests();
    }

    public function test_session_rotation_logout_and_other_session_revocation(): void
    {
        $user = $this->owner();
        $other = $this->owner('bob@example.test');
        $this->withoutVite()->get('/login')->assertOk();
        $before = session()->getId();
        $this->withCredentials()->withCookie(config('session.cookie'), $before);
        $this->postJson('/login', $this->input())->assertOk();
        $this->assertAuthenticatedAs($user);
        $active = session()->getId();
        $this->withCookie(config('session.cookie'), $active);
        $this->assertNotSame($before, $active);
        $this->assertDatabaseMissing('sessions', ['id' => $before]);
        foreach ([$user, $other] as $owner) {
            DB::table('sessions')->insert(['id' => $owner->id, 'user_id' => $owner->id, 'payload' => 'dummy', 'last_activity' => time()]);
        }
        $this->deleteJson('/user/sessions', ['current_password' => 'wrong'])->assertUnprocessable();
        $this->deleteJson('/user/sessions', ['current_password' => self::SECRET])->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['id' => $other->id]);
        $this->postJson('/logout')->assertNoContent();
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['id' => $active]);
    }

    public function test_password_change_invalidates_old_reset_and_sessions(): void
    {
        $user = $this->owner();
        $token = Password::createToken($user);
        $this->actingAs($user);
        $fields = ['password' => self::NEW_SECRET, 'password_confirmation' => self::NEW_SECRET];
        $this->putJson('/user/password', $fields + ['current_password' => 'bad'])->assertUnprocessable();
        $this->putJson('/user/password', $fields + ['current_password' => self::SECRET])->assertNoContent();
        $this->assertTrue(Hash::check(self::NEW_SECRET, $user->refresh()->password));
        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_mail_transport_failure_does_not_expose_the_account(): void
    {
        $user = $this->owner();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        Log::spy();
        $this->postJson('/forgot-password', ['email' => $user->email])->assertNoContent();
        Log::shouldHaveReceived('warning')->once()->with('Identity mail delivery failed. Check the configured transport.');
    }

    public function test_reset_delivery_expiration_and_single_use(): void
    {
        Notification::fake();
        $user = $this->owner();
        $this->postJson('/forgot-password', ['email' => 'absent@example.test'])->assertNoContent();
        $this->postJson('/forgot-password', ['email' => $user->email])->assertNoContent();
        $notice = Notification::sent($user, ResetPassword::class)->sole();
        $this->assertStringStartsWith(config('app.url').'/reset-password/', $notice->toMail($user)->actionUrl);
        $fields = ['email' => $user->email, 'password' => self::NEW_SECRET, 'password_confirmation' => self::NEW_SECRET];
        $this->travel(31)->minutes();
        $this->postJson('/reset-password', ['token' => $notice->token] + $fields)->assertUnprocessable();
        $fields['token'] = Password::createToken($user);
        $this->postJson('/reset-password', $fields)->assertOk();
        $this->assertTrue(Hash::check(self::NEW_SECRET, $user->refresh()->password));
        $this->postJson('/reset-password', $fields)->assertUnprocessable();
    }

    public function test_totp_confirmation_and_single_use_recovery(): void
    {
        $user = $this->owner();
        $this->actingAs($user);
        $credentials = ['current_password' => self::SECRET];
        $this->postJson('/user/two-factor/enable', [])->assertUnprocessable();
        $secret = $this->postJson('/user/two-factor/enable', $credentials)->assertOk()->json('secret');
        $this->assertNotSame($secret, $user->refresh()->two_factor_secret);
        $this->assertFalse($user->hasEnabledTwoFactorAuthentication());
        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $codes = $this->postJson('/user/two-factor/confirm', $credentials + ['code' => $code])->assertOk()->json('codes');
        $this->assertCount(8, $codes);
        $this->assertStringNotContainsString($codes[0], $user->refresh()->two_factor_recovery_codes);
        $this->postJson('/logout')->assertNoContent();
        $this->postJson('/login', $this->input())->assertJson(['two_factor' => true]);
        $this->assertGuest();
        $this->postJson('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertNoContent();
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($codes[0], $user->refresh()->recoveryCodes());
        $this->postJson('/logout')->assertNoContent();
        $this->postJson('/login', $this->input())->assertJson(['two_factor' => true]);
        $this->postJson('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_authenticator_login_requires_a_fresh_code_and_password_changes_cancel_pending_challenges(): void
    {
        $user = $this->owner();
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $secret = decrypt($user->two_factor_secret);
        $code = app(Google2FA::class)->getCurrentOtp($secret);

        $this->postJson('/login', $this->input())->assertJson(['two_factor' => true]);
        $this->postJson('/two-factor-challenge', ['code' => $code])->assertNoContent();
        $this->assertAuthenticatedAs($user);
        $this->postJson('/logout')->assertNoContent();
        $this->postJson('/login', $this->input())->assertJson(['two_factor' => true]);
        $this->postJson('/two-factor-challenge', ['code' => $code])->assertUnprocessable();
        $user->password = Hash::make(self::NEW_SECRET);
        $user->save();
        $this->postJson('/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertForbidden();
        $this->assertGuest();
    }

    public function test_operator_bootstrap_is_single_use_and_recovery_requires_no_mail(): void
    {
        $this->artisan('finwise:owner')->expectsQuestion('Owner email', 'owner@example.test')->expectsQuestion('Display name', 'Owner')->expectsQuestion('New password (12–128 characters)', self::SECRET)->expectsQuestion('Repeat password', self::SECRET)->assertSuccessful();
        $this->artisan('finwise:owner')->assertFailed();
        $user = User::sole();
        $this->assertTrue($user->hasVerifiedEmail());
        app(EnableTwoFactorAuthentication::class)($user);
        $this->artisan('finwise:owner --recover')->expectsQuestion('Owner email', $user->email)->expectsConfirmation('Identity checked offline? Revoke all sessions, reset the password and clear two-factor authentication?', 'yes')->expectsQuestion('New password (12–128 characters)', self::NEW_SECRET)->expectsQuestion('Repeat password', self::NEW_SECRET)->assertSuccessful();
        $this->assertNull($user->refresh()->two_factor_secret);
        $this->assertTrue(Hash::check(self::NEW_SECRET, $user->password));
        $this->assertDatabaseHas('security_events', ['action' => 'operator.recovered', 'actor' => 'operator']);
    }
}
