<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\BulkStatus;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\Categories as CategoryService;
use App\Services\Admin\Subcategories as SubcategoryService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class Subcategories extends Component
{
    use BulkStatus;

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

    public string $categoryId = '';

    public int $formStatus = 1;

    public array $fieldErrors = [];

    #[Locked]
    public ?array $confirm = null;

    private function actor(): User
    {
        return auth('admin')->user();
    }

    protected function bulk(): array
    {
        return [
            'model' => Subcategory::class, 'service' => SubcategoryService::class,
            'permission' => 'subcategories.update', 'denied' => 'You do not have permission to update subcategories',
            'none' => 'Please select at least one subcategory.',
            'done' => ':count subcategory marked as :status successfully|:count subcategories marked as :status successfully',
            'same' => 'All selected subcategories are already :status.',
        ];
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
        unset($this->fieldErrors[$property]);
        if ($property === 'search') {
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
        if (! in_array($field, SubcategoryService::SORTS, true)) {
            return;
        }
        $this->direction = $this->sort === $field && $this->direction === 'desc' ? 'asc' : 'desc';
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
        if ($this->allowed('subcategories.create', 'You do not have permission to create subcategories')) {
            $this->fill(['editingId' => null, 'name' => '', 'categoryId' => '', 'formStatus' => 1, 'fieldErrors' => [], 'drawer' => true]);
        }
    }

    public function edit(int $id): void
    {
        if (! $this->allowed('subcategories.update', 'You do not have permission to update subcategories')) {
            return;
        }
        try {
            $subcategory = SubcategoryService::find($id);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->fill(['editingId' => $subcategory->id, 'name' => $subcategory->name, 'categoryId' => (string) $subcategory->category_id, 'formStatus' => $subcategory->status, 'fieldErrors' => [], 'drawer' => true]);
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function save(): void
    {
        $permission = $this->editingId ? ['subcategories.update', 'You do not have permission to update subcategories'] : ['subcategories.create', 'You do not have permission to create subcategories'];
        if (! $this->allowed(...$permission)) {
            return;
        }
        $name = trim($this->name);
        $this->fieldErrors = array_filter([
            'categoryId' => (int) $this->categoryId < 1 ? 'Please select a category.' : null,
            'name' => match (true) {
                $name === '' => 'Subcategory name is required.',
                mb_strlen($name) < 2 => 'Subcategory name must be at least 2 characters long.',
                mb_strlen($name) > 100 => 'Subcategory name cannot exceed 100 characters.',
                default => null,
            },
        ]);
        if ($this->fieldErrors) {
            return;
        }
        try {
            SubcategoryService::save($this->actor(), $this->editingId, $name, (int) $this->categoryId, $this->formStatus);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
            $message = strtolower($e->getMessage());
            if (str_contains($message, 'already exists') || str_contains($message, 'name')) {
                $this->fieldErrors['name'] = $e->getMessage();
            }

            return;
        }
        $this->toast('success', $this->editingId ? 'Subcategory updated successfully' : 'Subcategory created successfully');
        $this->drawer = false;
    }

    public function askToggle(int $id): void
    {
        if (! $this->allowed('subcategories.update', 'You do not have permission to update subcategories')) {
            return;
        }
        $subcategory = Subcategory::find($id);
        if ($subcategory) {
            $this->confirm = ['kind' => 'status', 'id' => $subcategory->id, 'name' => $subcategory->name, 'activate' => $subcategory->status !== 1];
        }
    }

    public function toggle(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'status' || ! $this->allowed('subcategories.update', 'You do not have permission to update subcategories')) {
            return;
        }
        try {
            $subcategory = SubcategoryService::toggle($this->actor(), $this->confirm['id']);
            $this->toast('success', __('Subcategory marked as :status successfully', ['status' => __($subcategory->status === 1 ? 'active' : 'inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    public function askDelete(int $id): void
    {
        if (! $this->allowed('subcategories.delete', 'You do not have permission to delete subcategories')) {
            return;
        }
        $subcategory = Subcategory::find($id);
        if (! $subcategory) {
            $this->toast('error', 'Subcategory not found');

            return;
        }
        $products = SubcategoryService::productCount($subcategory->id);
        $this->confirm = ['kind' => $products > 0 ? 'products' : 'delete', 'id' => $subcategory->id, 'name' => $subcategory->name, 'count' => $products];
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'delete' || ! $this->allowed('subcategories.delete', 'You do not have permission to delete subcategories')) {
            return;
        }
        try {
            $subcategory = SubcategoryService::delete($this->actor(), $this->confirm['id']);
            $this->selected = array_values(array_diff($this->selected, [$subcategory->id]));
            $this->toast('success', __('Subcategory ":name" deleted successfully.', ['name' => $subcategory->name]));
            $this->confirm = null;
        } catch (AdminError $e) {
            $blocked = str_contains($e->getMessage(), 'product');
            $this->confirm = $blocked ? ['kind' => 'failed', 'id' => $this->confirm['id'], 'name' => $this->confirm['name'], 'message' => $e->getMessage()] : null;
            if (! $blocked) {
                $this->toast('error', $e->getMessage());
            }
        }
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $load = fn () => SubcategoryService::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }

        return view('livewire.admin.subcategories', $result + [
            'actor' => $this->actor(),
            'totalPages' => $totalPages,
            'categories' => $this->drawer ? CategoryService::options() : [],
        ])->title(__('Capel - Subcategories'));
    }
}
