<?php

namespace App\Support;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class Mailer
{
    public static function configured(): bool
    {
        return filled(config('mail.from.address'))
            && (config('mail.default') !== 'smtp' || filled(config('mail.mailers.smtp.host')));
    }

    public static function send(Mailable $mail): void
    {
        try {
            Mail::send($mail);
        } catch (TransportExceptionInterface $e) {
            if ($e->getCode() < 400 || $e->getCode() >= 500) {
                throw $e;
            }
            sleep(2);
            Mail::send($mail);
        }
    }

    public static function logoFile(): string
    {
        $image = (string) \App\Models\SiteLogo::where('status', 1)->orderByDesc('updatedAt')->orderByDesc('id')->value('image');
        $file = config('capel.uploads_path').DIRECTORY_SEPARATOR.'logos'.DIRECTORY_SEPARATOR.basename($image);

        return preg_match('/\.(png|jpe?g)$/i', $image) && is_file($file) ? $file : public_path('assets/img/logo.png');
    }

    public static function logoHeight(string $file): int
    {
        $size = @getimagesize($file);

        return $size && $size[0] > 0 ? max(1, (int) round(160 * $size[1] / $size[0])) : 43;
    }
}
