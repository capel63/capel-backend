<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\BulkStatus;
use App\Models\Category;
use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\Categories as CategoryService;
use App\Services\Admin\ImageFiles;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
class Categories extends Component
{
    use BulkStatus, WithFileUploads;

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

    public int $formStatus = 1;

    public $photo = null;

    #[Locked]
    public bool $imageRemoved = false;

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
            'model' => Category::class, 'service' => CategoryService::class,
            'permission' => 'categories.update', 'denied' => 'You do not have permission to update categories',
            'none' => 'Please select at least one category.',
            'done' => ':count category marked as :status successfully|:count categories marked as :status successfully',
            'same' => 'All selected categories are already :status.',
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

    public function updatedPhoto(): void
    {
        $problem = $this->photo instanceof TemporaryUploadedFile ? ImageFiles::problem($this->photo) : 'Upload a PNG, JPEG or WebP image up to 4 MB.';
        if ($problem) {
            $this->photo = null;
            $this->toast('error', $problem);

            return;
        }
        $this->imageRemoved = false;
        unset($this->fieldErrors['image']);
    }

    public function removePhoto(): void
    {
        $this->photo = null;
        $this->imageRemoved = true;
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, CategoryService::SORTS, true)) {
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
        if ($this->allowed('categories.create', 'You do not have permission to create categories')) {
            $this->fill(['editingId' => null, 'name' => '', 'formStatus' => 1, 'photo' => null, 'imageRemoved' => false, 'fieldErrors' => [], 'drawer' => true]);
        }
    }

    public function edit(int $id): void
    {
        if (! $this->allowed('categories.update', 'You do not have permission to update categories')) {
            return;
        }
        try {
            $category = CategoryService::find($id);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->fill(['editingId' => $category->id, 'name' => $category->name, 'formStatus' => $category->status, 'photo' => null, 'imageRemoved' => false, 'fieldErrors' => [], 'drawer' => true]);
    }

    public function closeForm(): void
    {
        $this->fill(['drawer' => false, 'photo' => null]);
    }

    public function save(): void
    {
        $permission = $this->editingId ? ['categories.update', 'You do not have permission to update categories'] : ['categories.create', 'You do not have permission to create categories'];
        if (! $this->allowed(...$permission)) {
            return;
        }
        $editing = $this->editingId ? Category::find($this->editingId) : null;
        $name = trim($this->name);
        $this->fieldErrors = array_filter([
            'name' => match (true) {
                $name === '' => 'Category name is required.',
                mb_strlen($name) < 2 => 'Category name must be at least 2 characters long.',
                mb_strlen($name) > 100 => 'Category name cannot exceed 100 characters.',
                default => null,
            },
            'image' => ! $this->photo && ($this->imageRemoved || ! $editing?->image) ? 'Category image is required.' : null,
        ]);
        if ($this->fieldErrors) {
            return;
        }
        try {
            CategoryService::save($this->actor(), $this->editingId, $name, $this->formStatus, $this->photo instanceof TemporaryUploadedFile ? $this->photo : null);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
            $message = strtolower($e->getMessage());
            if (str_contains($message, 'already exists') || str_contains($message, 'name')) {
                $this->fieldErrors['name'] = $e->getMessage();
            }

            return;
        }
        $this->toast('success', $this->editingId ? 'Category updated successfully' : 'Category created successfully');
        $this->fill(['drawer' => false, 'photo' => null]);
    }

    public function askToggle(int $id): void
    {
        if (! $this->allowed('categories.update', 'You do not have permission to update categories')) {
            return;
        }
        $category = Category::find($id);
        if ($category) {
            $this->confirm = ['kind' => 'status', 'id' => $category->id, 'name' => $category->name, 'activate' => $category->status !== 1];
        }
    }

    public function toggle(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'status' || ! $this->allowed('categories.update', 'You do not have permission to update categories')) {
            return;
        }
        try {
            $category = CategoryService::toggle($this->actor(), $this->confirm['id']);
            $this->toast('success', __('Category marked as :status successfully', ['status' => __($category->status === 1 ? 'active' : 'inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    public function askDelete(int $id): void
    {
        if (! $this->allowed('categories.delete', 'You do not have permission to delete categories')) {
            return;
        }
        $category = Category::find($id);
        if (! $category) {
            $this->toast('error', 'Category not found');

            return;
        }
        [$kind, $count] = CategoryService::blocker($category) ?? ['delete', 0];
        $this->confirm = ['kind' => $kind, 'id' => $category->id, 'name' => $category->name, 'count' => $count];
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'delete' || ! $this->allowed('categories.delete', 'You do not have permission to delete categories')) {
            return;
        }
        try {
            $category = CategoryService::delete($this->actor(), $this->confirm['id']);
            $this->selected = array_values(array_diff($this->selected, [$category->id]));
            $this->toast('success', __('Category ":name" deleted successfully.', ['name' => $category->name]));
            $this->confirm = null;
        } catch (AdminError $e) {
            $blocked = str_contains($e->getMessage(), 'product') || str_contains($e->getMessage(), 'subcategory');
            $this->confirm = $blocked ? ['kind' => 'failed', 'id' => $this->confirm['id'], 'name' => $this->confirm['name'], 'message' => $e->getMessage()] : null;
            if (! $blocked) {
                $this->toast('error', $e->getMessage());
            }
        }
    }

    public function openBulk(): void
    {
        if ($this->allowed('categories.bulk_image_upload', 'You do not have permission to upload category images')) {
            $this->dispatch('open-code-images', resource: 'category');
            $this->skipRender();
        }
    }

    #[On('code-images-done')]
    public function refreshAfterBulk(): void {}

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $load = fn () => CategoryService::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }

        return view('livewire.admin.categories', $result + [
            'actor' => $this->actor(),
            'totalPages' => $totalPages,
            'editing' => $this->drawer && $this->editingId ? Category::find($this->editingId) : null,
            'pendingImages' => $result['rows']->contains(fn ($category) => ImageFiles::isLocal($category->image, 'categories')),
        ])->title(__('Capel - Categories'));
    }
}
