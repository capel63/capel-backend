<?php

namespace App\Livewire\Admin;

use App\Models\Subscriber;
use App\Services\Admin\AdminError;
use App\Services\Admin\Campaigns;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
#[Title('Capel - Send Campaign')]
class SendCampaign extends Component
{
    use WithFileUploads;

    public string $subject = '';

    public string $heading = '';

    public string $bodyHtml = '';

    public string $buttonText = '';

    public string $buttonUrl = '';

    public string $testEmail = '';

    public string $sendAt = '';

    public $editorImage = null;

    public array $fieldErrors = [];

    #[Locked]
    public string $preview = '';

    #[Locked]
    public ?array $confirm = null;

    public function updated(string $property): void
    {
        $clear = ['subject' => 'subject', 'bodyHtml' => 'bodyHtml', 'buttonText' => 'button', 'buttonUrl' => 'button'][$property] ?? null;
        if ($clear && ($clear !== 'bodyHtml' || Campaigns::plain($this->bodyHtml) !== '' || Campaigns::countImages($this->bodyHtml))) {
            unset($this->fieldErrors[$clear]);
        }
    }

    public function storeImage(): array
    {
        if (! auth('admin')->user()->can('subscribers.campaign') || ! $this->editorImage instanceof TemporaryUploadedFile) {
            return ['error' => __('Unable to upload the image.')];
        }
        try {
            return ['url' => Campaigns::storeImage($this->editorImage)];
        } catch (AdminError $e) {
            return ['error' => __($e->getMessage())];
        } finally {
            rescue(fn () => $this->editorImage->delete(), report: false);
            $this->editorImage = null;
        }
    }

    private function validated(): ?array
    {
        $found = [];
        if (mb_strlen(trim($this->subject)) < 3) {
            $found['subject'] = 'Subject must be 3 to 150 characters.';
        }
        if (Campaigns::plain($this->bodyHtml) === '' && ! Campaigns::countImages($this->bodyHtml)) {
            $found['bodyHtml'] = 'Message is required.';
        }
        if ((trim($this->buttonText) !== '') !== (trim($this->buttonUrl) !== '')) {
            $found['button'] = 'Enter both button text and a button link, or leave both blank.';
        } elseif (trim($this->buttonUrl) !== '' && ! preg_match('#^https?://\S+$#i', trim($this->buttonUrl))) {
            $found['button'] = 'Enter a valid http or https URL.';
        }
        $this->fieldErrors = $found;
        if ($found) {
            return null;
        }
        try {
            return Campaigns::read($this->only(['subject', 'heading', 'bodyHtml', 'buttonText', 'buttonUrl']));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return null;
        }
    }

    public function showPreview(): void
    {
        if (auth('admin')->user()->can('subscribers.campaign') && ($campaign = $this->validated())) {
            $this->preview = Campaigns::preview($campaign);
        }
    }

    public function closePreview(): void
    {
        $this->preview = '';
    }

    public function sendTest(): void
    {
        if (! auth('admin')->user()->can('subscribers.campaign') || ! ($campaign = $this->validated())) {
            return;
        }
        if (! preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', trim($this->testEmail))) {
            $this->toast('error', 'Please enter a valid email address.');

            return;
        }
        try {
            $this->toast('success', Campaigns::sendTest($campaign, $this->testEmail));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askSend(): void
    {
        if (! $this->validated()) {
            return;
        }
        try {
            $scheduled = Campaigns::scheduleTime($this->sendAt);
        } catch (AdminError) {
            $this->toast('error', 'Choose a time at least one minute from now.');

            return;
        }
        $this->confirm = ['scheduled' => $scheduled ? Campaigns::ist($scheduled) : null, 'subscribers' => Subscriber::count()];
    }

    public function closeConfirm(): void
    {
        $this->confirm = null;
    }

    public function send(): void
    {
        $actor = auth('admin')->user();
        $this->confirm = null;
        if (! $actor->can('subscribers.campaign') || ! ($campaign = $this->validated())) {
            return;
        }
        try {
            Campaigns::create($actor, $campaign, Campaigns::scheduleTime($this->sendAt));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->redirect('/admin/campaigns', navigate: true);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.admin.send-campaign', ['subscribers' => Subscriber::count()]);
    }
}
