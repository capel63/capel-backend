<?php

namespace App\Services\GoogleDrive;

use App\Models\GoogleDriveConnection;
use App\Models\GoogleDriveSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DriveClient
{
    private const CONNECTION_ID = 1;

    private const DRIVE_API = 'https://www.googleapis.com/drive/v3';

    private const UPLOAD_API = 'https://www.googleapis.com/upload/drive/v3';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const FOLDER_TYPE = 'application/vnd.google-apps.folder';

    public function download(string $fileId): ?array
    {
        $response = Http::withToken($this->accessToken())
            ->get(self::DRIVE_API.'/files/'.rawurlencode($fileId), ['alt' => 'media']);

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw new RuntimeException('Unable to load the image from Google Drive.');
        }

        return [$response->body(), $response->header('Content-Type') ?: 'image/jpeg'];
    }

    public function uploadProductImage(string $bytes, string $mimeType, string $businessCode, string $sku, string $filename): string
    {
        $token = $this->accessToken();

        return $this->send($token, $this->folder($token, ['Capel', 'Products', $businessCode, $sku]), $filename, $mimeType, $bytes, 'product', 'Unable to upload product image to Google Drive.');
    }

    public function uploadImage(string $bytes, string $mimeType, string $extension, string $folder, string $type, ?string $previousFolder = null): string
    {
        $token = $this->accessToken();

        return $this->send($token, $this->folder($token, ['Capel', $folder], $previousFolder), "{$type}-".Str::uuid().".{$extension}", $mimeType, $bytes, $type, "Unable to upload the {$type} image to Google Drive.");
    }

    public function uploadBackup(string $sql, string $filename, string $folderDate): array
    {
        $token = $this->accessToken();
        $folder = $this->folder($token, ['Capel Database Backup', $folderDate]);

        return [$this->send($token, $folder, $filename, 'application/octet-stream', $sql, 'backup', 'Unable to upload database backup to Google Drive.'), $folder];
    }

    private function send(string $token, string $folderId, string $name, string $mimeType, string $bytes, string $type, string $error): string
    {
        $boundary = "capel-{$type}-".Str::uuid();
        $body = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n"
            .json_encode(['name' => $name, 'parents' => [$folderId]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ."\r\n--{$boundary}\r\nContent-Type: {$mimeType}\r\n\r\n".$bytes."\r\n--{$boundary}--";

        $response = Http::withToken($token)
            ->withBody($body, "multipart/related; boundary={$boundary}")
            ->post(self::UPLOAD_API.'/files?uploadType=multipart&fields=id');
        $id = $response->json('id');
        if (! $response->successful() || ! is_string($id)) {
            throw new RuntimeException($error);
        }

        return $id;
    }

    public function delete(string $fileId, string $type = 'product'): void
    {
        $response = Http::withToken($this->accessToken())->delete(self::DRIVE_API.'/files/'.rawurlencode($fileId));
        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException("Unable to delete the {$type} image from Google Drive.");
        }
    }

    private function folder(string $token, array $path, ?string $previousName = null): string
    {
        $parent = null;
        $last = count($path) - 1;
        foreach ($path as $index => $name) {
            $key = 'google-drive-folder:'.$this->connectionKey().':'.sha1(implode('/', array_slice($path, 0, $index + 1)));
            $parent = Cache::get($key) ?? tap($this->findFolder($token, $name, $parent)
                ?? ($index === $last && $previousName ? $this->renameFolder($token, $previousName, $name, $parent) : null)
                ?? $this->createFolder($token, $name, $parent),
                fn (string $id) => Cache::put($key, $id, now()->addHours(6)));
        }

        return $parent;
    }

    private function renameFolder(string $token, string $from, string $to, ?string $parent): ?string
    {
        $id = $this->findFolder($token, $from, $parent);
        if (! $id) {
            return null;
        }
        if (! Http::withToken($token)->patch(self::DRIVE_API.'/files/'.rawurlencode($id).'?fields=id', ['name' => $to])->successful()) {
            throw new RuntimeException("Unable to rename Google Drive folder '{$from}' to '{$to}'.");
        }

        return $id;
    }

    private function findFolder(string $token, string $name, ?string $parent): ?string
    {
        $quote = fn (string $value) => str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
        $parents = $parent ? "'{$quote($parent)}' in parents" : "'root' in parents";
        $response = Http::withToken($token)->get(self::DRIVE_API.'/files', [
            'q' => "name = '{$quote($name)}' and mimeType = '".self::FOLDER_TYPE."' and trashed = false and {$parents}",
            'spaces' => 'drive', 'fields' => 'files(id,name)', 'pageSize' => '1',
        ]);
        if (! $response->successful()) {
            throw new RuntimeException('Unable to search Google Drive folders.');
        }

        return $response->json('files.0.id');
    }

    private function createFolder(string $token, string $name, ?string $parent): string
    {
        $response = Http::withToken($token)->post(self::DRIVE_API.'/files?fields=id,name', array_filter([
            'name' => $name, 'mimeType' => self::FOLDER_TYPE, 'parents' => $parent ? [$parent] : null,
        ]));
        $id = $response->json('id');
        if (! $response->successful() || ! is_string($id)) {
            throw new RuntimeException("Unable to create Google Drive folder '{$name}'.");
        }

        return $id;
    }

    /** Identifies the connected account (and OAuth client), or null when Google Drive is not connected. */
    public function accountKey(): ?string
    {
        $email = GoogleDriveConnection::whereKey(self::CONNECTION_ID)->value('accountEmail');
        $clientId = GoogleDriveSetting::whereKey(self::CONNECTION_ID)->value('clientId');

        return $email && $clientId ? sha1(strtolower($email).'|'.$clientId) : null;
    }

    public function connectionKey(): string
    {
        [$connection, $settings] = $this->connection();

        return implode(':', [$connection->id, $connection->updatedAt?->getTimestampMs(), $settings->updatedAt?->getTimestampMs()]);
    }

    private function connection(): array
    {
        $connection = GoogleDriveConnection::find(self::CONNECTION_ID);
        $settings = GoogleDriveSetting::find(self::CONNECTION_ID);

        if (! $connection || ! $settings) {
            throw new RuntimeException('Google Drive is not connected.');
        }

        return [$connection, $settings];
    }

    private function accessToken(): string
    {
        [$connection, $settings] = $this->connection();
        $cacheKey = 'google-drive-token:'.$this->connectionKey();

        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $cipher = TokenCipher::fromConfig();
        $response = Http::asForm()->post(self::TOKEN_URL, [
            'client_id' => $settings->clientId,
            'client_secret' => $cipher->decrypt($settings->encryptedClientSecret),
            'refresh_token' => $cipher->decrypt($connection->encryptedRefreshToken),
            'grant_type' => 'refresh_token',
        ]);

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token)) {
            throw new RuntimeException('Google Drive access expired. Reconnect Google Drive and try again.');
        }

        Cache::put($cacheKey, $token, max(60, (int) $response->json('expires_in', 3600) - 90));

        return $token;
    }
}
