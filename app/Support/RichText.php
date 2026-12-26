<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class RichText
{
    private static array $sanitizers = [];

    public static function clean(?string $html, bool $allowTarget = false): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return self::sanitizer($allowTarget)->sanitize($html);
    }

    private static function sanitizer(bool $allowTarget): HtmlSanitizer
    {
        return self::$sanitizers[(int) $allowTarget] ??= new HtmlSanitizer(self::config($allowTarget));
    }

    private static function config(bool $allowTarget): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https', 'data'])
            ->allowAttribute('class', '*')
            ->allowAttribute('style', '*')
            ->withAttributeSanitizer(new RichTextAttributes)
            ->withMaxInputLength(-1);

        return $allowTarget ? $config : $config->dropAttribute('target', '*');
    }
}
