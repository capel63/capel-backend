@php
    use App\Services\Admin\Activities as ActivityService;
    use App\Support\ActivityAudit;

    $searchText = trim($search);
    $today = now('Asia/Kolkata')->format('d M Y');
    $yesterday = now('Asia/Kolkata')->subDay()->format('d M Y');
    $lastGroup = null;
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                    <x-icon name="History" :size="20" />
                </div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Activity Logs') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Track, monitor and audit system activities across all modules') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            <button type="button" @class(['btn btn-sm d-inline-flex align-items-center justify-content-center gap-2 px-3.5 btn-mobile-full', 'btn-primary shadow-sm text-white' => $filterCount > 0, 'btn-outline-secondary bg-white text-heading' => $filterCount === 0])
                data-sidepan wire:click="openFilter" title="{{ __('Filter activities') }}"
                style="border-radius:8px;font-size:13px;font-weight:500;height:38px;border:{{ $filterCount > 0 ? '1px solid #2563EB' : '1px solid #d1d5db' }};transition:all 0.15s ease">
                <x-icon name="Filter" :size="15" :class="$filterCount > 0 ? 'text-white' : 'text-primary'" />
                <span>{{ __('Filter') }}</span>
                @if ($filterCount > 0)
                    <span class="badge rounded-pill bg-white text-primary fw-bold" style="font-size:11px;padding:2px 7px">{{ $filterCount }}</span>
                @endif
            </button>
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex align-items-center justify-content-end gap-2 w-100 table-toolbar-right">
                <div class="position-relative table-search-box-wrapper">
                    <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                    <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search activity description...') }}" wire:model.live.debounce.350ms="search"
                        style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                    @if ($search !== '')
                        <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                    @endif
                </div>
                <x-business.page-size :per-page="$perPage" />
            </div>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="width:60px" class="sortable" wire:click="sortBy('id')"><div class="d-flex align-items-center gap-1"><span>#</span><x-business.sort-icon field="id" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:130px" class="sortable" wire:click="sortBy('createdAt')"><div class="d-flex align-items-center gap-1"><span>{{ __('Time') }}</span><x-business.sort-icon field="createdAt" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:160px" class="sortable" wire:click="sortBy('user_name')"><div class="d-flex align-items-center gap-1"><span>{{ __('User') }}</span><x-business.sort-icon field="user_name" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:130px" class="sortable" wire:click="sortBy('module')"><div class="d-flex align-items-center gap-1"><span>{{ __('Module') }}</span><x-business.sort-icon field="module" :sort="$sort" :direction="$direction" /></div></th>
                        <th style="width:130px" class="sortable" wire:click="sortBy('action')"><div class="d-flex align-items-center gap-1"><span>{{ __('Action') }}</span><x-business.sort-icon field="action" :sort="$sort" :direction="$direction" /></div></th>
                        <th><span>{{ __('Description') }}</span></th>
                        <th style="width:100px" class="text-end pe-4"><span>{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $activity)
                        @php
                            $time = ActivityService::ist($activity);
                            $group = $time->format('d M Y');
                            $newGroup = $group !== $lastGroup;
                            $lastGroup = $group;
                            [$actionBg, $actionColor, $actionBorder] = ActivityAudit::listActionStyle($activity->action);
                            [$moduleBg, $moduleColor, $moduleBorder] = ActivityAudit::listModuleStyle($activity->module);
                        @endphp
                        @if ($newGroup)
                            <tr class="activity-date-group-row" wire:key="group-{{ $activity->id }}">
                                <td colspan="7" class="text-center" style="background-color:#f8fafc;padding:8px 16px;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;text-align:center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <div class="d-flex align-items-center justify-content-center rounded-2" style="width:24px;height:24px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Calendar" :size="13" /></div>
                                        <span class="fw-semibold text-heading" style="font-size:13px">{{ $group }}</span>
                                        @if ($group === $today)
                                            <span class="badge" style="background-color:#dbeafe;color:#1d4ed8;font-size:11px;padding:2.5px 8px;border-radius:6px;font-weight:600">{{ __('Today') }}</span>
                                        @elseif ($group === $yesterday)
                                            <span class="badge" style="background-color:#f1f5f9;color:#475569;font-size:11px;padding:2.5px 8px;border-radius:6px;font-weight:600">{{ __('Yesterday') }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endif
                        <tr wire:key="activity-{{ $activity->id }}" x-on:dblclick="Livewire.navigate('/admin/activities/{{ $activity->id }}')" style="cursor:pointer" title="{{ __('Double click to view activity details') }}">
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td><span class="text-muted fw-medium" style="font-size:12.5px;white-space:nowrap">{{ $time->format('h:i A') }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:30px;height:30px;background-color:#2563EB;color:#ffffff;font-size:11.5px">{{ mb_strtoupper(mb_substr($activity->user_name ?: 'S', 0, 1)) }}</div>
                                    <div><span class="fw-medium text-heading d-block" style="font-size:13px">{{ $activity->user_name ?: __('System') }}</span></div>
                                </div>
                            </td>
                            <td><span class="badge" style="background-color:{{ $moduleBg }};color:{{ $moduleColor }};border:1px solid {{ $moduleBorder }};font-size:11.5px;font-weight:500;padding:4px 8px;border-radius:6px">{{ $activity->module }}</span></td>
                            <td><span class="badge" style="background-color:{{ $actionBg }};color:{{ $actionColor }};border:1px solid {{ $actionBorder }};font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;text-transform:none">{{ ActivityService::actionLabel($activity->action) }}</span></td>
                            <td><span class="text-heading" style="font-size:13px;word-break:break-word;max-width:520px;display:inline-block">{{ $activity->description }}</span></td>
                            <td class="text-end pe-4" x-on:dblclick.stop>
                                <x-business.action-menu>
                                    <li>
                                        <a wire:navigate href="/admin/activities/{{ $activity->id }}" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer">
                                            <x-icon name="Eye" :size="14" class="me-2 text-primary" /><span>{{ __('View') }}</span>
                                        </a>
                                    </li>
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="History" :size="28" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No activity logs found') }}</h6>
                                <p class="text-muted small mb-0">{{ $searchText !== '' ? __('No matching logs found for ":query".', ['query' => $searchText]) : __('No activity logs have been recorded yet.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="(bool) $filtered" />
    </div>

    @if ($filterOpen)
        @include('livewire.admin.partials.activity-filter')
    @endif
</div>
</x-admin.panel>
</div>
