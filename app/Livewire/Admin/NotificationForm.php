<?php

namespace App\Livewire\Admin;

use App\Models\PushNotification;
use App\Services\Admin\AdminError;
use App\Services\Admin\Notifications;
use App\Services\Firebase\Messaging;
use App\Support\RichText;
use App\Support\WebImage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
class NotificationForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $notificationId = null;

    #[Locked]
    public bool $viewOnly = false;

    #[Locked]
    public string $key = '';

    #[Locked]
    public string $loadError = '';

    #[Locked]
    public ?int $productId = null;

    public string $title = '';

    public string $message = '';

    public string $mode = 'NOW';

    public string $date = '';

    public $photo = null;

    #[Locked]
    public bool $imageRemoved = false;

    public string $ctaText = '';

    public string $ctaType = '';

    public string $ctaLink = '';

    public string $ctaProductId = '';

    public string $ctaCategoryId = '';

    public array $fieldErrors = [];

    public function mount(?string $notificationId = null, bool $viewOnly = false): void
    {
        $this->viewOnly = $viewOnly;
        $this->key = (string) Str::uuid();
        if ($notificationId === null) {
            return;
        }
        if (! ctype_digit($notificationId) || strlen($notificationId) > 10) {
            $this->loadError = 'Notification not found.';

            return;
        }
        $this->notificationId = (int) $notificationId;
        $item = PushNotification::find($this->notificationId);
        if (! $item) {
            $this->loadError = 'Notification not found.';

            return;
        }
        [$type, $id] = Notifications::parseCta($item->cta_link);
        $this->fill([
            'title' => (string) $item->title, 'message' => (string) $item->message_html, 'mode' => $item->scheduled_at ? 'SCHEDULE' : 'NOW',
            'date' => $item->scheduled_at ? $item->scheduled_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i') : '',
            'productId' => $item->product_id, 'ctaText' => (string) $item->cta_text, 'ctaType' => $type,
            'ctaProductId' => $type === 'product' ? (string) $id : '', 'ctaCategoryId' => $type === 'category' ? (string) $id : '',
            'ctaLink' => $type === 'custom' ? (string) $item->cta_link : '',
        ]);
    }

    private function notification(): ?PushNotification
    {
        return $this->notificationId && $this->loadError === '' ? Notifications::find($this->notificationId) : null;
    }

    private function canEdit(?PushNotification $item): bool
    {
        $actor = auth('admin')->user();

        return ! $this->viewOnly && Notifications::editable($item) && $actor->can($this->notificationId ? 'notifications.update' : 'notifications.create');
    }

    public function updated(string $property): void
    {
        $clear = [
            'title' => ['title'], 'message' => [], 'date' => ['date'], 'ctaText' => ['cta_text', 'cta_link'], 'ctaType' => ['cta_type', 'cta_link'],
            'ctaLink' => ['cta_link', 'cta_text'], 'ctaProductId' => ['cta_link', 'cta_text'], 'ctaCategoryId' => ['cta_link', 'cta_text'],
        ][$property] ?? [];
        if ($property === 'message' && trim(str_replace('&nbsp;', ' ', strip_tags($this->message))) !== '') {
            $clear = ['message'];
        }
        foreach ($clear as $field) {
            unset($this->fieldErrors[$field]);
        }
    }

    public function updatedPhoto(): void
    {
        if (! $this->photo instanceof TemporaryUploadedFile) {
            return;
        }
        $error = ! in_array($this->photo->getMimeType(), ['image/png', 'image/jpeg', 'image/webp'], true) ? 'Choose a PNG, JPEG or WebP image.'
            : ($this->photo->getSize() > 4 * 1024 * 1024 ? 'Image size cannot exceed 4 MB.' : null);
        if ($error) {
            $this->photo = null;
            $this->fieldErrors['image'] = $error;

            return;
        }
        $this->imageRemoved = false;
        unset($this->fieldErrors['image']);
    }

    public function removePhoto(): void
    {
        $this->photo = null;
        $this->imageRemoved = true;
        unset($this->fieldErrors['image']);
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'SCHEDULE' ? 'SCHEDULE' : 'NOW';
    }

    private function resolvedCta(): string
    {
        return Notifications::ctaLink($this->ctaType, (int) $this->ctaProductId ?: null, (int) $this->ctaCategoryId ?: null, $this->ctaLink);
    }

    private function validateForm(string $action): bool
    {
        $errors = [];
        $title = trim($this->title);
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($title) < 2) {
            $errors['title'] = 'Title must be at least 2 characters.';
        } elseif (mb_strlen($title) > 150) {
            $errors['title'] = 'Title cannot exceed 150 characters.';
        }
        if (trim(str_replace('&nbsp;', ' ', preg_replace('/<[^>]*>/', '', $this->message))) === '') {
            $errors['message'] = 'Message is required.';
        }
        if ($action === 'schedule') {
            if ($this->date === '') {
                $errors['date'] = 'Scheduled date and time is required.';
            } else {
                try {
                    Notifications::scheduleTime($this->date);
                } catch (AdminError) {
                    $errors['date'] = 'Please select a future date and time.';
                }
            }
        }
        $text = trim($this->ctaText);
        $link = $this->resolvedCta();
        if ($text !== '' && $this->ctaType === '') {
            $errors['cta_type'] = 'Select a button type.';
        } elseif ($text !== '' && $link === '') {
            $errors['cta_link'] = match ($this->ctaType) {
                'product' => 'Select a product for the button.',
                'category' => 'Select a category for the button.',
                default => 'Button link is required when button text is added.',
            };
        } elseif ($link !== '' && $text === '') {
            $errors['cta_text'] = 'Button text is required when button link is added.';
        }
        if (mb_strlen($text) > 40) {
            $errors['cta_text'] = 'Button text cannot exceed 40 characters.';
        }
        if ($link !== '' && (mb_strlen($link) > 500 || ! filter_var($link, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $link))) {
            $errors['cta_link'] = 'Enter a valid http or https URL.';
        }
        $this->fieldErrors = $errors;

        return $errors === [];
    }

    public function save(string $action): void
    {
        $actor = auth('admin')->user();
        $item = $this->notification();
        $action = in_array($action, ['draft', 'send', 'schedule'], true) ? $action : 'draft';
        $canEdit = $this->canEdit($item);
        $canDispatch = ! $this->viewOnly && (Notifications::editable($item) || $item?->status === 'PAUSED');
        if ($action === 'draft' ? ! $canEdit : (! $canDispatch || ! $actor->can($action === 'send' ? 'notifications.send' : 'notifications.schedule'))) {
            return;
        }
        if (! Messaging::configured()) {
            $this->toast('error', 'Firebase is not configured. Please complete Firebase setup before creating notifications.');

            return;
        }
        if (! $this->validateForm($action)) {
            return;
        }
        try {
            $id = $this->notificationId;
            if ($canEdit) {
                $input = ['title' => $this->title, 'message_html' => $this->message, 'product_id' => $this->productId, 'cta_text' => trim($this->ctaText), 'cta_link' => $this->resolvedCta()];
                $photo = $this->photo instanceof TemporaryUploadedFile ? $this->photo : null;
                $id = $id
                    ? Notifications::update($actor, $id, $input, $photo, $this->imageRemoved)->id
                    : Notifications::create($actor, $input, $this->key, $photo)->id;
            }
            if ($action !== 'draft') {
                Notifications::dispatch($actor, $id, $action === 'schedule' ? Notifications::scheduleTime($this->date) : null);
            }
        } catch (AdminError $e) {
            if ($e->field && in_array($e->field, ['title', 'message', 'date', 'cta_text', 'cta_link', 'image'], true)) {
                $this->fieldErrors[$e->field] = $e->getMessage();
            }
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->redirect('/admin/notifications', navigate: true);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $item = $this->notification();
        $actor = auth('admin')->user();
        $preview = $this->photo instanceof TemporaryUploadedFile ? $this->photo->temporaryUrl() : ($this->imageRemoved ? null : WebImage::url($item?->image));
        $heading = $this->viewOnly ? 'Capel - View Notification' : ($this->notificationId ? 'Capel - Edit Notification' : 'Capel - New Notification');

        return view('livewire.admin.notification-form', [
            'item' => $item,
            'actor' => $actor,
            'canEdit' => $this->canEdit($item),
            'canDispatch' => ! $this->viewOnly && (Notifications::editable($item) || $item?->status === 'PAUSED'),
            'firebaseReady' => Messaging::configured(),
            'imagePreview' => $preview,
            'resolvedCta' => $this->resolvedCta(),
            'products' => $this->viewOnly ? [] : $this->withCurrent(Notifications::productOptions(), (int) $this->ctaProductId, 'Product #'),
            'categories' => $this->viewOnly ? [] : $this->withCurrent(Notifications::categoryOptions(), (int) $this->ctaCategoryId, 'Category #'),
            'messageHtml' => $this->viewOnly ? RichText::clean($this->message) : '',
            'firebaseIssue' => $this->viewOnly && $item ? Messaging::issue() : null,
        ])->title(__($heading));
    }

    private function withCurrent(array $options, int $id, string $label): array
    {
        if ($id && ! isset($options[$id])) {
            $options[$id] = $label.$id;
        }

        return $options;
    }
}
