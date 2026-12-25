<?php

namespace App\Services\Admin;

use App\Models\Business;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\SafeHtml;
use Illuminate\Support\Str;

class Settings
{
    public const POPUPS = ['notice_popup' => 'notice popup', 'business_notice_popup' => 'business notice popup'];

    private const EMAIL = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/';

    public static function announcement(): array
    {
        return ['announcement' => (string) Setting::valueOf('announcement'), 'status' => Setting::valueOf('announcement_status') === '0' ? 0 : 1];
    }

    public static function saveAnnouncement(User $actor, string $html, int $status): array
    {
        if (trim($html) === '' || strlen($html) > 20000) {
            throw new AdminError('Announcement text is required and must not exceed 5000 text characters.');
        }
        $value = SafeHtml::clean($html);
        $text = SafeHtml::text($value);
        if ($text === '' || mb_strlen($text) > 5000) {
            throw new AdminError('Announcement text is required and must not exceed 5000 text characters.');
        }
        $previous = Setting::where('key', 'announcement')->first();
        $previousStatus = Setting::valueOf('announcement_status') === '0' ? 0 : 1;
        $setting = self::put('announcement', $value);
        self::put('announcement_status', (string) $status);
        ActivityLogger::log('UPDATE', 'Settings', $setting->id, 'Updated announcement setting', $actor->name,
            oldData: $previous ? ['key' => $previous->key, 'value' => $previous->value, 'status' => $previousStatus] : null,
            newData: ['key' => $setting->key, 'value' => $setting->value, 'status' => $status], userId: $actor->id);

        return ['announcement' => $value, 'status' => $status];
    }

    public static function popup(string $key): array
    {
        $value = json_decode((string) Setting::valueOf($key), true);

        return is_array($value) ? $value + ['title' => '', 'content' => '', 'button_text' => '', 'redirect_url' => ''] : ['title' => '', 'content' => '', 'button_text' => '', 'redirect_url' => ''];
    }

    public static function savePopup(User $actor, string $key, array $input): array
    {
        $label = self::POPUPS[$key];
        $withBusinesses = $key === 'business_notice_popup';
        $title = trim((string) ($input['title'] ?? ''));
        $content = (string) ($input['content'] ?? '');
        if ($title === '' || trim($content) === '') {
            throw new AdminError('Title and content are required.');
        }
        $button = trim((string) ($input['button_text'] ?? ''));
        $destination = trim((string) ($input['redirect_url'] ?? ''));
        if (($button === '') !== ($destination === '')) {
            throw new AdminError('Enter both button text and a redirect URL, or leave both blank.');
        }
        if (mb_strlen($title) > 150 || mb_strlen($button) > 80 || mb_strlen($destination) > 2048 || strlen($content) > 20000) {
            throw new AdminError('Popup fields exceed the allowed length.');
        }
        if ($destination !== '' && ! self::validUrl($destination)) {
            throw new AdminError('Enter a valid http or https redirect URL.');
        }
        $ids = null;
        if ($withBusinesses) {
            $ids = $input['business_ids'] ?? null;
            if (! is_array($ids) || ! $ids || count($ids) > 10000 || collect($ids)->contains(fn ($id) => ! is_int($id) || $id < 1)) {
                throw new AdminError('Select at least one business.');
            }
            $ids = array_values(array_unique($ids));
            if (Business::whereIn('id', $ids)->count() !== count($ids)) {
                throw new AdminError('One or more selected businesses were not found.');
            }
        }
        $html = SafeHtml::clean($content);
        $text = SafeHtml::text($html);
        if ($text === '' || mb_strlen($text) > 5000) {
            throw new AdminError('Message must contain 1 to 5000 text characters.');
        }
        $popup = ['title' => $title, 'content' => $html, 'button_text' => $button, 'redirect_url' => $destination === '' ? '' : self::href($destination)] + ($withBusinesses ? ['business_ids' => $ids] : []) + ['revision' => (string) Str::uuid()];
        $previous = Setting::where('key', $key)->first();
        $setting = self::put($key, json_encode($popup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
        ActivityLogger::log('UPDATE', 'Settings', $setting->id, "Updated {$label}", $actor->name,
            oldData: $previous ? ['id' => $previous->id, 'key' => $previous->key, 'value' => $previous->value, 'createdAt' => $iso($previous->createdAt), 'updatedAt' => $iso($previous->updatedAt)] : null,
            newData: $popup, userId: $actor->id);

        return $popup;
    }

    public static function contactEmails(): array
    {
        $emails = json_decode((string) Setting::valueOf('contact_form_recipients'), true);

        return ['emails' => is_array($emails) ? $emails : [], 'fallback' => (string) config('mail.from.address')];
    }

    public static function saveContactEmails(User $actor, array $given): array
    {
        if (! $given || count($given) > 10 || collect($given)->contains(fn ($email) => ! is_string($email))) {
            throw new AdminError('Add between 1 and 10 email addresses.');
        }
        $emails = array_values(array_unique(array_map(fn ($email) => mb_strtolower(trim($email)), $given)));
        if (collect($emails)->contains(fn ($email) => mb_strlen($email) > 150 || ! preg_match(self::EMAIL, $email))) {
            throw new AdminError('Please enter a valid email address.');
        }
        $previous = Setting::where('key', 'contact_form_recipients')->first();
        $setting = self::put('contact_form_recipients', json_encode($emails, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        ActivityLogger::log('UPDATE', 'Settings', $setting->id, 'Updated contact form email recipients', $actor->name,
            oldData: $previous ? ['key' => $previous->key, 'value' => $previous->value] : null,
            newData: ['key' => $setting->key, 'value' => $setting->value], userId: $actor->id);

        return $emails;
    }

    public static function businessOptions(): array
    {
        return Business::orderBy('name')->get(['id', 'business_id', 'name'])->map(fn ($business) => ['id' => $business->id, 'business_id' => $business->business_id, 'name' => $business->name])->all();
    }

    public static function validUrl(string $url): bool
    {
        $parts = parse_url($url);

        return $parts !== false && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && ! empty($parts['host']) && empty($parts['user']) && empty($parts['pass']);
    }

    public static function href(string $url): string
    {
        $parts = parse_url($url);
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return strtolower($parts['scheme']).'://'.strtolower($parts['host']).$port.($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    private static function put(string $key, string $value): Setting
    {
        $setting = Setting::firstOrNew(['key' => $key]);
        $setting->value = $value;
        $setting->save();

        return $setting;
    }
}
