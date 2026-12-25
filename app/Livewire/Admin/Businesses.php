<?php

namespace App\Livewire\Admin;

use App\Models\Business;
use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\Businesses as BusinessService;
use App\Services\Business\BusinessDetails;
use App\Services\Business\BusinessDetailsError;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('layouts::admin')]
class Businesses extends Component
{
    private const FIELDS = [...BusinessDetails::FIELDS, 'phone'];

    public string $search = '';

    public string $status = 'all';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $businessType = '';

    public string $email = '';

    public string $ownerName = '';

    public string $phone = '';

    public string $panNumber = '';

    public string $gstNumber = '';

    public string $fssaiNumber = '';

    public string $address = '';

    public string $state = '';

    public string $city = '';

    public string $pincode = '';

    public int $formStatus = 1;

    #[Locked]
    public ?array $confirm = null;

    private function actor(): User
    {
        return auth('admin')->user();
    }

    private function allowed(string $permission, string $message): bool
    {
        if ($this->actor()->can($permission)) {
            return true;
        }
        $this->toast('error', $message);

        return false;
    }

    public function updated(string $property): void
    {
        $this->resetErrorBag($property);
        if ($property === 'search') {
            $this->page = 1;
        }
    }

    public function updatedState(): void
    {
        $this->city = '';
        $this->resetErrorBag(['state', 'city']);
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, BusinessService::SORTS, true)) {
            return;
        }
        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
        $this->page = 1;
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
        if ($this->allowed('businesses.create', 'You do not have permission to create businesses')) {
            $this->fill(array_fill_keys(self::FIELDS, '') + ['editingId' => null, 'formStatus' => 1, 'drawer' => true]);
            $this->resetErrorBag();
        }
    }

    public function edit(int $id): void
    {
        if (! $this->allowed('businesses.update', 'You do not have permission to update businesses')) {
            return;
        }
        try {
            $business = BusinessService::find($id);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->fill(BusinessService::values($business) + ['editingId' => $business->id, 'drawer' => true]);
        $this->resetErrorBag();
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function save(): void
    {
        $permission = $this->editingId ? ['businesses.update', 'You do not have permission to update businesses'] : ['businesses.create', 'You do not have permission to create businesses'];
        if (! $this->allowed(...$permission)) {
            return;
        }
        $this->resetErrorBag();
        foreach (BusinessService::check($this->only(self::FIELDS)) as $field => $message) {
            $this->addError($field, $message);
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }
        try {
            $this->editingId
                ? BusinessService::update($this->actor(), $this->editingId, $this->only(self::FIELDS), $this->formStatus)
                : BusinessService::create($this->actor(), $this->only(self::FIELDS), $this->formStatus);
        } catch (BusinessDetailsError $e) {
            $this->toast('error', $e->getMessage());
            if ($e->field) {
                $this->addError($e->field, $e->getMessage());
            }

            return;
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->toast('error', 'Unable to process request. Please check your connection.');

            return;
        }
        $this->toast('success', $this->editingId ? 'Business updated successfully' : 'Business created successfully');
        $this->drawer = false;
    }

    public function askToggle(int $id): void
    {
        if (! $this->allowed('businesses.update', 'You do not have permission to update businesses')) {
            return;
        }
        $business = Business::find($id);
        if ($business) {
            $this->confirm = ['kind' => $business->status === 1 ? 'block' : 'unblock', 'id' => $business->id, 'name' => $business->name];
        }
    }

    public function toggle(): void
    {
        if (! $this->confirm || ! in_array($this->confirm['kind'], ['block', 'unblock'], true) || ! $this->allowed('businesses.update', 'You do not have permission to update businesses')) {
            return;
        }
        try {
            $business = BusinessService::toggle($this->actor(), $this->confirm['id']);
            $this->toast('success', __('Business marked as :status successfully', ['status' => __($business->status === 1 ? 'active' : 'inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    public function askDelete(int $id): void
    {
        if (! $this->allowed('businesses.delete', 'You do not have permission to delete businesses')) {
            return;
        }
        $business = Business::find($id);
        if ($business) {
            $this->confirm = ['kind' => 'delete', 'id' => $business->id, 'name' => $business->name];
        }
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'delete' || ! $this->allowed('businesses.delete', 'You do not have permission to delete businesses')) {
            return;
        }
        try {
            $business = BusinessService::delete($this->actor(), $this->confirm['id']);
            $this->toast('success', __('Business \':name\' deleted successfully.', ['name' => $business->name]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    #[Computed]
    public function locations(): array
    {
        return BusinessDetails::locations();
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $load = fn () => BusinessService::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }

        return view('livewire.admin.businesses', $result + [
            'actor' => $this->actor(),
            'totalPages' => $totalPages,
            'editing' => $this->drawer && $this->editingId ? Business::find($this->editingId) : null,
            'types' => BusinessDetails::TYPES,
            'states' => $this->drawer ? array_keys($this->locations) : [],
            'cities' => $this->drawer ? ($this->locations[$this->state] ?? []) : [],
        ])->title(__('Capel - Businesses'));
    }
}
