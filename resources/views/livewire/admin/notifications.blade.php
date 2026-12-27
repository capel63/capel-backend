@php
    $listDate = fn ($time) => $time ? $time->copy()->timezone('Asia/Kolkata')->format('j M Y, g:i a') : '-';
    $badge = fn (string $status) => match (true) {
        $status === 'COMPLETED' => 'bg-label-success',
        in_array($status, ['FAILED', 'PARTIALLY_FAILED'], true) => 'bg-label-danger',
        $status === 'SCHEDULED' => 'bg-label-info',
        $status === 'DRAFT' => 'bg-label-secondary',
        in_array($status, ['PROCESSING', 'QUEUED'], true) => 'bg-label-warning',
        default => 'bg-label-primary',
    };
    $searchText = trim($search);
    $canManage = $actor->can(['notifications.update', 'notifications.send', 'notifications.schedule']);
    $sortIcon = fn (string $field) => $sort !== $field ? ['ArrowUpDown', 11, 'text-muted opacity-50'] : [$direction === 'asc' ? 'ArrowUp' : 'ArrowDown', 13, 'text-primary'];
    $columns = [['id', '#', 60], ['title', 'Title', null], ['status', 'Status', 140], ['scheduled_at', 'Scheduled', 160], ['delivered', 'Delivered', 130], ['failed', 'Failed / Skipped', 150]];
@endphp
<div @if ($ready) wire:poll.{{ $active ? '2s' : '12s' }} @endif>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Bell" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Notifications') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Create messages, schedule broadcasts and track results') }}</p>
        </div>
        @if ($actor->can('notifications.create') && $ready)
            <div class="header-actions-mobile-full flex-shrink-0">
                <a wire:navigate href="/admin/notifications/add" class="btn btn-primary d-inline-flex align-items-center justify-content-center btn-mobile-full"><x-icon name="Plus" :size="18" class="me-1" />{{ __('Add Notification') }}</a>
            </div>
        @endif
    </div>

    @if (! $ready)
        <div class="card shadow-sm border-0 rounded-3 text-center py-5 px-4 bg-white">
            <div class="py-4 my-2 mx-auto" style="max-width:500px">
                <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width:64px;height:64px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Bell" :size="30" /></div>
                <h5 class="fw-bold text-heading mb-2">{{ __('Firebase Setup Required') }}</h5>
                <p class="text-muted small mb-4" style="line-height:1.6">{{ __('Firebase is not configured yet. To create, manage, schedule, and send push notifications to app users, you need to connect your Firebase service account first.') }}</p>
                @if ($actor->isSuperAdmin())
                    <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 py-2" data-sidepan wire:click="openSetup"><x-icon name="Settings" :size="16" /><span>{{ __('Set up Firebase') }}</span></button>
                @else
                    <div class="alert alert-light border small text-muted py-2 px-3 d-inline-flex align-items-center gap-2 mb-0"><x-icon name="AlertCircle" :size="16" class="text-warning flex-shrink-0" /><span>{{ __('Please contact a Super Admin to configure Firebase push notifications.') }}</span></div>
                @endif
            </div>
        </div>
    @else
        <div class="modern-datatable-card">
            <div class="modern-datatable-toolbar">
                <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="table-filter-pills">
                            @foreach (\App\Services\Admin\Notifications::FILTERS as $key => $label)
                                @php
                                    $count = match ($key) {
                                        'all' => array_sum($counts),
                                        'FAILED' => ($counts['FAILED'] ?? 0) + ($counts['PARTIALLY_FAILED'] ?? 0),
                                        default => $counts[$key] ?? 0,
                                    };
                                @endphp
                                <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }}<span class="pill-count-badge">{{ $count }}</span></button>
                            @endforeach
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                        <div class="position-relative table-search-box-wrapper">
                            <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                            <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search notifications...') }}" wire:model.live.debounce.300ms="search"
                                style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                            @if ($search !== '')
                                <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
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
                            @foreach ($columns as [$field, $label, $width])
                                @php
                                    [$icon, $iconSize, $iconClass] = $sortIcon($field);
                                @endphp
                                <th class="sortable" wire:click="sortBy('{{ $field }}')" @if ($width) style="width:{{ $width }}px" @endif>
                                    <div class="d-flex gap-1 align-items-center">{{ __($label) }} <x-icon :name="$icon" :size="$iconSize" :class="$iconClass" /></div>
                                </th>
                            @endforeach
                            <th style="width:120px" class="text-end pe-4">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $index => $item)
                            @php
                                $editable = \App\Services\Admin\Notifications::editable($item);
                                $manageable = $editable || $item->status === 'PAUSED';
                            @endphp
                            <tr wire:key="notification-{{ $item->id }}" class="cursor-pointer" x-on:dblclick="Livewire.navigate('/admin/notifications/{{ $item->id }}/view')">
                                <td><span class="fw-medium text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                                <td>
                                    <div class="fw-semibold text-heading text-truncate" style="max-width:280px" title="{{ $item->title }}">{{ $item->title }}</div>
                                    <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                        <small class="text-muted">{{ $listDate($item->createdAt) }}</small>
                                        @if ($item->product_id)
                                            <span class="badge rounded-pill bg-label-primary d-inline-flex align-items-center gap-1"><x-icon name="Package" :size="11" aria-hidden="true" />{{ $item->product_name ?: __('Product #:id', ['id' => $item->product_id]) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $badge($item->status) }}">{{ str_replace('_', ' ', $item->status) }}</span>
                                    @if (in_array($item->status, ['FAILED', 'PARTIALLY_FAILED'], true) && ($item->last_error || $item->failed > 0))
                                        <small class="text-danger d-block mt-1 text-truncate" style="max-width:150px;font-size:11px" title="{{ $item->last_error ?: ($item->failed ?: 1).' failed' }}">{{ $item->last_error ?: ($item->failed ?: 1).' '.__('failed') }}</small>
                                    @endif
                                </td>
                                <td>{{ $listDate($item->scheduled_at) }}</td>
                                <td>{{ $item->delivered ?? 0 }}</td>
                                <td>{{ $item->failed ?? 0 }}</td>
                                <td class="text-end pe-4" x-on:dblclick.stop>
                                    <x-business.action-menu>
                                        <li><a wire:navigate href="/admin/notifications/{{ $item->id }}/view" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="Eye" :size="14" class="me-2 text-info" /><span>{{ __('View') }}</span></a></li>
                                        @if ($manageable && $canManage)
                                            <li><a wire:navigate href="/admin/notifications/{{ $item->id }}/edit" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer">
                                                <x-icon :name="$editable && $actor->can('notifications.update') ? 'Pencil' : 'Send'" :size="14" class="me-2 text-primary" />{{ __('Manage Notification') }}</a></li>
                                        @endif
                                        @if ($editable && in_array($item->status, ['SCHEDULED', 'QUEUED'], true) && $actor->can('notifications.schedule'))
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-warning" wire:click="askCancel({{ $item->id }})" data-confirm="askCancel" data-confirm-name="{{ $item->title }}" style="font-size:13px;cursor:pointer"><x-icon name="Calendar" :size="14" class="me-2" />{{ __('Cancel Sending') }}</button></li>
                                        @endif
                                        @if (! in_array($item->status, ['PROCESSING', 'QUEUED', 'SCHEDULED'], true) && $actor->can('notifications.delete'))
                                            <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ $item->title }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                        @endif
                                    </x-business.action-menu>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted">{{ __('No notifications found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$searchText !== '' || $status !== 'all'" />
        </div>
    @endif

    @if ($setup)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="firebase-setup-title" style="max-width:580px;width:100%" x-data x-on:keydown.escape.window="$wire.closeSetup()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="Bell" :size="20" /></div>
                    <div>
                        <h5 id="firebase-setup-title" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Set up Firebase') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Connect Firebase to send push notifications') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon text-muted p-1" aria-label="{{ __('Close') }}" wire:click="closeSetup" wire:loading.attr="disabled" wire:target="saveSetup"><x-icon name="X" :size="20" /></button>
            </div>
            <form class="d-flex flex-column flex-grow-1 overflow-hidden m-0" wire:submit="saveSetup">
                <div class="custom-sidepan-body p-4" style="overflow-y:auto">
                    @if ($setupError)
                        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 small" role="alert"><x-icon name="AlertCircle" :size="16" class="flex-shrink-0" />{{ $setupError }}</div>
                    @endif
                    <label class="form-label fw-semibold" for="firebase-service-account">{{ __('Service account JSON') }} <span class="text-danger">*</span></label>
                    <textarea id="firebase-service-account" class="form-control font-monospace firebase-json-textarea" style="height:50dvh;resize:vertical" wire:model="serviceAccount" spellcheck="false" autocomplete="off" maxlength="20000" required wire:loading.attr="disabled" wire:target="saveSetup"></textarea>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeSetup" wire:loading.attr="disabled" wire:target="saveSetup"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="saveSetup">
                        <span wire:loading.flex wire:target="saveSetup" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="saveSetup"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ __('Save Changes') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => ['kind' => 'delete', 'title' => ':name'], 'askCancel' => ['kind' => 'cancel', 'title' => ':name']]) as $preview => $confirm)
    @if ($confirm && $confirm['kind'] === 'delete')
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('Notification')])" confirm="confirmAction" cancel="closeConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('notification') }} <strong style="color:#0f172a">"{{ $confirm['title'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the notification record. Previously sent push notifications cannot be recalled.') }}</div>
            </div>
        </x-business.confirm>
    @elseif ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Cancel Sending?')" confirm="confirmAction" cancel="closeConfirm" confirm-label="Yes, Cancel" confirm-icon="x-circle" icon-color="#f59e0b" cancel-label="Keep Scheduled">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to cancel scheduled notification') }} <strong style="color:#0f172a">"{{ $confirm['title'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This notification will not be sent. You can edit and schedule it again later.') }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
