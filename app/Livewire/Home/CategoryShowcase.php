<?php

namespace App\Livewire\Home;

use App\Models\Category;
use App\Models\Subcategory;
use App\Services\GoogleDrive\DriveImageStore;
use App\Support\WebImage;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Random\Engine\Mt19937;
use Random\Randomizer;

class CategoryShowcase extends Component
{
    public const TONES = ['tone-rose', 'tone-pink', 'tone-amber', 'tone-yellow', 'tone-indigo', 'tone-emerald', 'tone-blue', 'tone-teal'];

    public int $selected = 0;

    public int $shuffle = 0;

    public function mount(): void
    {
        $this->shuffle = random_int(1, 2147483647);
    }

    public function select(int $index): void
    {
        $this->selected = max(0, $index);
        $this->shuffle = random_int(1, 2147483647);
    }

    #[Computed]
    public function categories(): Collection
    {
        $categories = Category::active()
            ->inWebsiteOrder()
            ->get(['id', 'name', 'image'])
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'image' => is_string($category->image) && str_starts_with($category->image, '/') && ! str_starts_with($category->image, '//')
                    ? WebImage::url($category->image)
                    : null,
            ]);
        $images = app(DriveImageStore::class)->withoutMissing($categories->pluck('image')->all());

        return $categories->map(fn (array $category, int $index) => ['image' => $images[$index]] + $category);
    }

    public function render()
    {
        $active = $this->categories->get($this->selected);
        $subcategories = $active
            ? Subcategory::active()->where('category_id', $active['id'])->orderBy('name')->orderBy('id')->pluck('name')->all()
            : [];

        return view('livewire.home.category-showcase', [
            'active' => $active,
            'subcategories' => (new Randomizer(new Mt19937($this->shuffle)))->shuffleArray($subcategories),
        ]);
    }
}
