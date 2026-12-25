<div>
    <main class="business-registration-page">
        <section class="card business-registration-card p-4 p-sm-6" aria-labelledby="businessRegistrationTitle">
            <header class="text-center mb-4">
                <img src="{{ \App\Models\SiteLogo::activeUrl() }}" alt="Capel" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" width="160" class="mb-3 img-fluid" />
                <h1 id="businessRegistrationTitle" class="h4 fw-bold mb-1">{{ __('Register your business') }}</h1>
                <p class="text-muted mb-0">{{ __('Enter your business details to create your account.') }}</p>
            </header>

            <form wire:submit="submit" novalidate class="m-0">
                <div>
                    @include('livewire.business.partials.details-fields')
                </div>

                <div class="pt-4 mt-2">
                    @php($consented = $privacyAccepted && $termsAccepted)
                    <div @class(['capel-consent-card mb-3', 'is-complete' => $consented, 'is-invalid-consent' => ! $consented && $errors->has('policy')])>
                        <div class="capel-consent-head">
                            <span class="capel-consent-shield"><x-icon name="ShieldCheck" :size="20" /></span>
                            <div>
                                <div class="capel-consent-title">{{ __('Privacy Policy & Terms & Conditions') }} <span class="text-danger">*</span></div>
                                <div class="capel-consent-hint">{{ __('Read both documents to accept them') }}</div>
                            </div>
                        </div>
                        @foreach ([['Privacy Policy', $privacyAccepted, 'FileText'], ['Terms & Conditions', $termsAccepted, 'ScrollText']] as [$label, $accepted, $icon])
                            <button type="button" @class(['capel-consent-row', 'is-accepted' => $accepted]) wire:click="$set('policyOpen', true)">
                                <x-icon :name="$icon" :size="17" class="capel-consent-row-icon" />
                                <span class="capel-consent-row-label">{{ __($label) }}</span>
                                <span class="capel-consent-status">
                                    @if ($accepted)<x-icon name="CheckCircle2" :size="13" />@endif
                                    {{ $accepted ? __('Accepted') : __('Pending') }}
                                </span>
                                <x-icon name="ChevronRight" :size="16" class="capel-consent-row-arrow" />
                            </button>
                        @endforeach
                        <button type="button" class="capel-consent-action" wire:click="$set('policyOpen', true)">
                            {{ $consented ? __('Review Policies') : __('Read & Accept Policies') }}
                        </button>
                        @if ($errors->has('policy') && ! $consented)
                            <div class="invalid-feedback d-block mt-2" role="alert">{{ __($errors->first('policy')) }}</div>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center justify-content-center w-100" style="height:44px">
                        <span wire:loading.flex wire:target="submit,acceptPolicies" class="align-items-center">
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                            {{ __('Registering...') }}
                        </span>
                        <span wire:loading.remove wire:target="submit,acceptPolicies"><span class="d-inline-flex align-items-center">
                            <x-icon name="Save" :size="16" class="me-2" />
                            {{ __('Register') }}
                        </span></span>
                    </button>

                    <p class="text-center text-muted small mt-3 mb-0" style="font-size:12px;line-height:1.6">
                        {{ __('Please read and accept both') }}
                        <button type="button" class="capel-consent-link" style="font-size:12px" wire:click="$set('policyOpen', true)">{{ __('Privacy Policy & Terms & Conditions') }}</button>
                        {{ __('in the popup to complete registration.') }}
                    </p>
                </div>
            </form>
        </section>
    </main>

    @if ($policyOpen)
        @php($policy = $this->policies)
        <div
            class="capel-consent-overlay position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center p-2 p-sm-4"
            style="z-index:1090;background-color:rgba(15, 23, 42, 0.62);backdrop-filter:blur(3px)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="policyConsentModalTitle"
            x-data="{
                read: {{ $privacyAccepted && $termsAccepted ? 'true' : 'false' }},
                privacy: {{ $privacyAccepted ? 'true' : 'false' }},
                terms: {{ $termsAccepted ? 'true' : 'false' }},
                check() { const el = this.$refs.body; if (el.scrollTop + el.clientHeight >= el.scrollHeight - 20) this.read = true }
            }"
            x-init="$nextTick(() => check())"
            x-on:keydown.escape.window="$wire.closePolicies()"
            wire:click.self="closePolicies"
        >
            <div class="capel-consent-dialog card border-0 shadow-lg w-100 d-flex flex-column overflow-hidden" style="max-width:760px;max-height:90dvh;border-radius:16px;background-color:#ffffff">
                <div class="d-flex align-items-center justify-content-between gap-3 px-3 px-sm-4 py-3 border-bottom" style="background-color:#f8fafc">
                    <div class="d-flex align-items-center gap-2.5 min-w-0">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB">
                            <x-icon name="ShieldCheck" :size="20" />
                        </div>
                        <div class="min-w-0">
                            <h5 id="policyConsentModalTitle" class="fw-bold mb-0 text-heading fs-6 text-truncate">{{ __('Privacy Policy & Terms and Conditions') }}</h5>
                            <small class="text-muted d-block text-truncate" style="font-size:12px">{{ __('Read both policies completely by scrolling to the bottom before accepting') }}</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-icon rounded-circle text-muted p-1 flex-shrink-0" wire:click="closePolicies" aria-label="{{ __('Close') }}" style="border:none;background:transparent">
                        <x-icon name="X" :size="20" />
                    </button>
                </div>

                <div x-ref="body" x-on:scroll="check()" class="px-3 px-sm-4 pt-0 pb-3 flex-grow-1 overflow-auto" style="min-height:140px;height:50dvh;background-color:#ffffff">
                    <div class="d-flex flex-column gap-4 pt-2">
                        @foreach ([
                            ['FileText', '1. Privacy Policy', $policy['privacy'], $policy['privacyRevised'], 'Capel collects and processes merchant registration details (business identity, contact information, and tax identifiers) solely to operate your Merchant Business account and verify compliance.'],
                            ['ScrollText', '2. Terms & Conditions', $policy['terms'], $policy['termsRevised'], 'By registering a business account on Capel, you confirm that all submitted business details and statutory identifiers are accurate and authorized for your organization.'],
                        ] as [$icon, $heading, $html, $revised, $fallback])
                            <section>
                                <div class="capel-consent-section-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3 border-bottom">
                                    <div class="d-flex align-items-center gap-2">
                                        <x-icon :name="$icon" :size="17" class="text-primary" />
                                        <h6 class="fw-bold mb-0 text-heading">{{ __($heading) }}</h6>
                                    </div>
                                    @if ($revised)
                                        <span class="badge bg-light text-muted border fw-normal" style="font-size:11px">{{ __('Revised:') }} {{ $revised }}</span>
                                    @endif
                                </div>
                                @if (trim($html) !== '')
                                    <div class="rich-text-preview-content text-dark" translate="no" style="font-size:13.5px;line-height:1.7">{!! $html !!}</div>
                                @else
                                    <p class="text-muted small mb-0">{{ __($fallback) }}</p>
                                @endif
                            </section>
                        @endforeach
                        <div class="text-center text-muted small pt-2 pb-1 border-top" style="font-size:12px">{{ __('End of Privacy Policy & Terms and Conditions') }}</div>
                    </div>
                </div>

                <div class="px-3 px-sm-4 py-3 border-top" style="background-color:#f8fafc">
                    <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 mb-3 small"
                        x-bind:class="read ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'"
                        style="font-size:12.5px">
                        <template x-if="read">
                            <span class="d-flex align-items-center gap-2"><x-icon name="CheckCircle2" :size="16" class="flex-shrink-0" /><span>{{ __('You have reached the end. Check both boxes below to complete registration.') }}</span></span>
                        </template>
                        <template x-if="!read">
                            <span class="d-flex align-items-center gap-2"><x-icon name="Lock" :size="15" class="flex-shrink-0" /><span>{{ __('Please scroll down and read the complete policy text above to unlock the checkboxes.') }}</span></span>
                        </template>
                    </div>
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach ([['modalAcceptPrivacy', 'privacy', 'Privacy Policy'], ['modalAcceptTerms', 'terms', 'Terms & Conditions']] as [$id, $model, $label])
                            <label for="{{ $id }}" class="d-flex align-items-center gap-2.5 px-3 py-2 rounded-3 border bg-white mb-0"
                                x-bind:style="{ cursor: read ? 'pointer' : 'not-allowed', opacity: read ? 1 : 0.65, borderColor: {{ $model }} ? '#93c5fd' : '#e2e8f0' }">
                                <input id="{{ $id }}" type="checkbox" class="form-check-input m-0 flex-shrink-0" x-model="{{ $model }}" x-bind:disabled="!read" />
                                <span class="small text-heading fw-medium lh-sm">{{ __('I have read and agree to the') }} <strong>{{ __($label) }}</strong> <span class="text-danger">*</span></span>
                            </label>
                        @endforeach
                    </div>
                    <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary" wire:click="closePolicies">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2" x-bind:disabled="!(read && privacy && terms)" wire:click="acceptPolicies">
                            <span wire:loading wire:target="acceptPolicies" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                            <x-icon name="CheckCircle2" :size="16" wire:loading.remove wire:target="acceptPolicies" />
                            <span>{{ __('Accept & Register') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
