<?php

namespace App\Models;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** @property Carbon|null $email_verified_at */
final class User extends Authenticatable implements MustVerifyEmail
{
    use HasUuids, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = ['name', 'email', 'password'];

    protected $visible = ['id', 'name', 'email'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'two_factor_confirmed_at' => 'datetime'];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->sendIdentityMail(new VerifyEmail);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->sendIdentityMail(new ResetPassword($token));
    }

    private function sendIdentityMail(Notification $notification): void
    {
        try {
            $this->notify($notification);
        } catch (TransportExceptionInterface) {
            // Transport diagnostics can contain addresses or signed URLs.
            Log::warning('Identity mail delivery failed. Check the configured transport.');
        }
    }

    public function personalWorkspace(): Workspace
    {
        return Workspace::where('owner_id', $this->id)->firstOrFail();
    }
}
