<?php

namespace App\Livewire\Business;

use App\Models\BusinessNoticePopup;
use App\Models\Setting;
use App\Support\RichText;
use Livewire\Attributes\Locked;
use Livewire\Component;

class NoticePopup extends Component
{
    #[Locked]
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
        $notice = json_decode((string) Setting::valueOf('notice_popup'), true);
        if (is_array($notice) && ! empty($notice['revision']) && ! $this->closed('notice_popup', $notice['revision'])) {
            return $this->present('notice_popup', $notice);
        }

        $businessId = auth('business')->user()?->business_id;
        $unseen = $businessId ? BusinessNoticePopup::shownTo($businessId)->get(['id', 'revision'])
            ->first(fn ($popup) => ! $this->closed("business_notice_popup:{$popup->id}", $popup->revision)) : null;
        $popup = $unseen ? BusinessNoticePopup::find($unseen->id) : null;

        return $popup ? $this->present("business_notice_popup:{$popup->id}", $popup->toArray()) : null;
    }

    private function present(string $source, array $value): array
    {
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

    private function closed(string $source, string $revision): bool
    {
        return session($this->sessionKey($source)) === $revision;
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
