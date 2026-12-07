<?php

namespace App\Support;

use App\Mail\AccountCredentialsReset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Reset & resend credentials" for any account: a new password is generated
 * (the old one cannot be recovered, it is stored hashed), the person is signed
 * out everywhere, the details are emailed, and the one-time panel is flashed.
 */
final class CredentialReset
{
    public const ROLE_LABELS = [
        'admin' => 'administrator',
        'owner' => 'property owner',
        'manager' => 'property manager',
        'tenant' => 'tenant',
        'accountant' => 'accountant',
        'agent' => 'agent',
        'technician' => 'technician',
        'field_staff' => 'field staff',
    ];

    /**
     * @param  bool  $showOnEmailFailure  Let a non-admin (an owner or manager resetting their own
     *                                    tenant or staff) see the password, but only when the email failed.
     * @return array{password: string, emailed: bool}
     */
    public static function resetAndSend(User $user, ?string $name = null, bool $showOnEmailFailure = false): array
    {
        $password = IssuedCredentials::generatePassword();
        $name = $name ?: $user->name;

        self::applyPassword($user, $password);
        $emailed = self::send($user, $name, $password);
        app(\App\Services\Notifier::class)->credentialsReset($user);

        IssuedCredentials::flash(
            $name,
            $user->email,
            $password,
            $emailed,
            self::roleLabel($user),
            allowNonAdmin: $showOnEmailFailure && ! $emailed,
        );

        return ['password' => $password, 'emailed' => $emailed];
    }

    public static function roleLabel(User $user): string
    {
        return self::ROLE_LABELS[$user->role] ?? Str::of((string) $user->role)->replace('_', ' ')->toString();
    }

    /** Set the new password and end every existing session and "remember me" login. */
    private static function applyPassword(User $user, string $password): void
    {
        $user->forceFill([
            'password' => $password, // hashed by the model's cast
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    private static function send(User $user, string $name, string $password): bool
    {
        try {
            Mail::to($user->email)->send(new AccountCredentialsReset(
                name: $name,
                roleLabel: self::roleLabel($user),
                email: $user->email,
                password: $password,
                loginUrl: route('login'),
            ));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
