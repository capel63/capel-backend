<?php

namespace App\Livewire\Admin;

use App\Models\AppSpecification;
use App\Models\SiteLogo;
use App\Models\WebsiteFaq;
use App\Services\Admin\AdminError;
use App\Services\Admin\Settings;
use App\Support\SafeHtml;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class SystemSettings extends Component
{
    #[Locked]
    public ?string $panel = null;

    public string $announcement = '';

    public int $announcementStatus = 1;

    public ?string $announcementError = null;

    public string $popupTitle = '';

    public string $popupContent = '';

    public string $popupButton = '';

    public string $popupUrl = '';

    public array $popupBusinessIds = [];

    public array $popupErrors = [];

    public array $emails = [];

    public array $emailErrors = [];

    public ?string $emailFormError = null;

    public function updated(string $property): void
    {
        match (true) {
            $property === 'announcement' => $this->announcementError = null,
            $property === 'popupTitle' => $this->popupErrors = array_diff_key($this->popupErrors, ['title' => 1]),
            $property === 'popupContent' => $this->popupErrors = array_diff_key($this->popupErrors, ['content' => 1]),
            in_array($property, ['popupButton', 'popupUrl'], true) => $this->popupErrors = array_diff_key($this->popupErrors, ['button_text' => 1, 'redirect_url' => 1]),
            $property === 'popupBusinessIds' => $this->popupErrors = array_diff_key($this->popupErrors, ['business_ids' => 1]),
            str_starts_with($property, 'emails.') => $this->clearEmailError((int) substr($property, 7)),
            default => null,
        };
    }

    private function clearEmailError(int $index): void
    {
        unset($this->emailErrors[$index]);
        $this->emailFormError = null;
    }

    public function openAnnouncement(): void
    {
        $value = Settings::announcement();
        $this->fill(['panel' => 'announcement', 'announcement' => SafeHtml::clean($value['announcement']), 'announcementStatus' => $value['status'], 'announcementError' => null]);
    }

    public function saveAnnouncement(): void
    {
        $text = SafeHtml::text(SafeHtml::clean($this->announcement));
        $this->announcementError = match (true) {
            $text === '' => 'Announcement text is required.',
            mb_strlen($text) > 5000 => 'Announcement cannot exceed 5000 characters.',
            default => null,
        };
        if ($this->announcementError) {
            return;
        }
        try {
            Settings::saveAnnouncement(auth('admin')->user(), $this->announcement, $this->announcementStatus);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->toast('success', 'Announcement saved successfully.');
        $this->panel = null;
    }

    public function openPopup(string $key): void
    {
        if (! isset(Settings::POPUPS[$key])) {
            return;
        }
        $popup = Settings::popup($key);
        $this->fill([
            'panel' => $key, 'popupTitle' => (string) $popup['title'], 'popupContent' => (string) $popup['content'], 'popupButton' => (string) $popup['button_text'],
            'popupUrl' => (string) $popup['redirect_url'], 'popupBusinessIds' => array_values($popup['business_ids'] ?? []), 'popupErrors' => [],
        ]);
    }

    public function savePopup(): void
    {
        if (! isset(Settings::POPUPS[$this->panel])) {
            return;
        }
        $business = $this->panel === 'business_notice_popup';
        $title = trim($this->popupTitle);
        $text = SafeHtml::text(SafeHtml::clean($this->popupContent));
        $button = trim($this->popupButton);
        $url = trim($this->popupUrl);
        $errors = [];
        if ($business && ! $this->popupBusinessIds) {
            $errors['business_ids'] = 'Select at least one business.';
        }
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($title) > 150) {
            $errors['title'] = 'Title cannot exceed 150 characters.';
        }
        if ($text === '') {
            $errors['content'] = 'Content is required.';
        } elseif (mb_strlen($text) > 5000) {
            $errors['content'] = 'Content cannot exceed 5000 characters.';
        }
        if ($url !== '' && $button === '') {
            $errors['button_text'] = 'Enter button text for the redirect URL.';
        }
        if (mb_strlen($button) > 80) {
            $errors['button_text'] = 'Button text cannot exceed 80 characters.';
        }
        if ($button !== '' && $url === '') {
            $errors['redirect_url'] = 'Enter a redirect URL for the button.';
        }
        if ($url !== '' && (! Settings::validUrl($url) || strlen($url) > 2048)) {
            $errors['redirect_url'] = 'Enter a valid http or https redirect URL.';
        }
        $this->popupErrors = $errors;
        if ($errors) {
            return;
        }
        try {
            Settings::savePopup(auth('admin')->user(), $this->panel, [
                'title' => $title, 'content' => $this->popupContent, 'button_text' => $button, 'redirect_url' => $url,
                'business_ids' => array_values(array_map('intval', $this->popupBusinessIds)),
            ]);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->toast('success', ucfirst(Settings::POPUPS[$this->panel]).' saved successfully.');
        $this->panel = null;
    }

    public function openEmails(): void
    {
        $value = Settings::contactEmails();
        $shown = $value['emails'] ?: ($value['fallback'] ? [$value['fallback']] : []);
        $this->fill(['panel' => 'contact', 'emails' => $shown ?: [''], 'emailErrors' => [], 'emailFormError' => null]);
    }

    public function addEmail(): void
    {
        if (count($this->emails) < 10) {
            $this->emails[] = '';
            $this->emailFormError = null;
        }
    }

    public function removeEmail(int $index): void
    {
        if (count($this->emails) > 1) {
            array_splice($this->emails, $index, 1);
            $this->emailErrors = [];
        }
    }

    public function saveEmails(): void
    {
        $errors = [];
        $seen = [];
        foreach ($this->emails as $index => $value) {
            $email = mb_strtolower(trim((string) $value));
            if ($email === '') {
                continue;
            }
            if (! preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email) || mb_strlen($email) > 150) {
                $errors[$index] = 'Please enter a valid email address.';
            } elseif (isset($seen[$email])) {
                $errors[$index] = 'This email is already added.';
            }
            $seen[$email] = true;
        }
        $this->emailErrors = $errors;
        $emails = array_keys($seen);
        if (! $emails) {
            $this->emailFormError = 'Add at least one email address.';

            return;
        }
        if ($errors) {
            return;
        }
        try {
            Settings::saveContactEmails(auth('admin')->user(), $emails);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->toast('success', 'Contact emails saved successfully.');
        $this->panel = null;
    }

    public function closePanel(): void
    {
        $this->panel = null;
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $contact = Settings::contactEmails();

        return view('livewire.admin.system-settings', [
            'announcementValue' => Settings::announcement(),
            'popups' => ['notice_popup' => Settings::popup('notice_popup'), 'business_notice_popup' => Settings::popup('business_notice_popup')],
            'specifications' => AppSpecification::orderBy('sortOrder')->orderBy('id')->get(['id', 'key', 'value']),
            'faqCount' => WebsiteFaq::count(),
            'faqs' => WebsiteFaq::orderBy('sortOrder')->orderBy('id')->limit(3)->get(['id', 'question']),
            'logoCount' => SiteLogo::count(),
            'activeLogo' => SiteLogo::where('status', 1)->orderByDesc('updatedAt')->orderByDesc('id')->first(),
            'contactShown' => $contact['emails'] ?: ($contact['fallback'] ? [$contact['fallback']] : []),
            'businessOptions' => $this->panel === 'business_notice_popup' ? Settings::businessOptions() : [],
        ])->title(__('Capel - System Settings'));
    }
}
