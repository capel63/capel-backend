<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="userRecoveryCodesTitle" x-data x-on:keydown.escape.window="$wire.closeRecovery()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#eff6ff;color:#2563EB">
                <x-icon name="Key" :size="19" />
            </div>
            <div>
                <h5 id="userRecoveryCodesTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('User Recovery Codes') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ __('Generate backup codes for :name', ['name' => $recoveryUser->name]) }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeRecovery" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <form wire:submit="generateCodes" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
        <div class="custom-sidepan-body">
            <div class="p-3 mb-4 rounded-3 border d-flex align-items-center gap-3" style="background:#ffffff;border-color:#e2e8f0 !important;box-shadow:0 1px 3px rgba(0,0,0,0.04)">
                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 text-white fw-bold" style="width:42px;height:42px;background:linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);font-size:15px">{{ $initials($recoveryUser->name) }}</div>
                <div class="flex-grow-1 overflow-hidden">
                    <h6 class="mb-0 fw-semibold text-heading text-truncate" style="font-size:14.5px" translate="no">{{ $recoveryUser->name }}</h6>
                    <p class="mb-0 text-muted small text-truncate" style="font-size:12px">{{ $recoveryUser->email }}</p>
                </div>
                <span class="badge" style="background:#f1f5f9;color:#475569;font-size:11px;font-weight:600;border-radius:8px;padding:5px 10px">{{ $recoveryUser->role?->name ?? 'User' }}</span>
            </div>

            <div class="p-3 mb-4 rounded-3 border" style="background:#f8fafc;border-color:#e2e8f0 !important">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">{{ __('Two-Factor Authentication') }}</span>
                    <span class="badge d-inline-flex align-items-center gap-1" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:11.5px;font-weight:600;padding:4px 10px;border-radius:12px">
                        <x-icon name="ShieldCheck" :size="13" /><span>{{ __('Active') }}</span>
                    </span>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                    @php($remaining = $codes ? 8 : $recoveryUser->unusedRecoveryCodes())
                    <span class="text-muted small fw-medium">{{ __('Available Recovery Codes') }}</span>
                    <span class="fw-bold" style="font-size:13px;color:{{ $remaining <= 2 ? '#d97706' : '#2563eb' }}">{{ __(':remaining of :total remaining', ['remaining' => $remaining, 'total' => $codes ? 8 : (count($recoveryUser->twoFactorRecoveryCodes ?? []) ?: 8)]) }}</span>
                </div>
            </div>

            @if (! $codes)
                <div class="p-3 rounded-3 border d-flex gap-2.5" style="background:#fffbeb;border-color:#fde68a !important;color:#92400e">
                    <x-icon name="AlertTriangle" :size="18" class="flex-shrink-0 mt-0.5 text-warning" />
                    <div style="font-size:12px;line-height:1.45">
                        <strong>{{ __('Admin Notice:') }}</strong> {{ __('Generating a new set of 8 recovery codes will immediately invalidate all existing recovery codes for') }} <strong>{{ $recoveryUser->name }}</strong>. {{ __('Provide the new codes to the user securely.') }}
                    </div>
                </div>
            @else
                <div class="d-flex flex-column">
                    @include('livewire.admin.partials.recovery-codes', ['codes' => $codes, 'panel' => true])
                    <div class="d-flex align-items-center gap-3" x-data="{ copied: false }">
                        <button type="button" @class(['btn flex-fill d-inline-flex align-items-center justify-content-center gap-2 fw-semibold', 'btn-primary text-white' => $downloaded, 'btn-outline-primary' => ! $downloaded])
                            wire:click="downloadCodes" style="height:42px;border-radius:8px;font-size:13.5px;font-weight:600">
                            <x-icon :name="$downloaded ? 'Check' : 'Download'" :size="16" />
                            <span>{{ $downloaded ? __('Downloaded (.txt)') : __('Download Codes (.Txt)') }}</span>
                        </button>
                        <button type="button" class="btn flex-fill d-inline-flex align-items-center justify-content-center gap-2 fw-semibold" x-bind:class="copied ? 'btn-outline-primary' : 'btn-outline-secondary'"
                            x-on:click="navigator.clipboard.writeText(@js(collect($codes)->map(fn ($c, $i) => ($i + 1).'. '.$c)->implode("\n"))); copied = true; setTimeout(() => copied = false, 2500)"
                            style="height:42px;border-radius:8px;font-size:13.5px;font-weight:600">
                            <span x-show="copied" x-cloak><x-icon name="Check" :size="16" class="text-primary" /></span>
                            <span x-show="!copied"><x-icon name="Copy" :size="16" /></span>
                            <span x-text="copied ? @js(__('All Copied!')) : @js(__('Copy All Codes'))"></span>
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <div class="custom-sidepan-footer">
            @if (! $codes)
                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeRecovery" wire:loading.attr="disabled" wire:target="generateCodes">
                    <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
                </button>
                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="generateCodes">
                    <span wire:loading.flex wire:target="generateCodes" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Generating...') }}</span>
                    <span wire:loading.remove wire:target="generateCodes"><span class="d-inline-flex align-items-center"><x-icon name="Key" :size="16" class="me-2" />{{ __('Generate 8 New Codes') }}</span></span>
                </button>
            @else
                <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:click="closeRecovery">
                    <x-icon name="Check" :size="16" class="me-2" />{{ __('Done') }}
                </button>
            @endif
        </div>
    </form>
</div>
