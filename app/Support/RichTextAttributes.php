<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

final class RichTextAttributes implements AttributeSanitizerInterface
{
    private const CLASSES = [
        'highlight-box', 'notice-box', 'product-specs', 'fw-bold', 'text-primary', 'mb-0', 'mb-3', 'w-25',
        'table', 'table-responsive', 'table-bordered', 'table-striped', 'table-sm',
    ];

    private const STYLES = '/^(?:color|background|background-color|font-(?:family|size|style|weight)|letter-spacing|line-height|text-(?:align|decoration|decoration-line|indent|transform)'
        .'|vertical-align|white-space|list-style-type|width|height|max-width|(?:margin|padding)(?:-(?:top|right|bottom|left))?'
        .'|border(?:-(?:top|right|bottom|left|radius|color|style|width|collapse))?)$/';

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['class', 'style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'class') {
            return implode(' ', array_intersect(preg_split('/\s+/', trim($value)), self::CLASSES)) ?: null;
        }
        $kept = [];
        foreach (explode(';', $value) as $declaration) {
            [$property, $setting] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            $property = strtolower($property);
            $negative = str_starts_with($property, 'margin') && str_contains($setting, '-');
            if (! $negative && preg_match(self::STYLES, $property) && preg_match('/^(?:rgba?\([\d\s,.%\/]+\)|[\w\s#.,%"\'!\/-])+$/u', $setting)) {
                $kept[] = "{$property}: {$setting}";
            }
        }

        return implode('; ', $kept) ?: null;
    }
}
