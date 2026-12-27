<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\EditsPopup;
use App\Models\BusinessNoticePopup;
use App\Services\Admin\AdminError;
use App\Services\Admin\BusinessNoticePopups as PopupService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class BusinessNoticePopups extends Component
{
    use EditsPopup;

    public string $search = '';

    public string $status = 'all';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public array $popupBusinessIds = [];

    public int $formStatus = 1;

    public ?string $formError = null;

    #[Locked]
    public ?array $confirm = null;

    public function updated(string $property): void
    {
        $this->clearPopupError(Str::before($property, '.'));
        if ($property === 'search') {
            $this->search = mb_substr($this->search, 0, 150);
            $this->page = 1;
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, PopupService::SORTS, true)) {
            $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $field;
            $this->page = 1;
        }
    }

    public function setPerPage(int $size): void
    {
        $this->perPage = in_array($size, [10, 25, 50, 100], true) ? $size : 10;
        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function create(): void
    {
        $this->fill(['editingId' => null, 'popupTitle' => '', 'popupContent' => '', 'popupButton' => '', 'popupUrl' => '', 'popupBusinessIds' => [],
            'formStatus' => 1, 'popupErrors' => [], 'formError' => null, 'drawer' => true]);
    }

    public function edit(int $id): void
    {
        $popup = BusinessNoticePopup::find($id);
        if ($popup) {
            $this->fill(['editingId' => $popup->id, 'popupTitle' => $popup->title, 'popupContent' => $popup->content, 'popupButton' => (string) $popup->button_text, 'popupUrl' => (string) $popup->redirect_url,
                'popupBusinessIds' => $popup->businesses()->pluck('businesses.id')->all(), 'formStatus' => $popup->status, 'popupErrors' => [], 'formError' => null, 'drawer' => true]);
        }
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function save(): void
    {
        $this->formError = null;
        $this->popupErrors = $this->popupFieldErrors() + ($this->popupBusinessIds ? [] : ['business_ids' => 'Select at least one business.']);
        if ($this->popupErrors) {
            return;
        }
        try {
            PopupService::save(auth('admin')->user(), $this->editingId, $this->popupInput(), array_values(array_map('intval', $this->popupBusinessIds)), $this->formStatus);
        } catch (AdminError $e) {
            $this->formError = $e->getMessage();

            return;
        }
        $this->toast('success', $this->editingId ? 'Popup updated successfully.' : 'Popup created successfully.');
        $this->drawer = false;
    }

    public function toggle(int $id): void
    {
        try {
            $popup = PopupService::toggle(auth('admin')->user(), $id);
            $this->toast('success', __('Popup marked as :status successfully.', ['status' => __($popup->status === 1 ? 'active' : 'inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDelete(int $id): void
    {
        $popup = BusinessNoticePopup::find($id);
        if ($popup) {
            $this->confirm = ['id' => $popup->id, 'name' => Str::limit($popup->title, 80, '…')];
        }
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm) {
            return;
        }
        try {
            PopupService::delete(auth('admin')->user(), $this->confirm['id']);
            $this->toast('success', 'Popup deleted successfully.');
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $result = PopupService::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $this->page = $result['page'];

        return view('livewire.admin.business-notice-popups', $result + ['businessOptions' => $this->drawer ? PopupService::businessOptions() : []])->title(__('Capel - Business Notice Popups'));
    }
}
