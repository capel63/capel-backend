@php
    $steps = [1 => 'Scan QR', 2 => 'Backup Codes', 3 => 'Verify'];
    $formattedKey = trim(chunk_split($secret, 4, ' '));
    $badge = 'width:24px;height:24px;background:#eff6ff;color:#2563eb;font-size:11.5px;font-weight:700;border:1px solid #dbeafe';
@endphp
<div class="position-relative">
    <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner py-5 mx-auto" style="max-width:540px">
            <div class="d-flex justify-content-end mb-2">
                <livewire:language-switcher />
            </div>

            <div class="card border-0" style="border-radius:20px;overflow:hidden;background:#ffffff;box-shadow:0 16px 40px -10px rgba(15, 23, 42, 0.1), 0 0 0 1px #e2e8f0">
                <div class="p-4 text-center border-bottom" style="background:linear-gradient(180deg, #f8fafc 0%, #ffffff 100%)">
                    <div class="d-flex justify-content-center mb-3">
                        <img src="{{ \App\Models\SiteLogo::activeUrl() }}" alt="Capel Logo" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" style="height:42px;max-width:210px;object-fit:contain" />
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-2 mb-1 flex-wrap">
                        <div class="d-flex align-items-center justify-content-center rounded-circle" style="width:30px;height:30px;background:#eff6ff;color:#2563eb">
                            <x-icon name="ShieldCheck" :size="18" :stroke-width="2.3" />
                        </div>
                        <h5 class="mb-0 fw-bold text-heading" style="font-size:18px;letter-spacing:-0.3px">{{ __('Two-Factor Authentication Setup') }}</h5>
                    </div>
                    <p class="text-muted small mb-3" style="font-size:12.5px">{{ __('Account:') }} <strong class="text-dark">{{ $email }}</strong></p>

                    <div class="px-2 mt-2">
                        <div class="d-flex align-items-center justify-content-between position-relative">
                            <div style="position:absolute;top:16px;left:40px;right:40px;height:2px;background:#e2e8f0;z-index:1">
                                <div style="height:100%;width:{{ [1 => 0, 2 => 50, 3 => 100][$step] }}%;background:#2563EB;transition:width 0.3s ease"></div>
                            </div>
                            @foreach ($steps as $number => $label)
                                @php
                                    $reached = $number === 3 ? $step === 3 : $step >= $number;
                                    $clickable = $number === 1 || ($number === 2 && $step >= 2);
                                @endphp
                                <div class="d-flex flex-column align-items-center position-relative" style="z-index:2;cursor:{{ $clickable ? 'pointer' : 'default' }}" @if ($clickable) wire:click="goTo({{ $number }})" @endif>
                                    <div class="d-flex align-items-center justify-content-center fw-bold"
                                        style="width:32px;height:32px;border-radius:50%;font-size:13px;background:{{ $reached ? '#2563EB' : '#ffffff' }};color:{{ $reached ? '#ffffff' : '#64748b' }};border:{{ $reached ? 'none' : '2px solid #cbd5e1' }};box-shadow:{{ $step === $number ? '0 0 0 4px rgba(37, 99, 235, 0.18)' : 'none' }};transition:all 0.2s ease">
                                        @if ($step > $number)
                                            <x-icon name="Check" :size="16" :stroke-width="3" />
                                        @else
                                            {{ $number }}
                                        @endif
                                    </div>
                                    <span class="mt-1 fw-semibold" style="font-size:11.5px;color:{{ $step === $number ? '#2563EB' : ($step > $number ? '#0f172a' : '#94a3b8') }}">{{ __($label) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="p-4 p-sm-5 pt-4">
                    @if ($step === 1)
                        <div>
                            <div class="text-center mb-3">
                                <h6 class="fw-bold text-heading mb-1" style="font-size:16.5px">{{ __('Step 1: Link your Authenticator App') }}</h6>
                                <p class="text-muted small mb-0" style="font-size:12.5px">{{ __('Use Google Authenticator, Microsoft Authenticator, or Authy:') }}</p>
                            </div>

                            <div class="d-flex flex-wrap p-1 mb-4 pb-1 rounded-3 gap-1" style="background:#f1f5f9;border:1px solid #e2e8f0">
                                @foreach (['qr' => ['QrCode', 'Scan QR Code'], 'manual' => ['KeyRound', 'Enter Secret Key']] as $key => [$icon, $label])
                                    <button type="button" class="btn btn-sm flex-fill d-flex align-items-center justify-content-center gap-1.5 fw-semibold" wire:click="setTab('{{ $key }}')"
                                        style="border-radius:7px;font-size:13px;background:{{ $tab === $key ? '#ffffff' : 'transparent' }};color:{{ $tab === $key ? '#2563eb' : '#64748b' }};box-shadow:{{ $tab === $key ? '0 2px 5px rgba(0,0,0,0.06)' : 'none' }};border:none;padding:7px 14px">
                                        <x-icon :name="$icon" :size="15" />
                                        <span>{{ __($label) }}</span>
                                    </button>
                                @endforeach
                            </div>

                            @if ($tab === 'qr')
                                <div class="mb-4 pb-2">
                                    <div class="d-flex justify-content-center my-4">
                                        <div class="p-3 bg-white rounded-3 position-relative" style="border:1.5px solid #dbeafe;box-shadow:0 8px 24px rgba(37, 99, 235, 0.08)">
                                            <img src="{{ $qrCode }}" alt="{{ __('2FA QR Code') }}" style="width:185px;height:185px;display:block;border-radius:8px" />
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                                        @foreach (['Google Authenticator', 'Microsoft Authenticator', 'Authy', 'Apple Passwords'] as $app)
                                            <span class="badge" style="background:#f8fafc;color:#475569;border:1px solid #e2e8f0;font-size:11px;font-weight:500;border-radius:20px;padding:5px 11px">✓ {{ $app }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="rounded-3 border overflow-hidden mb-4 pb-1" style="background:#ffffff;border-color:#dbeafe !important;box-shadow:0 6px 20px rgba(37, 99, 235, 0.06)">
                                    <div class="px-4 py-3 d-flex align-items-center justify-content-between border-bottom" style="background:linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%)">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:32px;height:32px;background:#dbeafe;color:#2563eb">
                                                <x-icon name="Key" :size="16" :stroke-width="2.4" />
                                            </div>
                                            <div>
                                                <span class="fw-bold text-heading d-block" style="font-size:13.5px">{{ __('Secret Key Setup') }}</span>
                                                <small class="text-muted" style="font-size:11px">{{ __('Type: Time-based (TOTP, 6-digit)') }}</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="p-4 bg-white">
                                        <div class="px-3 py-2 mb-4 rounded-3 d-flex align-items-center justify-content-between" style="background:#f8fafc;border:1.5px solid #e2e8f0;min-height:48px" x-data="{ copied: false }">
                                            <div class="flex-grow-1 text-center font-monospace fw-bold user-select-all" style="overflow-x:auto;white-space:nowrap;padding:0 8px">
                                                <span style="font-size:14.5px;letter-spacing:1.5px;color:#0f172a">{{ $formattedKey }}</span>
                                            </div>
                                            <button type="button" class="btn p-1 d-flex align-items-center justify-content-center border-0 flex-shrink-0"
                                                x-on:click="navigator.clipboard.writeText(@js($secret)); copied = true; setTimeout(() => copied = false, 2500); $dispatch('toast', { type: 'success', message: @js(__('Secret key copied to clipboard.')) })"
                                                x-bind:title="copied ? @js(__('Copied!')) : @js(__('Copy Key'))" x-bind:style="{ color: copied ? '#2563eb' : '#64748b' }"
                                                style="background:transparent;box-shadow:none;cursor:pointer;width:32px;height:32px;border-radius:6px;transition:color 0.15s ease">
                                                <span x-show="copied" x-cloak><x-icon name="Check" :size="18" class="text-primary" /></span>
                                                <span x-show="!copied"><x-icon name="Copy" :size="18" /></span>
                                            </button>
                                        </div>
                                        <div class="pt-4 mt-2" style="border-top:1px solid #f1f5f9">
                                            <small class="text-muted d-block fw-semibold mb-3" style="font-size:12px;letter-spacing:0.2px">{{ __('Quick App Instructions:') }}</small>
                                            <div class="d-flex flex-column gap-3" style="font-size:13px;color:#475569;padding-left:2px">
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="badge rounded-circle p-0 d-flex align-items-center justify-content-center flex-shrink-0" style="{{ $badge }}">1</span>
                                                    <span style="line-height:1.4">{{ __('In your app, select') }} <strong>&quot;{{ __('Enter a setup key') }}&quot;</strong></span>
                                                </div>
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="badge rounded-circle p-0 d-flex align-items-center justify-content-center flex-shrink-0" style="{{ $badge }}">2</span>
                                                    <span style="line-height:1.4">{{ __('Account Name:') }} <strong>Capel</strong>, {{ __('Paste the Key above') }}</span>
                                                </div>
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="badge rounded-circle p-0 d-flex align-items-center justify-content-center flex-shrink-0" style="{{ $badge }}">3</span>
                                                    <span style="line-height:1.4">{{ __('Ensure key type is set to') }} <strong>{{ __('Time-based') }}</strong></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="d-flex align-items-center justify-content-between gap-3 mt-4">
                                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center" wire:click="cancel" style="min-width:130px;height:42px">
                                    <x-icon name="ArrowLeft" :size="16" class="me-1.5" />
                                    <span>{{ __('Cancel') }}</span>
                                </button>
                                <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center" wire:click="goTo(2)" style="flex:1;height:42px">
                                    <span>{{ __('Next: Save Recovery Codes') }}</span>
                                    <x-icon name="ArrowRight" :size="16" class="ms-1.5" />
                                </button>
                            </div>
                        </div>
                    @elseif ($step === 2)
                        <div>
                            <div class="text-center mb-4">
                                <h6 class="fw-bold text-heading mb-1.5" style="font-size:17px;letter-spacing:-0.2px">{{ __('Step 2: Emergency Recovery Codes') }}</h6>
                                <p class="text-muted small mb-0" style="font-size:12.5px;line-height:1.4">{{ __('If you ever lose access to your phone or Authenticator app, any 1 code will unlock your account.') }}</p>
                            </div>

                            @include('livewire.admin.partials.recovery-codes', ['codes' => $recoveryCodes])

                            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 gap-sm-3 mb-4" x-data="{ copied: false }">
                                <button type="button" @class(['btn flex-fill d-inline-flex align-items-center justify-content-center gap-2 fw-semibold', 'btn-primary text-white' => $downloaded, 'btn-outline-primary' => ! $downloaded])
                                    wire:click="download" style="height:42px;border-radius:8px;font-size:13.5px;font-weight:600">
                                    <x-icon :name="$downloaded ? 'Check' : 'Download'" :size="16" />
                                    <span>{{ $downloaded ? __('Downloaded (.txt)') : __('Download Codes (.txt)') }}</span>
                                </button>
                                <button type="button" class="btn flex-fill d-inline-flex align-items-center justify-content-center gap-2 fw-semibold"
                                    x-bind:class="copied ? 'btn-outline-primary' : 'btn-outline-secondary'"
                                    x-on:click="navigator.clipboard.writeText(@js(collect($recoveryCodes)->map(fn ($c, $i) => ($i + 1).'. '.$c)->implode("\n"))); copied = true; setTimeout(() => copied = false, 2500); $wire.copied(); $dispatch('toast', { type: 'success', message: @js(__('All 8 recovery codes copied to clipboard.')) })"
                                    style="height:42px;border-radius:8px;font-size:13.5px;font-weight:600">
                                    <span x-show="copied" x-cloak><x-icon name="Check" :size="16" class="text-primary" /></span>
                                    <span x-show="!copied"><x-icon name="Copy" :size="16" /></span>
                                    <span x-text="copied ? @js(__('All Copied!')) : @js(__('Copy All Codes'))"></span>
                                </button>
                            </div>

                            <div class="p-3 mb-4 rounded-3 d-flex align-items-center gap-3" wire:click="$toggle('confirmed')"
                                style="background:{{ $confirmed ? '#eff6ff' : '#f8fafc' }};border:{{ $confirmed ? '1.5px solid #2563eb' : '1.5px solid #e2e8f0' }};cursor:pointer;transition:all 0.2s ease;box-shadow:{{ $confirmed ? '0 2px 8px rgba(37, 99, 235, 0.12)' : 'none' }}">
                                <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:22px;height:22px;background:{{ $confirmed ? '#2563eb' : '#ffffff' }};border:{{ $confirmed ? 'none' : '2px solid #cbd5e1' }};color:#ffffff;transition:all 0.15s ease">
                                    @if ($confirmed)
                                        <x-icon name="Check" :size="14" :stroke-width="3" />
                                    @endif
                                </div>
                                <div style="user-select:none;flex:1">
                                    <span class="d-block fw-semibold" style="font-size:13px;color:{{ $confirmed ? '#1d4ed8' : '#1e293b' }};line-height:1.3">{{ __('I have saved or downloaded these 8 recovery backup codes') }}</span>
                                    <small class="d-block" style="font-size:11.5px;color:{{ $confirmed ? '#2563eb' : '#64748b' }};margin-top:2px">{{ __('Check this box to confirm and proceed to the final verification step.') }}</small>
                                </div>
                            </div>

                            <div class="d-flex flex-column-reverse flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 gap-sm-3 mt-4">
                                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center" wire:click="goTo(1)" style="min-width:130px;height:42px">
                                    <x-icon name="ArrowLeft" :size="16" class="me-1.5" />
                                    <span>{{ __('Back') }}</span>
                                </button>
                                <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center" wire:click="goTo(3)" style="flex:1;height:42px">
                                    <span>{{ __('Next: Verify Code') }}</span>
                                    <x-icon name="ArrowRight" :size="16" class="ms-1.5" />
                                </button>
                            </div>
                        </div>
                    @else
                        <form wire:submit="activate">
                            <div class="text-center mb-4">
                                <h6 class="fw-bold text-heading mb-1" style="font-size:16.5px">{{ __('Step 3: Verify Authenticator Code') }}</h6>
                                <p class="text-muted small mb-0" style="font-size:12.5px">{{ __('Enter the current 6-digit code displayed in your Authenticator app:') }}</p>
                            </div>

                            <x-admin.otp-boxes model="code" class="my-4" />

                            <div class="d-flex align-items-center justify-content-center gap-2 text-muted" style="margin-top:16px;margin-bottom:14px">
                                <x-icon name="Clock" :size="15" class="text-primary" />
                                <span style="font-size:12.5px;color:#64748b">{{ __('Authenticator codes change every 30 seconds') }}</span>
                            </div>

                            <div class="mb-4 rounded-3 d-flex align-items-center justify-content-center gap-2 border text-center" style="padding:10px 16px;background:#eff6ff;border-color:#bfdbfe !important;box-shadow:0 2px 6px rgba(37, 99, 235, 0.05)">
                                <x-icon name="CheckCircle2" :size="16" class="text-primary flex-shrink-0" />
                                <span style="font-size:12.5px;color:#1e40af;font-weight:500">{{ __('Recovery codes backed up. Ready to activate 2FA.') }}</span>
                            </div>

                            <div class="d-flex flex-column-reverse flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 gap-sm-3 mt-4">
                                <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center" wire:click="goTo(2)" wire:loading.attr="disabled" wire:target="activate" style="min-width:130px;height:42px">
                                    <x-icon name="ArrowLeft" :size="16" class="me-1.5" />
                                    <span>{{ __('Back') }}</span>
                                </button>
                                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center" wire:loading.attr="disabled" wire:target="activate" style="flex:1;height:42px">
                                    <span wire:loading.flex wire:target="activate" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>{{ __('Activating...') }}</span></span>
                                    <span wire:loading.remove wire:target="activate"><span class="d-inline-flex align-items-center"><x-icon name="ShieldCheck" :size="16" class="me-2" /><span>{{ __('Verify & Activate') }}</span></span></span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <img src="/assets/img/illustrations/tree-3.png" alt="auth-tree" class="authentication-image-object-left d-none d-lg-block" />
            <img src="/assets/img/illustrations/auth-basic-mask-light.png" class="authentication-image d-none d-lg-block" height="172" alt="triangle-bg" />
            <img src="/assets/img/illustrations/tree.png" alt="auth-tree" class="authentication-image-object-right d-none d-lg-block" />
        </div>
    </div>
</div>
