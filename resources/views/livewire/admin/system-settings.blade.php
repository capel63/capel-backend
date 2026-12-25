@php
    use App\Support\RichText;
    use Illuminate\Support\Js;

    $preview = fn (string $html) => preg_replace('#</?a\b[^>]*>#i', '', RichText::clean($html));
    $specCount = $specifications->count();
    $clamp = 'display:-webkit-box;-webkit-line-clamp:5;-webkit-box-orient:vertical;overflow:hidden;line-height:1.5;font-size:13px';
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Sliders" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('System Settings') }}</h4>
            </div>
            <p class="text-muted small mb-0 ms-1">{{ __('Manage announcements, notices, app specifications, website FAQ, and contact emails') }}</p>
        </div>
    </div>

    <div class="row g-4">
        <x-admin.setting-card icon="Megaphone" :title="__('Announcement')" :description="__('Add or update your announcement message.')" :footer="__('Click to configure announcement')"
            :badge="$announcementValue['status'] === 1 ? __('Active') : __('Inactive')" :active="$announcementValue['status'] === 1" click="openAnnouncement">
            @if ($announcementValue['announcement'] !== '')
                <div class="text-secondary rich-text-preview-content mb-3" style="overflow:hidden;overflow-wrap:anywhere;white-space:pre-wrap;{{ $clamp }}">{!! $preview($announcementValue['announcement']) !!}</div>
            @else
                <p class="text-muted small mb-3">{{ __('No announcement added yet.') }}</p>
            @endif
        </x-admin.setting-card>

        @foreach (['notice_popup' => ['Notice Popup', 'Share a notice or information with a redirect button.'], 'business_notice_popup' => ['Business Notice Popup', 'Share a notice with selected businesses only.']] as $key => [$heading, $description])
            @php
                $popup = $popups[$key];
                $count = count($popup['business_ids'] ?? []);
            @endphp
            <x-admin.setting-card icon="Bell" :title="__($heading)" :description="__($description)" :footer="__('Click to configure popup')"
                :badge="$popup['title'] ? __('Active') : __('Inactive')" :active="(bool) $popup['title']" click="openPopup('{{ $key }}')">
                @if ($popup['title'])
                    <div class="text-secondary rich-text-preview-content mb-3" style="overflow:hidden;overflow-wrap:anywhere">
                        <div class="fw-semibold text-heading small mb-1 text-truncate">{{ $popup['title'] }}</div>
                        @if ($key === 'business_notice_popup')
                            <div class="small text-primary fw-medium mb-1">{{ trans_choice('Shown to :count business|Shown to :count businesses', $count, ['count' => $count]) }}</div>
                        @endif
                        @if ($popup['content'])
                            <div style="{{ $clamp }}">{!! $preview($popup['content']) !!}</div>
                        @endif
                    </div>
                @else
                    <p class="text-muted small mb-3">{{ __('No popup added yet.') }}</p>
                @endif
            </x-admin.setting-card>
        @endforeach

        <x-admin.setting-card icon="Sliders" :title="__('App Specifications')" :description="__('Configure application specification key and value pairs.')" :footer="__('Click to configure specifications')"
            :badge="$specCount > 0 ? trans_choice(':count Item|:count Items', $specCount, ['count' => $specCount]) : __('Empty')" :active="$specCount > 0" href="/admin/settings/system/app-specifications">
            @if ($specCount > 0)
                <div class="mb-3">
                    <div class="table-responsive rounded-3 border" style="max-height:140px;overflow-y:auto;border-color:#e2e8f0">
                        <table class="table table-sm table-borderless align-middle mb-0" style="font-size:12.5px">
                            <thead style="background-color:#f8fafc;border-bottom:1px solid #e2e8f0"><tr><th class="py-1 px-3 text-muted fw-semibold" style="width:40%">{{ __('Key') }}</th><th class="py-1 px-3 text-muted fw-semibold">{{ __('Value') }}</th></tr></thead>
                            <tbody>
                                @foreach ($specifications->take(3) as $index => $spec)
                                    <tr style="border-bottom:{{ $index < min(2, $specCount - 1) ? '1px solid #f1f5f9' : 'none' }}">
                                        <td class="py-1 px-3 fw-medium text-heading text-truncate" style="max-width:140px">{{ $spec->key }}</td>
                                        <td class="py-1 px-3 text-secondary text-truncate" style="max-width:200px">@if ($spec->value !== '') {{ $spec->value }} @else <span class="fst-italic text-muted opacity-75">—</span> @endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($specCount > 3)
                        <div class="text-muted small text-end" style="font-size:11.5px">{{ trans_choice('+:count more specification|+:count more specifications', $specCount - 3, ['count' => $specCount - 3]) }}</div>
                    @endif
                </div>
            @else
                <p class="text-muted small mb-3" style="line-height:1.6;font-size:13px">{{ __('No specifications added yet. Click below to add key and value pairs.') }}</p>
            @endif
        </x-admin.setting-card>

        <x-admin.setting-card icon="CircleHelp" :title="__('Website FAQ')" :description="__('Manage the questions and answers shown on the website FAQ section.')" :footer="__('Click to manage FAQs')"
            :badge="$faqCount > 0 ? trans_choice(':count Item|:count Items', $faqCount, ['count' => $faqCount]) : __('Empty')" :active="$faqCount > 0" href="/admin/settings/system/website-faqs">
            @if ($faqCount > 0)
                <div class="mb-3">
                    <ul class="list-unstyled rounded-3 border mb-1" style="border-color:#e2e8f0;font-size:12.5px">
                        @foreach ($faqs as $index => $faq)
                            <li class="py-1 px-3 text-heading fw-medium text-truncate" style="border-bottom:{{ $index < min(2, $faqs->count() - 1) ? '1px solid #f1f5f9' : 'none' }}">{{ $faq->question }}</li>
                        @endforeach
                    </ul>
                    @if ($faqCount > 3)
                        <div class="text-muted small text-end" style="font-size:11.5px">{{ trans_choice('+:count more FAQ|+:count more FAQs', $faqCount - 3, ['count' => $faqCount - 3]) }}</div>
                    @endif
                </div>
            @else
                <p class="text-muted small mb-3" style="line-height:1.6;font-size:13px">{{ __('No FAQs added yet. Click below to add questions and answers.') }}</p>
            @endif
        </x-admin.setting-card>

        <x-admin.setting-card icon="Image" :title="__('Site Logo')" :description="__('Upload multiple brand logos and select one active logo.')" :footer="__('Click to manage site logos')"
            :badge="trans_choice(':count Logo|:count Logos', $logoCount, ['count' => $logoCount])" :active="(bool) $activeLogo" href="/admin/settings/system/logos">
            <div class="d-flex align-items-center gap-3 p-2.5 rounded-3 border bg-light-subtle mb-3">
                <div class="d-flex align-items-center justify-content-center rounded-2 bg-white border px-2 py-1 flex-shrink-0" style="width:96px;height:42px">
                    <img src="{{ $activeLogo?->image ?: config('capel.default_logo') }}" alt="{{ $activeLogo?->name ?: __('Default Capel Logo') }}" onerror="this.onerror = null; this.src = '{{ config('capel.default_logo') }}'" style="max-height:30px;max-width:84px;object-fit:contain">
                </div>
                <div class="min-w-0">
                    <div class="small fw-semibold text-heading text-truncate">{{ $activeLogo ? $activeLogo->name : __('Default Capel Logo') }}</div>
                    <div class="text-muted" style="font-size:11.5px">{{ $activeLogo ? __('Custom active logo shown site-wide') : __('Default built-in logo active') }}</div>
                </div>
            </div>
        </x-admin.setting-card>

        <x-admin.setting-card icon="Mail" :title="__('Contact Form Emails')" :description="__('Where website contact messages are emailed.')" :footer="__('Click to manage contact emails')"
            :badge="trans_choice(':count Email|:count Emails', count($contactShown), ['count' => count($contactShown)])" click="openEmails">
            <div class="mb-3">
                @if ($contactShown)
                    <div class="border rounded-3 bg-light-subtle overflow-hidden">
                        @foreach (array_slice($contactShown, 0, 2) as $index => $email)
                            <div @class(['d-flex align-items-center gap-2 px-3 py-2', 'border-top' => $index > 0]) style="font-size:13px"><x-icon name="Mail" :size="15" class="text-primary flex-shrink-0" aria-hidden="true" /><span class="text-heading text-truncate" translate="no">{{ $email }}</span></div>
                        @endforeach
                    </div>
                @else
                    <span class="text-muted small">{{ __('No email added yet.') }}</span>
                @endif
                @if (count($contactShown) > 2)
                    <div class="text-muted small text-end mt-1">{{ trans_choice('+:count more email|+:count more emails', count($contactShown) - 2, ['count' => count($contactShown) - 2]) }}</div>
                @endif
            </div>
        </x-admin.setting-card>
    </div>

    @if ($panel)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
    @endif

    @if ($panel === 'announcement')
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="announcementOffcanvasTitle" x-data x-on:keydown.escape.window="$wire.closePanel()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Megaphone" :size="20" /></div>
                    <div>
                        <h5 id="announcementOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Announcement') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Update your announcement message') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closePanel" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="saveAnnouncement" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    <x-business.rich-text wire:model="announcement" id="announcementEditor" label="Announcement Text" required :min-height="220" :max-length="5000" :error="$announcementError" placeholder="Write your announcement..." />
                    <label @class(['sidepan-status-card mt-4', 'is-active' => $announcementStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group"><span class="status-title">{{ __('Status') }}</span><span class="status-subtitle">{{ __('Enable or disable this announcement') }}</span></span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $announcementStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $announcementStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                <input type="checkbox" role="switch" aria-label="{{ __('Announcement status') }}" @checked($announcementStatus === 1) wire:click="$set('announcementStatus', {{ $announcementStatus === 1 ? 0 : 1 }})" />
                                <span class="slider"></span>
                            </span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closePanel" wire:loading.attr="disabled" wire:target="saveAnnouncement"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="saveAnnouncement">
                        <span wire:loading.flex wire:target="saveAnnouncement" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="saveAnnouncement"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ __('Save Announcement') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @elseif (in_array($panel, ['notice_popup', 'business_notice_popup'], true))
        @php
            $withBusinesses = $panel === 'business_notice_popup';
        @endphp
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="noticePopupEditorTitle" x-data x-on:keydown.escape.window="$wire.closePanel()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3"><x-icon name="Bell" :size="22" class="text-primary" /><div><h5 id="noticePopupEditorTitle" class="fw-semibold fs-6 mb-0">{{ $withBusinesses ? __('Business Notice Popup') : __('Notice Popup') }}</h5><small class="text-muted">{{ __('Configure your notice or information popup') }}</small></div></div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" aria-label="{{ __('Close') }}" wire:click="closePanel" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="savePopup" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    @if ($withBusinesses)
                        <div class="position-relative mb-3"
                            x-data="{
                                open: false,
                                query: '',
                                selected: $wire.entangle('popupBusinessIds'),
                                options: {{ Js::from($businessOptions) }},
                                get filtered() { const q = this.query.trim().toLowerCase(); return q ? this.options.filter((item) => item.name.toLowerCase().includes(q) || String(item.business_id).toLowerCase().includes(q)) : this.options },
                                get chosen() { return this.selected.map((id) => this.options.find((item) => item.id === id)).filter(Boolean) },
                                get allShown() { return this.filtered.length > 0 && this.filtered.every((item) => this.selected.includes(item.id)) },
                                get summary() {
                                    if (!this.selected.length) return {{ Js::from(__('Select businesses')) }};
                                    return this.chosen.length === 1 ? this.chosen[0].name : {{ Js::from(__(':count selected out of :total')) }}.replace(':count', this.chosen.length).replace(':total', this.options.length);
                                },
                                toggle(id) { this.selected = this.selected.includes(id) ? this.selected.filter((item) => item !== id) : [...this.selected, id] },
                                toggleAll() { const ids = this.filtered.map((item) => item.id); this.selected = this.allShown ? this.selected.filter((id) => !ids.includes(id)) : [...new Set([...this.selected, ...ids])] }
                            }"
                            x-on:click.outside="open = false" x-on:keydown.escape.stop="open = false">
                            <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="{ 'is-open': open }">
                                <div id="noticeBusinesses" role="combobox" tabindex="0" aria-haspopup="listbox" x-bind:aria-expanded="open ? 'true' : 'false'"
                                    @class(['form-control custom-searchable-select d-flex align-items-center justify-content-between text-start', 'is-invalid' => isset($popupErrors['business_ids'])]) x-bind:class="{ 'is-open': open }"
                                    style="cursor:pointer" x-on:click="open = !open; if (open) $nextTick(() => $refs.businessSearch.focus())" x-on:keydown.enter.prevent="open = true">
                                    <span class="text-truncate" x-bind:class="selected.length ? 'fw-medium text-heading' : 'text-muted'" style="min-width:0" x-text="summary"></span>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                                        <span role="button" class="text-muted d-flex align-items-center" title="{{ __('Clear selection') }}" aria-label="{{ __('Clear selection') }}" x-show.important="selected.length" x-on:click.stop="selected = []"><x-icon name="X" :size="14" /></span>
                                        <x-icon name="ChevronDown" :size="16" class="text-muted" x-bind:style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
                                    </div>
                                </div>
                                <label for="noticeBusinesses">{{ __('Businesses') }} <span class="text-danger">*</span></label>
                            </div>
                            @isset($popupErrors['business_ids'])
                                <div class="invalid-feedback d-block">{{ __($popupErrors['business_ids']) }}</div>
                            @endisset
                            <template x-if="open">
                                <div class="position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg" data-smart-dropdown="true" style="top:100%;margin-top:4px;z-index:1050;border-color:#e2e8f0;overflow:hidden">
                                    <div class="p-2 border-bottom position-relative bg-white">
                                        <x-icon name="Search" :size="15" class="text-muted position-absolute" style="left:18px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                                        <input x-ref="businessSearch" type="text" class="form-control role-dropdown-search-input" placeholder="{{ __('Search businesses...') }}" aria-label="{{ __('Search businesses') }}" x-model="query" />
                                        <button type="button" class="role-dropdown-search-clear-btn" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}" x-show="query" x-on:click="query = ''; $refs.businessSearch.focus()"><x-icon name="X" :size="15" /></button>
                                    </div>
                                    <div role="listbox" aria-multiselectable="true" style="max-height:240px;overflow-y:auto">
                                        <div class="px-3 py-3 small text-muted" x-show="!filtered.length">{{ __('No businesses found.') }}</div>
                                        <template x-if="filtered.length">
                                            <div role="option" x-bind:aria-selected="allShown" class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom" x-bind:class="allShown ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading fw-medium'" style="font-size:13.5px;cursor:pointer" x-on:click="toggleAll()">
                                                <span x-text="(allShown ? {{ Js::from(__('Deselect all')) }} : {{ Js::from(__('Select all')) }}) + (query.trim() ? {{ Js::from(' '.__('shown')) }} : '')"></span>
                                                <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="allShown" />
                                            </div>
                                        </template>
                                        <template x-for="item in filtered" x-bind:key="item.id">
                                            <div role="option" x-bind:aria-selected="selected.includes(item.id)" class="d-flex align-items-center justify-content-between px-3 py-2 custom-dropdown-list-item" x-bind:class="selected.includes(item.id) ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading'" style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" x-on:click="toggle(item.id)">
                                                <div class="d-flex flex-column text-truncate">
                                                    <span class="text-truncate fw-medium" style="font-size:13px" x-text="item.name"></span>
                                                    <small class="text-muted text-truncate" style="font-size:11.5px" x-text="item.business_id"></small>
                                                </div>
                                                <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="selected.includes(item.id)" />
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    @endif
                    <div class="form-floating form-floating-outline mb-3">
                        <input id="noticeTitle" name="title" @class(['form-control', 'is-invalid' => isset($popupErrors['title'])]) placeholder="{{ __('Title') }}" required maxlength="150" wire:model="popupTitle" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                        <label for="noticeTitle">{{ __('Title') }} <span class="text-danger">*</span></label>
                        @isset($popupErrors['title'])<div id="noticeTitleError" class="invalid-feedback d-block">{{ __($popupErrors['title']) }}</div>@endisset
                    </div>
                    <x-business.rich-text wire:model="popupContent" id="noticeContent" label="Content" required :min-height="220" :max-length="5000" :error="$popupErrors['content'] ?? null" />
                    <div class="form-floating form-floating-outline mt-3 mb-3">
                        <input id="noticeButton" name="button_text" @class(['form-control', 'is-invalid' => isset($popupErrors['button_text'])]) placeholder="{{ __('Button Text') }}" maxlength="80" wire:model="popupButton" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                        <label for="noticeButton">{{ __('Button Text') }}</label>
                        @isset($popupErrors['button_text'])<div id="noticeButtonError" class="invalid-feedback d-block">{{ __($popupErrors['button_text']) }}</div>@endisset
                    </div>
                    <div class="form-floating form-floating-outline mb-3">
                        <input id="noticeUrl" name="redirect_url" type="url" @class(['form-control', 'is-invalid' => isset($popupErrors['redirect_url'])]) placeholder="https://example.com" maxlength="2048" wire:model="popupUrl" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" />
                        <label for="noticeUrl">{{ __('Redirect URL') }}</label>
                        @isset($popupErrors['redirect_url'])<div id="noticeUrlError" class="invalid-feedback d-block">{{ __($popupErrors['redirect_url']) }}</div>@endisset
                    </div>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel" wire:click="closePanel" wire:loading.attr="disabled" wire:target="savePopup"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save" wire:loading.attr="disabled" wire:target="savePopup">
                        <span wire:loading wire:target="savePopup" class="spinner-border spinner-border-sm me-2"></span><span wire:loading.remove wire:target="savePopup"><x-icon name="Save" :size="16" class="me-2" /></span>{{ __('Save Popup') }}
                    </button>
                </div>
            </form>
        </div>
    @elseif ($panel === 'contact')
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="contactEmailsTitle" x-data x-on:keydown.escape.window="$wire.closePanel()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="Mail" :size="20" /></div>
                    <div>
                        <h5 id="contactEmailsTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Contact Form Emails') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ __('Each contact message is emailed to all of these addresses') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closePanel" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form wire:submit="saveEmails" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
                <div class="custom-sidepan-body">
                    <section class="variation-values-section">
                        <div class="variation-values-heading">
                            <div><h6>{{ __('Email Addresses') }} <span class="text-danger">*</span></h6><p>{{ __('Add one email or several.') }}</p></div>
                            @if (count($emails) < 10)
                                <button type="button" class="variation-add-value-btn" wire:click="addEmail"><x-icon name="Plus" :size="16" /><span>{{ __('Add Email') }}</span></button>
                            @endif
                        </div>
                        <div class="variation-values-list">
                            @foreach ($emails as $index => $email)
                                <div wire:key="contact-email-{{ $index }}">
                                    <div class="variation-value-row">
                                        <div class="form-floating form-floating-outline variation-value-input">
                                            <input id="contactEmail{{ $index }}" type="email" @class(['form-control', 'is-invalid' => isset($emailErrors[$index])]) maxlength="150" placeholder="{{ __('Email :number', ['number' => $index + 1]) }}"
                                                wire:model="emails.{{ $index }}" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" x-on:keydown.enter.prevent="$el.value.trim() && $wire.addEmail()" />
                                            <label for="contactEmail{{ $index }}">{{ __('Email :number', ['number' => $index + 1]) }}</label>
                                        </div>
                                        <button type="button" class="btn btn-icon text-danger variation-value-remove" @disabled(count($emails) === 1) wire:click="removeEmail({{ $index }})" aria-label="{{ __('Remove email') }}"><x-icon name="Trash2" :size="17" /></button>
                                    </div>
                                    @isset($emailErrors[$index])<div class="invalid-feedback d-block mt-1">{{ __($emailErrors[$index]) }}</div>@endisset
                                </div>
                            @endforeach
                        </div>
                        @if ($emailFormError)
                            <div class="invalid-feedback d-block mt-2">{{ __($emailFormError) }}</div>
                        @endif
                    </section>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closePanel" wire:loading.attr="disabled" wire:target="saveEmails"><x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="saveEmails">
                        <span wire:loading.flex wire:target="saveEmails" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="saveEmails"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ __('Save Emails') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>

<style>
    .setting-feature-card { border: 1px solid #e2e8f0 !important; min-height: 250px; }
    .setting-feature-card:hover { transform: translateY(-3px); border-color: #93c5fd !important; box-shadow: 0 12px 28px -6px rgba(37, 99, 235, 0.16) !important; }
    .setting-feature-card:hover .setting-arrow-btn { background-color: #2563EB !important; color: #ffffff !important; border-color: #2563EB !important; transform: translateX(3px); }
    .rich-text-preview-content { scrollbar-width: none; -ms-overflow-style: none; }
    .rich-text-preview-content::-webkit-scrollbar { display: none; }
    .rich-text-preview-content p { margin-bottom: 0.35rem; }
    .rich-text-preview-content p:last-child { margin-bottom: 0; }
</style>
</x-admin.panel>
</div>
