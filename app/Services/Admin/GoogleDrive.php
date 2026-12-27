<?php

namespace App\Services\Admin;

use App\Models\Banner;
use App\Models\Category;
use App\Models\GoogleDriveConnection;
use App\Models\GoogleDriveSetting;
use App\Models\Slider;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GoogleDrive\TokenCipher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class GoogleDrive
{
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    private const ID = 1;

    private const CALLBACK = '/admin/google-drive/callback';

    private const STATE = 'admin.google_drive_state';

    public static function status(): array
    {
        $settings = GoogleDriveSetting::find(self::ID);
        $connection = GoogleDriveConnection::find(self::ID);

        return [
            'configured' => (bool) ($settings?->clientId && $settings?->encryptedClientSecret && $settings?->redirectUri),
            'settings' => $settings ? ['clientId' => $settings->clientId, 'redirectUri' => self::redirectUri($settings->redirectUri)] : null,
            'connection' => $connection,
        ];
    }

    public static function secret(): string
    {
        $saved = GoogleDriveSetting::find(self::ID)?->encryptedClientSecret;
        $secret = $saved ? rescue(fn () => TokenCipher::fromConfig()->decrypt($saved), '', false) : '';
        if ($secret === '') {
            throw new AdminError('The saved Client Secret could not be read. Enter it again.');
        }

        return $secret;
    }

    public static function defaultRedirect(): string
    {
        return url(self::CALLBACK);
    }

    private static function redirectUri(?string $saved): string
    {
        return preg_replace('#/api/google-drive/callback/?$#', self::CALLBACK, trim((string) $saved));
    }

    private static function validUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^[a-z][a-z0-9+.-]*://#i', $value);
    }

    public static function save(User $actor, string $clientId, string $clientSecret, string $redirectUri): void
    {
        $existing = GoogleDriveSetting::find(self::ID);
        $cipher = TokenCipher::fromConfig();
        $supplied = trim($clientSecret);
        $secret = $supplied !== '' ? $supplied : ($existing ? rescue(fn () => $cipher->decrypt($existing->encryptedClientSecret), '', false) : '');
        $clientId = trim($clientId);
        $redirectUri = self::redirectUri($redirectUri);
        if (mb_strlen($clientId) < 10 || mb_strlen($clientId) > 300) {
            throw new AdminError('Enter a valid Google OAuth Client ID.', 'clientId');
        }
        if (mb_strlen($secret) < 10 || mb_strlen($secret) > 500) {
            throw new AdminError('Enter a valid Google OAuth Client Secret.', 'clientSecret');
        }
        if (strlen($redirectUri) > 2048 || ! self::validUrl($redirectUri)) {
            throw new AdminError('Enter a valid Google OAuth redirect URI.', 'redirectUri');
        }
        if (app()->isProduction() && ! str_starts_with(strtolower($redirectUri), 'https://')) {
            throw new AdminError('The production redirect URI must use HTTPS.', 'redirectUri');
        }
        $settings = GoogleDriveSetting::updateOrCreate(['id' => self::ID], [
            'clientId' => $clientId, 'redirectUri' => $redirectUri, 'updatedByUserId' => $actor->id, 'updatedByUserName' => $actor->name,
            'encryptedClientSecret' => $supplied !== '' || ! $existing ? $cipher->encrypt($secret) : $existing->encryptedClientSecret,
        ]);
        ActivityLogger::log('UPDATE', 'Google Drive', $settings->id, 'Updated Google Drive OAuth configuration', $actor->name,
            newData: ['clientId' => $settings->clientId, 'redirectUri' => $settings->redirectUri], userId: $actor->id);
    }

    private static function configuration(): array
    {
        $settings = GoogleDriveSetting::find(self::ID);
        $secret = $settings?->encryptedClientSecret ? TokenCipher::fromConfig()->decrypt($settings->encryptedClientSecret) : '';
        if (! $settings?->clientId || $secret === '' || ! $settings->redirectUri) {
            throw new AdminError('Google Drive OAuth is not configured. Save the OAuth details in Settings first.');
        }
        $redirectUri = self::redirectUri($settings->redirectUri);
        if (! self::validUrl($redirectUri)) {
            throw new AdminError('The saved Google OAuth redirect URI is invalid.');
        }
        if (app()->isProduction() && ! str_starts_with(strtolower($redirectUri), 'https://')) {
            throw new AdminError('The saved Google OAuth redirect URI must use HTTPS in production.');
        }

        return [$settings->clientId, $secret, $redirectUri];
    }

    public static function authorizationUrl(User $actor): string
    {
        [$clientId, , $redirectUri] = self::configuration();
        $state = Str::random(48);
        session([self::STATE => ['state' => $state, 'user' => $actor->id, 'expires' => now()->addMinutes(10)->getTimestamp()]]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $clientId, 'redirect_uri' => $redirectUri, 'response_type' => 'code', 'scope' => self::SCOPE,
            'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function complete(User $actor, array $query): string
    {
        $saved = session()->pull(self::STATE);
        $state = is_string($query['state'] ?? null) ? $query['state'] : '';
        if (! is_array($saved) || $saved['user'] !== $actor->id || $saved['expires'] < now()->getTimestamp() || $state === '' || ! hash_equals($saved['state'], $state)) {
            throw new AdminError('Google Drive authorization could not be verified. Please try again.');
        }
        if (is_string($query['error'] ?? null)) {
            throw new AdminError('Google Drive permission was not granted.');
        }
        $code = $query['code'] ?? null;
        if (! is_string($code) || strlen($code) > 1024) {
            throw new AdminError('Google did not return a valid authorization code.');
        }
        [$clientId, $secret, $redirectUri] = self::configuration();
        $tokens = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'code' => $code, 'client_id' => $clientId, 'client_secret' => $secret, 'redirect_uri' => $redirectUri, 'grant_type' => 'authorization_code',
        ]);
        if (! $tokens->successful() || ! is_string($tokens->json('access_token')) || ! is_string($tokens->json('refresh_token'))) {
            throw new AdminError('Google Drive authorization failed. Please reconnect and grant permission.');
        }
        $about = Http::withToken($tokens->json('access_token'))->timeout(20)->get('https://www.googleapis.com/drive/v3/about', ['fields' => 'user(emailAddress,displayName)']);
        $email = $about->json('user.emailAddress');
        if (! $about->successful() || ! is_string($email)) {
            throw new AdminError('Unable to read the selected Google Drive account.');
        }
        $scope = $tokens->json('scope');
        $connection = GoogleDriveConnection::updateOrCreate(['id' => self::ID], [
            'connectedByUserId' => $actor->id, 'connectedByUserName' => $actor->name, 'accountEmail' => $email,
            'accountName' => is_string($about->json('user.displayName')) ? $about->json('user.displayName') : null,
            'encryptedRefreshToken' => TokenCipher::fromConfig()->encrypt($tokens->json('refresh_token')),
            'scope' => is_string($scope) ? mb_substr($scope, 0, 500) : self::SCOPE,
        ]);
        $banners = self::queueLocal('banner', Banner::query(), ['banners']);
        self::queueLocal('slider', Slider::query(), ['slider', 'top_offers']);
        $categories = self::queueLocal('category', Category::query(), ['categories']);
        ActivityLogger::log('CONNECT', 'Google Drive', $connection->id, "Connected Google Drive account '{$connection->accountEmail}'", $actor->name,
            newData: ['accountEmail' => $connection->accountEmail, 'queuedBannerImages' => $banners, 'queuedCategoryImages' => $categories], userId: $actor->id);

        return 'Google Drive connected successfully.';
    }

    private static function queueLocal(string $kind, $query, array $folders): int
    {
        $config = ImageJobs::config($kind);
        $queued = 0;
        $query->where(function ($q) use ($folders) {
            foreach ($folders as $folder) {
                $q->orWhere('image', 'like', "/uploads/{$folder}/%")->orWhere('image', 'like', "/api/uploads/{$folder}/%");
            }
        })->get(['id', 'image'])->each(function ($owner) use ($config, &$queued) {
            $pending = $config['job']::where($config['key'], $owner->id)->where('action', 'UPLOAD')->where('localImage', $owner->image)->whereIn('status', ['PENDING', 'PROCESSING'])->exists();
            if (! $pending) {
                $config['job']::create([$config['key'] => $owner->id, 'action' => 'UPLOAD', 'localImage' => $owner->image, 'status' => 'PENDING', 'attempts' => 0, 'nextRunAt' => now()]);
                $queued++;
            }
        });

        return $queued;
    }

    public static function disconnect(User $actor): string
    {
        $connection = GoogleDriveConnection::find(self::ID) ?? throw new AdminError('No Google Drive account is connected.');
        rescue(fn () => Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/revoke', ['token' => TokenCipher::fromConfig()->decrypt($connection->encryptedRefreshToken)]), report: false);
        $connection->delete();
        ActivityLogger::log('DISCONNECT', 'Google Drive', self::ID, "Disconnected Google Drive account '{$connection->accountEmail}'", $actor->name,
            oldData: ['accountEmail' => $connection->accountEmail], userId: $actor->id);

        return 'Google Drive disconnected successfully.';
    }
}
