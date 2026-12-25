<?php

namespace App\Services\GoogleDrive;

use RuntimeException;

class TokenCipher
{
    public function __construct(private readonly string $key) {}

    public static function fromConfig(): self
    {
        $key = (string) config('capel.google_drive.token_key');

        return new self(preg_match('/^[a-f0-9]{64}$/i', $key)
            ? hex2bin($key)
            : hash('sha256', 'capel:google-drive:v1:'.config('capel.jwt_secret'), true));
    }

    public function encrypt(string $value): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($value, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        return implode('.', array_map(fn (string $part) => rtrim(strtr(base64_encode($part), '+/', '-_'), '='), [$iv, $tag, $encrypted]));
    }

    public function decrypt(string $value): string
    {
        $parts = explode('.', $value);

        if (count($parts) !== 3 || in_array('', $parts, true)) {
            throw new RuntimeException('Stored encrypted value is invalid.');
        }

        [$iv, $tag, $encrypted] = array_map(self::base64UrlDecode(...), $parts);
        $plain = openssl_decrypt($encrypted, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plain === false) {
            throw new RuntimeException('Unable to decrypt the stored Google Drive credentials.');
        }

        return $plain;
    }

    private static function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/').str_repeat('=', (4 - strlen($value) % 4) % 4), true) ?: '';
    }
}
