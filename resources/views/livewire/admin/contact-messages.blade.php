<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-1">
            <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="MessageSquare" :size="20" aria-hidden="true" /></div>
            <h4 class="fw-bold mb-0 text-heading">{{ __('Contact Messages') }}</h4>
        </div>
        <p class="text-muted small mb-0 ms-1">{{ __('Messages sent from the website contact form') }}</p>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-3">
                <div class="table-filter-pills">
                    <span class="table-filter-pill-btn active" style="cursor:default">{{ __('All Messages') }} <span class="pill-count-badge">{{ $registeredTotal }}</span></span>
                </div>
                <div class="position-relative table-search-box-wrapper">
                    <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                    <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search by name, email, phone or subject') }}" aria-label="{{ __('Search contact messages') }}" maxlength="150"
                        wire:model.live.debounce.300ms="search" style="height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:36px" />
                    @if ($search !== '')
                        <button type="button" class="datatable-search-clear-btn position-absolute top-50 translate-middle-y border-0 bg-transparent p-0" style="right:12px;z-index:3" wire:click="$set('search', '')" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                    @endif
                </div>
            </div>
        </div>

        <div class="table-responsive" wire:loading.attr="aria-busy">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th scope="col" style="width:60px" aria-label="{{ __('Row number') }}">#</th>
                        @include('livewire.admin.partials.sort-header', ['field' => 'name', 'label' => 'Name'])
                        @include('livewire.admin.partials.sort-header', ['field' => 'email', 'label' => 'Email'])
                        <th scope="col">{{ __('Phone') }}</th>
                        @include('livewire.admin.partials.sort-header', ['field' => 'subject', 'label' => 'Subject'])
                        @include('livewire.admin.partials.sort-header', ['field' => 'createdAt', 'label' => 'Date'])
                        <th scope="col" style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        <tr wire:key="message-{{ $item->id }}" class="cursor-pointer" x-on:dblclick="Livewire.navigate('/admin/contact-messages/{{ $item->id }}')">
                            <td class="fw-medium text-muted">{{ ($page - 1) * 10 + $index + 1 }}</td>
                            <td class="fw-medium" translate="no">{{ $item->name }}</td>
                            <td translate="no">{{ $item->email }}</td>
                            <td class="text-nowrap" translate="no">{{ $item->phone }}</td>
                            <td translate="no">{{ $item->subject }}</td>
                            <td class="text-nowrap">{{ \App\Services\Admin\ContactMessages::ist($item) }}</td>
                            <td class="text-end pe-4" x-on:dblclick.stop>
                                <x-business.action-menu>
                                    <li><a wire:navigate href="/admin/contact-messages/{{ $item->id }}" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="Eye" :size="14" class="me-2 text-info" /><span>{{ __('View') }}</span></a></li>
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="MessageSquare" :size="26" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No messages found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No messages match “:query”.', ['query' => $query]) : __('Messages from the contact form appear here.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="10" :filtered="$query !== ''" />
    </div>
</div>
</x-admin.panel>
</div>
