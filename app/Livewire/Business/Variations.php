<?php

namespace App\Livewire\Business;

use App\Livewire\Business\Concerns\BusinessContext;
use App\Models\BusinessVariation;
use App\Services\Business\Variations as VariationService;
use App\Services\Business\VariationError;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Variations extends Component
{
    use BusinessContext;
    public string $search = '';

    public string $status = 'all';

    public string $sort = 'name';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    public ?int $editingId = null;

    public string $categoryId = '';

    public string $name = '';

    public array $values = [''];

    public int $formStatus = 1;

    public ?array $confirm = null;

    private function allowed(string $permission): bool
    {
        if ($this->actor()->can($permission)) {
            return true;
        }
        $this->toast('error', 'You do not have permission for this action.');

        return false;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, VariationService::SORTS, true)) {
            return;
        }
        if ($this->sort === $field) {
            $this->direction = $this->direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $field;
            $this->direction = $field === 'name' ? 'asc' : 'desc';
        }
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
        if (! $this->allowed('variations.create')) {
            return;
        }
        $this->fill(['editingId' => null, 'categoryId' => '', 'name' => '', 'values' => [''], 'formStatus' => 1]);
        $this->resetErrorBag();
        $this->drawer = true;
    }

    public function edit(int $id): void
    {
        if (! $this->allowed('variations.update')) {
            return;
        }
        $variation = BusinessVariation::where('business_id', $this->businessId())->with('values')->findOrFail($id);
        $this->fill([
            'editingId' => $variation->id,
            'categoryId' => (string) ($variation->category_id ?? ''),
            'name' => $variation->name,
            'values' => $variation->values->pluck('value')->all() ?: [''],
            'formStatus' => $variation->status,
        ]);
        $this->resetErrorBag();
        $this->drawer = true;
    }

    public function addValue(?int $after = null): void
    {
        if ($after !== null && trim((string) ($this->values[$after] ?? '')) === '') {
            return;
        }
        $this->values[] = '';
        $this->resetErrorBag('values');
        $this->dispatch('variation-value-added', index: count($this->values) - 1);
    }

    public function removeValue(int $index): void
    {
        unset($this->values[$index]);
        $this->values = array_values($this->values) ?: [''];
    }

    public function save(): void
    {
        if (! $this->allowed($this->editingId ? 'variations.update' : 'variations.create')) {
            return;
        }
        $this->resetErrorBag();
        $errors = VariationService::check($this->categoryId, $this->name, $this->values);
        foreach ($errors as $field => $message) {
            $this->addError($field, $message);
        }
        if ($errors) {
            return;
        }

        try {
            VariationService::save($this->businessId(), $this->editingId, (int) $this->categoryId, $this->name, $this->values, $this->formStatus === 1 ? 1 : 0);
        } catch (VariationError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }

        $this->toast('success', $this->editingId ? 'Variation updated successfully.' : 'Variation created successfully.');
        $this->drawer = false;
    }

    public function toggle(int $id): void
    {
        if (! $this->allowed('variations.update')) {
            return;
        }
        VariationService::toggle($this->businessId(), $id);
        $this->toast('success', 'Variation status updated successfully.');
    }

    public function askDelete(int $id): void
    {
        if (! $this->actor()->can('variations.delete')) {
            $this->toast('error', 'You do not have permission to delete variations.');

            return;
        }
        $variation = BusinessVariation::where('business_id', $this->businessId())->findOrFail($id);
        $inUse = (VariationService::inUseCounts([$id])[$id] ?? 0) > 0;
        $this->confirm = ['kind' => $inUse ? 'blocked' : 'delete', 'id' => $id, 'name' => $variation->name, 'message' => null];
    }

    public function delete(int $id): void
    {
        if (! $this->allowed('variations.delete')) {
            return;
        }
        try {
            VariationService::delete($this->businessId(), $id);
        } catch (VariationError $e) {
            $this->confirm = ['kind' => 'blocked', 'id' => $id, 'name' => $this->confirm['name'] ?? '', 'message' => $e->getMessage()];

            return;
        }
        $this->confirm = null;
        $this->toast('success', 'Variation deleted successfully.');
    }

    #[Computed]
    public function categories(): array
    {
        return VariationService::categories();
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $result = VariationService::page($this->businessId(), trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = VariationService::page($this->businessId(), trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        }

        $user = $this->actor();

        return view('livewire.business.variations', $result + [
            'totalPages' => $totalPages,
            'canCreate' => $user->can('variations.create'),
            'canUpdate' => $user->can('variations.update'),
            'canDelete' => $user->can('variations.delete'),
        ])->layout($this->panelLayout())->title(__('Capel - Variations'));
    }
}
