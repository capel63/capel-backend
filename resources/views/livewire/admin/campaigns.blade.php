@php
    $badges = [
        'scheduled' => ['Scheduled', 'bg-info-subtle text-info-emphasis'], 'cancelled' => ['Cancelled', 'bg-secondary-subtle text-secondary'],
        'sending' => ['Sending', 'bg-warning-subtle text-warning-emphasis'], 'completed' => ['Completed', 'bg-success-subtle text-success'],
        'failed' => ['Failed', 'bg-danger-subtle text-danger'], 'interrupted' => ['Interrupted', 'bg-secondary-subtle text-secondary'],
    ];
    $filters = ['' => 'All Campaigns', 'scheduled' => 'Scheduled', 'sending' => 'Sending', 'completed' => 'Completed', 'failed' => 'Failed', 'interrupted' => 'Interrupted', 'cancelled' => 'Cancelled'];
@endphp
<div @if ($sending) wire:poll.4s @endif>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="Megaphone" :size="20" aria-hidden="true" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Campaigns') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Emails sent to your subscribers') }}</p>
        </div>
        @if ($canSend)
            <a wire:navigate href="/admin/campaigns/new" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2"><x-icon name="Send" :size="16" aria-hidden="true" /> {{ __('Send Campaign') }}</a>
        @endif
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-3">
                <div class="table-filter-pills">
                    @foreach ($filters as $key => $label)
                        <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">
                            {{ __($label) }}<span class="pill-count-badge">{{ $key === '' ? $registeredTotal : ($counts[$key] ?? 0) }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="position-relative table-search-box-wrapper">
                    <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                    <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search by subject') }}" aria-label="{{ __('Search by subject') }}" maxlength="150"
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
                        <th scope="col" style="width:60px" aria-label="{{ __('Row number') }}">#</th>
                        @include('livewire.admin.partials.sort-header', ['field' => 'subject', 'label' => 'Subject'])
                        @include('livewire.admin.partials.sort-header', ['field' => 'status', 'label' => 'Status'])
                        <th scope="col">{{ __('Sent') }}</th>
                        <th scope="col">{{ __('Failed') }}</th>
                        <th scope="col">{{ __('Sent By') }}</th>
                        @include('livewire.admin.partials.sort-header', ['field' => 'createdAt', 'label' => 'Date'])
                        <th scope="col" style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $campaign)
                        @php
                            [$badgeLabel, $badgeClass] = $badges[$campaign->status] ?? [ucfirst($campaign->status), 'bg-secondary-subtle text-secondary'];
                        @endphp
                        <tr wire:key="campaign-{{ $campaign->id }}" class="cursor-pointer" x-on:dblclick="Livewire.navigate('/admin/campaigns/{{ $campaign->id }}')">
                            <td class="fw-medium text-muted">{{ ($page - 1) * 10 + $index + 1 }}</td>
                            <td class="fw-medium" translate="no">{{ $campaign->subject }}</td>
                            <td>
                                <span class="badge rounded-pill {{ $badgeClass }}">{{ __($badgeLabel) }}</span>
                                @if ($campaign->status === 'scheduled' && $campaign->scheduled_at)
                                    <div class="small text-muted mt-1 text-nowrap">{{ \App\Services\Admin\Campaigns::ist($campaign->scheduled_at) }}</div>
                                @endif
                            </td>
                            <td>{{ $campaign->sent }} / {{ $campaign->total }}</td>
                            <td>{{ $campaign->failed }}</td>
                            <td translate="no">{{ $campaign->created_by_name ?: '—' }}</td>
                            <td class="text-nowrap">{{ \App\Services\Admin\Campaigns::ist($campaign->createdAt) }}</td>
                            <td class="text-end pe-4" x-on:dblclick.stop>
                                <x-business.action-menu>
                                    <li><a wire:navigate href="/admin/campaigns/{{ $campaign->id }}" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="Eye" :size="14" class="me-2 text-info" /><span>{{ __('Details') }}</span></a></li>
                                    @if ($canSend && $campaign->status === 'scheduled')
                                        <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askCancel({{ $campaign->id }})" data-confirm="askCancel" data-confirm-name="{{ $campaign->subject }}" style="font-size:13px;cursor:pointer"><x-icon name="Ban" :size="14" class="me-2 text-danger" /><span>{{ __('Cancel Sending') }}</span></button></li>
                                    @endif
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Megaphone" :size="26" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No campaigns found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' || $status !== '' ? __('No campaigns match your filters.') : __('Send your first email to your subscribers.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="10" :filtered="$query !== '' || $status !== ''" />
    </div>

    @if ($notice)
        <div class="alert alert-danger mt-3 mb-0" role="alert">{{ __($notice) }}</div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askCancel' => ['subject' => ':name']]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Cancel Sending?')" confirm="cancelCampaign" cancel="closeConfirm" confirm-label="Cancel Sending" confirm-icon="ban">
            <div style="font-size:14px;color:#64748b;line-height:1.55">{{ __('Cancel the scheduled campaign') }} <strong style="color:#0f172a">"{{ $confirm['subject'] }}"</strong>?</div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
