<?php

namespace App\Livewire\Business;

use App\Livewire\Business\Concerns\BusinessContext;
use App\Services\Business\ProductError;
use App\Services\Business\ProductForm as Form;
use App\Services\Business\ProductImages;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ProductForm extends Component
{
    use BusinessContext, WithFileUploads;

    private const MAX_ID = 2147483647;

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public bool $missing = false;

    public string $name = '';

    public string $subtitle = '';

    public string $sku = '';

    public string $categoryId = '';

    public string $subcategoryId = '';

    public string $productType = 'NORMAL';

    public string $brand = '';

    public string $mrp = '';

    public string $salePrice = '';

    #[Locked]
    public ?string $enteredDiscount = null;

    public string $discount = '';

    public array $prices = [];

    #[Locked]
    public array $excluded = [];

    #[Locked]
    public array $variantImages = [];

    #[Locked]
    public array $variantFiles = [];

    public array $variantUpload = [];

    #[Locked]
    public array $saved = ['prices' => [], 'variantImages' => [], 'discount' => null];

    public int $status = 1;

    public int $isReturnable = 1;

    public string $returnUnit = 'DAYS';

    public string $returnDays = '7';

    public string $returnHours = '24';

    public string $description = '';

    public string $additionalInformation = '';

    public string $offer = '';

    public array $demoUrls = [''];

    public array $specifications = [['name' => '', 'value' => '']];

    #[Locked]
    public ?array $primaryImage = null;

    #[Locked]
    public bool $primaryRemoved = false;

    #[Locked]
    public ?TemporaryUploadedFile $primaryFile = null;

    public $primaryUpload = null;

    #[Locked]
    public array $additionalImages = [];

    #[Locked]
    public array $additionalFiles = [];

    public array $additionalUpload = [];

    private array $before = [false, ''];

    public function mount(?string $productId = null): void
    {
        if ($productId === null) {
            return;
        }
        $form = preg_match('/^[1-9]\d*$/', $productId) && (int) $productId <= self::MAX_ID ? Form::load($this->businessId(), (int) $productId) : null;
        if (! $form) {
            $this->missing = true;

            return;
        }
        $this->productId = (int) $productId;
        foreach (['name', 'subtitle', 'sku', 'categoryId', 'subcategoryId', 'productType', 'brand', 'mrp', 'salePrice', 'enteredDiscount',
            'prices', 'variantImages', 'status', 'isReturnable', 'returnUnit', 'returnDays', 'returnHours', 'description',
            'additionalInformation', 'offer', 'demoUrls', 'specifications', 'primaryImage', 'additionalImages'] as $field) {
            $this->{$field} = $form[$field];
        }
        $this->saved = [
            'prices' => $form['prices'],
            'variantImages' => $form['variantImages'],
            'discount' => $form['productType'] === 'VARIABLE' ? $form['enteredDiscount'] : $this->firstVariationDiscount($form['prices']),
        ];
    }

    #[Computed]
    public function variations(): array
    {
        return Form::variations($this->businessId(), $this->categoryId !== '' ? (int) $this->categoryId : null);
    }

    #[Computed]
    public function values(): array
    {
        $values = [];
        foreach ($this->variations as $variation) {
            foreach ($variation['values'] as $value) {
                if (! in_array($value['id'], $this->excluded, true)) {
                    $values[] = $value + ['variationName' => $variation['name']];
                }
            }
        }

        return $values;
    }

    private function firstVariationDiscount(array $prices): ?string
    {
        $first = collect($prices)->first(fn ($price) => Form::isDiscounted((string) ($price['mrp'] ?? ''), (string) ($price['salePrice'] ?? '')));

        return $first ? Form::discountFromPrices($first['mrp'], $first['salePrice']) : null;
    }

    private function saleEnabled(): bool
    {
        $discounted = $this->productType === 'VARIABLE'
            ? $this->firstVariationDiscount($this->prices) !== null
            : Form::isDiscounted($this->mrp, $this->salePrice);

        return $this->enteredDiscount !== null || $discounted;
    }

    private function discountValue(): string
    {
        return $this->enteredDiscount ?? ($this->productType === 'VARIABLE'
            ? (string) $this->firstVariationDiscount($this->prices)
            : Form::discountFromPrices($this->mrp, $this->salePrice));
    }

    private function clearErrors(string ...$keys): void
    {
        foreach ($keys as $key) {
            $this->resetErrorBag($key);
        }
    }

    private function clearErrorsLike(callable $matches): void
    {
        foreach (array_keys($this->getErrorBag()->messages()) as $key) {
            if ($matches($key)) {
                $this->resetErrorBag($key);
            }
        }
    }

    public function updated(string $property): void
    {
        $keys = ['name' => 'name', 'subtitle' => 'subtitle', 'sku' => 'sku', 'offer' => 'offers', 'returnDays' => 'returnDays',
            'returnHours' => 'returnHours', 'description' => 'description', 'additionalInformation' => 'additionalInformation'];
        if (isset($keys[$property])) {
            $this->clearErrors($keys[$property]);
        }
    }

    public function updatingCategoryId(mixed $value): void
    {
        if ((string) $value === $this->categoryId) {
            return;
        }
        $this->subcategoryId = '';
        $this->prices = [];
        $this->excluded = [];
        $this->variantImages = [];
        $this->variantFiles = [];
        $this->clearErrors('categoryId', 'variations');
    }

    public function updatedCategoryId(): void
    {
        unset($this->variations, $this->values);
    }

    public function updatedProductType(): void
    {
        $this->productType = $this->productType === 'VARIABLE' ? 'VARIABLE' : 'NORMAL';
        $this->clearErrors('mrp', 'salePrice', 'discount');
        if ($this->productType === 'VARIABLE') {
            $this->clearErrorsLike(fn ($key) => $key === 'variations' || str_starts_with($key, 'variation-'));
            $this->excluded = [];
            $this->variantFiles = [];
            $this->prices = $this->productId ? $this->saved['prices'] : [];
            $this->variantImages = $this->productId ? $this->saved['variantImages'] : [];
            $this->enteredDiscount = $this->productId ? $this->saved['discount'] : null;
        }
        unset($this->values);
    }

    public function updatedMrp(): void
    {
        if ($this->enteredDiscount !== null) {
            $this->salePrice = Form::priceFromDiscount($this->mrp, $this->enteredDiscount);
        }
        $this->clearErrors('mrp', 'discount', 'salePrice');
        if ($this->enteredDiscount === null && ($message = Form::salePriceError($this->mrp, $this->salePrice))) {
            $this->addError('salePrice', $message);
        }
    }

    public function updatedSalePrice(): void
    {
        $this->enteredDiscount = null;
        $this->clearErrors('salePrice', 'discount');
        if ($message = Form::salePriceError($this->mrp, $this->salePrice)) {
            $this->addError('salePrice', $message);
        }
    }

    public function updatedDiscount(): void
    {
        $value = trim($this->discount);
        if ($value !== '' && (! preg_match('/^\d+$/', $value) || (int) $value > 100)) {
            return;
        }
        $this->enteredDiscount = $value;
        $this->clearErrors('discount');
        if ($this->productType === 'NORMAL') {
            $this->salePrice = Form::priceFromDiscount($this->mrp, $value);
            $this->clearErrors('salePrice');

            return;
        }
        foreach ($this->prices as $id => $price) {
            $mrp = (string) ($price['mrp'] ?? '');
            $this->prices[$id]['salePrice'] = $value !== '' && $mrp !== '' ? Form::priceFromDiscount($mrp, $value) : $mrp;
        }
        $this->clearErrorsLike(fn ($key) => str_starts_with($key, 'variation-') && str_ends_with($key, '-sale'));
    }

    public function setSale(bool $on): void
    {
        $this->enteredDiscount = $on ? '' : null;
        $this->clearErrors('discount');
        if ($on) {
            return;
        }
        $this->salePrice = $this->mrp;
        $this->clearErrors('salePrice');
        foreach ($this->prices as $id => $price) {
            $this->prices[$id]['salePrice'] = (string) ($price['mrp'] ?? '');
        }
        $this->clearErrorsLike(fn ($key) => str_starts_with($key, 'variation-') && str_ends_with($key, '-sale'));
    }

    public function updatingPrices(): void
    {
        $this->before = [$this->saleEnabled(), $this->discountValue()];
    }

    public function updatedPrices(mixed $value, ?string $key = null): void
    {
        [$id, $field] = array_pad(explode('.', (string) $key, 2), 2, null);
        $id = (int) $id;
        if ($id < 1 || ! in_array($field, ['mrp', 'salePrice'], true)) {
            $this->prices = array_filter($this->prices, fn ($price, $key) => (int) $key > 0 && is_array($price), ARRAY_FILTER_USE_BOTH);

            return;
        }
        $this->prices[$id] = ['mrp' => (string) ($this->prices[$id]['mrp'] ?? ''), 'salePrice' => (string) ($this->prices[$id]['salePrice'] ?? '')];
        [$saleEnabled, $discount] = $this->before;
        if ($field === 'mrp') {
            if ($saleEnabled && $discount !== '') {
                $this->prices[$id]['salePrice'] = Form::priceFromDiscount($this->prices[$id]['mrp'], $discount);
            } elseif (! $saleEnabled) {
                $this->prices[$id]['salePrice'] = $this->prices[$id]['mrp'];
            }
        }
        $this->clearErrors('variations', "variation-{$id}-mrp", "variation-{$id}-sale");
    }

    public function removeValue(int $valueId): void
    {
        if (! in_array($valueId, $this->excluded, true)) {
            $this->excluded[] = $valueId;
        }
        $this->clearErrors('variations', "variation-{$valueId}-mrp", "variation-{$valueId}-sale");
        unset($this->values);
    }

    public function restoreValues(): void
    {
        $this->excluded = [];
        unset($this->values);
    }

    public function updatedVariantUpload(mixed $files, ?string $key = null): void
    {
        $id = (int) explode('.', (string) $key)[0];
        $files = array_values(array_filter(is_array($files) ? $files : [$files], fn ($file) => $file instanceof TemporaryUploadedFile));
        $this->variantUpload = [];
        if ($id < 1 || ! $files) {
            return;
        }
        $slots = 2 - count($this->variantImages[$id] ?? []) - count($this->variantFiles[$id] ?? []);
        $error = null;
        $added = [];
        if ($slots <= 0) {
            $error = 'A maximum of 2 images are allowed per variation.';
        } else {
            foreach ($files as $file) {
                if (count($added) >= $slots) {
                    $error = 'A maximum of 2 images are allowed per variation.';
                    break;
                }
                if ($problem = ProductImages::problem($file)) {
                    $error = $problem;

                    continue;
                }
                $added[] = $file;
            }
        }
        if ($added) {
            $this->variantFiles[$id] = [...($this->variantFiles[$id] ?? []), ...$added];
        }
        $this->clearErrors("variation-{$id}-images");
        if ($error) {
            $this->addError("variation-{$id}-images", $error);
        }
    }

    public function removeVariantImage(int $valueId, string $kind, int $index): void
    {
        if ($kind === 'saved') {
            unset($this->variantImages[$valueId][$index]);
            $this->variantImages[$valueId] = array_values($this->variantImages[$valueId] ?? []);
        } else {
            unset($this->variantFiles[$valueId][$index]);
            $this->variantFiles[$valueId] = array_values($this->variantFiles[$valueId] ?? []);
        }
        $this->clearErrors("variation-{$valueId}-images");
    }

    public function setStatus(bool $active): void
    {
        $this->status = $active ? 1 : 0;
        $this->clearErrors('primaryImage');
        if ($active && ! $this->hasPrimary()) {
            $this->addError('primaryImage', 'Primary image is required when product is active.');
        }
    }

    public function setReturnable(bool $returnable): void
    {
        $this->isReturnable = $returnable ? 1 : 0;
    }

    public function setReturnUnit(string $unit): void
    {
        $this->returnUnit = $unit === 'HOURS' ? 'HOURS' : 'DAYS';
        $this->clearErrors('returnDays', 'returnHours');
    }

    private function hasPrimary(): bool
    {
        return $this->primaryFile !== null || ($this->primaryImage !== null && ! $this->primaryRemoved);
    }

    public function updatedPrimaryUpload(): void
    {
        $file = $this->primaryUpload;
        $this->primaryUpload = null;
        if (! $file instanceof TemporaryUploadedFile) {
            return;
        }
        if ($problem = ProductImages::problem($file)) {
            $this->clearErrors('primaryImage');
            $this->addError('primaryImage', $problem);

            return;
        }
        $this->primaryFile = $file;
        $this->primaryRemoved = false;
        $this->clearErrors('primaryImage');
    }

    public function removePrimary(): void
    {
        $this->primaryFile = null;
        $this->primaryImage = null;
        $this->primaryRemoved = true;
    }

    public function updatedAdditionalUpload(): void
    {
        $files = array_values(array_filter((array) $this->additionalUpload, fn ($file) => $file instanceof TemporaryUploadedFile));
        $this->additionalUpload = [];
        if (! $files) {
            return;
        }
        $slots = 8 - count($this->additionalImages) - count($this->additionalFiles);
        $this->clearErrors('additionalImages');
        if ($slots <= 0) {
            $this->addError('additionalImages', 'A maximum of 8 additional images are allowed.');

            return;
        }
        $error = null;
        foreach ($files as $file) {
            if ($slots <= 0) {
                $error = 'A maximum of 8 additional images are allowed.';
                break;
            }
            if ($problem = ProductImages::problem($file)) {
                $error = $problem;

                continue;
            }
            $this->additionalFiles[] = $file;
            $slots--;
        }
        if ($error) {
            $this->addError('additionalImages', $error);
        }
    }

    public function removeSavedAdditional(int $imageId): void
    {
        $this->additionalImages = array_values(array_filter($this->additionalImages, fn ($image) => $image['id'] !== $imageId));
        $this->clearErrors('additionalImages');
    }

    public function removeNewAdditional(int $index): void
    {
        unset($this->additionalFiles[$index]);
        $this->additionalFiles = array_values($this->additionalFiles);
        $this->clearErrors('additionalImages');
    }

    public function addSpecification(): void
    {
        if (count($this->specifications) < 5) {
            $this->specifications[] = ['name' => '', 'value' => ''];
        }
    }

    public function removeSpecification(int $index): void
    {
        if (count($this->specifications) > 1) {
            unset($this->specifications[$index]);
            $this->specifications = array_values($this->specifications);
            $this->clearErrors("spec-name-{$index}", "spec-val-{$index}");
        }
    }

    public function updatedSpecifications(mixed $value, ?string $key = null): void
    {
        [$index, $field] = array_pad(explode('.', (string) $key, 2), 2, null);
        $this->specifications = array_values(array_map(fn ($spec) => ['name' => (string) ($spec['name'] ?? ''), 'value' => (string) ($spec['value'] ?? '')], $this->specifications));
        $this->clearErrors('specifications', $field === 'value' ? "spec-val-{$index}" : "spec-name-{$index}");
    }

    public function addDemoUrl(): void
    {
        if (count($this->demoUrls) < 3) {
            $this->demoUrls[] = '';
        }
    }

    public function removeDemoUrl(int $index): void
    {
        if (count($this->demoUrls) > 1) {
            unset($this->demoUrls[$index]);
            $this->demoUrls = array_values($this->demoUrls);
            $this->clearErrors("demoUrl-{$index}");
        }
    }

    public function updatedDemoUrls(mixed $value, ?string $key = null): void
    {
        $this->demoUrls = array_values(array_map(fn ($url) => (string) $url, $this->demoUrls));
        $this->clearErrors('demoUrl-'.(int) $key);
    }

    public function save(): void
    {
        $values = array_column($this->values, 'id');
        $errors = Form::check([
            'name' => $this->name, 'subtitle' => $this->subtitle, 'sku' => $this->sku, 'categoryId' => $this->categoryId,
            'productType' => $this->productType, 'mrp' => $this->mrp, 'salePrice' => $this->salePrice,
            'saleEnabled' => $this->saleEnabled(), 'discount' => $this->discountValue(),
            'variationCount' => count($this->variations), 'values' => $values, 'prices' => $this->prices,
            'imageCounts' => array_map(fn ($id) => count($this->variantImages[$id] ?? []) + count($this->variantFiles[$id] ?? []), array_combine($values, $values) ?: []),
            'status' => $this->status, 'isReturnable' => $this->isReturnable, 'returnUnit' => $this->returnUnit,
            'returnDays' => $this->returnDays, 'returnHours' => $this->returnHours,
            'description' => $this->description, 'additionalInformation' => $this->additionalInformation,
            'hasPrimary' => $this->hasPrimary(), 'additionalCount' => count($this->additionalImages) + count($this->additionalFiles),
            'demoUrls' => $this->demoUrls, 'offer' => $this->offer, 'specifications' => $this->specifications,
        ]);

        $this->resetErrorBag();
        if ($errors) {
            foreach ($errors as $key => $message) {
                $this->addError($key, $message);
            }
            $this->dispatch('product-form-invalid');

            return;
        }

        $variantPrices = [];
        if ($this->productType === 'VARIABLE') {
            foreach ($values as $id) {
                $mrp = trim((string) ($this->prices[$id]['mrp'] ?? ''));
                $sale = trim((string) ($this->prices[$id]['salePrice'] ?? ''));
                if (($mrp === '' && $sale === '') || ! Form::isPrice($mrp) || ! Form::isPrice($sale)) {
                    continue;
                }
                $variantPrices[] = [
                    'valueId' => (int) $id, 'mrp' => (float) $mrp, 'salePrice' => (float) $sale,
                    'keptImageIds' => array_column($this->variantImages[$id] ?? [], 'id'),
                    'files' => $this->variantFiles[$id] ?? [],
                ];
            }
        }
        $returnable = $this->isReturnable === 1;
        $keptImageIds = array_column($this->additionalImages, 'id');
        if ($this->primaryImage && ! $this->primaryRemoved && ! $this->primaryFile) {
            array_unshift($keptImageIds, $this->primaryImage['id']);
        }

        try {
            Form::save($this->businessId(), $this->productId, [
                'name' => $this->name, 'subtitle' => $this->subtitle, 'sku' => $this->sku,
                'category_id' => $this->categoryId, 'subcategory_id' => $this->subcategoryId ?: null,
                'productType' => $this->productType, 'brand' => $this->brand,
                'mrp' => $this->mrp, 'salePrice' => $this->salePrice, 'variantPrices' => $variantPrices,
                'status' => $this->status, 'isReturnable' => $this->isReturnable,
                'returnDays' => $returnable && $this->returnUnit === 'DAYS' && trim($this->returnDays) !== '' ? trim($this->returnDays) : null,
                'returnHours' => $returnable && $this->returnUnit === 'HOURS' && trim($this->returnHours) !== '' ? trim($this->returnHours) : null,
                'offers' => trim($this->offer),
                'demoUrls' => array_values(array_filter(array_map('trim', $this->demoUrls))),
                'specifications' => $this->specifications,
                'description' => trim($this->description), 'additionalInformation' => trim($this->additionalInformation),
                'primaryFile' => $this->primaryFile, 'removePrimaryImage' => $this->primaryRemoved,
                'additionalFiles' => $this->additionalFiles, 'keptImageIds' => $this->productId ? $keptImageIds : [],
            ], $this->userName());
        } catch (ProductError $e) {
            $this->dispatch('toast', type: 'error', message: __($e->getMessage()));

            return;
        } catch (QueryException $e) {
            report($e);
            $this->dispatch('toast', type: 'error', message: __('Unable to save product.'));

            return;
        }

        session()->flash('toast', ['success', __($this->productId ? 'Product updated successfully.' : 'Product created successfully.')]);
        $this->redirect($this->base().'/products', navigate: true);
    }

    public function render()
    {
        $this->discount = $this->discountValue();
        $editing = $this->productId !== null || $this->missing;

        return view('livewire.business.product-form', [
            'editing' => $editing,
            'saleEnabled' => $this->saleEnabled(),
            'categories' => Form::categories(),
            'subcategories' => Form::subcategories($this->categoryId !== '' ? (int) $this->categoryId : null),
            'base' => $this->base(),
        ])->layout($this->panelLayout())->title(__($editing ? 'Capel - Edit Product' : 'Capel - Add Product'));
    }
}
