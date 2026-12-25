@php
    $chars = fn (string $html) => \App\Livewire\Admin\PolicyContent::chars($html);
    $title = $tab === 'terms' ? 'Terms & Conditions' : 'Privacy Policy';
    $unsaved = __('⚠️ You have unsaved changes. Click "Save Policies" to publish.');
@endphp
<div x-data x-on:livewire:navigate.window="const unsaved = document.querySelector('[data-policy-unsaved]'); if (unsaved && unsaved.offsetParent !== null && new URL($event.detail.url, location.href).pathname === '/admin/policy-content' && ! confirm(@js(__('You have unsaved changes. Discard them and switch?')))) $event.preventDefault()">
<x-admin.panel :policy-audience="$audience">
<div class="container-xxl flex-grow-1 container-p-y" x-data="{ chars(html) { return (new DOMParser().parseFromString(html || '', 'text/html').body.textContent || '').length } }">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold mb-0 text-dark">{{ __('Policy Content') }}</h4>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">{{ __($audience === 'user' ? 'Users' : 'Business') }}</span>
            </div>
            <p class="text-muted mb-0 small mt-1">{{ __('Manage, edit, and publish your Privacy Policy and Terms & Conditions with rich formatting.') }}</p>
        </div>
        <div class="header-actions-mobile-full flex-shrink-0">
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary d-inline-flex align-items-center fw-medium btn-mobile-full" title="{{ __('Open public page in new tab') }}"
                style="background:linear-gradient(270deg, #2563EB 0%, #3B82F6 100%);border-color:#2563EB;border-radius:8px;padding:0.55rem 1.25rem;box-shadow:0 3px 8px 0 rgba(37, 99, 235, 0.35)">
                <x-icon name="Eye" :size="18" class="me-1.5" /><span>{{ __('View Page') }}</span>
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-3">
                <div class="nav-pills-horizontal-scroll w-100 w-lg-auto pb-1 pb-lg-0">
                    <ul class="nav nav-pills gap-1.5 gap-sm-2 flex-nowrap" role="tablist">
                        @foreach (['privacy' => ['ShieldCheck', 'Privacy Policy', 'privacyPolicy'], 'terms' => ['ScrollText', 'Terms & Conditions', 'termsConditions']] as $key => [$icon, $label, $english])
                            <li class="nav-item">
                                <button type="button" @class(['nav-link d-inline-flex align-items-center gap-2 py-2 px-3 fw-semibold rounded-pill text-nowrap', 'active shadow-xs' => $tab === $key, 'text-muted' => $tab !== $key]) wire:click="setTab('{{ $key }}')">
                                    <x-icon :name="$icon" :size="17" />
                                    <span>{{ __($label) }}</span>
                                    <span @class(['badge rounded-pill d-none d-sm-inline-block', 'bg-white text-primary' => $tab === $key, 'bg-light text-muted' => $tab !== $key]) style="font-size:10px"
                                        x-show.important="chars($wire.{{ $english }}) > 0" @if ($chars($$english) === 0) x-cloak @endif>{{ __('Configured') }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="d-flex align-items-center justify-content-between justify-content-lg-end w-100 w-lg-auto gap-3">
                    @if ($updatedAt)
                        <div class="d-none d-md-flex align-items-center gap-1.5 text-muted small"><x-icon name="Clock" :size="14" /><span>{{ __('Updated:') }} {{ $updatedAt }}</span></div>
                    @endif
                    <div class="btn-group btn-group-sm p-0.5 bg-light rounded-pill border flex-shrink-0">
                        <button type="button" @class(['btn rounded-pill px-3 py-1 text-xs fw-semibold', 'btn-white shadow-2xs text-primary' => ! $preview, 'btn-link text-muted' => $preview]) wire:click="setPreview(false)"><x-icon name="Edit3" :size="13" class="me-1" />{{ __('Editor') }}</button>
                        <button type="button" @class(['btn rounded-pill px-3 py-1 text-xs fw-semibold', 'btn-white shadow-2xs text-primary' => $preview, 'btn-link text-muted' => ! $preview]) wire:click="setPreview(true)"><x-icon name="Eye" :size="13" class="me-1" />{{ __('Live Preview') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body p-3 p-sm-4">
            <div class="alert alert-light border d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between p-3 mb-4 rounded-3 gap-2">
                <div class="d-flex align-items-start align-items-sm-center gap-2 text-dark small">
                    <x-icon name="FileText" :size="17" class="text-primary flex-shrink-0 mt-0.5 mt-sm-0" />
                    <span>{{ __('Editing') }} <strong>{{ __($title) }}</strong>. {{ __('Changes will appear directly on the customer-facing policies page once saved.') }}</span>
                </div>
                <div class="text-muted small flex-shrink-0 align-self-end align-self-sm-center">
                    <span class="fw-semibold text-dark" x-text="chars($wire.{{ $field }}).toLocaleString()">{{ number_format($chars($current)) }}</span> {{ __('characters') }}
                </div>
            </div>

            <ul class="nav nav-tabs mb-3" role="tablist" aria-label="{{ __('Content language') }}">
                @foreach (['en' => 'English', 'gu' => 'ગુજરાતી', 'hi' => 'हिन्दी'] as $code => $label)
                    <li class="nav-item">
                        <button type="button" role="tab" aria-selected="{{ $lang === $code ? 'true' : 'false' }}" @class(['nav-link d-inline-flex align-items-center gap-2 fw-semibold', 'active text-primary' => $lang === $code, 'text-muted' => $lang !== $code]) wire:click="setLang('{{ $code }}')">
                            <span translate="no">{{ $label }}</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" x-show="chars($wire.{{ $fields[$code] }}) === 0" @if ($chars(${$fields[$code]}) > 0) x-cloak @endif>{{ __('Empty') }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>

            @if ($preview)
                <div class="border rounded-3 p-3 p-sm-4 bg-white" style="min-height:460px;overflow-x:auto">
                    <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom">
                        <div>
                            <h4 class="fw-bold mb-1 text-dark fs-5">{{ __($title) }}</h4>
                            <small class="text-muted">{{ __('Live render preview of formatted document') }}</small>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill"><x-icon name="CheckCircle2" :size="13" class="me-1" />{{ __('Sanitized Render') }}</span>
                    </div>
                    @if (trim($current) !== '')
                        <div class="policy-rendered-content text-secondary lh-lg" translate="no" lang="{{ $lang }}" style="font-size:15px">{!! $rendered !!}</div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <x-icon name="FileText" :size="40" class="text-muted opacity-50 mb-2" />
                            <p class="mb-0">{{ __('No content entered yet. Switch back to Editor to add content.') }}</p>
                        </div>
                    @endif
                </div>
            @else
                <div wire:key="editor-{{ $audience }}-{{ $tab }}-{{ $lang }}">
                    <x-business.rich-text wire:model="{{ $field }}" :id="$tab === 'privacy' ? 'policyPrivacyEditor' : 'policyTermsEditor'" :label="$tab === 'privacy' ? 'Privacy Policy Document' : 'Terms & Conditions Document'" :min-height="460"
                        :placeholder="$tab === 'privacy'
                            ? 'Draft your comprehensive privacy policy here, including user data collection, cookies, security, third-party disclosure, and contact details...'
                            : 'Draft your terms of service, platform usage rules, orders, cancellation, payment terms, intellectual property, and liabilities here...'" />
                </div>
            @endif

            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-3 mt-4 pt-3 border-top">
                <div class="text-muted small text-center text-sm-start">
                    @if ($dirty)
                        <span class="text-warning fw-semibold" data-policy-unsaved>{{ $unsaved }}</span>
                    @else
                        <span wire:dirty.remove><span class="text-success d-inline-flex align-items-center gap-1"><x-icon name="CheckCircle2" :size="14" class="flex-shrink-0" /> {{ __('All changes are saved and up to date.') }}</span></span>
                        <span class="text-warning fw-semibold" wire:dirty.inline style="display:none" data-policy-unsaved>{{ $unsaved }}</span>
                    @endif
                </div>
                @if ($actor->can('policy_content.update'))
                    <button type="button" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2 px-4 shadow-sm flex-shrink-0" wire:click="save" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center gap-2"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>{{ __('Saving...') }}</span></span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center gap-2"><x-icon name="Save" :size="16" /><span>{{ __('Save Policies') }}</span></span></span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
</x-admin.panel>
</div>
