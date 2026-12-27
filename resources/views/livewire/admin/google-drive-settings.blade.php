@php
    $connected = (bool) $connection;
    $canConfigure = $actor->can('google_drive.configure');
    $canConnect = $actor->can('google_drive.connect');
    $clear = "\$el.classList.contains('is-invalid') && \$wire.\$commit()";
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="HardDrive" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('Google Drive') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Connect one secure Google Drive account for future file storage.') }}</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 header-actions-mobile-full">
            @if ($canConfigure && ! $connected)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center" data-sidepan wire:click="openDrawer"><x-icon name="Settings" :size="18" class="me-1" />{{ __('Configure') }}</button>
            @endif
            @if ($canConnect && ! $connected && $configured)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center" wire:click="connect" wire:loading.attr="disabled" wire:target="connect"><span wire:loading wire:target="connect" class="spinner-border spinner-border-sm me-2"></span><x-icon name="Link2" :size="18" class="me-1" wire:loading.remove wire:target="connect" />{{ __('Connect Google Drive') }}</button>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            @if ($connected)
                <div class="google-drive-connection-card">
                    <div class="google-drive-connection-hero">
                        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="google-drive-hero-icon"><x-icon name="HardDrive" :size="25" /></span>
                                <div>
                                    <div class="google-drive-hero-title">{{ __('Google Drive Connected') }}</div>
                                    <div class="google-drive-hero-subtitle">{{ __('Your account is securely linked and ready for use.') }}</div>
                                </div>
                            </div>
                            <span class="google-drive-active-badge"><x-icon name="CheckCircle2" :size="15" /> {{ __('Active Connection') }}</span>
                        </div>
                    </div>
                    <div class="google-drive-connection-body">
                        <div class="google-drive-account-section">
                            <div class="google-drive-section-label">{{ __('Connected Account') }}</div>
                            <div class="d-flex align-items-center gap-3 mt-3">
                                <div class="google-drive-account-avatar">{{ mb_strtoupper(mb_substr($connection->accountName ?: ($connection->accountEmail ?: 'G'), 0, 1)) }}</div>
                                <div class="text-break">
                                    <div class="google-drive-account-name">{{ $connection->accountName ?: __('Google Drive Account') }}</div>
                                    <div class="google-drive-account-email">{{ $connection->accountEmail }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="google-drive-details-section">
                            <div class="google-drive-section-label">{{ __('Connection Details') }}</div>
                            <div class="google-drive-detail-list mt-3">
                                <div class="google-drive-detail-item"><x-icon name="UserRound" :size="16" /><div><span>{{ __('Connected by') }}</span><strong>{{ $connection->connectedByUserName ?: '—' }}</strong></div></div>
                                <div class="google-drive-detail-item"><x-icon name="CalendarClock" :size="16" /><div><span>{{ __('Connected on') }}</span><strong>{{ $connection->connectedAt ? $connection->connectedAt->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i a') : '—' }}</strong></div></div>
                            </div>
                        </div>
                    </div>
                    @if ($actor->can('google_drive.disconnect'))
                        <div class="google-drive-disconnect-footer">
                            <div class="small text-muted">{{ __("Disconnecting will revoke this application's access to this Google Drive account.") }}</div>
                            <button type="button" class="google-drive-disconnect-button" wire:click="askDisconnect" data-confirm="askDisconnect" wire:loading.attr="disabled" wire:target="disconnect">
                                <span class="google-drive-disconnect-icon"><x-icon name="Unlink" :size="16" /></span>
                                <span wire:loading.remove wire:target="disconnect">{{ __('Disconnect Google Drive') }}</span><span wire:loading wire:target="disconnect">{{ __('Disconnecting…') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            @elseif (! $configured)
                <div class="py-3 text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:68px;height:68px;background:#eff6ff;color:#2563eb"><x-icon name="HardDrive" :size="32" /></div>
                    <h5 class="mb-2">{{ __('Google Drive is not configured') }}</h5>
                    <p class="text-muted mx-auto mb-4" style="max-width:520px">{{ __('Add your Google Cloud OAuth details to securely connect a Drive account.') }}</p>
                    @if ($canConfigure)
                        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-sidepan wire:click="openDrawer"><x-icon name="Settings" :size="17" />{{ __('Configure Google Drive') }}</button>
                    @else
                        <div class="small text-muted">{{ __('Ask an administrator with Google Drive configuration permission to complete setup.') }}</div>
                    @endif
                </div>
            @else
                <div class="text-center py-4">
                    <x-icon name="HardDrive" :size="42" class="text-muted mb-3" />
                    <h5>{{ __('No Google Drive account connected') }}</h5>
                    <p class="text-muted mb-3">{{ __('Banner image upload remains unchanged. Drive storage will be used only when enabled later.') }}</p>
                    @if ($canConnect)
                        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" wire:click="connect" wire:loading.attr="disabled" wire:target="connect"><span wire:loading wire:target="connect" class="spinner-border spinner-border-sm "></span><x-icon name="ExternalLink" :size="17" wire:loading.remove wire:target="connect" />{{ __('Connect Google Drive') }}</button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="googleDriveConfigurationTitle" x-on:keydown.escape.window="$wire.closeDrawer()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle" style="width:38px;height:38px;background:#dbeafe;color:#2563eb"><x-icon name="Settings" :size="20" /></div>
                    <div>
                        <h5 id="googleDriveConfigurationTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Google Drive Configuration') }}</h5>
                        <small class="text-muted">{{ __('Set up secure Google OAuth access') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm p-1" wire:click="closeDrawer" aria-label="{{ __('Close') }}"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="save" class="d-flex flex-column flex-grow-1 overflow-hidden m-0" novalidate>
                <div class="custom-sidepan-body">
                    <div class="form-floating form-floating-outline mb-3">
                        <input id="googleDriveClientId" @class(['form-control', 'is-invalid' => isset($fieldErrors['clientId'])]) maxlength="300" placeholder="{{ __('Google OAuth Client ID') }}" wire:model="clientId" x-on:input.debounce.300ms="{{ $clear }}" />
                        <label for="googleDriveClientId">{{ __('Google OAuth Client ID') }} <span class="text-danger">*</span></label>
                        @isset($fieldErrors['clientId'])
                            <div class="invalid-feedback d-block">{{ __($fieldErrors['clientId']) }}</div>
                        @endisset
                    </div>
                    <div class="form-floating form-floating-outline position-relative mb-3" x-data="{
                        show: false,
                        saved: @js((bool) $settings),
                        typing: false,
                        loading: false,
                        revealed: null,
                        get secret() { return $wire.clientSecret || (this.saved && ! this.typing ? '•'.repeat(20) : '') },
                        set secret(value) { this.typing = true; $wire.clientSecret = value.replaceAll('•', '') },
                        async toggle() {
                            if (this.loading) return;
                            if (this.show) {
                                this.show = false;
                                if ($wire.clientSecret === this.revealed) $wire.clientSecret = '';
                                this.revealed = null;
                                this.typing = false;
                                return;
                            }
                            if (this.saved && ! $wire.clientSecret) {
                                this.loading = true;
                                try { this.revealed = await $wire.revealSecret() } finally { this.loading = false }
                                if (! this.revealed) return;
                                $wire.clientSecret = this.revealed;
                            }
                            this.show = true;
                        }
                    }">
                        <input id="googleDriveClientSecret" x-bind:type="show ? 'text' : 'password'" type="password" @class(['form-control', 'is-invalid' => isset($fieldErrors['clientSecret'])]) maxlength="500" autocomplete="new-password"
                            placeholder="{{ __('Google OAuth Client Secret') }}" required x-model="secret" x-on:focus="if (! show) $el.select()" x-on:blur="if (! $wire.clientSecret) typing = false" x-on:input.debounce.300ms="{{ $clear }}" />
                        <label for="googleDriveClientSecret">{{ __('Google OAuth Client Secret') }} <span class="text-danger">*</span></label>
                        <span role="button" class="password-toggle-btn" x-on:click="toggle()" x-on:mousedown.prevent x-bind:aria-label="show ? @js(__('Hide Client Secret')) : @js(__('Show Client Secret'))">
                            <span x-show="loading" x-cloak class="spinner-border spinner-border-sm"></span><span x-show="!show && !loading"><x-icon name="Eye" :size="16" /></span><span x-show="show" x-cloak><x-icon name="EyeOff" :size="16" /></span>
                        </span>
                        @isset($fieldErrors['clientSecret'])
                            <div class="invalid-feedback d-block">{{ __($fieldErrors['clientSecret']) }}</div>
                        @endisset
                    </div>
                    <div class="form-floating form-floating-outline mb-2">
                        <input id="googleDriveRedirectUri" type="url" @class(['form-control', 'is-invalid' => isset($fieldErrors['redirectUri'])]) maxlength="2048" placeholder="{{ __('Authorized Redirect URI') }}" wire:model="redirectUri" x-on:input.debounce.300ms="{{ $clear }}" />
                        <label for="googleDriveRedirectUri">{{ __('Authorized Redirect URI') }} <span class="text-danger">*</span></label>
                        @isset($fieldErrors['redirectUri'])
                            <div class="invalid-feedback d-block">{{ __($fieldErrors['redirectUri']) }}</div>
                        @endisset
                    </div>
                    <div class="small text-muted">{{ __('Add this exact URI to Google Cloud Console under Authorized redirect URIs.') }}</div>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeDrawer" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ __('Save Configuration') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirming, ['askDisconnect' => true]) as $preview => $confirming)
    @if ($confirming)
        <x-business.confirm :preview="$preview" :title="__('Disconnect Google Drive?')" confirm="disconnect" cancel="closeConfirm" confirm-label="Yes, Disconnect">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to disconnect the linked Google Drive account?') }}
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __("This will revoke this application's access until a Google Drive account is connected again.") }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
