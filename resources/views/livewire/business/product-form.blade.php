@php
    $thStyle = 'font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:0.6px;padding:12px 16px;background-color:#f1f5f9;border-bottom:1px solid #e2e8f0';
    $tooBig = 'Image size must be less than 4 MB.';
    $uploadFailed = fn (string $key) => $errors->has($key) || $errors->has($key.'.*');
    $primaryError = $errors->first('primaryImage') ?: ($uploadFailed('primaryUpload') ? $tooBig : null);
    $additionalError = $errors->first('additionalImages') ?: ($uploadFailed('additionalUpload') ? $tooBig : null);
    $additionalCount = count($additionalImages) + count($additionalFiles);
    $hasPrimaryPreview = $primaryFile || ($primaryImage && ! $primaryRemoved);
    $removeStyle = 'top:4px;right:4px;width:20px;height:20px;background-color:#ef4444;cursor:pointer;padding:0;z-index:2';
@endphp
<div>
<x-business.panel :admin-business-id="$adminBusinessId">
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4"
    x-on:product-form-invalid.window="setTimeout(() => { const field = document.querySelector('.is-invalid, .border-danger'); field?.focus?.(); field?.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 50)">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="Package" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ $editing ? __('Edit Product') : __('Add New Product') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ $editing ? __('Update product details, pricing, and configuration') : __('Add a new product with pricing, categories, and attributes') }}</p>
        </div>
        @if ($productId)
            <div class="d-flex align-items-center gap-2">
                <a wire:navigate href="{{ $base }}/products/{{ $productId }}" class="btn btn-primary d-inline-flex align-items-center shadow-sm" style="border-radius:8px;padding:0.5rem 1.25rem;font-weight:500;box-shadow:0 4px 12px rgba(37, 99, 235, 0.25)" title="{{ __('View Product') }}">
                    <x-icon name="Eye" :size="15" class="me-2" />
                    <span>{{ __('View') }}</span>
                </a>
            </div>
        @endif
    </div>

@if ($missing)
    <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span>{{ __('Product not found.') }}</span>
        <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" x-on:click="window.location.reload()"><x-icon name="RotateCcw" :size="14" /> {{ __('Retry') }}</button>
    </div>
@else
    <form id="productForm" wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Package" :size="18" class="text-primary" /> {{ __('Basic Information') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <x-business.input model="name" id="productName" label="Product Name" :error="$errors->first('name')" required maxlength="150" />
                            </div>
                            <div class="col-12">
                                <x-business.input model="subtitle" id="productSubtitle" label="Sub Title" :error="$errors->first('subtitle')" required maxlength="255" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-business.input model="sku" id="productSku" label="SKU / Code" :error="$errors->first('sku')" required maxlength="100" class="font-monospace" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-business.select wire:model.live="categoryId" :options="$categories" label="Category" placeholder="Select Category..."
                                    search="Search category..." :error="$errors->first('categoryId')" required avatar />
                            </div>
                            <div class="col-12 col-md-6" wire:key="subcategory-{{ $categoryId }}">
                                <x-business.select wire:model="subcategoryId" :options="$subcategories" label="Subcategory"
                                    :placeholder="$categoryId === '' ? 'Select a category first' : ($subcategories ? 'Select Subcategory...' : 'No subcategories available')"
                                    search="Search subcategory..." :empty="$categoryId === '' ? 'Select a category first' : 'No subcategories available'"
                                    :disabled="$categoryId === ''" avatar />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-business.input model="brand" id="productBrand" label="Brand Name" maxlength="100" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-business.select wire:model.live="productType" :options="['NORMAL' => 'Normal Product', 'VARIABLE' => 'Variable Product']" label="Product Type"
                                    placeholder="Select Product Type..." search="Search type..." :clearable="false" required />
                            </div>
                        </div>
                    </div>
                </div>

                @if ($productType === 'NORMAL')
                    <div class="card shadow-sm border-0 rounded-4 mb-4">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Tag" :size="18" class="text-primary" /> {{ __('Pricing Details') }}</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <x-business.input model="mrp" id="productMrp" type="number" step="0.01" min="0" label="Maximum Retail Price (MRP ₹)" :error="$errors->first('mrp')" required live />
                                </div>
                                <div class="col-12 col-md-6">
                                    <x-business.input model="salePrice" id="productSalePrice" type="number" step="0.01" min="0" label="Sale Price (₹)" :error="$errors->first('salePrice')" required live />
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card shadow-sm border-0 rounded-4 mb-4">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Tag" :size="18" class="text-primary" aria-hidden="true" /> <span>{{ __('Variation Pricing') }}</span></h5>
                        </div>
                        <div class="card-body p-4">
                            @error('variations')
                                <div class="invalid-feedback d-block mb-3">{{ __($message) }}</div>
                            @enderror
                            <div class="table-responsive rounded-3 border">
                                <table class="table table-bordered align-middle mb-0" style="border-color:#e2e8f0">
                                    <thead style="background-color:#f1f5f9">
                                        <tr>
                                            <th style="width:28%;{{ $thStyle }}">{{ __('VARIATION VALUE') }} <span class="text-danger">*</span></th>
                                            <th style="width:24%;{{ $thStyle }}">{{ __('MRP (₹)') }}</th>
                                            <th style="width:24%;{{ $thStyle }}">{{ __('SALE PRICE (₹)') }}</th>
                                            <th style="width:16%;{{ $thStyle }}">{{ __('IMAGES (MAX 2)') }}</th>
                                            <th style="width:8%;text-align:center;{{ $thStyle }}">{{ __('ACTION') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if (! $this->variations)
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted" style="font-size:13.5px">
                                                    {{ $categoryId === '' ? __('Please select a Category first to view and configure variations.') : __('No variations found for the selected category. Please add variations for this category first.') }}
                                                </td>
                                            </tr>
                                        @elseif (! $this->values)
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted" style="font-size:13.5px">
                                                    {{ __('All variation values have been removed from this product.') }}
                                                    <button type="button" class="btn btn-sm btn-link p-0 text-primary fw-medium text-decoration-none" wire:click="restoreValues">{{ __('Restore All') }}</button>
                                                </td>
                                            </tr>
                                        @else
                                            @foreach ($this->values as $value)
                                                @php
                                                    $valueId = $value['id'];
                                                    $mrpError = $errors->first("variation-{$valueId}-mrp");
                                                    $saleError = $errors->first("variation-{$valueId}-sale");
                                                    $imagesError = $errors->first("variation-{$valueId}-images") ?: ($uploadFailed("variantUpload.{$valueId}") ? $tooBig : null);
                                                    $saved = $variantImages[$valueId] ?? [];
                                                    $new = $variantFiles[$valueId] ?? [];
                                                @endphp
                                                <tr wire:key="value-{{ $valueId }}">
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-label-primary px-2.5 py-1.5" style="font-size:11.5px">{{ $value['variationName'] }}</span>
                                                            <span class="fw-semibold text-heading" style="font-size:13.5px">{{ $value['value'] }}</span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <x-business.input model="prices.{{ $valueId }}.mrp" id="var-mrp-{{ $valueId }}" type="number" step="0.01" min="0" label="MRP (₹)" :error="(bool) $mrpError" live
                                                            wire:loading.attr="disabled" wire:target="save" />
                                                        @if ($mrpError)
                                                            <div class="invalid-feedback d-block mt-1">{{ __($mrpError) }}</div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <x-business.input model="prices.{{ $valueId }}.salePrice" id="var-sale-{{ $valueId }}" type="number" step="0.01" min="0" label="Sale Price (₹)" :error="(bool) $saleError" live
                                                            wire:loading.attr="disabled" wire:target="save" />
                                                        @if ($saleError)
                                                            <div class="invalid-feedback d-block mt-1">{{ __($saleError) }}</div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                            @foreach ($saved as $index => $image)
                                                                <div class="position-relative rounded border overflow-hidden shadow-xs" wire:key="vimg-{{ $valueId }}-{{ $image['id'] }}" style="width:42px;height:42px;flex-shrink:0;background-color:#f8fafc">
                                                                    <img src="{{ \App\Support\WebImage::url($image['image']) }}" alt="{{ __('Variation') }} {{ $value['value'] }} {{ $index + 1 }}" class="w-100 h-100 object-fit-cover" />
                                                                    <button type="button" wire:click="removeVariantImage({{ $valueId }}, 'saved', {{ $index }})" class="position-absolute top-0 end-0 bg-danger text-white border-0 d-flex align-items-center justify-content-center p-0"
                                                                        style="width:16px;height:16px;border-radius:0 0 0 4px;cursor:pointer;line-height:1" title="{{ __('Remove image') }}">
                                                                        <x-icon name="X" :size="10" :stroke-width="3" />
                                                                    </button>
                                                                </div>
                                                            @endforeach
                                                            @foreach ($new as $index => $file)
                                                                <div class="position-relative rounded border overflow-hidden shadow-xs" wire:key="vnew-{{ $valueId }}-{{ $file->getFilename() }}" style="width:42px;height:42px;flex-shrink:0;background-color:#f8fafc">
                                                                    <img src="{{ $file->temporaryUrl() }}" alt="{{ __('Variation') }} {{ $value['value'] }} {{ count($saved) + $index + 1 }}" class="w-100 h-100 object-fit-cover" />
                                                                    <button type="button" wire:click="removeVariantImage({{ $valueId }}, 'new', {{ $index }})" class="position-absolute top-0 end-0 bg-danger text-white border-0 d-flex align-items-center justify-content-center p-0"
                                                                        style="width:16px;height:16px;border-radius:0 0 0 4px;cursor:pointer;line-height:1" title="{{ __('Remove image') }}">
                                                                        <x-icon name="X" :size="10" :stroke-width="3" />
                                                                    </button>
                                                                </div>
                                                            @endforeach
                                                            @if (count($saved) + count($new) < 2)
                                                                <div>
                                                                    <label for="var-file-{{ $valueId }}" class="d-inline-flex flex-column align-items-center justify-content-center rounded border border-dashed text-primary hover-primary"
                                                                        style="width:42px;height:42px;cursor:pointer;background-color:#f8fafc;border-color:#cbd5e1" title="{{ __('Upload image for this variation (max 2)') }}">
                                                                        <span wire:loading.remove wire:target="variantUpload.{{ $valueId }}"><x-icon name="Upload" :size="14" /></span>
                                                                        <span wire:loading wire:target="variantUpload.{{ $valueId }}" class="spinner-border spinner-border-sm" style="width:14px;height:14px"></span>
                                                                        <span style="font-size:9px;font-weight:600">+Img</span>
                                                                    </label>
                                                                    <input id="var-file-{{ $valueId }}" type="file" accept="image/png,image/jpeg,image/webp" multiple hidden wire:model="variantUpload.{{ $valueId }}" />
                                                                </div>
                                                            @endif
                                                        </div>
                                                        @if ($imagesError)
                                                            <div class="invalid-feedback d-block mt-1" style="font-size:11px">{{ __($imagesError) }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-icon text-danger variation-value-remove" style="width:34px;height:34px" wire:click="removeValue({{ $valueId }})"
                                                            title="{{ __('Remove :name from this product', ['name' => $value['variationName'].': '.$value['value']]) }}">
                                                            <x-icon name="Trash2" :size="16" />
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Info" :size="18" class="text-primary" /> {{ __('Descriptions & Details') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-12">
                                <x-business.rich-text wire:model="description" id="productDescription" label="Product Description" required
                                    placeholder="Write detailed product description with headings, lists, bold text, links, and formatting..."
                                    :min-height="180" :max-length="5000" :error="$errors->first('description')" />
                            </div>
                            <div class="col-12">
                                <x-business.rich-text wire:model="additionalInformation" id="productAdditionalInfo" label="Additional Information / Specifications" required
                                    placeholder="Add technical specifications, feature tables, care instructions, or warranty details..."
                                    :min-height="150" :max-length="3000" :error="$errors->first('additionalInformation')" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Sliders" :size="18" class="text-primary" /> {{ __('Product Specifications') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-semibold mb-0 text-heading" style="font-size:13.5px">{{ __('Technical Specifications') }}</h6>
                                <small class="text-muted" style="font-size:12px">{{ __('Custom attributes and specifications') }}</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span @class(['badge', 'bg-label-warning text-warning' => count($specifications) >= 5, 'bg-label-secondary text-muted' => count($specifications) < 5]) style="font-size:11px;font-weight:600">{{ __(':count / 5 Max', ['count' => count($specifications)]) }}</span>
                                @if (count($specifications) < 5)
                                    <button type="button" class="btn-add-action flex-shrink-0" wire:click="addSpecification">
                                        <x-icon name="Plus" :size="15" :stroke-width="2.5" />
                                        <span>{{ __('Add Specification') }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                        @error('specifications')
                            <div class="alert alert-danger py-2 px-3 mb-3 small">{{ __($message) }}</div>
                        @enderror
                        <div class="d-flex flex-column gap-3">
                            @foreach ($specifications as $index => $spec)
                                @php
                                    $number = count($specifications) > 1 ? ' #'.($index + 1) : '';
                                    $nameError = $errors->first("spec-name-{$index}");
                                    $valueError = $errors->first("spec-val-{$index}");
                                @endphp
                                <div wire:key="spec-{{ $index }}-{{ count($specifications) }}">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="row g-2 flex-grow-1">
                                            <div class="col-12 col-md-5">
                                                <x-business.input model="specifications.{{ $index }}.name" id="specName-{{ $index }}" :label="__('Specification Name').$number" :error="(bool) $nameError" />
                                            </div>
                                            <div class="col-12 col-md-7">
                                                <x-business.input model="specifications.{{ $index }}.value" id="specValue-{{ $index }}" :label="__('Specification Value').$number" :error="(bool) $valueError" />
                                            </div>
                                        </div>
                                        @if (count($specifications) > 1)
                                            <button type="button" class="btn btn-icon text-danger variation-value-remove flex-shrink-0" wire:click="removeSpecification({{ $index }})" title="{{ __('Remove specification') }}">
                                                <x-icon name="Trash2" :size="16" />
                                            </button>
                                        @endif
                                    </div>
                                    @if ($nameError)
                                        <div class="invalid-feedback d-block">{{ __($nameError) }}</div>
                                    @endif
                                    @if ($valueError)
                                        <div class="invalid-feedback d-block">{{ __($valueError) }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Tag" :size="18" class="text-primary" /> {{ __('Offers & Promotional Text') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <x-business.input model="offer" id="productOffer" label="Offer Highlight" :error="$errors->first('offers')" maxlength="300" />

                        <hr class="my-4" />

                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-semibold mb-0 text-heading" style="font-size:13.5px">{{ __('Demo / Video URLs') }}</h6>
                                <small class="text-muted" style="font-size:12px">{{ __('Product demo or preview video links') }}</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span @class(['badge', 'bg-label-warning text-warning' => count($demoUrls) >= 3, 'bg-label-secondary text-muted' => count($demoUrls) < 3]) style="font-size:11px;font-weight:600">{{ __(':count / 3 Max', ['count' => count($demoUrls)]) }}</span>
                                @if (count($demoUrls) < 3)
                                    <button type="button" class="btn-add-action flex-shrink-0" wire:click="addDemoUrl">
                                        <x-icon name="Plus" :size="15" :stroke-width="2.5" />
                                        <span>{{ __('Add Demo URL') }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                        @error('demoUrls')
                            <div class="alert alert-danger py-2 px-3 mb-3 small">{{ __($message) }}</div>
                        @enderror
                        <div class="d-flex flex-column gap-3">
                            @foreach ($demoUrls as $index => $url)
                                <div wire:key="url-{{ $index }}-{{ count($demoUrls) }}">
                                    <div class="d-flex align-items-center gap-2">
                                        <x-business.input model="demoUrls.{{ $index }}" id="productDemoUrl-{{ $index }}" type="url" wrapper="flex-grow-1"
                                            :label="__('Demo Video URL').(count($demoUrls) > 1 ? ' #'.($index + 1) : '')" :error="$errors->has('demoUrl-'.$index)" />
                                        @if (count($demoUrls) > 1)
                                            <button type="button" class="btn btn-icon text-danger variation-value-remove" wire:click="removeDemoUrl({{ $index }})" title="{{ __('Remove URL') }}">
                                                <x-icon name="Trash2" :size="16" />
                                            </button>
                                        @endif
                                    </div>
                                    @error('demoUrl-'.$index)
                                        <div class="invalid-feedback d-block">{{ __($message) }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Eye" :size="18" class="text-primary" aria-hidden="true" /> {{ __('Publishing Status') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <label class="form-label fw-semibold text-muted small text-uppercase mb-2">{{ __('Product Visibility') }}</label>
                        <label @class(['sidepan-status-card', 'is-active' => $status === 1]) style="cursor:pointer">
                            <span class="status-label-group">
                                <span class="status-title">{{ __('Status') }}</span>
                                <span class="status-subtitle">{{ __('Product is visible when active') }}</span>
                            </span>
                            <span class="status-control-group">
                                <span @class(['status-badge-pill', 'active' => $status === 1, 'inactive' => $status !== 1])><span class="status-dot"></span>{{ $status === 1 ? __('Active') : __('Inactive') }}</span>
                                <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                    <input type="checkbox" role="switch" @checked($status === 1) wire:change="setStatus($event.target.checked)" wire:loading.attr="disabled" wire:target="save" />
                                    <span class="slider"></span>
                                </span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Percent" :size="18" class="text-primary" aria-hidden="true" /> {{ __('Sale') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <label @class(['sidepan-status-card', 'is-active' => $saleEnabled]) style="cursor:pointer">
                            <span class="status-label-group"><span class="status-title">{{ __('Sale status') }}</span></span>
                            <span class="status-control-group">
                                <span @class(['status-badge-pill', 'active' => $saleEnabled, 'inactive' => ! $saleEnabled]) aria-hidden="true"><span class="status-dot"></span>{{ $saleEnabled ? __('On sale') : __('Off') }}</span>
                                <span class="custom-table-switch m-0" title="{{ __('Click to toggle sale status') }}" style="cursor:pointer">
                                    <input type="checkbox" role="switch" aria-label="{{ __('Sale status') }}" @checked($saleEnabled) wire:change="setSale($event.target.checked)" wire:loading.attr="disabled" wire:target="save" />
                                    <span class="slider"></span>
                                </span>
                            </span>
                        </label>
                        @if ($saleEnabled)
                            <x-business.input model="discount" id="productDiscount" type="number" min="0" max="100" step="1" label="Discount (%)" wrapper="mt-3" :error="$errors->first('discount')" required live
                                wire:loading.attr="disabled" wire:target="save" />
                        @endif
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="ShieldCheck" :size="18" class="text-primary" aria-hidden="true" /> {{ __('Return Policy') }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <label @class(['sidepan-status-card', 'is-active' => $isReturnable === 1]) style="cursor:pointer">
                            <span class="status-label-group">
                                <span class="status-title">{{ __('Status') }}</span>
                                <span class="status-subtitle">{{ __('Product is returnable when active') }}</span>
                            </span>
                            <span class="status-control-group">
                                <span @class(['status-badge-pill', 'active' => $isReturnable === 1, 'inactive' => $isReturnable !== 1])><span class="status-dot"></span>{{ $isReturnable === 1 ? __('Active') : __('Inactive') }}</span>
                                <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                    <input type="checkbox" role="switch" aria-label="{{ __('Product returnable status') }}" @checked($isReturnable === 1) wire:change="setReturnable($event.target.checked)" wire:loading.attr="disabled" wire:target="save" />
                                    <span class="slider"></span>
                                </span>
                            </span>
                        </label>
                        @if ($isReturnable === 1)
                            <div class="mt-3">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <label class="form-label fw-semibold text-muted small text-uppercase mb-0">{{ __('Return Window Unit') }}</label>
                                    <div class="table-filter-pills m-0">
                                        <button type="button" @class(['table-filter-pill-btn', 'active' => $returnUnit === 'DAYS']) style="padding:6px 18px;font-size:13px;cursor:pointer" wire:click="setReturnUnit('DAYS')">{{ __('Days') }}</button>
                                        <button type="button" @class(['table-filter-pill-btn', 'active' => $returnUnit === 'HOURS']) style="padding:6px 18px;font-size:13px;cursor:pointer" wire:click="setReturnUnit('HOURS')">{{ __('Hours') }}</button>
                                    </div>
                                </div>
                                @if ($returnUnit === 'DAYS')
                                    <x-business.input model="returnDays" id="productReturnDays" type="number" min="1" max="90" label="Return Window (Days)" :error="$errors->first('returnDays')" required wire:key="return-days" />
                                @else
                                    <x-business.input model="returnHours" id="productReturnHours" type="number" min="1" max="72" label="Return Window (Hours)" :error="$errors->first('returnHours')" required wire:key="return-hours" />
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2">
                            <x-icon name="Image" :size="18" class="text-primary" aria-hidden="true" />
                            <span>{{ __('Primary Image') }}</span>
                            @if ($status === 1)
                                <span class="text-danger">*</span>
                            @endif
                        </h5>
                    </div>
                    <div class="card-body p-4"
                        x-data="{ drag: false }"
                        x-on:dragend.window="drag = false"
                        x-on:drop.window="drag = false">
                        <input type="file" x-ref="primaryInput" accept="image/png,image/jpeg,image/webp" hidden wire:model="primaryUpload" />
                        @if ($hasPrimaryPreview)
                            <div class="rounded-3 border overflow-hidden" x-bind:class="drag && 'border-primary shadow-sm'"
                                x-bind:style="{ borderColor: drag ? '#2563eb' : '#e2e8f0' }" style="background-color:#ffffff;transition:all 0.2s ease;box-shadow:0 1px 3px rgba(0, 0, 0, 0.04)"
                                x-on:dragenter.prevent="drag = true" x-on:dragover.prevent="drag = true"
                                x-on:dragleave.prevent="if (!$el.contains($event.relatedTarget)) drag = false"
                                x-on:drop.prevent="drag = false; $event.dataTransfer.files[0] && $wire.upload('primaryUpload', $event.dataTransfer.files[0])">
                                <div class="d-flex align-items-center justify-content-center position-relative" style="height:190px;background-color:#f8fafc;border-bottom:1px solid #f1f5f9;cursor:pointer;padding:12px"
                                    x-on:click="$refs.primaryInput.click()" title="{{ __('Click to change primary image') }}">
                                    <img src="{{ $primaryFile ? $primaryFile->temporaryUrl() : \App\Support\WebImage::url($primaryImage['image']) }}" alt="{{ __('Primary product') }}" style="max-width:100%;max-height:166px;width:auto;height:auto;object-fit:contain;display:block" />
                                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center text-primary" x-show.important="drag" x-cloak style="background-color:rgba(239, 246, 255, 0.94);z-index:3;pointer-events:none">
                                        <x-icon name="Upload" :size="28" class="mb-2" />
                                        <span class="fw-semibold" style="font-size:13px">{{ __('Drop new image to replace') }}</span>
                                    </div>
                                    <div class="position-absolute top-0 start-0 w-100 h-100 align-items-center justify-content-center" wire:loading.flex wire:target="primaryUpload" style="background-color:rgba(255,255,255,0.7);z-index:4">
                                        <span class="spinner-border text-primary"></span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between bg-white" style="padding:14px 16px">
                                    <div class="d-flex align-items-center overflow-hidden me-2" style="gap:12px;min-width:0">
                                        <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe">
                                            <x-icon name="Image" :size="16" />
                                        </div>
                                        <div class="d-flex flex-column overflow-hidden" style="min-width:0">
                                            <span class="fw-semibold text-dark text-truncate" style="font-size:13px;line-height:1.3">{{ $primaryFile ? $primaryFile->getClientOriginalName() : __('Primary image') }}</span>
                                            <small class="text-muted text-truncate" style="font-size:11.5px;line-height:1.3;margin-top:2px">{{ $primaryFile ? number_format($primaryFile->getSize() / 1024, 1).' KB' : __('Active') }}</small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <button type="button" class="preview-action-btn-edit" x-on:click.stop="$refs.primaryInput.click()" title="{{ __('Change image') }}" aria-label="{{ __('Change image') }}" wire:loading.attr="disabled" wire:target="save">
                                            <x-icon name="Pencil" :size="15" />
                                        </button>
                                        <button type="button" class="preview-action-btn-remove" wire:click="removePrimary" title="{{ __('Remove image') }}" aria-label="{{ __('Remove image') }}" wire:loading.attr="disabled" wire:target="save">
                                            <x-icon name="Trash2" :size="15" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div @class(['banner-upload-box', 'border-danger' => $primaryError]) x-bind:class="drag && 'is-drag-active'" style="min-height:140px" role="button" tabindex="0"
                                x-on:click="$refs.primaryInput.click()" x-on:keydown.enter="$refs.primaryInput.click()"
                                x-on:dragenter.prevent="drag = true" x-on:dragover.prevent="drag = true"
                                x-on:dragleave.prevent="if (!$el.contains($event.relatedTarget)) drag = false"
                                x-on:drop.prevent="drag = false; $event.dataTransfer.files[0] && $wire.upload('primaryUpload', $event.dataTransfer.files[0])">
                                <span wire:loading.remove wire:target="primaryUpload"><x-icon name="Upload" :size="24" class="text-primary mb-2" /></span>
                                <span wire:loading wire:target="primaryUpload" class="spinner-border spinner-border-sm text-primary mb-2"></span>
                                <span class="fw-semibold" style="font-size:13px">{{ __('Drag & drop primary image here') }}</span>
                                <small>{{ __('or click to browse · PNG, JPEG, WebP up to 4 MB') }}</small>
                            </div>
                        @endif
                        @if ($primaryError)
                            <div class="invalid-feedback d-block mt-2">{{ __($primaryError) }}</div>
                        @endif
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <h5 class="fw-semibold mb-0 d-flex align-items-center gap-2"><x-icon name="Images" :size="18" class="text-primary" aria-hidden="true" /> <span>{{ __('Additional Images') }}</span></h5>
                            <span @class(['badge', 'bg-label-warning text-warning' => $additionalCount >= 8, 'bg-label-secondary text-muted' => $additionalCount < 8]) style="font-size:11px;font-weight:600">{{ __(':count / 8 Max', ['count' => $additionalCount]) }}</span>
                        </div>
                    </div>
                    <div class="card-body p-4" x-data="{ drag: false }" x-on:dragend.window="drag = false" x-on:drop.window="drag = false">
                        @if ($additionalCount < 8)
                            <div @class(['banner-upload-box mb-3', 'border-danger' => $additionalError]) x-bind:class="drag && 'is-drag-active'" style="min-height:120px" role="button" tabindex="0"
                                x-on:click="$refs.additionalInput.click()" x-on:keydown.enter="$refs.additionalInput.click()"
                                x-on:dragenter.prevent="drag = true" x-on:dragover.prevent="drag = true"
                                x-on:dragleave.prevent="if (!$el.contains($event.relatedTarget)) drag = false"
                                x-on:drop.prevent="drag = false; $event.dataTransfer.files.length && $wire.uploadMultiple('additionalUpload', $event.dataTransfer.files)">
                                <span wire:loading.remove wire:target="additionalUpload"><x-icon name="Upload" :size="22" class="text-primary mb-2" /></span>
                                <span wire:loading wire:target="additionalUpload" class="spinner-border spinner-border-sm text-primary mb-2"></span>
                                <span class="fw-semibold" style="font-size:13px">{{ __('Drag & drop additional images') }}</span>
                                <small>{{ __('or click to browse · PNG, JPEG, WebP up to 4 MB each') }}</small>
                                <input type="file" x-ref="additionalInput" multiple accept="image/png,image/jpeg,image/webp" hidden wire:model="additionalUpload" x-on:click.stop />
                            </div>
                        @endif
                        @if ($additionalCount)
                            <div class="d-flex flex-wrap gap-2 pt-1">
                                @foreach ($additionalImages as $image)
                                    <div class="position-relative rounded-3 border overflow-hidden" wire:key="extra-{{ $image['id'] }}" style="width:80px;height:80px;background-color:#f8fafc;border-color:#e2e8f0">
                                        <img src="{{ \App\Support\WebImage::url($image['image']) }}" alt="{{ __('Product extra') }}" style="width:100%;height:100%;object-fit:cover;display:block" />
                                        <button type="button" class="position-absolute d-flex align-items-center justify-content-center rounded-circle border-0 text-white shadow-sm" style="{{ $removeStyle }}"
                                            wire:click="removeSavedAdditional({{ $image['id'] }})" wire:loading.attr="disabled" wire:target="save" aria-label="{{ __('Remove image') }}" title="{{ __('Remove image') }}">
                                            <x-icon name="X" :size="12" :stroke-width="2.5" />
                                        </button>
                                    </div>
                                @endforeach
                                @foreach ($additionalFiles as $index => $file)
                                    <div class="position-relative rounded-3 border overflow-hidden" wire:key="extra-new-{{ $file->getFilename() }}" style="width:80px;height:80px;background-color:#f8fafc;border-color:#3b82f6 !important">
                                        <img src="{{ $file->temporaryUrl() }}" alt="{{ __('New product extra') }}" style="width:100%;height:100%;object-fit:cover;display:block" />
                                        <span class="position-absolute badge bg-primary text-white" style="bottom:3px;left:3px;font-size:8px;padding:1px 3px;z-index:1;line-height:1.2">{{ __('New') }}</span>
                                        <button type="button" class="position-absolute d-flex align-items-center justify-content-center rounded-circle border-0 text-white shadow-sm" style="{{ $removeStyle }}"
                                            wire:click="removeNewAdditional({{ $index }})" wire:loading.attr="disabled" wire:target="save" aria-label="{{ __('Remove image') }}" title="{{ __('Remove image') }}">
                                            <x-icon name="X" :size="12" :stroke-width="2.5" />
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if ($additionalError)
                            <div class="invalid-feedback d-block mt-2">{{ __($additionalError) }}</div>
                        @endif
                    </div>
                </div>

                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-4 d-flex flex-column gap-2">
                        <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center w-100" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center">
                                <x-icon name="Save" :size="16" class="me-2" />
                                <span>{{ $productId ? __('Update Product') : __('Create Product') }}</span>
                            </span></span>
                            <span wire:loading.flex wire:target="save" class="align-items-center">
                                <span class="spinner-border spinner-border-sm me-2"></span>
                                <span>{{ __('Saving Product...') }}</span>
                            </span>
                        </button>
                        <a wire:navigate href="{{ $base }}/products" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center w-100">
                            <x-icon name="RotateCcw" :size="15" class="me-2" />
                            <span>{{ __('Cancel') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endif
</div>
</x-business.panel>
</div>
