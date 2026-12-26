<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\BusinessLoginChallenge;
use App\Models\BusinessUser;
use App\Services\ActivityLogger;
use App\Support\Attempts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class SignIn
{
    public const SESSION_SECRET = 'business.challenge';

    public const SESSION_PHONE = 'business.phone';

    public const SESSION_REQUESTED_AT = 'business.otp_requested_at';

    public const SESSION_TOKEN_VERSION = 'business.token_version';

    private const CHALLENGE_MINUTES = 5;

    private const MAX_OTP_ATTEMPTS = 5;

    private const MAX_OTP_PER_PHONE = [15 => 5, 1440 => 15];

    public function __construct(private readonly WhatsApp $whatsApp, private readonly Captcha $captcha) {}

    public function requestOtp(string $phone, mixed $captchaToken): void
    {
        $this->ensureAvailable();
        if (! preg_match('/^\d{10}$/', $phone)) {
            throw new SignInError('Enter a 10-digit mobile number.', field: true);
        }
        $this->checkCaptcha($captchaToken);
        $this->limit('request', $phone);
        $this->limitPhone($phone);

        BusinessLoginChallenge::where('expiresAt', '<=', now())->delete();
        if ($previous = $this->challenge(verified: false)) {
            $previous->delete();
        }

        $otp = (string) random_int(100000, 999999);
        try {
            $this->whatsApp->sendOtp($phone, $otp);
        } catch (Throwable $e) {
            Log::error('business OTP send error: '.$e->getMessage());
            throw new SignInError('Unable to send the OTP on WhatsApp right now. Please try again.');
        }

        $this->startChallenge($phone, verified: false, codeHash: hash('sha256', $otp));
        session([self::SESSION_PHONE => $phone, self::SESSION_REQUESTED_AT => now()->getTimestampMs()]);
    }

    public function verifyOtp(string $phone, string $code, mixed $captchaToken): ?BusinessUser
    {
        $this->ensureAvailable();
        $this->checkCaptcha($captchaToken);
        $this->limit('verify', $phone);

        $challenge = $this->challenge(verified: false);
        if (! $challenge || $challenge->phone !== $phone) {
            throw new SignInError('Request a new OTP.');
        }
        if (! preg_match('/^\d{6}$/', trim($code))) {
            throw new SignInError('Please enter a valid 6-digit OTP.');
        }
        if ($challenge->attempts >= self::MAX_OTP_ATTEMPTS) {
            $challenge->delete();
            throw new SignInError('Too many failed attempts. Please request a new OTP.');
        }
        if (! $challenge->codeHash || ! hash_equals($challenge->codeHash, hash('sha256', trim($code)))) {
            if ($challenge->attempts + 1 >= self::MAX_OTP_ATTEMPTS) {
                $challenge->delete();
                throw new SignInError('Too many incorrect attempts. Please request a new OTP.');
            }
            $challenge->increment('attempts');
            throw new SignInError('Incorrect OTP.');
        }

        $consumed = BusinessLoginChallenge::where('key', $challenge->key)->where('expiresAt', '>', now())->delete();
        if (! $consumed) {
            throw new SignInError('Request a new OTP.');
        }

        $user = BusinessUser::withTrashed()->with(['business', 'role'])->where('phone', $challenge->phone)->first();
        if ($user) {
            if (! $user->canUsePanel()) {
                throw new SignInError('Business account is unavailable.');
            }
            $this->startSession($user);
            ActivityLogger::log('LOGIN', 'Businesses', $user->business_id,
                "Business '{$user->business->name}' ({$user->business->business_id}) logged in by '{$user->name}'",
                "{$user->name} ({$user->business->name})",
                newData: [
                    'business_id' => $user->business_id,
                    'business_code' => $user->business->business_id,
                    'business_name' => $user->business->name,
                    'user_name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                ]);

            return $user;
        }

        if (Business::where('phone', $challenge->phone)->exists()) {
            throw new SignInError('Ask an administrator to set up the owner account for this business.');
        }

        $this->startChallenge($challenge->phone, verified: true);

        return null;
    }

    public function registrationChallenge(): ?BusinessLoginChallenge
    {
        return $this->challenge(verified: true);
    }

    public function consumeRegistration(BusinessLoginChallenge $challenge): bool
    {
        return (bool) BusinessLoginChallenge::where('key', $challenge->key)->where('verified', true)
            ->where('expiresAt', '>', now())->delete();
    }

    public function startSession(BusinessUser $user): void
    {
        Auth::guard('business')->login($user);
        session()->regenerate();
        session()->forget([self::SESSION_SECRET, self::SESSION_PHONE, self::SESSION_REQUESTED_AT]);
        session([self::SESSION_TOKEN_VERSION => (int) $user->tokenVersion]);
    }

    public function signOut(BusinessUser $user): void
    {
        $user->increment('tokenVersion');
        ActivityLogger::log('LOGOUT', 'Businesses', $user->business_id,
            "Business user '{$user->name}' logged out", "{$user->name} ({$user->business?->name})");
        Auth::guard('business')->logout();
        session()->forget([self::SESSION_TOKEN_VERSION, self::SESSION_SECRET, self::SESSION_PHONE, self::SESSION_REQUESTED_AT]);
        session()->regenerate();
        session()->regenerateToken();
    }

    public function available(): bool
    {
        return $this->whatsApp->available();
    }

    private function ensureAvailable(): void
    {
        if (! $this->whatsApp->available()) {
            throw new SignInError('Business OTP login is unavailable.');
        }
    }

    private function checkCaptcha(mixed $token): void
    {
        try {
            $verified = $this->captcha->verify($token);
        } catch (Throwable $e) {
            Log::warning('[reCAPTCHA] Verification unavailable: '.$e->getMessage());
            throw new SignInError(Captcha::UNAVAILABLE, captcha: true);
        }
        if (! $verified) {
            throw new SignInError(Captcha::INVALID, captcha: true);
        }
    }

    private function limit(string $step, string $phone): void
    {
        if (Attempts::tooMany("business:$step", $phone, max: 5, ipMax: 10, minutes: 1)) {
            throw new SignInError('Too many attempts. Please try again later.');
        }
    }

    private function limitPhone(string $phone): void
    {
        foreach (self::MAX_OTP_PER_PHONE as $minutes => $max) {
            $key = hash('sha256', "business:otp-phone:{$minutes}:{$phone}");
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw new SignInError('Too many attempts. Please try again later.');
            }
            RateLimiter::hit($key, $minutes * 60);
        }
    }

    private function startChallenge(string $phone, bool $verified, ?string $codeHash = null): void
    {
        $secret = bin2hex(random_bytes(32));
        BusinessLoginChallenge::create([
            'key' => hash('sha256', $secret),
            'phone' => $phone,
            'verified' => $verified,
            'codeHash' => $codeHash,
            'attempts' => 0,
            'expiresAt' => now()->addMinutes(self::CHALLENGE_MINUTES),
        ]);
        session([self::SESSION_SECRET => $secret]);
    }

    private function challenge(bool $verified): ?BusinessLoginChallenge
    {
        $secret = session(self::SESSION_SECRET);
        if (! is_string($secret) || ! preg_match('/^[a-f0-9]{64}$/', $secret)) {
            return null;
        }

        return BusinessLoginChallenge::where('key', hash('sha256', $secret))
            ->where('verified', $verified)
            ->where('expiresAt', '>', now())
            ->first();
    }
}
