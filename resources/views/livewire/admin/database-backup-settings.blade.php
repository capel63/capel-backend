@php
    $sortIcon = fn (string $field) => $sort !== $field ? ['ArrowUpDown', 11, 'text-muted opacity-50'] : [$direction === 'asc' ? 'ArrowUp' : 'ArrowDown', 13, 'text-primary'];
    $columns = [['id', '#', 60], ['fileName', 'FILE NAME', null], ['fileSize', 'SIZE', 120], ['status', 'STATUS', 130], ['createdAt', 'DATE & TIME', 190]];
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <div class="d-flex align-items-center gap-2 mb-0">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Database" :size="20" /></div>
                    <h4 class="fw-bold mb-0 text-heading">{{ __('Database Backup') }}</h4>
                </div>
                <span class="badge rounded-pill fw-medium d-inline-flex align-items-center gap-1" style="background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:11px;padding:4px 10px" title="{{ __('Automated full database backup is scheduled every night at 11:55 PM IST') }}">
                    <x-icon name="Clock" :size="12" class="text-primary" /><span>{{ __('Daily Auto Backup: 11:55 PM IST') }}</span>
                </span>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Export full SQL snapshots of the database directly to your connected Google Drive storage (Manual & Daily 11:55 PM)') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            @if ($canCreate)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" wire:click="askBackup" data-confirm="askBackup" wire:loading.attr="disabled" wire:target="backup" @disabled(! $driveConnected)
                    style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                    <span wire:loading.flex wire:target="backup" class="align-items-center"><span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span>{{ __('Backing up…') }}</span>
                    <span wire:loading.remove wire:target="backup"><span class="d-inline-flex align-items-center"><x-icon name="CloudUpload" :size="18" class="me-1.5" />{{ __('Backup Database Now') }}</span></span>
                </button>
            @endif
        </div>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills">
                        @foreach (['all' => ['All Backups', 'all'], 'SUCCESS' => ['Success', 'success'], 'FAILED' => ['Failed', 'failed']] as $key => [$label, $count])
                            <button type="button" @class(['table-filter-pill-btn', 'active' => $status === $key]) wire:click="setStatus('{{ $key }}')">{{ __($label) }}<span class="pill-count-badge">{{ $counts[$count] }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input type="text" class="form-control form-control-sm modern-table-search-input" placeholder="{{ __('Search file, folder, user...') }}" wire:model.live.debounce.350ms="search"
                            style="height:38px;min-height:38px;max-height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }};padding-top:0;padding-bottom:0" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn" wire:click="$set('search', '')" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:transparent;box-shadow:none;outline:none;padding:0;cursor:pointer;z-index:3"><x-icon name="X" :size="16" /></button>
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
                                <div class="d-flex align-items-center gap-1"><span>{{ __($label) }}</span><x-icon :name="$icon" :size="$iconSize" :class="$iconClass" /></div>
                            </th>
                        @endforeach
                        <th style="width:95px" class="text-end pe-4">{{ __('ACTIONS') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $record)
                        @php
                            $view = $record->driveFileId ? 'https://drive.google.com/file/d/'.rawurlencode($record->driveFileId).'/view?usp=drivesdk' : null;
                        @endphp
                        <tr wire:key="backup-{{ $record->id }}">
                            <td><span class="fw-medium text-muted" style="font-size:13px">{{ ($page - 1) * $perPage + $index + 1 }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="FileText" :size="18" /></div>
                                    <div>
                                        <div class="fw-semibold text-heading font-monospace text-nowrap mb-0.5" style="font-size:13px">{{ $record->fileName }}</div>
                                        <span class="badge rounded-pill fw-medium" style="font-size:11px;background-color:#f1f5f9;color:#475569;border:1px solid #e2e8f0">{{ __('SQL Dump') }}</span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge px-2.5 py-1.5 rounded-pill fw-bold" style="background-color:#f8fafc;color:#0f172a;border:1px solid #e2e8f0;font-size:11.5px">{{ \App\Services\Admin\DatabaseBackups::size($record->fileSize) }}</span></td>
                            <td>
                                @if ($record->status === 'SUCCESS')
                                    <span class="badge-status-active"><span class="status-dot active"></span>{{ __('Success') }}</span>
                                @else
                                    <span class="badge-status-inactive" title="{{ $record->errorMessage ?: __('Failed') }}"><span class="status-dot inactive"></span>{{ __('Failed') }}</span>
                                @endif
                            </td>
                            <td class="text-muted small text-nowrap">{{ $record->createdAt ? $record->createdAt->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i:s a') : '—' }}</td>
                            <td class="text-end pe-4">
                                <x-business.action-menu>
                                    @if ($view)
                                        <li><a href="{{ $view }}" target="_blank" rel="noopener noreferrer" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="ExternalLink" :size="14" class="me-2 text-primary" /><span>{{ __('View on Drive') }}</span></a></li>
                                        <li><a href="https://drive.google.com/uc?export=download&amp;id={{ rawurlencode($record->driveFileId) }}" target="_blank" rel="noopener noreferrer" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"><x-icon name="Download" :size="14" class="me-2 text-success" /><span>{{ __('Download') }}</span></a></li>
                                        <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="font-size:13px;cursor:pointer"
                                            x-on:click="navigator.clipboard.writeText(@js($view)); $dispatch('toast', { type: 'success', message: @js(__('Google Drive link copied to clipboard!')) })"><x-icon name="Copy" :size="14" class="me-2 text-info" /><span>{{ __('Copy Drive Link') }}</span></button></li>
                                    @else
                                        <li><span class="dropdown-item text-muted small py-2 px-3">{{ __('No actions available') }}</span></li>
                                    @endif
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="Database" :size="26" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No backups found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No backups match your search ":query".', ['query' => $query]) : ($status !== 'all' ? __('No :status backups found.', ['status' => $status]) : __('Get started by creating your first database backup.')) }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$query !== '' || $status !== 'all'" />
    </div>

    @foreach (\App\Support\ConfirmPreview::with($confirming, ['askBackup' => true]) as $preview => $confirming)
    @if ($confirming)
        <x-business.confirm :preview="$preview" :title="__('Start Database Backup?')" confirm="backup" cancel="closeConfirm" confirm-label="Yes, Backup" confirm-class="swal2-custom-primary-btn" icon-color="#3b82f6" confirm-icon="download">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to create a full database backup?') }}
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('A complete SQL snapshot of the database will be created and stored in your connected Google Drive.') }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
