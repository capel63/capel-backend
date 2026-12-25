<?php

namespace App\Livewire\Admin;

use App\Models\EmailCampaign;
use App\Services\Admin\AdminError;
use App\Services\Admin\Campaigns;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Campaign Details')]
class CampaignDetail extends Component
{
    #[Locked]
    public ?int $campaignId = null;

    #[Locked]
    public string $error = '';

    #[Locked]
    public bool $confirming = false;

    public function mount(string $id): void
    {
        if (! ctype_digit($id) || (int) $id < 1 || strlen($id) > 15) {
            $this->error = 'Invalid campaign.';

            return;
        }
        $this->campaignId = (int) $id;
    }

    public function askCancel(): void
    {
        $this->confirming = auth('admin')->user()->can('subscribers.campaign');
    }

    public function closeConfirm(): void
    {
        $this->confirming = false;
    }

    public function cancelCampaign(): void
    {
        $actor = auth('admin')->user();
        $this->confirming = false;
        if (! $actor->can('subscribers.campaign') || ! $this->campaignId) {
            return;
        }
        try {
            Campaigns::cancel($actor, $this->campaignId);
            $this->error = '';
        } catch (AdminError $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        $campaign = $this->campaignId ? EmailCampaign::find($this->campaignId) : null;

        return view('livewire.admin.campaign-detail', [
            'campaign' => $campaign,
            'html' => $campaign ? Campaigns::preview(Campaigns::fields($campaign)) : '',
            'canSend' => auth('admin')->user()->can('subscribers.campaign'),
        ]);
    }
}
