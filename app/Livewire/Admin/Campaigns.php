<?php

namespace App\Livewire\Admin;

use App\Models\EmailCampaign;
use App\Services\Admin\AdminError;
use App\Services\Admin\Campaigns as CampaignService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Campaigns')]
class Campaigns extends Component
{
    public string $search = '';

    public string $status = '';

    public string $sort = 'createdAt';

    public string $direction = 'desc';

    public int $page = 1;

    #[Locked]
    public ?array $confirm = null;

    #[Locked]
    public string $notice = '';

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, CampaignService::STATUSES, true) ? $status : '';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, ['subject', 'status', 'createdAt'], true)) {
            $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $field;
            $this->page = 1;
        }
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function askCancel(int $id): void
    {
        $campaign = auth('admin')->user()->can('subscribers.campaign') ? EmailCampaign::where('status', 'scheduled')->find($id, ['id', 'subject']) : null;
        $this->confirm = $campaign ? ['id' => $campaign->id, 'subject' => $campaign->subject] : null;
    }

    public function closeConfirm(): void
    {
        $this->confirm = null;
    }

    public function cancelCampaign(): void
    {
        $actor = auth('admin')->user();
        if (! $this->confirm || ! $actor->can('subscribers.campaign')) {
            return;
        }
        $this->notice = '';
        try {
            CampaignService::cancel($actor, $this->confirm['id']);
        } catch (AdminError $e) {
            $this->notice = $e->getMessage();
        }
        $this->confirm = null;
    }

    public function render()
    {
        $result = CampaignService::page($this->search, $this->status, $this->sort, $this->direction, $this->page);
        $this->page = $result['page'];

        return view('livewire.admin.campaigns', $result + [
            'canSend' => auth('admin')->user()->can('subscribers.campaign'),
            'query' => mb_substr(trim($this->search), 0, 150),
            'sending' => $result['rows']->contains('status', 'sending'),
        ]);
    }
}
