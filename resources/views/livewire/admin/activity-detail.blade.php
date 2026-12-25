@php
    use App\Services\Admin\Activities as ActivityService;
    use App\Support\ActivityAudit;

    if ($activity) {
        $time = ActivityService::ist($activity);
        [$actionBg, $actionColor, $actionBorder] = ActivityAudit::actionStyle($activity->action);
        [$moduleBg, $moduleColor, $moduleBorder] = ActivityAudit::moduleStyle($activity->module);
        $moduleIcon = ActivityAudit::moduleIcon($activity->module);
        $client = ActivityAudit::device($activity->user_agent);
        $actionLabel = ActivityService::actionLabel($activity->action);
        $upper = strtoupper($activity->action);
        $isAuth = str_contains($upper, 'LOGIN') || str_contains($upper, 'LOGOUT') || str_contains($upper, '2FA') || str_contains($upper, 'PASSWORD') || $activity->module === 'Auth';
    }
@endphp
<div>
<x-admin.panel>
@if (! $activity)
    <div class="container-fluid flex-grow-1 px-0 pt-3 pb-4">
        <div class="card shadow-sm border-0 rounded-4 p-5 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mx-auto mb-3" style="width:56px;height:56px;background-color:#fef2f2;color:#dc2626"><x-icon name="AlertCircle" :size="30" /></div>
            <h5 class="fw-bold text-heading mb-2">{{ __('Activity Not Found') }}</h5>
            <p class="text-muted mb-4">{{ __($error ?: 'The requested activity log could not be found.') }}</p>
            <div>
                <a wire:navigate href="/admin/activities" class="btn btn-primary d-inline-flex align-items-center gap-2"><x-icon name="ArrowLeft" :size="16" /><span>{{ __('Back to Activity Logs') }}</span></a>
            </div>
        </div>
    </div>
@else
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2.5 flex-wrap mb-1">
            <div class="d-flex align-items-center gap-2 mb-0">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Activity" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Activity Log #:id', ['id' => $activity->id]) }}</h4>
            </div>
            <span class="badge rounded-pill" style="background-color:{{ $actionBg }};color:{{ $actionColor }};border:1px solid {{ $actionBorder }};padding:5px 13px;font-size:12px;font-weight:600">{{ $actionLabel }}</span>
            <span class="badge rounded-pill d-inline-flex align-items-center gap-1.5" style="background-color:{{ $moduleBg }};color:{{ $moduleColor }};border:1px solid {{ $moduleBorder }};padding:5px 13px;font-size:12px;font-weight:600">
                <x-icon :name="$moduleIcon" :size="13" /><span>{{ $activity->module }}</span>
            </span>
        </div>
        <p class="text-muted small mb-0 d-flex align-items-center gap-1.5">
            <x-icon name="Clock" :size="13" class="text-primary" />
            <span>{{ __('Recorded on:') }}</span>
            <strong class="text-heading ms-0.5">{{ $time->format('d M Y, h:i:s A') }}</strong>
        </p>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['TRIGGERED BY', $activity->user_name ?: __('System'), null, 'background:linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);color:#ffffff;font-weight:700;font-size:18px', null],
            ['TARGET ENTITY', __(':module Module', ['module' => $activity->module]), $moduleIcon, 'background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe', null],
            ['IP ADDRESS', $activity->ip_address ?: '127.0.0.1', 'Globe', 'background-color:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0', 'font-monospace'],
            ['EVENT TIMESTAMP', $time->format('d M Y, h:i A'), 'Clock', 'background-color:#fef3c7;color:#d97706;border:1px solid #fde68a', 'time'],
        ] as [$caption, $value, $icon, $boxStyle, $kind])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="audit-stat-card d-flex align-items-center">
                    <div class="d-flex align-items-center gap-3 w-100">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width:46px;height:46px;{{ $boxStyle }}">
                            @if ($icon)
                                <x-icon :name="$icon" :size="22" />
                            @else
                                {{ mb_strtoupper(mb_substr($activity->user_name ?: 'U', 0, 1)) }}
                            @endif
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-muted small d-block fw-semibold mb-0.5" style="font-size:11px;letter-spacing:0.05em">{{ __($caption) }}</span>
                            <h6 @class(['fw-bold text-heading mb-0 text-truncate', 'font-monospace' => $kind === 'font-monospace']) @if ($kind === 'font-monospace') style="font-size:14px" @elseif ($kind === 'time') style="font-size:13.5px" @endif title="{{ $value }}">{{ $value }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="audit-stat-card d-flex flex-column justify-content-center">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width:28px;height:28px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Activity" :size="15" /></div>
                    <span class="text-muted small fw-semibold" style="font-size:11px;letter-spacing:0.05em">{{ __('EVENT DESCRIPTION') }}</span>
                </div>
                <p class="mb-0 fw-semibold text-heading" style="font-size:14.5px;line-height:1.6">{{ $activity->description }}</p>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="audit-stat-card d-flex flex-column justify-content-center">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width:28px;height:28px;background-color:#f1f5f9;color:#475569;border:1px solid #e2e8f0"><x-icon name="Monitor" :size="15" /></div>
                        <span class="text-muted small fw-semibold" style="font-size:11px;letter-spacing:0.05em">{{ __('CLIENT & DEVICE') }}</span>
                    </div>
                    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1.5" style="font-size:11.5px;padding:4px 10px;font-weight:600">
                        <x-icon :name="$client['deviceType'] === 'Mobile' ? 'Smartphone' : 'Laptop'" :size="13" /><span>{{ __($client['deviceType']) }}</span>
                    </span>
                </div>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Globe" :size="18" /></div>
                        <div>
                            <div class="fw-bold text-heading" style="font-size:13.5px">{{ $client['browser'] }}</div>
                            <div class="text-muted" style="font-size:12px">{{ __('OS:') }} <span class="text-dark fw-medium">{{ $client['os'] }}</span></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                        <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 fw-semibold" style="font-size:11.5px">{{ $client['browserShort'] }}</span>
                        <span class="badge rounded-pill bg-white text-muted border px-2.5 py-1" style="font-size:11.5px">{{ $client['osShort'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="audit-diff-card mb-4">
        <div class="border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-3" style="background-color:#fafbfc">
            <div>
                <h5 class="fw-bold text-heading mb-1 d-flex align-items-center gap-2" style="font-size:16px"><x-icon name="Layers" :size="18" class="text-primary" /><span>{{ __('State Changes & Audit Comparison') }}</span></h5>
                <p class="text-muted small mb-0 ms-1">{{ __('Detailed audit comparison of record attributes before and after this event') }}</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if ($old !== null && $new !== null)
                    <span @class(['badge rounded-pill', 'bg-primary-subtle text-primary border border-primary-subtle' => $changedKeys, 'bg-light text-muted border' => ! $changedKeys]) style="font-size:11.5px;padding:5px 12px;font-weight:600">
                        {{ $changedKeys ? trans_choice(':count change detected|:count changes detected', count($changedKeys), ['count' => count($changedKeys)]) : __('No attribute changes') }}
                    </span>
                @endif
                <span class="badge rounded-pill" style="background-color:{{ $actionBg }};color:{{ $actionColor }};border:1px solid {{ $actionBorder }};font-size:11.5px;padding:5px 12px;font-weight:600">{{ __('Action:') }} {{ $actionLabel }}</span>
                @if ($changedKeys && count($changedKeys) < count($keys))
                    <div class="table-filter-pills ms-1">
                        <button type="button" @class(['table-filter-pill-btn', 'active' => ! $changedOnly]) wire:click="$set('changedOnly', false)">{{ __('All') }} <span class="pill-count-badge">{{ count($keys) }}</span></button>
                        <button type="button" @class(['table-filter-pill-btn', 'active' => $changedOnly]) wire:click="$set('changedOnly', true)">{{ __('Changed') }} <span class="pill-count-badge">{{ count($changedKeys) }}</span></button>
                    </div>
                @endif
            </div>
        </div>

        <div class="p-0">
            @if ($shownKeys)
                <div class="table-responsive">
                    <table class="audit-diff-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:22%">{{ __('ATTRIBUTE') }}</th>
                                <th style="width:36%">{{ __('PREVIOUS VALUE (BEFORE)') }}</th>
                                <th style="width:6%;text-align:center">{{ __('DIFF') }}</th>
                                <th style="width:36%">{{ __('UPDATED VALUE (AFTER)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shownKeys as $key)
                                @php
                                    $oldValue = $old[$key] ?? null;
                                    $newValue = $new[$key] ?? null;
                                    $isChanged = ActivityAudit::changed($old, $new, $key);
                                @endphp
                                <tr @class(['is-changed' => $isChanged]) wire:key="diff-{{ $key }}">
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="{{ $isChanged ? 'fw-bold text-heading' : 'text-muted fw-medium' }}">{{ __(ActivityAudit::label($key)) }}</span>
                                            @if ($isChanged)
                                                <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle" style="font-size:9.5px;padding:2px 7px;font-weight:600">{{ __('Modified') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        @if ($old !== null)
                                            <div class="audit-diff-old-val {{ $isChanged ? 'changed' : '' }}">
                                                @include('livewire.admin.partials.activity-value', ['value' => $oldValue, 'key' => $key, 'isOld' => true, 'other' => $newValue])
                                            </div>
                                        @else
                                            <span class="text-muted fst-italic small">{{ in_array(strtolower($key), ['details', 'total', 'createdcount', 'created_count', 'updatedcount', 'updated_count'], true) ? __('— (Batch Operation Snapshot)') : __('— (Initial Record)') }}</span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        @if ($isChanged)
                                            <span class="badge rounded-circle bg-primary-subtle text-primary border border-primary-subtle p-1.5 d-inline-flex align-items-center justify-content-center shadow-xs" title="{{ __('Value Modified') }}"><x-icon name="ArrowRight" :size="13" /></span>
                                        @else
                                            <span class="text-muted small opacity-50">—</span>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        @if ($new !== null)
                                            <div class="audit-diff-new-val {{ $isChanged ? 'changed' : '' }}">
                                                @include('livewire.admin.partials.activity-value', ['value' => $newValue, 'key' => $key, 'isOld' => false, 'other' => $oldValue])
                                            </div>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">{{ __('Deleted') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @elseif ($keys)
                <div class="text-center rounded-4 p-4 p-md-5" style="background-color:#fafbfc;border:1px dashed #cbd5e1">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 shadow-xs" style="width:56px;height:56px;background-color:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0"><x-icon name="CheckCircle2" :size="26" /></div>
                    <h6 class="fw-bold text-heading mb-1.5" style="font-size:15.5px">{{ __('No Modified Attributes') }}</h6>
                    <p class="text-muted small mb-3" style="max-width:480px;margin:0 auto;line-height:1.5">{{ __('All :count captured record attributes remained identical between the previous and updated state snapshots.', ['count' => count($keys)]) }}</p>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5" wire:click="$set('changedOnly', false)">
                        <x-icon name="Table" :size="13" /><span>{{ __('View All :count Attributes', ['count' => count($keys)]) }}</span>
                    </button>
                </div>
            @else
                <div class="text-center rounded-4 p-4 p-md-5" style="background-color:#fafbfc;border:1px dashed #cbd5e1">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 shadow-xs" style="width:60px;height:60px;background-color:{{ $isAuth ? '#eff6ff' : '#f8fafc' }};color:{{ $isAuth ? '#2563EB' : '#64748b' }};border:{{ $isAuth ? '1px solid #dbeafe' : '1px solid #e2e8f0' }}">
                        @if ($isAuth)
                            <x-icon name="ShieldCheck" :size="28" stroke-width="2.2" />
                        @else
                            <x-icon name="Database" :size="26" />
                        @endif
                    </div>
                    <h6 class="fw-bold text-heading mb-1.5" style="font-size:15.5px">{{ $isAuth ? __('Authentication & Session Event') : __('No State Payload Recorded') }}</h6>
                    <p class="text-muted small mb-3.5" style="max-width:560px;margin:0 auto;line-height:1.6">
                        {{ $isAuth
                            ? __('This activity represents a direct security and session action (:action). Attribute state diffs (before & after values) are only captured when data records are created, updated, or removed.', ['action' => $actionLabel])
                            : __('This event did not require capturing attribute state snapshots (e.g. general session navigation or read-only access).') }}
                    </p>
                    <div class="d-flex align-items-center justify-content-center flex-wrap gap-2 pt-1">
                        <span class="badge rounded-pill bg-white text-heading border shadow-xs d-inline-flex align-items-center gap-1.5" style="padding:6px 14px;font-size:11.5px;font-weight:500"><x-icon name="CheckCircle2" :size="13" class="text-success" />{{ __('Event Recorded') }}</span>
                        <span class="badge rounded-pill bg-white text-muted border shadow-xs d-inline-flex align-items-center gap-1.5" style="padding:6px 14px;font-size:11.5px;font-weight:500"><x-icon name="Layers" :size="13" class="text-primary" />{{ __('Zero Record Mutations') }}</span>
                        <span class="badge rounded-pill bg-white text-muted border shadow-xs d-inline-flex align-items-center gap-1.5" style="padding:6px 14px;font-size:11.5px;font-weight:500"><x-icon name="Clock" :size="13" class="text-warning" />{{ __('Point-in-Time Event') }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endif
</x-admin.panel>
</div>
