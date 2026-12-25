<?php

namespace App\Livewire\Admin;

use App\Models\AppSpecification;
use App\Services\Admin\AdminError;
use App\Services\Admin\AppSpecifications as SpecificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class AppSpecifications extends Component
{
    public string $search = '';

    public string $sort = 'sortOrder';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public string $key = '';

    public string $value = '';

    public string $sortOrder = '';

    public array $fieldErrors = [];

    public ?string $formError = null;

    #[Locked]
    public ?array $confirm = null;

    public function updated(string $property): void
    {
        unset($this->fieldErrors[$property]);
        if ($property === 'search') {
            $this->page = 1;
        }
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, SpecificationService::SORTS, true)) {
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
        $this->fill(['editingId' => null, 'key' => '', 'value' => '', 'sortOrder' => (string) (AppSpecification::count() + 1), 'fieldErrors' => [], 'formError' => null, 'drawer' => true]);
    }

    public function edit(int $id): void
    {
        $specification = AppSpecification::find($id);
        if ($specification) {
            $this->fill(['editingId' => $specification->id, 'key' => $specification->key, 'value' => $specification->value, 'sortOrder' => (string) $specification->sortOrder, 'fieldErrors' => [], 'formError' => null, 'drawer' => true]);
        }
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function save(): void
    {
        $count = AppSpecification::count();
        $max = $this->editingId ? $count : $count + 1;
        $key = trim($this->key);
        $order = trim($this->sortOrder);
        $this->formError = null;
        $this->fieldErrors = array_filter([
            'key' => $key === '' ? 'Key is required.' : (mb_strlen($key) > 100 ? 'Key cannot exceed 100 characters.' : null),
            'sortOrder' => $order === '' ? 'Sort Order is required.' : (! preg_match('/^\d+$/', $order) || (int) $order < 1 || (int) $order > $max ? "Enter a whole number between 1 and {$max}." : null),
        ]);
        if ($this->fieldErrors) {
            return;
        }
        try {
            SpecificationService::save(auth('admin')->user(), $this->editingId, $key, trim($this->value), (int) $order);
        } catch (AdminError $e) {
            $this->formError = $e->getMessage();

            return;
        }
        $this->toast('success', $this->editingId ? 'App specification updated successfully.' : 'App specification created successfully.');
        $this->drawer = false;
    }

    public function askDelete(int $id): void
    {
        $specification = AppSpecification::find($id);
        if ($specification) {
            $this->confirm = ['id' => $specification->id, 'name' => $specification->key];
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
            SpecificationService::delete(auth('admin')->user(), $this->confirm['id']);
            $this->toast('success', 'App specification deleted successfully.');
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
        $result = SpecificationService::page(trim($this->search), $this->sort, $this->direction, $this->page, $this->perPage);
        $this->page = $result['page'];

        return view('livewire.admin.app-specifications', $result)->title(__('Capel - App Specifications'));
    }
}
