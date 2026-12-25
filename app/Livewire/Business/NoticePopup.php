<?php

namespace App\Livewire\Business;

use App\Models\Setting;
use App\Support\RichText;
use Livewire\Component;

class NoticePopup extends Component
{
    private const SOURCES = ['notice_popup', 'business_notice_popup'];

    public ?array $popup = null;

    public function close(): void
    {
        if ($this->popup) {
            session()->put($this->sessionKey($this->popup['source']), $this->popup['revision']);
        }
        $this->popup = null;
    }

    private function next(): ?array
    {
        $businessId = auth('business')->user()?->business_id;

        foreach (self::SOURCES as $source) {
            $value = json_decode((string) Setting::valueOf($source), true);
            if (! is_array($value) || empty($value['revision'])) {
                continue;
            }
            if ($source === 'business_notice_popup' && ! in_array($businessId, (array) ($value['business_ids'] ?? []), true)) {
                continue;
            }
            if (session($this->sessionKey($source)) === $value['revision']) {
                continue;
            }

            $button = trim((string) ($value['button_text'] ?? ''));
            $url = trim((string) ($value['redirect_url'] ?? ''));
            $parts = parse_url($url);
            $href = $button && in_array($parts['scheme'] ?? '', ['http', 'https'], true) && empty($parts['user']) && empty($parts['pass']) ? $url : null;

            return [
                'source' => $source,
                'revision' => (string) $value['revision'],
                'title' => (string) ($value['title'] ?? ''),
                'content' => RichText::clean($value['content'] ?? ''),
                'button' => $href ? $button : null,
                'href' => $href,
            ];
        }

        return null;
    }

    private function sessionKey(string $source): string
    {
        return "notice:$source";
    }

    public function render()
    {
        $this->popup ??= $this->next();

        return view('livewire.business.notice-popup');
    }
}
