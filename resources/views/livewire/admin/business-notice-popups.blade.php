@php
    use Illuminate\Support\Js;
    use Illuminate\Support\Str;

    $query = trim($search);
    $preview = fn (string $html) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(preg_replace('/<[^>]*>/', ' ', $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Bell" :size="20" aria-hidden="true" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Business Notice Popups') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create popups and choose which businesses see each one') }}</p>
        </div>
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1" data-sidepan wire:click="create"><x-icon name="Plus" :size="18" /> {{ __('Add Popup') }}</button>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => 'All Popups', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) aria-pressed="{{ $status === $key ? 'true' : 'false' }}" wire:click="setStatus('{{ $key }}')">{{ __($label) }} <span class="pill-count-badge">{{ $counts[$key] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                        <input type="text" @class(['form-control form-control-sm modern-table-search-input', 'has-search-value' => $search !== '']) placeholder="{{ __('Search popup or business…') }}" aria-label="{{ __('Search popups by title or business') }}" maxlength="150"
                            wire:model.live.debounce.300ms="search" style="height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }}" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn position-absolute top-50 translate-middle-y border-0 bg-transparent p-0" style="right:12px;z-index:3" wire:click="$set('search', '')" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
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
                        @foreach ([['id', '#', 60], ['title', 'Popup', null], [null, 'Businesses', 260], ['status', 'Status', 160]] as [$field, $label, $width])
                            @if ($field)
                                <th scope="col" class="sortable" @if ($width) style="width:{{ $width }}px" @endif wire:click="sortBy('{{ $field }}')" @if ($sort === $field) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                    <button type="button" class="d-flex w-100 align-items-center gap-1 p-0 border-0 bg-transparent text-reset text-uppercase fw-semibold" style="font:inherit" @if ($field === 'id') aria-label="{{ __('Sort by record ID') }}" @endif>
                                        {{ __($label) }} <x-business.sort-icon :field="$field" :sort="$sort" :direction="$direction" />
                                    </button>
                                </th>
                            @else
                                <th scope="col" style="width:{{ $width }}px">{{ __($label) }}</th>
                            @endif
                        @endforeach
                        <th scope="col" class="text-end pe-4" style="width:120px">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        <tr wire:key="popup-{{ $item->id }}">
                            <td class="fw-medium text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td class="text-break" style="min-width:240px">
                                <div class="fw-semibold text-heading">{{ $item->title }}</div>
                                <div class="text-muted small" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">{{ Str::limit($preview($item->content), 300) }}</div>
                            </td>
                            <td class="text-break">
                                @if ($item->businesses_count)
                                    <div class="text-heading">{{ $item->businesses->pluck('name')->join(', ') }}</div>
                                    @if ($item->businesses_count > $item->businesses->count())
                                        <div class="small text-primary fw-medium">{{ __('+:count more', ['count' => $item->businesses_count - $item->businesses->count()]) }}</div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <label class="custom-table-switch" title="{{ __('Click to toggle status') }}">
                                        <input type="checkbox" @checked($item->status === 1) aria-label="{{ __('Status of :name', ['name' => $item->title]) }}" wire:click="toggle({{ $item->id }})" wire:loading.attr="disabled" wire:target="toggle" />
                                        <span class="slider"></span>
                                    </label>
                                    <span class="{{ $item->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $item->status === 1 ? 'active' : 'inactive' }}"></span>{{ $item->status === 1 ? __('Active') : __('Inactive') }}</span>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <x-business.action-menu>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $item->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ Str::limit($item->title, 80, '…') }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Bell" :size="28" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No popups found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No popups match “:query”.', ['query' => $query]) : ($status !== 'all' ? __('No :status popups available.', ['status' => __($status)]) : __('Add a popup to get started.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$query !== '' || $status !== 'all'" />
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="businessPopupDrawerTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Bell" :size="20" aria-hidden="true" /></div>
                    <div>
                        <h5 id="businessPopupDrawerTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit Popup') : __('Add Popup') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Choose the businesses and write the notice.') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" aria-label="{{ __('Close') }}" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form class="d-flex flex-column flex-grow-1 overflow-hidden m-0" wire:submit="save" novalidate>
                <div class="custom-sidepan-body">
                    @if ($formError)
                        <div class="alert alert-danger" role="alert">{{ __($formError) }}</div>
                    @endif
                    <div class="position-relative mb-3"
                        x-data="{
                            open: false,
                            query: '',
                            selected: $wire.entangle('popupBusinessIds'),
                            options: {{ Js::from($businessOptions) }},
                            get filtered() { const q = this.query.trim().toLowerCase(); return q ? this.options.filter((item) => item.name.toLowerCase().includes(q) || String(item.business_id).toLowerCase().includes(q)) : this.options },
                            get chosen() { return this.selected.map((id) => this.options.find((item) => item.id === id)).filter(Boolean) },
                            get allShown() { return this.filtered.length > 0 && this.filtered.every((item) => this.selected.includes(item.id)) },
                            get summary() {
                                if (!this.selected.length) return {{ Js::from(__('Select businesses')) }};
                                return this.chosen.length === 1 ? this.chosen[0].name : {{ Js::from(__(':count selected out of :total')) }}.replace(':count', this.chosen.length).replace(':total', this.options.length);
                            },
                            toggle(id) { this.selected = this.selected.includes(id) ? this.selected.filter((item) => item !== id) : [...this.selected, id] },
                            toggleAll() { const ids = this.filtered.map((item) => item.id); this.selected = this.allShown ? this.selected.filter((id) => !ids.includes(id)) : [...new Set([...this.selected, ...ids])] }
                        }"
                        x-on:click.outside="open = false" x-on:keydown.escape.stop="open = false">
                        <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="{ 'is-open': open }">
                            <div id="noticeBusinesses" role="combobox" tabindex="0" aria-haspopup="listbox" x-bind:aria-expanded="open ? 'true' : 'false'"
                                @class(['form-control custom-searchable-select d-flex align-items-center justify-content-between text-start', 'is-invalid' => isset($popupErrors['business_ids'])]) x-bind:class="{ 'is-open': open }"
                                style="cursor:pointer" x-on:click="open = !open; if (open) $nextTick(() => $refs.businessSearch.focus())" x-on:keydown.enter.prevent="open = true">
                                <span class="text-truncate" x-bind:class="selected.length ? 'fw-medium text-heading' : 'text-muted'" style="min-width:0" x-text="summary"></span>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                                    <span role="button" class="text-muted d-flex align-items-center" title="{{ __('Clear selection') }}" aria-label="{{ __('Clear selection') }}" x-show.important="selected.length" x-on:click.stop="selected = []"><x-icon name="X" :size="14" /></span>
                                    <x-icon name="ChevronDown" :size="16" class="text-muted" x-bind:style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
                                </div>
                            </div>
                            <label for="noticeBusinesses">{{ __('Businesses') }} <span class="text-danger">*</span></label>
                        </div>
                        @isset($popupErrors['business_ids'])
                            <div class="invalid-feedback d-block">{{ __($popupErrors['business_ids']) }}</div>
                        @endisset
                        <template x-if="open">
                            <div class="position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg" data-smart-dropdown="true" style="top:100%;margin-top:4px;z-index:1050;border-color:#e2e8f0;overflow:hidden">
                                <div class="p-2 border-bottom position-relative bg-white">
                                    <x-icon name="Search" :size="15" class="text-muted position-absolute" style="left:18px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                                    <input x-ref="businessSearch" type="text" class="form-control role-dropdown-search-input" placeholder="{{ __('Search businesses...') }}" aria-label="{{ __('Search businesses') }}" x-model="query" />
                                    <button type="button" class="role-dropdown-search-clear-btn" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}" x-show="query" x-on:click="query = ''; $refs.businessSearch.focus()"><x-icon name="X" :size="15" /></button>
                                </div>
                                <div role="listbox" aria-multiselectable="true" style="max-height:240px;overflow-y:auto">
                                    <div class="px-3 py-3 small text-muted" x-show="!filtered.length">{{ __('No businesses found.') }}</div>
                                    <template x-if="filtered.length">
                                        <div role="option" x-bind:aria-selected="allShown" class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom" x-bind:class="allShown ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading fw-medium'" style="font-size:13.5px;cursor:pointer" x-on:click="toggleAll()">
                                            <span x-text="(allShown ? {{ Js::from(__('Deselect all')) }} : {{ Js::from(__('Select all')) }}) + (query.trim() ? {{ Js::from(' '.__('shown')) }} : '')"></span>
                                            <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="allShown" />
                                        </div>
                                    </template>
                                    <template x-for="item in filtered" x-bind:key="item.id">
                                        <div role="option" x-bind:aria-selected="selected.includes(item.id)" class="d-flex align-items-center justify-content-between px-3 py-2 custom-dropdown-list-item" x-bind:class="selected.includes(item.id) ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading'" style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" x-on:click="toggle(item.id)">
                                            <div class="d-flex flex-column text-truncate">
                                                <span class="text-truncate fw-medium" style="font-size:13px" x-text="item.name"></span>
                                                <small class="text-muted text-truncate" style="font-size:11.5px" x-text="item.business_id"></small>
                                            </div>
                                            <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="selected.includes(item.id)" />
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                    @include('livewire.admin.partials.popup-fields')
                    <label @class(['sidepan-status-card', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group">
                            <span class="status-title">{{ __('Status') }}</span>
                            <span class="status-subtitle">{{ __('Show this popup to the selected businesses when active') }}</span>
                        </span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                <input type="checkbox" role="switch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                                <span class="slider"></span>
                            </span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" /> {{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> {{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" /> {{ $editingId ? __('Update Popup') : __('Save Popup') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => []]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Popup')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('popup') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('popup')]) }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
