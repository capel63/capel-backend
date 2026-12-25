<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="Mail" :size="20" aria-hidden="true" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Subscribers') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Email addresses subscribed from the website') }}</p>
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-3">
                <div class="table-filter-pills">
                    <span class="table-filter-pill-btn active" style="cursor:default">{{ __('All Subscribers') }} <span class="pill-count-badge">{{ $registeredTotal }}</span></span>
                </div>
                <div class="position-relative table-search-box-wrapper">
                    <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                    <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search by email') }}" aria-label="{{ __('Search by email') }}" maxlength="150"
                        wire:model.live.debounce.300ms="search" style="height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:36px" />
                    @if ($search !== '')
                        <button type="button" class="datatable-search-clear-btn position-absolute top-50 translate-middle-y border-0 bg-transparent p-0" style="right:12px;z-index:3" wire:click="$set('search', '')" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                    @endif
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        @include('livewire.admin.partials.sort-header', ['field' => 'id', 'label' => '#', 'width' => 80])
                        @include('livewire.admin.partials.sort-header', ['field' => 'email', 'label' => 'Email'])
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $subscriber)
                        <tr wire:key="subscriber-{{ $subscriber->id }}">
                            <td class="fw-medium text-muted">{{ ($page - 1) * 10 + $index + 1 }}</td>
                            <td translate="no">{{ $subscriber->email }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-center py-5"><span class="text-muted">{{ __('No subscribers found') }}</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="10" :filtered="$query !== ''" />
    </div>
</div>
</x-admin.panel>
</div>
