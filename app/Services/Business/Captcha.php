<?php

namespace App\Services\Business;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Captcha
{
    public const UNAVAILABLE = 'Google reCAPTCHA could not verify this attempt. Complete the checkbox again and retry.';

    public const INVALID = 'Complete the Google reCAPTCHA checkbox and submit again.';

    public function siteKey(): ?string
    {
        return filled(config('capel.recaptcha.secret_key')) ? (config('capel.recaptcha.site_key') ?: null) : null;
    }

    public function verify(mixed $token): bool
    {
        if (! is_string($token) || trim($token) === '' || strlen($token) > 8192) {
            return false;
        }
        if (! $this->siteKey()) {
            throw new RuntimeException('reCAPTCHA is not configured.');
        }

        $response = Http::asForm()->timeout(12)->retry(2, 200, fn ($e) => $e instanceof ConnectionException, throw: false)
            ->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => trim((string) config('capel.recaptcha.secret_key')),
                'response' => $token,
            ]);
        if (! $response->successful() || ! is_bool($response->json('success'))) {
            throw new RuntimeException("reCAPTCHA verification returned HTTP {$response->status()}.");
        }

        $codes = (array) $response->json('error-codes', []);
        if (array_diff($codes, ['missing-input-response', 'invalid-input-response', 'timeout-or-duplicate'])) {
            throw new RuntimeException('Google reported a reCAPTCHA verification error: '.implode(', ', $codes));
        }

        return $response->json('success') === true && $codes === []
            && in_array($response->json('hostname'), $this->hosts(), true);
    }

    private function hosts(): array
    {
        return array_values(array_filter(array_map(
            fn ($url) => parse_url((string) $url, PHP_URL_HOST),
            [config('app.url'), config('capel.website_url')]
        )));
    }
}
