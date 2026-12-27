<?php

namespace App\Services\Firebase;

use App\Models\PushNotification;
use App\Models\Setting;
use App\Services\Admin\AdminError;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class Messaging
{
    public const SETTING = 'firebase_service_account';

    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const CODES = [
        'UNREGISTERED' => 'messaging/registration-token-not-registered',
        'INVALID_ARGUMENT' => 'messaging/invalid-argument',
        'SENDER_ID_MISMATCH' => 'messaging/mismatched-credential',
        'QUOTA_EXCEEDED' => 'messaging/quota-exceeded',
        'UNAVAILABLE' => 'messaging/server-unavailable',
        'INTERNAL' => 'messaging/internal-error',
        'THIRD_PARTY_AUTH_ERROR' => 'messaging/third-party-auth-error',
        'UNAUTHENTICATED' => 'messaging/authentication-error',
        'PERMISSION_DENIED' => 'messaging/authentication-error',
    ];

    private static function key(): string
    {
        return hash_hkdf('sha256', (string) config('capel.jwt_secret'), 32, self::SETTING, '');
    }

    public static function save(string $json): void
    {
        $account = json_decode($json, true);
        if (! is_array($account) || ($account['type'] ?? null) !== 'service_account' || ! self::validAccount($account)) {
            throw new AdminError('Paste a valid Firebase service account JSON file.');
        }
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt(json_encode($account, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        $value = implode('.', array_map(fn (string $part) => rtrim(strtr(base64_encode($part), '+/', '-_'), '='), [$iv, $tag, $encrypted]));
        if (self::exists()) {
            throw new AdminError('Firebase is already configured.');
        }
        try {
            Setting::create(['key' => self::SETTING, 'value' => $value]);
        } catch (UniqueConstraintViolationException) {
            throw new AdminError('Firebase is already configured.');
        }
    }

    private static function validAccount(array $account): bool
    {
        return is_string($account['project_id'] ?? null) && $account['project_id'] !== ''
            && is_string($account['client_email'] ?? null) && str_contains($account['client_email'], '@')
            && is_string($account['private_key'] ?? null) && openssl_pkey_get_private($account['private_key']) !== false;
    }

    public static function exists(): bool
    {
        return Setting::where('key', self::SETTING)->exists();
    }

    public static function account(): array
    {
        $value = Setting::valueOf(self::SETTING);
        if ($value === null) {
            throw new AdminError('Firebase is not configured. Open Notifications and complete Firebase setup.');
        }
        $parts = array_map(fn (string $part) => base64_decode(strtr($part, '-_', '+/')), explode('.', $value));
        $json = count($parts) === 3 ? openssl_decrypt($parts[2], 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $parts[0], $parts[1]) : false;
        $account = $json === false ? null : json_decode($json, true);
        if (! is_array($account) || ! self::validAccount($account)) {
            throw new AdminError('Stored Firebase credentials could not be loaded.');
        }

        return $account;
    }

    public static function issue(): ?string
    {
        try {
            self::account();

            return null;
        } catch (AdminError $e) {
            return $e->getMessage();
        }
    }

    public static function configured(): bool
    {
        return self::issue() === null;
    }

    private function accessToken(array $account): string
    {
        return Cache::remember('firebase-token:'.hash('sha256', $account['client_email'].$account['private_key']), 3000, function () use ($account) {
            $encode = fn (array $data) => rtrim(strtr(base64_encode(json_encode($data, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
            $now = time();
            $unsigned = $encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$encode([
                'iss' => $account['client_email'], 'scope' => self::SCOPE, 'aud' => $account['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now, 'exp' => $now + 3600,
            ]);
            openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256);
            $response = Http::asForm()->timeout(20)->post($account['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '='),
            ]);
            $token = $response->json('access_token');
            if (! $response->successful() || ! is_string($token)) {
                throw new FirebaseError('app/invalid-credential');
            }

            return $token;
        });
    }

    public static function publicBase(): string
    {
        $candidates = array_values(array_filter(array_map(fn ($value) => trim((string) $value), [config('app.url'), config('capel.website_url')])));
        foreach ($candidates as $url) {
            if (str_starts_with(strtolower($url), 'https://')) {
                return $url;
            }
        }

        return $candidates[0] ?? '';
    }

    public static function payload(PushNotification $notification): array
    {
        $raw = trim((string) $notification->image);
        $image = $raw;
        if ($raw !== '' && ! preg_match('#^https?://#i', $raw) && str_starts_with($raw, '/') && ($base = self::publicBase()) !== '') {
            $image = rtrim($base, '/').'/'.ltrim($raw, '/');
        }
        $text = mb_substr((string) $notification->message_text, 0, 300);
        $html = trim((string) $notification->message_html) !== '' ? trim((string) $notification->message_html) : $text;
        $data = [
            'title' => (string) $notification->title, 'body' => $html, 'image' => $image,
            'link' => $notification->product_id ? "https://capelinfosys.com/product/{$notification->product_id}" : '',
            'cta_text' => (string) $notification->cta_text, 'cta_link' => (string) $notification->cta_link,
        ];
        $message = [
            'data' => $data,
            'notification' => ['title' => (string) $notification->title, 'body' => $text],
            'android' => ['priority' => 'high', 'ttl' => '86400s', 'collapse_key' => "notification-{$notification->id}"],
            'apns' => [
                'headers' => ['apns-priority' => '10', 'apns-push-type' => 'alert'],
                'payload' => ['aps' => ['alert' => ['title' => (string) $notification->title, 'body' => $text], 'sound' => 'default', 'mutable-content' => 1]],
            ],
            'webpush' => ['headers' => ['TTL' => '86400']],
        ];
        if (strlen(json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) > 3800) {
            $message['data']['body'] = $text;
        }

        return $message;
    }

    public function send(PushNotification $notification, array $tokens): array
    {
        $account = self::account();
        try {
            $access = $this->accessToken($account);
        } catch (FirebaseError $e) {
            return array_fill(0, count($tokens), ['success' => false, 'code' => $e->getMessage()]);
        } catch (Throwable) {
            return array_fill(0, count($tokens), ['success' => false, 'code' => 'app/network-error']);
        }
        $message = self::payload($notification);
        $url = 'https://fcm.googleapis.com/v1/projects/'.rawurlencode($account['project_id']).'/messages:send';
        $results = [];
        foreach (array_chunk($tokens, 50, true) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn (string $token) => $pool->withToken($access)->timeout(30)->post($url, ['message' => ['token' => $token] + $message]),
                $chunk,
            ));
            ksort($responses);
            foreach (array_values($responses) as $response) {
                $results[] = $this->result($response);
            }
        }

        return $results;
    }

    private function result(mixed $response): array
    {
        if (! $response instanceof Response) {
            return ['success' => false, 'code' => 'app/network-error'];
        }
        if ($response->successful()) {
            return ['success' => true, 'code' => null];
        }
        $code = null;
        foreach ((array) $response->json('error.details', []) as $detail) {
            if (is_array($detail) && isset($detail['errorCode'])) {
                $code = $detail['errorCode'];
            }
        }
        $code ??= $response->json('error.status');

        return ['success' => false, 'code' => self::CODES[$code] ?? ($code ? 'messaging/'.strtolower(str_replace('_', '-', (string) $code)) : 'messaging/unknown-error')];
    }
}
