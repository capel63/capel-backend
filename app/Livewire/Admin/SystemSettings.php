<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\EditsPopup;
use App\Models\AppSpecification;
use App\Models\BusinessNoticePopup;
use App\Models\SiteLogo;
use App\Models\WebsiteFaq;
use App\Services\Admin\AdminError;
use App\Services\Admin\BusinessNoticePopups as PopupService;
use App\Services\Admin\Settings;
use App\Support\SafeHtml;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class SystemSettings extends Component
{
    use EditsPopup;

    #[Locked]
    public ?string $panel = null;

    public string $announcement = '';

    public int $announcementStatus = 1;

    public ?string $announcementError = null;

    public array $emails = [];

    public array $emailErrors = [];

    public ?string $emailFormError = null;

    public function updated(string $property): void
    {
        match (true) {
            $property === 'announcement' => $this->announcementError = null,
            str_starts_with($property, 'popup') => $this->clearPopupError($property),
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

    public function openPopup(): void
    {
        $popup = Settings::popup();
        $this->fill([
            'panel' => 'notice_popup', 'popupTitle' => (string) $popup['title'], 'popupContent' => (string) $popup['content'], 'popupButton' => (string) $popup['button_text'],
            'popupUrl' => (string) $popup['redirect_url'], 'popupErrors' => [],
        ]);
    }

    public function savePopup(): void
    {
        $this->popupErrors = $this->popupFieldErrors();
        if ($this->popupErrors) {
            return;
        }
        try {
            Settings::savePopup(auth('admin')->user(), $this->popupInput());
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->toast('success', 'Notice popup saved successfully.');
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
            'popup' => Settings::popup(),
            'businessPopupCounts' => PopupService::counts(),
            'businessPopups' => BusinessNoticePopup::withCount('businesses')->orderByDesc('id')->limit(3)->get(['id', 'title', 'status']),
            'specifications' => AppSpecification::orderBy('sortOrder')->orderBy('id')->get(['id', 'key', 'value']),
            'faqCount' => WebsiteFaq::count(),
            'faqs' => WebsiteFaq::orderBy('sortOrder')->orderBy('id')->limit(3)->get(['id', 'question']),
            'logoCount' => SiteLogo::count(),
            'activeLogo' => SiteLogo::where('status', 1)->orderByDesc('updatedAt')->orderByDesc('id')->first(),
            'contactShown' => $contact['emails'] ?: ($contact['fallback'] ? [$contact['fallback']] : []),
        ])->title(__('Capel - System Settings'));
    }
}
