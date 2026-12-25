<?php

namespace App\Livewire\Business;

use App\Livewire\Business\Concerns\BusinessContext;
use App\Models\Product;
use App\Services\Business\ProductError;
use App\Services\Business\Products as ProductService;
use Livewire\Attributes\On;
use Livewire\Component;

class Products extends Component
{
    use BusinessContext;
    public string $search = '';

    public string $filter = 'all';

    public string $sort = 'createdAt';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    public ?array $confirm = null;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'active', 'inactive', 'normal', 'variable'], true) ? $filter : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ProductService::SORTS, true)) {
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

    public function toggle(int $id): void
    {
        if (! $this->actor()->can('products.update')) {
            return;
        }
        try {
            ProductService::toggle($this->businessId(), $id, $this->userName());
        } catch (ProductError $e) {
            $product = Product::where('business_id', $this->businessId())->findOrFail($id);
            $this->confirm = ['kind' => 'primary', 'id' => $id, 'name' => $product->name];

            return;
        }
        $this->toast('success', 'Product status updated successfully.');
    }

    public function askDelete(int $id): void
    {
        if (! $this->actor()->can('products.delete')) {
            $this->toast('error', 'You do not have permission to delete products.');

            return;
        }
        $product = Product::where('business_id', $this->businessId())->findOrFail($id);
        $this->confirm = ['kind' => 'delete', 'id' => $id, 'name' => $product->name];
    }

    public function delete(int $id): void
    {
        if (! $this->actor()->can('products.delete')) {
            return;
        }
        ProductService::delete($this->businessId(), $id, $this->userName());
        $this->confirm = null;
        $this->toast('success', 'Product deleted successfully.');
    }

    #[On('bulk-images-uploaded')]
    public function refreshList(): void {}

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $load = fn () => ProductService::page($this->businessId(), trim($this->search), $this->filter, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }
        $user = $this->actor();

        return view('livewire.business.products', $result + [
            'totalPages' => $totalPages,
            'canCreate' => $user->can('products.create'),
            'canUpdate' => $user->can('products.update'),
            'canDelete' => $user->can('products.delete'),
            'canBulk' => $user->can('products.bulk_image_upload'),
            'base' => $this->base(),
        ])->layout($this->panelLayout())->title(__('Capel - Products'));
    }
}
