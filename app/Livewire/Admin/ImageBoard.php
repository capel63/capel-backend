<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\Categories as CategoryService;
use App\Services\Admin\ImageFiles;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

abstract class ImageBoard extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $status = 'all';

    public string $sort = 'sortOrder';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public string $categoryId = '';

    public int $formStatus = 1;

    public $photo = null;

    #[Locked]
    public bool $imageRemoved = false;

    public array $fieldErrors = [];

    public ?string $submitError = null;

    #[Locked]
    public ?array $confirm = null;

    abstract protected function config(): array;

    abstract protected function model(): string;

    abstract protected function service(): string;

    abstract protected function toggleMessage(Model $item): string;

    protected function actor(): User
    {
        return auth('admin')->user();
    }

    protected function can(string $action): bool
    {
        return $this->actor()->can($this->config()['permission'].'.'.$action);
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
        if (! $this->photo instanceof TemporaryUploadedFile || ImageFiles::problem($this->photo)) {
            $this->photo = null;
            $this->fieldErrors['image'] = 'Choose a PNG, JPEG or WebP image up to 4 MB.';

            return;
        }
        $this->imageRemoved = false;
        unset($this->fieldErrors['image']);
        $this->submitError = null;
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
        if (in_array($field, $this->service()::SORTS, true)) {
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
        if ($this->can('create')) {
            $this->fill(['editingId' => null, 'categoryId' => '', 'formStatus' => 1, 'photo' => null, 'imageRemoved' => false, 'fieldErrors' => [], 'submitError' => null, 'drawer' => true]);
        }
    }

    public function edit(int $id): void
    {
        $item = $this->can('update') ? $this->model()::find($id) : null;
        if ($item) {
            $this->fill(['editingId' => $item->id, 'categoryId' => (string) $item->category_id, 'formStatus' => $item->status, 'photo' => null, 'imageRemoved' => false, 'fieldErrors' => [], 'submitError' => null, 'drawer' => true]);
        }
    }

    public function closeForm(): void
    {
        $this->fill(['drawer' => false, 'photo' => null]);
    }

    public function save(): void
    {
        if (! $this->can($this->editingId ? 'update' : 'create')) {
            return;
        }
        $editing = $this->editingId ? $this->model()::find($this->editingId) : null;
        $this->submitError = null;
        $this->fieldErrors = array_filter([
            'categoryId' => $this->categoryId === '' ? $this->config()['categoryRequired'] : null,
            'image' => ! $this->photo && ($this->imageRemoved || ! $editing?->image) ? $this->config()['imageRequired'] : null,
        ]);
        if ($this->fieldErrors) {
            return;
        }
        try {
            $this->service()::save($this->actor(), $this->editingId, $this->categoryId, $this->formStatus, $this->photo instanceof TemporaryUploadedFile ? $this->photo : null);
        } catch (AdminError $e) {
            $this->submitError = $e->getMessage();
            $this->toast('error', $e->getMessage());
            if (str_contains(strtolower($e->getMessage()), 'category')) {
                $this->fieldErrors['categoryId'] = $e->getMessage();
            }

            return;
        }
        $this->toast('success', $this->config()[$this->editingId ? 'updated' : 'created']);
        $this->fill(['drawer' => false, 'photo' => null]);
    }

    public function toggle(int $id): void
    {
        if (! $this->can('update')) {
            return;
        }
        try {
            $item = $this->service()::toggle($this->actor(), $id);
            $this->toast('success', $this->toggleMessage($item));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function reorder(int $sourceId, int $targetId): void
    {
        if (! $this->can('update')) {
            return;
        }
        try {
            $this->toast('success', $this->service()::reorder($this->actor(), $sourceId, $targetId));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDelete(int $id): void
    {
        $item = $this->can('delete') ? $this->model()::with('category:id,name')->find($id) : null;
        if ($item) {
            $this->confirm = ['id' => $item->id, 'name' => $this->confirmName($item)];
        }
    }

    protected function confirmName(Model $item): string
    {
        return $item->category?->name ?: "{$this->config()['entity']} #{$item->id}";
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || ! $this->can('delete')) {
            return;
        }
        try {
            $this->service()::delete($this->actor(), $this->confirm['id']);
            $this->toast('success', $this->config()['deleted']);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    public function openBulk(): void
    {
        if ($this->can('bulk_image_upload')) {
            $this->dispatch('open-code-images', resource: $this->config()['kind']);
            $this->skipRender();
        }
    }

    #[On('code-images-done')]
    public function refreshAfterBulk(): void {}

    protected function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    protected function categoryOptions(?Model $editing): array
    {
        $options = CategoryService::options();
        if ($this->config()['keepCurrentCategory'] && $editing?->category && ! isset($options[$editing->category->id])) {
            $options = [$editing->category->id => $editing->category->name] + $options;
        }

        return $options;
    }

    public function render()
    {
        $service = $this->service();
        $load = fn () => $service::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }
        $editing = $this->drawer && $this->editingId ? $this->model()::with('category:id,name')->find($this->editingId) : null;
        $local = $this->config()['local'];

        return view('livewire.admin.image-board', $result + [
            'config' => $this->config(),
            'actor' => $this->actor(),
            'totalPages' => $totalPages,
            'editing' => $editing,
            'categories' => $this->drawer ? $this->categoryOptions($editing) : [],
            'nextSortOrder' => $service::nextSortOrder(),
            'pendingImages' => $result['rows']->contains(fn ($item) => ImageFiles::isLocal($item->image, ...$local)),
            'canDrag' => $this->can('update') && $this->status === 'all' && trim($this->search) === '' && $this->sort === 'sortOrder' && $this->direction === 'asc',
        ])->layout('layouts::admin')->title(__($this->config()['pageTitle']));
    }
}
