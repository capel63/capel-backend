<?php

namespace App\Services\Business;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class WhatsApp
{
    private const API_URL = 'https://api.gupshup.io/wa/api/v1/template/msg';

    public function available(): bool
    {
        return filled(config('capel.gupshup.api_key')) || app()->environment('local', 'testing');
    }

    public function sendOtp(string $phone, string $otp): void
    {
        if (blank(config('capel.gupshup.api_key'))) {
            if (! app()->environment('local', 'testing')) {
                throw new RuntimeException('WhatsApp OTP service is not configured (GUPSHUP_API_KEY missing).');
            }
            Log::info("[GUPSHUP DEV SIMULATION] OTP for 91{$phone}: {$otp}");

            return;
        }

        $this->send($phone, config('capel.gupshup.otp_template'), [$otp, $otp]);
    }

    public function sendRegistrationSuccess(string $phone, string $ownerName, string $businessName, string $businessId): void
    {
        if (blank(config('capel.gupshup.api_key'))) {
            return;
        }

        $this->send($phone, config('capel.gupshup.registration_template'), [$ownerName, $businessName, $businessId]);
    }

    public function sendBusinessBlocked(?string $phone, string $businessName, string $businessId, string $blockType, string $reason): void
    {
        $this->alert($phone, config('capel.gupshup.block_template'), [$businessName ?: 'Business Owner', $businessId ?: 'N/A', $blockType, $reason]);
    }

    public function sendBusinessUnblocked(?string $phone, string $businessName, string $businessId): void
    {
        $this->alert($phone, config('capel.gupshup.unblock_template'), [$businessName ?: 'Business Owner', $businessId ?: 'N/A']);
    }

    private function alert(?string $phone, string $templateId, array $params): void
    {
        $phone = substr(preg_replace('/\D/', '', (string) $phone), -10);
        if (strlen($phone) !== 10 || blank(config('capel.gupshup.api_key'))) {
            return;
        }
        rescue(fn () => $this->send($phone, $templateId, $params));
    }

    private function send(string $phone, string $templateId, array $params): void
    {
        if (! preg_match('/^\d{10}$/', $phone)) {
            throw new RuntimeException('Invalid mobile number. 10 digits required.');
        }

        $response = Http::asForm()
            ->withHeaders(['apikey' => trim((string) config('capel.gupshup.api_key'))])
            ->timeout(10)
            ->post(self::API_URL, [
                'channel' => 'whatsapp',
                'source' => config('capel.gupshup.source'),
                'destination' => "91{$phone}",
                'src.name' => config('capel.gupshup.src_name'),
                'template' => json_encode(['id' => $templateId, 'params' => array_map('strval', $params)]),
            ]);

        if (! $response->successful() || $response->json('status') === 'error' || ! $response->json('messageId')) {
            throw new RuntimeException("Gupshup did not accept the message (HTTP {$response->status()}).");
        }
    }
}
