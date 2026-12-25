<?php

namespace App\Livewire\Admin;

use App\Models\DeliveryRange;
use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\DeliveryRanges as RangeService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class DeliveryRanges extends Component
{
    public string $search = '';

    public string $status = 'all';

    public string $sort = 'from_km';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public string $fromKm = '';

    public string $toKm = '';

    public int $formStatus = 1;

    public array $fieldErrors = [];

    public ?string $formError = null;

    #[Locked]
    public ?array $confirm = null;

    private function actor(): User
    {
        return auth('admin')->user();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['fromKm', 'toKm'], true)) {
            $field = $property === 'fromKm' ? 'from_km' : 'to_km';
            unset($this->fieldErrors[$field]);
            if (($this->fieldErrors['to_km'] ?? null) === 'To (km) must be greater than From (km).') {
                unset($this->fieldErrors['to_km']);
            }
            $this->formError = null;
        }
        if ($property === 'search') {
            $this->search = substr($this->search, 0, 5);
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
        if (in_array($field, ['id', 'from_km', 'status'], true)) {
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
        if ($this->actor()->can('delivery_ranges.create')) {
            $this->fill(['editingId' => null, 'fromKm' => (string) (int) (DeliveryRange::max('to_km') ?? 0), 'toKm' => '', 'formStatus' => 1, 'fieldErrors' => [], 'formError' => null, 'drawer' => true]);
        }
    }

    public function edit(int $id): void
    {
        $range = $this->actor()->can('delivery_ranges.update') ? DeliveryRange::find($id) : null;
        if ($range) {
            $this->fill(['editingId' => $range->id, 'fromKm' => (string) $range->from_km, 'toKm' => (string) $range->to_km, 'formStatus' => $range->status, 'fieldErrors' => [], 'formError' => null, 'drawer' => true]);
        }
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function save(): void
    {
        if (! $this->actor()->can($this->editingId ? 'delivery_ranges.update' : 'delivery_ranges.create')) {
            return;
        }
        $check = function (string $label, string $value): ?string {
            if (trim($value) === '') {
                return "{$label} is required.";
            }

            return preg_match('/^\d+$/', trim($value)) && (int) $value <= RangeService::MAX_KM ? null : "{$label} must be a whole number between 0 and ".RangeService::MAX_KM.'.';
        };
        $errors = array_filter(['from_km' => $check('From (km)', $this->fromKm), 'to_km' => $check('To (km)', $this->toKm)]);
        if (! $errors && (int) $this->toKm <= (int) $this->fromKm) {
            $errors['to_km'] = 'To (km) must be greater than From (km).';
        }
        $this->fieldErrors = $errors;
        $this->formError = null;
        if ($errors) {
            return;
        }
        try {
            RangeService::save($this->actor(), $this->editingId, (int) $this->fromKm, (int) $this->toKm, $this->formStatus);
        } catch (AdminError $e) {
            $this->formError = $e->getMessage();

            return;
        }
        $this->toast('success', $this->editingId ? 'Delivery range updated successfully.' : 'Delivery range created successfully.');
        $this->drawer = false;
    }

    public function toggle(int $id): void
    {
        if (! $this->actor()->can('delivery_ranges.update')) {
            return;
        }
        try {
            $range = RangeService::toggle($this->actor(), $id);
            $this->toast('success', __('Delivery range marked as :status successfully.', ['status' => __($range->status === 1 ? 'active' : 'inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDelete(int $id): void
    {
        $range = $this->actor()->can('delivery_ranges.delete') ? DeliveryRange::find($id) : null;
        if ($range) {
            $this->confirm = ['id' => $range->id, 'name' => "{$range->from_km} - {$range->to_km} km"];
        }
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || ! $this->actor()->can('delivery_ranges.delete')) {
            return;
        }
        try {
            RangeService::delete($this->actor(), $this->confirm['id']);
            $this->toast('success', 'Delivery range deleted successfully.');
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
        $result = RangeService::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $this->page = $result['page'];

        return view('livewire.admin.delivery-ranges', $result + ['actor' => $this->actor()])->title(__('Capel - Delivery Ranges'));
    }
}
