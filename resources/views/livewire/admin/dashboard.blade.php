@php
    $stats = [
        ['/admin/businesses', 'linear-gradient(90deg, #2563eb, #60a5fa)', 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)', 'rgba(37, 99, 235, 0.35)', 'Building2',
            ['#ecfdf5', '#059669', '#a7f3d0', '#10b981', __(':count Active', ['count' => $metrics['activeBusinesses']])], 'Total Businesses', $metrics['businesses'], 'registered', 'Manage merchant profiles', 'text-primary', null],
        ['/admin/businesses', 'linear-gradient(90deg, #059669, #34d399)', 'linear-gradient(135deg, #059669 0%, #047857 100%)', 'rgba(5, 150, 105, 0.35)', 'Package',
            ['#ecfdf5', '#059669', '#a7f3d0', '#10b981', __(':count Active', ['count' => $metrics['activeProducts']])], 'Catalog Products', $metrics['products'], 'items listed', 'Catalog & inventory', null, '#059669'],
        ['/admin/categories', 'linear-gradient(90deg, #7c3aed, #a78bfa)', 'linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%)', 'rgba(124, 58, 237, 0.35)', 'FolderTree',
            ['#f3e8ff', '#7e22ce', '#d8b4fe', null, __(':count Subcategories', ['count' => $metrics['subcategories']])], 'Categories', $metrics['categories'], 'main categories', 'Taxonomy & classification', null, '#7c3aed'],
        ['/admin/users', 'linear-gradient(90deg, #d97706, #fbbf24)', 'linear-gradient(135deg, #d97706 0%, #b45309 100%)', 'rgba(217, 119, 6, 0.35)', 'Users',
            ['#fffbeb', '#b45309', '#fde68a', '#d97706', __(':count Active', ['count' => $metrics['activeUsers']])], 'System Users', $metrics['users'], 'active staff', 'Roles & permissions', null, '#d97706'],
    ];
    $shortcuts = array_filter([
        ['/admin/businesses', 'Building2', 'Businesses', '#eff6ff', '#2563EB', '#dbeafe'],
        ['/admin/categories', 'FolderTree', 'Categories', '#faf5ff', '#7c3aed', '#f3e8ff'],
        ['/admin/roles', 'Layers', 'Roles & Scope', '#ecfdf5', '#059669', '#d1fae5'],
        $user->isSuperAdmin() ? ['/admin/settings/system', 'Sliders', 'System Settings', '#fff7ed', '#ea580c', '#ffedd5'] : null,
        ['/admin/settings/google-drive', 'HardDrive', 'Google Drive', '#f0f9ff', '#0284c7', '#e0f2fe'],
        ['/admin/settings/database-backup', 'Database', 'DB Backup', '#fef2f2', '#dc2626', '#fee2e2'],
    ]);
    $average = $metrics['categories'] > 0 ? number_format($metrics['subcategories'] / $metrics['categories'], 1) : 0;
    $cardHeaderIcon = 'width:36px;height:36px;background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);color:#2563EB;border:1px solid #bfdbfe';
@endphp
<div>
<x-admin.panel>
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/admin/dashboard.css') }}" />
    <div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
        <div class="card border-0 rounded-4 shadow-sm mb-4 overflow-hidden position-relative" style="background:linear-gradient(120deg, #1e40af 0%, #2563eb 50%, #3b82f6 100%);box-shadow:0 8px 24px -4px rgba(37, 99, 235, 0.25)">
            <div class="card-body p-3 p-sm-4 p-md-5 position-relative" style="z-index:2">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                    <div style="min-width:0;max-width:100%">
                        <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-2.5" style="background-color:rgba(37, 99, 235, 0.35);border:1px solid rgba(255, 255, 255, 0.3);backdrop-filter:blur(8px);color:#ffffff;font-size:12px;font-weight:500">
                            <x-icon name="Sparkles" :size="14" style="color:#fde047" />
                            <span>{{ __('Capel Administration Portal') }}</span>
                        </div>
                        <h3 class="fw-bold text-white mb-2" style="font-size:clamp(1.25rem, 2.5vw, 1.625rem);letter-spacing:-0.02em">{{ __('Welcome back, :name!', ['name' => $user->name ?: __('Administrator')]) }} 👋</h3>
                        <p class="text-white mb-0" style="color:#ffffff;font-size:14.5px;line-height:1.6;max-width:650px;font-weight:400;opacity:0.95;text-shadow:0 1px 2px rgba(0, 0, 0, 0.15)">
                            {{ __('Here is a live summary of your businesses, products, and system health across the Capel platform.') }}
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center mw-100">
                        <div class="dashboard-datetime-pill" x-data="{
                                date: @js($now->format('l, j M Y')),
                                time: @js(strtoupper($now->format('h:i:s a'))),
                                tick() {
                                    const now = new Date();
                                    this.date = new Intl.DateTimeFormat('en-IN', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' }).format(now);
                                    this.time = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }).toUpperCase();
                                }
                            }" x-init="tick(); setInterval(() => tick(), 1000)">
                            <div class="d-flex align-items-center gap-1.5">
                                <x-icon name="Calendar" :size="15" style="color:#ffffff" />
                                <span x-text="date">{{ $now->format('l, j M Y') }}</span>
                            </div>
                            <span class="dashboard-datetime-divider" style="opacity:0.4;margin:0 2px">|</span>
                            <div class="d-flex align-items-center gap-2 font-monospace" style="font-weight:600">
                                <span class="d-inline-block rounded-circle" style="width:7px;height:7px;background-color:#4ade80;box-shadow:0 0 8px #4ade80"></span>
                                <x-icon name="Clock" :size="15" style="color:#ffffff" />
                                <span style="letter-spacing:0.04em" x-text="time">{{ strtoupper($now->format('h:i:s a')) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div style="position:absolute;width:320px;height:320px;right:-60px;top:-80px;border-radius:50%;background:radial-gradient(circle, rgba(255,255,255,0.14) 0%, rgba(255,255,255,0) 70%);pointer-events:none"></div>
            <div style="position:absolute;width:180px;height:180px;right:280px;bottom:-70px;border-radius:50%;background:radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%);pointer-events:none"></div>
        </div>

        <div class="row g-3 g-md-4 mb-4">
            @foreach ($stats as [$href, $accent, $iconBackground, $iconShadow, $icon, $badge, $label, $value, $unit, $footer, $arrowClass, $arrowColor])
                <div class="col-12 col-sm-6 col-xl-3">
                    <a wire:navigate href="{{ $href }}" class="text-decoration-none">
                        <div class="card modern-stat-card border-0 rounded-4 shadow-sm h-100 bg-white position-relative overflow-hidden">
                            <div class="stat-accent-bar" style="background:{{ $accent }}"></div>
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0 stat-icon-box" style="width:48px;height:48px;background:{{ $iconBackground }};color:#ffffff;box-shadow:0 6px 14px -2px {{ $iconShadow }}">
                                        <x-icon :name="$icon" :size="22" />
                                    </div>
                                    <span @class(['badge rounded-pill', 'd-inline-flex align-items-center gap-1.5' => $badge[3]]) style="background-color:{{ $badge[0] }};color:{{ $badge[1] }};border:1px solid {{ $badge[2] }};font-size:11.5px;padding:5px 10px;font-weight:600">
                                        @if ($badge[3])
                                            <span class="d-inline-block rounded-circle" style="width:6px;height:6px;background-color:{{ $badge[3] }}"></span>
                                        @endif
                                        {{ $badge[4] }}
                                    </span>
                                </div>
                                <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:11.5px;letter-spacing:0.04em">{{ __($label) }}</div>
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h2 class="fw-bold text-heading mb-0" style="font-size:30px;letter-spacing:-0.02em">{{ $value }}</h2>
                                    <span class="text-muted small" style="font-size:12px">{{ __($unit) }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between pt-3 border-top border-light stat-footer">
                                    <span class="text-muted" style="font-size:12.5px">{{ __($footer) }}</span>
                                    <div class="stat-arrow-circle d-flex align-items-center justify-content-center rounded-circle">
                                        <x-icon name="ArrowUpRight" :size="14" :class="$arrowClass" :style="$arrowColor ? 'color:'.$arrowColor : null" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card border-0 rounded-4 shadow-sm bg-white mb-4 overflow-hidden">
                    <div class="card-header bg-white border-bottom border-light py-3.5 px-4 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="d-flex align-items-center justify-content-center rounded-3" style="{{ $cardHeaderIcon }}"><x-icon name="Building2" :size="18" /></div>
                            <div>
                                <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Recent Businesses') }}</h6>
                                <small class="text-muted" style="font-size:12px">{{ __('Latest registrations and merchant accounts') }}</small>
                            </div>
                        </div>
                        <a wire:navigate href="/admin/businesses" class="btn btn-primary d-inline-flex align-items-center gap-1.5" style="font-size:13px;padding:0.45rem 1rem">
                            <span>{{ __('View All') }}</span>
                            <x-icon name="ChevronRight" :size="14" />
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 custom-dashboard-table">
                            <thead>
                                <tr>
                                    <th class="ps-4">{{ __('Business') }}</th>
                                    <th>{{ __('Type / Code') }}</th>
                                    <th>{{ __('Contact') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-end pe-4">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentBusinesses as $business)
                                    <tr class="dashboard-table-row" wire:key="business-{{ $business->id }}">
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="d-flex align-items-center justify-content-center rounded-3 fw-bold flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB;border:1px solid #bfdbfe;font-size:15px">{{ mb_strtoupper(mb_substr(trim($business->name ?: 'B'), 0, 1)) }}</div>
                                                <div>
                                                    <a wire:navigate href="/admin/businesses/{{ $business->id }}/dashboard" class="fw-bold text-heading text-decoration-none hover-primary d-block" style="font-size:13.5px" translate="no">{{ $business->name }}</a>
                                                    <span class="text-muted" style="font-size:12px">{{ $business->city ?: __('Standard Account') }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <span class="badge font-monospace text-start align-self-start" style="background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:6px;font-size:11.5px;font-weight:600;padding:4px 9px;letter-spacing:0.04em">{{ $business->business_id ?: 'ID: '.$business->id }}</span>
                                                @if ($business->business_type)
                                                    <span class="text-muted" style="font-size:11.5px">{{ __($business->business_type) }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-medium text-heading" style="font-size:12.5px">{{ $business->email }}</div>
                                            @if ($business->phone)
                                                <div class="text-muted" style="font-size:11.5px">{{ $business->phone }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="{{ $business->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}">
                                                <span class="status-dot {{ $business->status === 1 ? 'active' : 'inactive' }}"></span>
                                                {{ $business->status === 1 ? __('Active') : __('Inactive') }}
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <x-business.action-menu>
                                                <li>
                                                    <a wire:navigate href="/admin/businesses/{{ $business->id }}/dashboard" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading text-decoration-none" style="font-size:13px;cursor:pointer">
                                                        <x-icon name="Eye" :size="14" class="me-2 text-info" />
                                                        <span>{{ __('View') }}</span>
                                                    </a>
                                                </li>
                                            </x-business.action-menu>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted small">{{ __('No businesses registered yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card border-0 rounded-4 shadow-sm bg-white overflow-hidden">
                    <div class="card-header bg-white border-bottom border-light py-3.5 px-4 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="d-flex align-items-center justify-content-center rounded-3" style="width:36px;height:36px;background:linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);color:#059669;border:1px solid #bbf7d0"><x-icon name="BarChart3" :size="18" /></div>
                            <div>
                                <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Platform Architecture & Status') }}</h6>
                                <small class="text-muted" style="font-size:12px">{{ __('Operational breakdown of core modules and security integrity') }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-12 col-md-6">
                                <div class="p-4 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="d-flex align-items-center justify-content-center rounded-2" style="width:34px;height:34px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="FolderTree" :size="17" /></div>
                                                <span class="fw-bold text-heading" style="font-size:14.5px">{{ __('Catalog Structure') }}</span>
                                            </div>
                                            <span class="badge rounded-pill" style="background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:11.5px;padding:5px 12px;font-weight:600">{{ __(':count Categories', ['count' => $metrics['categories']]) }}</span>
                                        </div>
                                        <p class="text-muted mb-4" style="font-size:13px;line-height:1.6">{{ __(':subcategories subcategories organized across :categories product departments.', ['subcategories' => $metrics['subcategories'], 'categories' => $metrics['categories']]) }}</p>
                                    </div>
                                    <div class="pt-2">
                                        <div class="progress rounded-pill mb-2" style="height:8px;background-color:#e2e8f0"><div class="progress-bar rounded-pill" style="width:100%;background:linear-gradient(90deg, #2563eb, #7c3aed)"></div></div>
                                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size:12px">
                                            <span class="d-inline-flex align-items-center gap-2"><span class="d-inline-block rounded-circle" style="width:7px;height:7px;background-color:#2563eb"></span>{{ __('Hierarchy: Active') }}</span>
                                            <span class="fw-semibold text-heading">{{ __('Avg ~:average subs / category', ['average' => $average]) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="p-4 rounded-3 h-100 d-flex flex-column justify-content-between" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="d-flex align-items-center justify-content-center rounded-2" style="width:34px;height:34px;background-color:#ecfdf5;color:#059669;border:1px solid #a7f3d0"><x-icon name="Building2" :size="17" /></div>
                                                <span class="fw-bold text-heading" style="font-size:14.5px">{{ __('Merchant Health') }}</span>
                                            </div>
                                            <span class="badge rounded-pill" style="background-color:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-size:11.5px;padding:5px 12px;font-weight:600">{{ __('100% Operational') }}</span>
                                        </div>
                                        <p class="text-muted mb-4" style="font-size:13px;line-height:1.6">{{ __('All registered merchant business units have active portal dashboards and live catalogs.') }}</p>
                                    </div>
                                    <div class="pt-2">
                                        <div class="progress rounded-pill mb-2" style="height:8px;background-color:#e2e8f0"><div class="progress-bar rounded-pill" style="width:100%;background:linear-gradient(90deg, #059669, #10b981)"></div></div>
                                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size:12px">
                                            <span class="d-inline-flex align-items-center gap-2"><span class="d-inline-block rounded-circle" style="width:7px;height:7px;background-color:#059669"></span>{{ __('Status: Verified') }}</span>
                                            <span class="fw-semibold text-heading">{{ __('Zero flagged accounts') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="margin-top:24px">
                            <div class="row g-3">
                                @foreach ([
                                    ['#faf5ff', '#f3e8ff', '#f3e8ff', '#9333ea', 'CheckCircle2', 'Access Control', __('Role security active')],
                                    ['#eff6ff', '#dbeafe', '#dbeafe', '#2563EB', 'ShieldCheck', 'Cloud Sync', $driveConnected ? __('Drive auto-sync on') : __('Cloud sync offline')],
                                    ['#fffbeb', '#fde68a', '#fef3c7', '#d97706', 'Database', 'Database Snapshots', __('Point-in-time recovery')],
                                ] as [$background, $border, $iconBackground, $iconColor, $icon, $title, $note])
                                    <div class="col-12 col-md-4">
                                        <div class="d-flex align-items-center gap-3 rounded-3" style="padding:16px 18px;background-color:{{ $background }};border:1px solid {{ $border }};border-radius:12px">
                                            <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:40px;height:40px;background-color:{{ $iconBackground }};color:{{ $iconColor }}"><x-icon :name="$icon" :size="19" /></div>
                                            <div>
                                                <div class="fw-bold text-heading mb-0.5" style="font-size:13.5px">{{ __($title) }}</div>
                                                <small class="text-muted" style="font-size:12px">{{ $note }}</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 rounded-4 shadow-sm mb-4 bg-white overflow-hidden">
                    <div class="card-header bg-white border-bottom border-light py-3.5 px-4">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="d-flex align-items-center justify-content-center rounded-3" style="{{ $cardHeaderIcon }}"><x-icon name="ShieldCheck" :size="18" /></div>
                            <div>
                                <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('System Status & Health') }}</h6>
                                <small class="text-muted" style="font-size:12px">{{ __('Core integrations & preferences') }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3 health-item-card" style="background-color:#f8fafc;border:1px solid #f1f5f9">
                                <div class="d-flex align-items-center gap-2.5" style="min-width:0">
                                    <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:32px;height:32px;background-color:#f0fdf4;color:#059669"><x-icon name="HardDrive" :size="16" /></div>
                                    <div style="min-width:0">
                                        <div class="fw-semibold text-heading small">{{ __('Google Drive Sync') }}</div>
                                        <small class="text-muted text-truncate d-block" style="font-size:11.5px;max-width:160px" title="{{ $driveAccount ?: __('Cloud backup storage') }}">{{ $driveAccount ?: __('Cloud backup storage') }}</small>
                                    </div>
                                </div>
                                <a wire:navigate href="/admin/settings/google-drive" class="text-decoration-none flex-shrink-0">
                                    <span class="{{ $driveConnected ? 'badge-status-active' : 'badge-status-inactive' }}">
                                        <span class="status-dot {{ $driveConnected ? 'active' : 'inactive' }}"></span>
                                        {{ $driveConnected ? __('Connected') : __('Offline') }}
                                    </span>
                                </a>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3 health-item-card" style="background-color:#f8fafc;border:1px solid #f1f5f9">
                                <div class="d-flex align-items-center gap-2.5" style="min-width:0">
                                    <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:32px;height:32px;background-color:#fffbeb;color:#d97706"><x-icon name="Database" :size="16" /></div>
                                    <div style="min-width:0">
                                        <div class="fw-semibold text-heading small">{{ __('Database Backup') }}</div>
                                        <small class="text-muted" style="font-size:11.5px">{{ $backupWhen ?? __('No backups yet') }}</small>
                                    </div>
                                </div>
                                <a wire:navigate href="/admin/settings/database-backup" class="btn btn-sm btn-outline-primary fw-medium flex-shrink-0" style="font-size:11.5px;border-radius:6px;padding:0.25rem 0.65rem">{{ __('Backup Now') }}</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 rounded-4 shadow-sm bg-white overflow-hidden">
                    <div class="card-header bg-white border-bottom border-light py-3.5 px-4 d-flex align-items-center gap-2.5">
                        <div class="d-flex align-items-center justify-content-center rounded-3" style="{{ $cardHeaderIcon }}"><x-icon name="Layers" :size="18" /></div>
                        <div>
                            <h6 class="fw-bold text-heading mb-0" style="font-size:15.5px">{{ __('Quick Management') }}</h6>
                            <small class="text-muted" style="font-size:12px">{{ __('Fast navigation to core modules') }}</small>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            @foreach ($shortcuts as [$href, $icon, $label, $background, $color, $border])
                                <div class="col-6">
                                    <a wire:navigate href="{{ $href }}" class="btn modern-quick-btn w-100 py-3.5 px-3 d-flex flex-column align-items-center justify-content-center gap-2.5 text-decoration-none rounded-3">
                                        <div class="d-flex align-items-center justify-content-center rounded-3" style="width:42px;height:42px;background-color:{{ $background }};color:{{ $color }};border:1px solid {{ $border }}"><x-icon :name="$icon" :size="20" /></div>
                                        <span class="fw-semibold text-heading" style="font-size:12.5px">{{ __($label) }}</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin.panel>
</div>
