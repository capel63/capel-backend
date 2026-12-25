<?php

namespace App\Support;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(int $bytes = 20): string
    {
        return self::base32(random_bytes($bytes));
    }

    public static function code(string $secret, ?int $time = null): string
    {
        $counter = intdiv($time ?? time(), 30);
        $hmac = hash_hmac('sha1', pack('J', $counter), self::unbase32($secret), true);
        $offset = ord($hmac[19]) & 0x0F;
        $binary = ((ord($hmac[$offset]) & 0x7F) << 24) | (ord($hmac[$offset + 1]) << 16) | (ord($hmac[$offset + 2]) << 8) | ord($hmac[$offset + 3]);

        return str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function step(?string $secret, string $code, int $window = 1): ?int
    {
        $code = preg_replace('/\s+/', '', trim($code));
        if (! $secret || ! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $current = intdiv(time(), 30);
        $matched = null;
        for ($step = $current - $window; $step <= $current + $window; $step++) {
            if (hash_equals(self::code($secret, $step * 30), $code)) {
                $matched = $step;
            }
        }

        return $matched;
    }

    public static function recoveryCodes(int $count = 8): array
    {
        $plain = [];
        $stored = [];
        for ($i = 0; $i < $count; $i++) {
            $code = 'CPL-'.strtoupper(bin2hex(random_bytes(2))).'-'.strtoupper(bin2hex(random_bytes(2)));
            $plain[] = $code;
            $stored[] = ['hash' => self::recoveryHash($code), 'usedAt' => null];
        }

        return [$plain, $stored];
    }

    public static function recoveryHash(string $code): string
    {
        return hash('sha256', preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($code))));
    }

    public static function useRecoveryCode(mixed $stored, string $code): ?array
    {
        if (! is_array($stored) || trim($code) === '') {
            return null;
        }
        $hash = self::recoveryHash($code);
        foreach ($stored as $index => $item) {
            if (is_array($item) && ($item['hash'] ?? null) === $hash && empty($item['usedAt'])) {
                $stored[$index]['usedAt'] = now()->utc()->format('Y-m-d\TH:i:s.v\Z');

                return $stored;
            }
        }

        return null;
    }

    public static function otpauthUrl(string $email, string $secret): string
    {
        return 'otpauth://totp/Capel:'.rawurlencode(mb_strtolower(trim($email)))."?secret={$secret}&issuer=Capel&algorithm=SHA1&digits=6&period=30";
    }

    public static function qrCode(string $otpauthUrl): string
    {
        $style = new RendererStyle(260, 2, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(30, 41, 59)));
        $svg = (new Writer(new ImageRenderer($style, new SvgImageBackEnd)))->writeString($otpauthUrl);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            $output .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $output;
    }

    private static function unbase32(string $value): string
    {
        $bits = '';
        foreach (str_split(preg_replace('/[\s=-]/', '', strtoupper($value))) as $char) {
            $index = strpos(self::ALPHABET, $char);
            if ($index !== false) {
                $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
            }
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr(bindec($chunk));
            }
        }

        return $bytes;
    }
}
