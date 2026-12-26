<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Business\Captcha;
use App\Support\Totp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class SignIn
{
    public const SESSION_PENDING = 'admin.pending';

    public const SESSION_TOKEN_VERSION = 'admin.token_version';

    public const SESSION_STAMP = 'admin.stamp';

    public const SESSION_EXPIRES_AT = 'admin.expires_at';

    public const SESSION_INTENDED = 'admin.intended';

    public const SETUP = 'SETUP_2FA';

    public const VERIFY = 'VERIFY_2FA';

    private const TOO_MANY = 'Too many login attempts. Please try again later.';

    private const DUMMY_HASH = '$2b$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function __construct(private readonly Captcha $captcha) {}

    public function login(string $email, string $password, mixed $captchaToken): string
    {
        $this->checkCaptcha($captchaToken);
        $email = mb_strtolower(trim($email));
        $ip = (string) request()->ip();
        $pair = hash('sha256', "login:{$ip}:{$email}");
        $this->limit([hash('sha256', "ip:{$ip}") => 100, $pair => 10], 15);

        if ($email === '' || $password === '') {
            throw new SignInError('Email and password are required.');
        }
        $user = User::with('role')->where('email', $email)->first();
        $valid = self::passwordMatches($password, $user?->password ?: self::DUMMY_HASH);
        if (! $valid || ! $user?->isActive() || ! $user->role?->isActive()) {
            throw new SignInError('Invalid email or password.');
        }
        RateLimiter::clear($pair);

        $purpose = $user->twoFactorEnabled ? self::VERIFY : self::SETUP;
        session([self::SESSION_PENDING => [
            'id' => $user->id, 'purpose' => $purpose, 'version' => $user->tokenVersion, 'stamp' => self::stamp($user),
            'expires' => now()->addMinutes(15)->getTimestamp(), 'nonce' => Str::random(32),
        ]]);

        return $purpose;
    }

    public function pending(string $purpose): ?User
    {
        try {
            return $this->pendingUser($purpose);
        } catch (SignInError) {
            return null;
        }
    }

    public function setup(): array
    {
        $user = $this->pendingUser(self::SETUP);
        $this->limitTwoFactor();
        $secret = Totp::secret();
        [$plain, $stored] = Totp::recoveryCodes();
        $user->forceFill(['twoFactorTempSecret' => $secret, 'twoFactorRecoveryCodes' => $stored])->save();

        return ['secret' => $secret, 'qrCode' => Totp::qrCode(Totp::otpauthUrl($user->email, $secret)), 'recoveryCodes' => $plain, 'email' => $user->email];
    }

    public function activate(string $code): User
    {
        $user = $this->pendingUser(self::SETUP);
        $this->limitTwoFactor();
        if (trim($code) === '') {
            throw new SignInError('6-digit verification code is required.');
        }
        if (! $user->twoFactorTempSecret) {
            throw new SignInError('2FA setup has expired or was not initiated. Please refresh and scan again.');
        }
        $step = Totp::step($user->twoFactorTempSecret, $code);
        if ($step === null) {
            throw new SignInError('Invalid 6-digit verification code. Please check your authenticator app and try again.');
        }

        $user->forceFill([
            'twoFactorEnabled' => true, 'twoFactorSecret' => $user->twoFactorTempSecret, 'twoFactorTempSecret' => null,
            'twoFactorActivatedAt' => now(), 'twoFactorLastStep' => $step,
        ])->save();
        $this->clearTwoFactorLimit();
        ActivityLogger::log('2FA_ACTIVATED', 'Auth', $user->id, "User '{$user->name}' successfully activated Two-Factor Authentication", $user->name, userId: $user->id);
        $this->startSession($user);

        return $user;
    }

    public function verify(string $code, mixed $captchaToken): bool
    {
        $this->checkCaptcha($captchaToken);
        $user = $this->pendingUser(self::VERIFY);
        $this->limitTwoFactor();
        $code = preg_replace('/\s+/', '', trim($code));
        if ($code === '') {
            throw new SignInError('Authentication code is required.');
        }

        $usedRecovery = false;
        $verified = false;
        if (preg_match('/^\d{6}$/', $code) && ($step = Totp::step($user->twoFactorSecret, $code)) !== null) {
            $verified = User::whereKey($user->id)
                ->where(fn ($q) => $q->whereNull('twoFactorLastStep')->orWhere('twoFactorLastStep', '<', $step))
                ->update(['twoFactorLastStep' => $step]) === 1;
        }
        if (! $verified && ($codes = Totp::useRecoveryCode($user->twoFactorRecoveryCodes, $code)) !== null) {
            $user->forceFill(['twoFactorRecoveryCodes' => $codes])->save();
            $verified = $usedRecovery = true;
        }
        if (! $verified) {
            throw new SignInError('Invalid verification or recovery code. Please try again.');
        }

        $this->clearTwoFactorLimit();
        ActivityLogger::log($usedRecovery ? 'LOGIN_2FA_RECOVERY' : 'LOGIN_2FA', 'Auth', $user->id,
            $usedRecovery ? "User '{$user->name}' logged in using a 2FA single-use recovery code" : "User '{$user->name}' logged in with 2FA authenticator code",
            $user->name, userId: $user->id);
        $this->startSession($user->fresh());

        return $usedRecovery;
    }

    public function cancel(): void
    {
        session()->forget(self::SESSION_PENDING);
    }

    public function target(): string
    {
        $target = session()->pull(self::SESSION_INTENDED);

        return is_string($target) && str_starts_with($target, '/admin/') ? $target : '/admin/dashboard';
    }

    public function startSession(User $user, ?int $expiresAt = null): void
    {
        Auth::guard('admin')->login($user);
        session()->regenerate();
        session()->forget(self::SESSION_PENDING);
        session([
            self::SESSION_TOKEN_VERSION => $user->tokenVersion,
            self::SESSION_STAMP => self::stamp($user),
            self::SESSION_EXPIRES_AT => $expiresAt ?? now()->addDay()->getTimestamp(),
        ]);
    }

    public function signOut(User $user): void
    {
        $user->increment('tokenVersion');
        ActivityLogger::log('LOGOUT', 'Auth', $user->id, "User '{$user->name}' logged out of all sessions", $user->name, userId: $user->id);
        self::forget();
    }

    public static function forget(): void
    {
        Auth::guard('admin')->logout();
        session()->forget([self::SESSION_TOKEN_VERSION, self::SESSION_STAMP, self::SESSION_EXPIRES_AT, self::SESSION_PENDING]);
        session()->regenerate();
        session()->regenerateToken();
    }

    public static function sessionValid(User $user): bool
    {
        return session(self::SESSION_TOKEN_VERSION) === $user->tokenVersion
            && hash_equals((string) session(self::SESSION_STAMP), self::stamp($user))
            && (int) session(self::SESSION_EXPIRES_AT) > now()->getTimestamp();
    }

    public function changePassword(User $user, string $current, string $new, string $confirm): void
    {
        $ip = (string) request()->ip();
        $this->limit([hash('sha256', "pwd:ip:{$ip}") => 15, hash('sha256', "pwd:user:{$user->id}") => 5], 15);
        if ($current === '' || $new === '' || $confirm === '') {
            throw new SignInError('All password fields are required.');
        }
        if ($new !== $confirm || strlen($new) < 10 || strlen($new) > 72 || $new === $current) {
            throw new SignInError('Use a different password of 10-72 bytes and matching confirmation.');
        }
        if (! self::passwordMatches($current, $user->password)) {
            throw new SignInError('Current password is incorrect.', 'currentPassword');
        }

        DB::transaction(fn () => $user->forceFill(['password' => password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]), 'tokenVersion' => $user->tokenVersion + 1])->save());
        ActivityLogger::log('PASSWORD_CHANGE', 'Auth', $user->id, "User '{$user->name}' changed their password", $user->name, userId: $user->id);
        $this->startSession($user->fresh(), (int) session(self::SESSION_EXPIRES_AT));
    }

    public function regenerateRecoveryCodes(User $user, string $password): array
    {
        if ($password === '') {
            throw new SignInError('Password is required to regenerate recovery codes.');
        }
        if (! self::passwordMatches($password, $user->password)) {
            throw new SignInError('Current password is incorrect.');
        }
        [$plain, $stored] = Totp::recoveryCodes();
        $user->forceFill(['twoFactorRecoveryCodes' => $stored])->save();
        ActivityLogger::log('2FA_RECOVERY_REGENERATED', 'Auth', $user->id, "User '{$user->name}' regenerated 2FA backup recovery codes", $user->name, userId: $user->id);

        return $plain;
    }

    public static function passwordMatches(string $plain, ?string $hash): bool
    {
        return is_string($hash) && $hash !== '' && password_verify($plain, $hash);
    }

    public static function stamp(User $user): string
    {
        return hash_hmac('sha256', (string) $user->password, (string) config('capel.jwt_secret'));
    }

    private function pendingUser(string $purpose): User
    {
        $pending = session(self::SESSION_PENDING);
        if (! is_array($pending) || ($pending['purpose'] ?? null) !== $purpose) {
            throw new SignInError('2FA session token is required.', expired: true);
        }
        if (($pending['expires'] ?? 0) <= now()->getTimestamp()) {
            $this->cancel();
            throw new SignInError('2FA session expired. Please log in again.', expired: true);
        }
        $user = User::with('role')->find($pending['id']);
        if (! $user?->isActive() || $pending['version'] !== $user->tokenVersion || ! hash_equals($pending['stamp'], self::stamp($user))) {
            $this->cancel();
            throw new SignInError('Session revoked. Please log in again.', expired: true);
        }
        if (! $user->role?->isActive()) {
            $this->cancel();
            throw new SignInError('Your role is unavailable.', expired: true);
        }

        return $user;
    }

    private function limitTwoFactor(): void
    {
        $ip = (string) request()->ip();
        $this->limit([hash('sha256', "2fa:ip:{$ip}") => 20, $this->twoFactorKey() => 5], 5);
    }

    private function clearTwoFactorLimit(): void
    {
        RateLimiter::clear($this->twoFactorKey());
    }

    private function twoFactorKey(): string
    {
        return hash('sha256', '2fa:token:'.(session(self::SESSION_PENDING.'.nonce') ?: request()->ip()));
    }

    private function limit(array $limits, int $minutes): void
    {
        foreach ($limits as $key => $cap) {
            if (RateLimiter::tooManyAttempts($key, $cap)) {
                throw new SignInError(self::TOO_MANY);
            }
            RateLimiter::hit($key, $minutes * 60);
        }
    }

    private function checkCaptcha(mixed $token): void
    {
        try {
            $verified = $this->captcha->verify($token);
        } catch (RuntimeException $e) {
            report($e);
            throw new SignInError(Captcha::UNAVAILABLE);
        }
        if (! $verified) {
            throw new SignInError(Captcha::INVALID);
        }
    }
}
