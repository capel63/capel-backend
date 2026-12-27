@php
    $hasActions = true;
    $columns = 8;
    $searchText = trim($search);
    $rupees = fn ($amount) => '₹'.(new NumberFormatter('en_IN', NumberFormatter::DECIMAL))->format((float) $amount);
    $pills = ['all' => 'All Products', 'active' => 'Active', 'inactive' => 'Inactive', 'normal' => 'Normal', 'variable' => 'Variable'];
@endphp
<div>
<x-business.panel :admin-business-id="$adminBusinessId">
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="Package" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Products') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create and manage normal and variable products') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2 header-actions-mobile-full">
            @if ($canBulk)
                <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-2 btn-mobile-full" data-sidepan x-on:click="$dispatch('open-bulk-images')">
                    <x-icon name="Upload" :size="18" />
                    {{ __('Bulk Image Upload') }}
                </button>
            @endif
            @if ($canCreate)
                <a wire:navigate href="{{ $base }}/products/add" class="btn btn-primary d-inline-flex align-items-center gap-2 btn-mobile-full">
                    <x-icon name="Plus" :size="18" />
                    {{ __('Add Product') }}
                </a>
            @endif
        </div>
    </div>

    @if ($canBulk)
        <livewire:business.bulk-images />
    @endif

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach ($pills as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $filter === $key]) wire:click="setFilter('{{ $key }}')">
                                {{ __($label) }}
                                <span class="pill-count-badge">{{ $counts[$key] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search products...') }}" wire:model.live.debounce.300ms="search"
                            style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}">
                                <x-icon name="X" :size="16" />
                            </button>
                        @endif
                    </div>
                    <x-business.page-size :per-page="$perPage" />
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th class="sortable" style="width:60px" wire:click="sortBy('id')"><div class="d-flex align-items-center gap-1"><span>#</span><x-business.sort-icon field="id" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:70px">{{ __('Image') }}</th>
                        <th class="sortable" wire:click="sortBy('name')"><div class="d-flex align-items-center gap-1"><span>{{ __('Product Name') }}</span><x-business.sort-icon field="name" :sort="$sort" :direction="$direction" /></div></th>
                        <th>{{ __('Category') }}</th>
                        <th class="sortable" wire:click="sortBy('mrp')"><div class="d-flex align-items-center gap-1"><span>MRP</span><x-business.sort-icon field="mrp" :sort="$sort" :direction="$direction" /></div></th>
                        <th class="sortable" wire:click="sortBy('salePrice')"><div class="d-flex align-items-center gap-1"><span>{{ __('Sale Price') }}</span><x-business.sort-icon field="salePrice" :sort="$sort" :direction="$direction" /></div></th>
                        <th class="sortable" wire:click="sortBy('status')"><div class="d-flex align-items-center gap-1"><span>{{ __('Status') }}</span><x-business.sort-icon field="status" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $product)
                        @php
                            $view = "$base/products/{$product->id}/view";
                            $thumb = \App\Support\WebImage::url($product->images->first()?->image);
                            $hasPrimary = $product->images->contains('isPrimary', 1);
                            $prices = ['mrp' => \App\Services\Business\Products::priceRange($product, 'mrp'), 'salePrice' => \App\Services\Business\Products::priceRange($product, 'salePrice')];
                        @endphp
                        <tr class="product-table-row" wire:key="product-{{ $product->id }}" x-on:dblclick="Livewire.navigate(@js($view))" style="cursor:pointer" title="{{ __('Double click to view product details') }}">
                            <td>{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td style="width:70px" x-on:dblclick.stop>
                                <a href="{{ $view }}" class="text-decoration-none d-inline-block" title="{{ __('View product details') }}">
                                    @if ($thumb)
                                        <img src="{{ $thumb }}" alt="{{ $product->name }}" class="rounded-2 border flex-shrink-0" loading="lazy" decoding="async" style="width:40px;height:40px;object-fit:cover;display:block" />
                                    @else
                                        <div class="rounded-2 border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width:40px;height:40px;background:#f8fafc"><x-icon name="Package" :size="20" class="text-muted" /></div>
                                    @endif
                                </a>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <a href="{{ $view }}" class="fw-semibold text-heading text-decoration-none hover-primary" translate="no">{{ $product->name }}</a>
                                    <span class="badge bg-label-secondary font-monospace" style="font-size:11px;padding:3px 7px;border-radius:6px;font-weight:600;letter-spacing:0.03em" title="SKU: {{ $product->sku }}">{{ $product->sku }}</span>
                                    @if ($product->productType === 'VARIABLE')
                                        <span class="badge bg-label-info" style="font-size:11px;padding:3px 7px;border-radius:6px;font-weight:600">{{ __('Variable') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div translate="no">{{ $product->category?->name ?: '—' }}</div>
                                @if ($product->subcategory?->name)
                                    <small class="text-muted" translate="no">{{ $product->subcategory->name }}</small>
                                @endif
                            </td>
                            @foreach ($prices as $field => [$min, $max])
                                <td>
                                    @if ($min === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <span @class(['fw-semibold text-heading' => $field === 'salePrice']) @if ($min != $max) style="white-space:nowrap" @endif>{{ $min == $max ? $rupees($min) : $rupees($min).' – '.$rupees($max) }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td x-on:dblclick.stop>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <label class="custom-table-switch" title="{{ ! $canUpdate ? __('No permission to update status') : ($product->status === 0 && ! $hasPrimary ? __('Primary image is required before activating') : __('Click to toggle status')) }}">
                                        <input type="checkbox" @checked($product->status === 1) @disabled(! $canUpdate) wire:click.prevent="toggle({{ $product->id }})" wire:loading.attr="disabled" wire:target="toggle({{ $product->id }})" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $product->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}">
                                        <span class="status-dot {{ $product->status === 1 ? 'active' : 'inactive' }}"></span>
                                        {{ $product->status === 1 ? __('Active') : __('Inactive') }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-end pe-4" x-on:dblclick.stop>
                                <x-business.action-menu>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" href="{{ $view }}" style="font-size:13px;cursor:pointer">
                                            <x-icon name="Eye" :size="14" class="me-2 text-info" /><span>{{ __('View') }}</span>
                                        </a>
                                    </li>
                                    @if ($canUpdate)
                                        <li>
                                            <a wire:navigate class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" href="{{ $base }}/products/{{ $product->id }}/edit" style="font-size:13px;cursor:pointer">
                                                <x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span>
                                            </a>
                                        </li>
                                    @endif
                                    @if ($canDelete)
                                        <li>
                                            <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $product->id }})" data-confirm="askDelete" data-confirm-name="{{ $product->name }}" style="font-size:13px;cursor:pointer">
                                                <x-icon name="Trash2" :size="14" class="me-2" /><span>{{ __('Delete') }}</span>
                                            </button>
                                        </li>
                                    @endif
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columns }}" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Package" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No products found') }}</h6>
                                <p class="text-muted small mb-0">
                                    @if ($searchText !== '')
                                        {{ __('No matching products found for ":query".', ['query' => $searchText]) }}
                                    @elseif ($filter !== 'all')
                                        {{ __('No :status products available.', ['status' => __($filter)]) }}
                                    @else
                                        {{ __('Get started by adding your first product.') }}
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $filter !== 'all'" />
    </div>

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => ['kind' => 'delete']]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Product')])" confirm="delete({{ $confirm['id'] }})" cancel="$set('confirm', null)">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('product') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :entity record.', ['entity' => __('product')]) }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm && $confirm['kind'] === 'primary')
        <x-business.confirm :preview="$preview" :title="__('Primary Image Required')" confirm="$set('confirm', null)" confirm-label="OK" confirm-class="swal2-custom-primary-btn" icon-color="#f59e0b" confirm-icon="check">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                <strong>"{{ $confirm['name'] }}"</strong> {{ __('cannot be activated because it does not have a primary image.') }}
                <br/><br/>
                {{ __('Please edit the product and upload a primary image first.') }}
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-business.panel>
</div>
