@php
    $service = \App\Services\Admin\Notifications::class;
    $number = fn ($value) => (new \NumberFormatter('en_IN', \NumberFormatter::DECIMAL))->format((int) $value);
    $status = $item?->status;
    $tone = match (true) {
        $status === 'COMPLETED' => 'success',
        in_array($status, ['FAILED', 'PARTIALLY_FAILED'], true) => 'danger',
        in_array($status, ['DRAFT', 'CANCELLED'], true) => 'neutral',
        default => 'info',
    };
    $ctaLabels = ['custom' => 'Custom', 'product' => 'Product', 'category' => 'Category'];
    $failed = (int) ($item?->failed ?? 0);
    $reasons = array_values(array_filter(array_map('trim', explode("\n", (string) $item?->last_error))));
    $showFailure = $viewOnly && $item && (in_array($status, ['FAILED', 'PARTIALLY_FAILED'], true) || $failed > 0);
    $timeline = array_filter(['Created' => $item?->createdAt, 'Scheduled' => $item?->scheduled_at, 'Started' => $item?->started_at, 'Completed' => $item?->completed_at]);
    $ctaRequired = trim($ctaText) !== '';
    $clear = "\$el.classList.contains('is-invalid') && \$wire.\$commit()";
    $plain = fn (string $html) => trim(str_replace('&nbsp;', ' ', preg_replace('/<[^>]*>/', '', $html)));
@endphp
<div>
<x-admin.panel>
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/admin/notification-details.css') }}" />
<div @class(['container-fluid flex-grow-1 px-0 pt-1 pb-4', 'notification-details' => $viewOnly])>
    <div @class(['d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4', 'notification-details-heading' => $viewOnly])>
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0 notification-heading-icon" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Bell" :size="20" /></div>
                <h4 class="fw-bold mb-0 text-heading">{{ __($viewOnly ? 'Notification Details' : ($notificationId ? 'Edit Notification' : 'Create Notification')) }}</h4>
            </div>
            <p class="text-muted small mb-0">{{ __($viewOnly ? 'Review the broadcast, delivery results, and device preview.' : ($notificationId ? 'Update notification message, selected product, and schedule' : 'Compose a new push notification broadcast')) }}</p>
        </div>
        @if ($viewOnly && $status)
            <span class="notification-detail-status" data-tone="{{ $tone }}"><span aria-hidden="true"></span>{{ str_replace('_', ' ', $status) }}</span>
        @endif
        @if ($viewOnly && $item && $actor->can('notifications.update') && $service::editable($item))
            <div class="d-flex align-items-center gap-2">
                <a wire:navigate href="/admin/notifications/{{ $item->id }}/edit" class="btn btn-primary d-inline-flex align-items-center"><x-icon name="Pencil" :size="15" class="me-1.5" /><span>{{ __('Edit Notification') }}</span></a>
            </div>
        @endif
    </div>

    @if (! $firebaseReady && ! $viewOnly)
        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 p-3 rounded-3">
            <div class="d-flex align-items-center gap-2">
                <x-icon name="AlertCircle" :size="20" class="text-warning flex-shrink-0" />
                <div>
                    <strong class="d-block text-heading">{{ __('Firebase Setup Required') }}</strong>
                    <span class="small text-muted">{{ __('You cannot create or send notifications until Firebase is configured.') }}</span>
                </div>
            </div>
            <a wire:navigate href="/admin/notifications" class="btn btn-sm btn-primary">{{ __('Go to Setup') }}</a>
        </div>
    @endif

    @if ($loadError)
        <div class="alert alert-danger d-flex align-items-center justify-content-between">
            <span>{{ __($loadError) }}</span>
            <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" x-on:click="window.location.reload()"><x-icon name="RotateCcw" :size="14" /> {{ __('Retry') }}</button>
        </div>
    @else
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold text-heading mb-1" style="font-size:16px">{{ __('Notification Content') }}</h5>
                        <p class="text-muted small mb-0">{{ __($viewOnly ? 'Message sent to the app' : 'Title and formatted message sent to mobile applications') }}</p>
                    </div>
                    <div class="card-body p-4">
                        @if ($viewOnly)
                            <div>
                                <h2 class="notification-message-title">{{ $title }}</h2>
                                <div class="notification-message rich-text-preview-content">{!! $messageHtml !!}</div>
                            </div>
                        @else
                            <fieldset class="border-0 p-0 m-0" @disabled(! $canEdit) wire:loading.attr="disabled" wire:target="save">
                                <div class="form-floating form-floating-outline mb-3">
                                    <input id="notificationTitleInput" name="title" @class(['form-control', 'is-invalid' => isset($fieldErrors['title'])]) placeholder="{{ __('Notification title') }}" maxlength="150" wire:model="title" x-on:input.debounce.300ms="{{ $clear }}" />
                                    <label for="notificationTitleInput">{{ __('Notification Title') }} <span class="text-danger">*</span></label>
                                    @isset($fieldErrors['title'])
                                        <div class="invalid-feedback d-block">{{ __($fieldErrors['title']) }}</div>
                                    @endisset
                                </div>
                                <x-business.rich-text wire:model="message" id="notificationMessageEditor" label="Notification Message" required :min-height="200" :max-length="5000" :error="$fieldErrors['message'] ?? null" />
                            </fieldset>
                        @endif
                    </div>
                </div>

                @if ($viewOnly && $item?->started_at)
                    <section class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <h5 class="fw-bold text-heading mb-0" style="font-size:16px">{{ __('Delivery Performance') }}</h5>
                            <span class="notification-audience">{{ $number($item->all_user) }} {{ __('Total Devices') }}</span>
                        </div>
                        <div class="card-body p-4 notification-metrics">
                            @foreach ([['Delivered', $item->delivered, 'CheckCircle2', 'success'], ['Failed', $item->failed, 'AlertCircle', 'danger'], ['Pending', $item->pending, 'Clock', 'neutral'], ['Opened', $item->opened, 'Eye', 'info']] as [$label, $value, $icon, $metricTone])
                                <div class="notification-metric" data-tone="{{ $metricTone }}">
                                    <div class="notification-metric-label"><x-icon :name="$icon" :size="15" aria-hidden="true" />{{ __($label) }}</div>
                                    <strong>{{ $number($value) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($showFailure)
                    <section class="notification-failure mb-4" aria-labelledby="notification-failure-title">
                        <div class="notification-failure-heading">
                            <span class="notification-failure-icon"><x-icon name="AlertCircle" :size="18" aria-hidden="true" /></span>
                            <h5 id="notification-failure-title">{{ __('Delivery Failure Reason') }}</h5>
                            @if ($failed > 0)
                                <span class="notification-failure-count">{{ $number($failed) }} {{ $failed === 1 ? __('device') : __('devices') }} {{ __('failed') }}</span>
                            @endif
                        </div>
                        <div class="notification-failure-body">
                            @if ($reasons)
                                <ul>
                                    @foreach ($reasons as $reason)
                                        @php
                                            $matched = preg_match('/^(.*) \((\d+)\)$/', $reason, $parts);
                                        @endphp
                                        <li><span>{{ $matched ? $parts[1] : $reason }}</span>@if ($matched)<strong>{{ $number($parts[2]) }} {{ $parts[2] === '1' ? __('device') : __('devices') }}</strong>@endif</li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="notification-failure-unavailable">
                                    <strong>{{ __('Reason unavailable') }}</strong>
                                    <p class="mb-0">{{ __('This broadcast has a failed delivery count, but no error details were saved at the time.') }}</p>
                                </div>
                            @endif
                            @if ($firebaseIssue)
                                <p class="small mb-0 mt-3"><strong>{{ __('Current Firebase issue') }}</strong><br>{{ __($firebaseIssue) }}</p>
                            @endif
                        </div>
                    </section>
                @endif

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-heading mb-2" style="font-size:16px">{{ __('CTA Button') }}</h5>
                        @if ($viewOnly)
                            @if (trim($ctaText) !== '' && $resolvedCta !== '')
                                <p class="small mb-0">
                                    <strong>{{ $ctaText }}</strong>
                                    @if ($ctaType)
                                        <span class="text-muted"> ({{ __($ctaLabels[$ctaType]) }})</span>
                                    @endif
                                    <br><a href="{{ $resolvedCta }}" target="_blank" rel="noopener noreferrer" class="text-break">{{ $resolvedCta }}</a>
                                </p>
                            @else
                                <p class="small mb-0">{{ __('No CTA button') }}</p>
                            @endif
                        @else
                            <fieldset class="border-0 p-0 m-0" @disabled(! $canEdit) wire:loading.attr="disabled" wire:target="save">
                                <div class="form-floating form-floating-outline mb-3">
                                    <input id="notificationCtaTextInput" name="cta_text" @class(['form-control', 'is-invalid' => isset($fieldErrors['cta_text'])]) placeholder="{{ __('Button text') }}" maxlength="40" wire:model.live.debounce.400ms="ctaText" />
                                    <label for="notificationCtaTextInput">{{ __('Button Text') }} @if ($ctaRequired)<span class="text-danger">*</span>@endif</label>
                                    @isset($fieldErrors['cta_text'])
                                        <div class="invalid-feedback d-block">{{ __($fieldErrors['cta_text']) }}</div>
                                    @endisset
                                </div>
                                <x-business.select wire:model.live="ctaType" :options="array_map('__', $ctaLabels)" label="Button Type" placeholder="Select button type" :required="$ctaRequired" :error="$fieldErrors['cta_type'] ?? null" :clearable="false" :disabled="! $canEdit" />
                                @if ($ctaType === 'custom')
                                    <div class="form-floating form-floating-outline">
                                        <input id="notificationCtaLinkInput" name="cta_link" type="url" @class(['form-control', 'is-invalid' => isset($fieldErrors['cta_link'])]) placeholder="https://example.com" maxlength="500" wire:model="ctaLink" x-on:input.debounce.300ms="{{ $clear }}" />
                                        <label for="notificationCtaLinkInput">{{ __('Button Link') }} @if ($ctaRequired)<span class="text-danger">*</span>@endif</label>
                                        @isset($fieldErrors['cta_link'])
                                            <div class="invalid-feedback d-block">{{ __($fieldErrors['cta_link']) }}</div>
                                        @endisset
                                    </div>
                                @elseif ($ctaType === 'product')
                                    <x-business.select wire:model.live="ctaProductId" :options="$products" label="Button Product" placeholder="Select a product" search="Search by product or store" empty="No products found" :required="$ctaRequired" :error="$fieldErrors['cta_link'] ?? null" :disabled="! $canEdit" />
                                @elseif ($ctaType === 'category')
                                    <x-business.select wire:model.live="ctaCategoryId" :options="$categories" label="Button Category" placeholder="Select a category" search="Search categories" empty="No categories found" :required="$ctaRequired" :error="$fieldErrors['cta_link'] ?? null" :disabled="! $canEdit" />
                                @endif
                                @if ($ctaType !== 'custom' && $resolvedCta !== '')
                                    <div class="small text-muted mt-2 text-break">{{ $resolvedCta }}</div>
                                @endif
                            </fieldset>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold text-heading mb-1" style="font-size:16px">{{ __($viewOnly ? 'Broadcast Timeline' : 'Broadcast & Actions') }}</h5>
                        <p class="text-muted small mb-0">{{ __($viewOnly ? 'All times in IST' : 'Send immediately or schedule for future broadcast') }}</p>
                    </div>
                    <div class="card-body p-4">
                        @if ($viewOnly)
                            <ol class="notification-timeline">
                                @foreach ($timeline as $label => $time)
                                    <li><span>{{ __($label) }}</span><time datetime="{{ $time->copy()->utc()->format('Y-m-d\TH:i:s.v\Z') }}">{{ $service::ist($time) }}</time></li>
                                @endforeach
                            </ol>
                        @else
                            <div class="position-relative mb-3" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="open && 'is-open'">
                                    <button type="button" id="page-notification-mode-select" class="form-control custom-searchable-select d-flex align-items-center justify-content-between text-start" x-bind:class="open && 'is-open'"
                                        x-on:click="open = !open" aria-haspopup="listbox" x-bind:aria-expanded="open" wire:loading.attr="disabled" wire:target="save">
                                        <span class="fw-medium text-heading text-truncate">{{ __($mode === 'SCHEDULE' ? 'Schedule for Later' : 'Send Immediately') }}</span>
                                        <x-icon name="ChevronDown" :size="16" class="text-muted flex-shrink-0 ms-2" x-bind:style="{ transform: open ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
                                    </button>
                                    <label for="page-notification-mode-select">{{ __('Dispatch Mode') }}</label>
                                </div>
                                <div class="position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg py-1" style="top:calc(100% + 4px);z-index:1050" x-show="open" x-cloak>
                                    @foreach (['NOW' => ['Send Immediately', 'Broadcast push notification as soon as saved'], 'SCHEDULE' => ['Schedule for Later', 'Queue notification for future automated sending']] as $value => [$label, $description])
                                        <button type="button" role="option" aria-selected="{{ $mode === $value ? 'true' : 'false' }}" @class(['d-flex align-items-center justify-content-between px-3 py-2 w-100 border-0 text-start', 'bg-primary-subtle text-primary fw-semibold' => $mode === $value, 'bg-white text-heading' => $mode !== $value])
                                            style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" wire:click="setMode('{{ $value }}')" x-on:click="open = false">
                                            <div><div class="fw-medium">{{ __($label) }}</div><small class="text-muted" style="font-size:11px">{{ __($description) }}</small></div>
                                            @if ($mode === $value)
                                                <x-icon name="Check" :size="16" class="text-primary flex-shrink-0 ms-2" />
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            @if ($mode === 'SCHEDULE')
                                <div class="form-floating form-floating-outline mb-3">
                                    <input id="pageNotificationSchedule" name="date" type="datetime-local" @class(['form-control', 'is-invalid' => isset($fieldErrors['date'])]) wire:model="date" x-on:change="{{ $clear }}" wire:loading.attr="disabled" wire:target="save" />
                                    <label for="pageNotificationSchedule">{{ __('Schedule Date & Time') }} <span class="text-danger">*</span></label>
                                    @isset($fieldErrors['date'])
                                        <div class="invalid-feedback d-block">{{ __($fieldErrors['date']) }}</div>
                                    @endisset
                                </div>
                            @endif

                            <div class="d-flex flex-column gap-2 pt-2">
                                @if ($canDispatch && $actor->can($mode === 'NOW' ? 'notifications.send' : 'notifications.schedule'))
                                    <button type="button" class="btn btn-primary d-inline-flex align-items-center justify-content-center py-2.5 shadow-sm" wire:click="save('{{ $mode === 'NOW' ? 'send' : 'schedule' }}')" wire:loading.attr="disabled" wire:target="save,photo" @disabled(! $firebaseReady)>
                                        <span wire:loading.flex wire:target="save('{{ $mode === 'NOW' ? 'send' : 'schedule' }}')" class="align-items-center"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Processing...') }}</span>
                                        <span wire:loading.remove wire:target="save('{{ $mode === 'NOW' ? 'send' : 'schedule' }}')"><span class="d-inline-flex align-items-center"><x-icon :name="$mode === 'NOW' ? 'Send' : 'Calendar'" :size="16" class="me-2" />{{ __($mode === 'NOW' ? 'Send Now' : 'Schedule Notification') }}</span></span>
                                    </button>
                                @endif
                                @if ($canEdit)
                                    <button type="button" class="btn btn-label-secondary d-inline-flex align-items-center justify-content-center py-2.5" wire:click="save('draft')" wire:loading.attr="disabled" wire:target="save,photo" @disabled(! $firebaseReady)>
                                        <span wire:loading wire:target="save('draft')" class="spinner-border spinner-border-sm me-2"></span><x-icon name="Save" :size="16" class="me-2" wire:loading.remove wire:target="save('draft')" /><span>{{ __('Save Draft') }}</span>
                                    </button>
                                @endif
                                <a wire:navigate href="/admin/notifications" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center py-2.5"><x-icon name="RotateCcw" :size="15" class="me-2" /><span>{{ __('Cancel') }}</span></a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold text-heading mb-1" style="font-size:16px">{{ __('Notification Image') }}</h5>
                        <p class="text-muted small mb-0">{{ __('Optional banner displayed inside notification expansion') }}</p>
                    </div>
                    <div class="card-body p-4">
                        @if ($viewOnly)
                            @if ($imagePreview)
                                <div class="rounded-3 border overflow-hidden position-relative"><img src="{{ $imagePreview }}" alt="{{ __('Notification banner') }}" style="width:100%;max-height:200px;object-fit:cover;display:block"></div>
                            @else
                                <div class="notification-image-empty"><x-icon name="Image" :size="18" aria-hidden="true" /> {{ __('No image attached') }}</div>
                            @endif
                        @else
                            <div x-data="{ drag: false }">
                                <input type="file" x-ref="image" accept="image/png,image/jpeg,image/webp" hidden wire:model="photo" @disabled(! $canEdit) />
                                <div @class(['banner-upload-box', 'border-danger' => isset($fieldErrors['image'])]) x-bind:class="drag && 'is-drag-active'" role="button" tabindex="0"
                                    @if ($canEdit)
                                        x-on:click="$refs.image.click()" x-on:keydown.enter="$refs.image.click()"
                                        x-on:dragover.prevent="drag = true" x-on:dragleave="if ($event.currentTarget === $event.target) drag = false"
                                        x-on:drop.prevent="drag = false; $event.dataTransfer.files.length && $wire.upload('photo', $event.dataTransfer.files[0])"
                                    @endif>
                                    <x-icon name="Upload" :size="26" class="text-primary mb-2" />
                                    <span class="fw-semibold text-heading" style="font-size:13px">{{ __('Drag & drop image here') }}</span>
                                    <small class="text-muted">{{ __('or click to browse · PNG, JPEG, WebP (max 4 MB)') }}</small>
                                </div>
                            </div>
                            <div wire:loading.flex wire:target="photo" class="align-items-center gap-2 mt-2 small text-muted"><span class="spinner-border spinner-border-sm text-primary"></span>{{ __('Uploading...') }}</div>
                            @if ($imagePreview)
                                <div class="mt-3 position-relative d-inline-block">
                                    <div class="rounded-3 border overflow-hidden d-flex align-items-center justify-content-center" style="width:100px;height:100px;background-color:#f8fafc;border-color:#e2e8f0">
                                        <img src="{{ $imagePreview }}" alt="{{ __('Notification preview') }}" style="width:100px;height:100px;object-fit:cover;display:block">
                                    </div>
                                    @if ($canEdit)
                                        <button type="button" class="position-absolute d-flex align-items-center justify-content-center rounded-circle border-0 text-white shadow-sm" style="top:-6px;right:-6px;width:22px;height:22px;background-color:#ef4444;cursor:pointer;padding:0;z-index:2" wire:click="removePhoto" aria-label="{{ __('Remove image') }}" title="{{ __('Remove image') }}"><x-icon name="X" :size="13" stroke-width="2.5" /></button>
                                    @endif
                                </div>
                            @endif
                            @isset($fieldErrors['image'])
                                <div class="invalid-feedback d-block mt-1">{{ __($fieldErrors['image']) }}</div>
                            @endisset
                        @endif
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                        <div class="d-flex align-items-center gap-2 mb-1"><x-icon name="Smartphone" :size="16" class="text-primary" /><h5 class="fw-bold text-heading mb-0" style="font-size:15px">{{ __('Push Notification Preview') }}</h5></div>
                        <p class="text-muted small mb-0">{{ __("How this message renders on user's device") }}</p>
                    </div>
                    <div class="card-body p-4 notification-device-stage">
                        <div class="rounded-4 p-3 border shadow-xs notification-device-card" style="background-color:#ffffff;border-color:#e2e8f0;box-shadow:0 4px 16px rgba(0, 0, 0, 0.05)"
                            x-data="{ text(html) { return (html || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() } }">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center justify-content-center rounded-2" style="width:20px;height:20px;background-color:#2563EB;color:#ffffff"><x-icon name="Bell" :size="12" /></div>
                                    <span class="fw-bold text-heading" style="font-size:12px">Capel</span>
                                </div>
                                <span class="text-muted" style="font-size:11px">{{ __('now') }}</span>
                            </div>
                            <div class="mb-2">
                                <div class="fw-bold text-heading mb-0.5" style="font-size:13.5px;line-height:1.3" x-text="$wire.title.trim() || @js(__('Notification Title'))">{{ trim($title) ?: __('Notification Title') }}</div>
                                <div class="text-secondary" style="font-size:12.5px;line-height:1.45;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden"
                                    x-text="text($wire.message) || @js(__('Notification body text will appear here.'))">{{ $plain($message) ?: __('Notification body text will appear here.') }}</div>
                            </div>
                            @if ($imagePreview)
                                <div class="rounded-3 overflow-hidden border mb-2" style="max-height:140px"><img src="{{ $imagePreview }}" alt="{{ __('Preview') }}" style="width:100%;max-height:140px;object-fit:cover;display:block"></div>
                            @endif
                            <div class="d-inline-block rounded-3 fw-semibold text-truncate" title="{{ $resolvedCta }}" style="max-width:100%;background-color:#2563EB;color:#ffffff;font-size:12.5px;padding:6px 14px"
                                x-show.important="$wire.ctaText.trim()" x-text="$wire.ctaText.trim()" @if (trim($ctaText) === '') x-cloak @endif>{{ trim($ctaText) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
</x-admin.panel>
</div>
