<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class OfficeAccess
{
    public static function verify(User $user, string $code): bool
    {
        if (! $user->mfa_secret) {
            return true;
        }
        $query = User::whereKey($user->id)->where('mfa_secret', $user->mfa_secret)
            ->where('password', $user->password)->where('is_active', true);
        if (preg_match('/^[0-9]{6}$/D', $code)) {
            $step = (new \PragmaRX\Google2FA\Google2FA())->verifyKeyNewer(
                decrypt($user->mfa_secret), $code, (int) $user->last_otp, 1
            );

            return is_int($step) && $query->where('last_otp', '<', $step)->update(['last_otp' => $step]) === 1;
        }
        if (! $user->mfa_recovery || ! hash_equals($user->mfa_recovery, hash('sha256', $code))) {
            return false;
        }
        $updated = $query->where('mfa_recovery', $user->mfa_recovery)->update([
            'mfa_secret' => null, 'last_otp' => 0, 'mfa_recovery' => null,
            'remember_token' => \Illuminate\Support\Str::random(60),
        ]);
        $user->refresh();

        return $updated === 1;
    }

    public static function mailConfigured(): bool
    {
        $transport = config('mail.mailers.'.config('mail.default').'.transport');

        return in_array($transport, ['smtp', 'sendmail', 'ses', 'postmark', 'resend', 'mailgun'], true);
    }

    public static function send(string $email, string $base, bool $invitation = false): string
    {
        abort_unless(self::mailConfigured(), 503);
        abort_if(app()->isProduction() && ! str_starts_with($base, 'https://'), 503);
        $credentials = ['email' => $email, 'is_active' => true];
        if ($invitation) {
            $credentials += ['role' => 'admin', 'email_verified_at' => null];
        }

        return Password::sendResetLink($credentials, function (User $user, string $token) use ($base, $invitation) {
            $url = $base.'/login#reset='.rawurlencode($token);
            $title = $invitation ? 'دعوة لإدارة المكتب' : 'استعادة كلمة المرور';
            Mail::raw("لتعيين كلمة مرور جديدة افتح الرابط وأدخل بريدك الإلكتروني:\n".$url,
                fn ($message) => $message->to($user->email)->subject($title));
        });
    }
}
