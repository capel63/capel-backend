<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

final class SafeHtml
{
    private const NOTIFICATION = [
        'tags' => ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'ul', 'ol', 'li', 'blockquote', 'h1', 'h2', 'h3', 'hr', 'span', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a'],
        'attributes' => ['a' => ['href', 'title'], 'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan']],
        'rel' => true,
        'protocolRelative' => true,
    ];

    private const CAMPAIGN = [
        'tags' => ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'ul', 'ol', 'li', 'blockquote', 'h1', 'h2', 'h3', 'hr', 'span', 'a', 'img'],
        'attributes' => ['a' => ['href', 'title'], 'img' => ['src', 'alt']],
        'rel' => false,
        'protocolRelative' => false,
        'image' => '#^(?:/api)?/uploads/campaigns/[\w-]+\.(?:png|jpe?g)$#i',
    ];

    private const DROPPED = ['script', 'style', 'textarea', 'option', 'noscript'];

    private const STYLES = [
        'color' => ['/^#[0-9a-f]{3,8}$/i', '/^rgb\([\d,\s]+\)$/i'],
        'background-color' => ['/^#[0-9a-f]{3,8}$/i', '/^rgb\([\d,\s]+\)$/i'],
        'text-align' => ['/^(left|right|center|justify)$/'],
        'font-weight' => ['/^(bold|normal|[1-9]00)$/'],
        'text-decoration' => ['/^(underline|line-through|none)$/'],
    ];

    private const SCHEMES = ['https', 'http', 'mailto', 'tel'];

    public static function clean(string $html, bool $newTab = false): string
    {
        return self::sanitize($html, self::NOTIFICATION + ['newTab' => $newTab]);
    }

    public static function campaign(string $html): string
    {
        return trim(self::sanitize($html, self::CAMPAIGN + ['newTab' => false]));
    }

    public static function text(string $html): string
    {
        $marked = preg_replace('#<br\s*/?>(?!$)|</(?:p|div|li|h[1-3]|tr)>#i', "\n", $html);

        return trim(html_entity_decode(strip_tags($marked), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function sanitize(string $html, array $profile): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $document->getElementById('root');
        if (! $root) {
            return '';
        }
        self::walk($root, $profile);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    private static function walk(DOMNode $node, array $profile): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROPPED, true) || ($tag === 'img' && ! preg_match($profile['image'] ?? '/(?!)/', $child->getAttribute('src')))) {
                $node->removeChild($child);

                continue;
            }
            self::walk($child, $profile);
            if (! in_array($tag, $profile['tags'], true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }
            self::attributes($child, $tag, $profile);
        }
    }

    private static function attributes(DOMElement $element, string $tag, array $profile): void
    {
        $allowed = $profile['attributes'][$tag] ?? [];
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            if ($name === 'style') {
                $style = self::style($attribute->value);
                $style === '' ? $element->removeAttribute($attribute->name) : $element->setAttribute('style', $style);
            } elseif (! in_array($name, $allowed, true) || ($name === 'href' && ! self::safeUrl($attribute->value, $profile['protocolRelative']))) {
                $element->removeAttribute($attribute->name);
            }
        }
        if ($tag === 'a' && $profile['rel']) {
            $element->setAttribute('rel', 'noopener noreferrer');
            if ($profile['newTab']) {
                $element->setAttribute('target', '_blank');
            }
        }
    }

    private static function style(string $value): string
    {
        $kept = [];
        foreach (explode(';', $value) as $declaration) {
            [$property, $setting] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            $property = strtolower($property);
            if ($setting !== '' && isset(self::STYLES[$property]) && collect(self::STYLES[$property])->contains(fn ($pattern) => preg_match($pattern, $setting))) {
                $kept[] = "{$property}:{$setting}";
            }
        }

        return implode(';', $kept);
    }

    private static function safeUrl(string $url, bool $protocolRelative): bool
    {
        $url = trim($url);
        if (str_starts_with($url, '//')) {
            return $protocolRelative;
        }
        if (! preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $match)) {
            return true;
        }

        return in_array(strtolower($match[1]), self::SCHEMES, true);
    }
}
