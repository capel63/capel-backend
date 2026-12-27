<div>
<x-admin.panel>
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/admin/campaign-details.css') }}" />
    @if (! $item)
        <div class="container-fluid px-0 pt-1">
            <div class="alert alert-danger" role="alert">{{ __($message) }}</div>
            <a wire:navigate href="/admin/contact-messages" class="btn btn-label-secondary d-inline-flex align-items-center gap-2"><x-icon name="ArrowLeft" :size="16" aria-hidden="true" /> {{ __('Back to Contact Messages') }}</a>
        </div>
    @else
        @php
            $tone = $item->emailed ? 'success' : 'warning';
            $received = \App\Services\Admin\ContactMessages::ist($item);
        @endphp
        <div class="campaign-details container-fluid flex-grow-1 px-0 pt-1 pb-4">
            <div class="campaign-hero d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-4">
                <div class="d-flex align-items-start gap-3 min-w-0">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:44px;height:44px;background-color:#fff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="MessageSquare" :size="22" aria-hidden="true" /></div>
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="campaign-status" data-tone="{{ $tone }}"><span></span>{{ $item->emailed ? __('Emailed to the team') : __('Email not sent') }}</span>
                            <span class="text-muted small">{{ __('Message #:id', ['id' => $item->id]) }}</span>
                        </div>
                        <h4 class="fw-bold text-heading mb-0" translate="no">{{ $item->subject }}</h4>
                        <p class="text-muted small mb-0 mt-2 d-flex align-items-center gap-1"><x-icon name="Calendar" :size="14" aria-hidden="true" /> {{ __('Received') }} {{ $received }}</p>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-xl-4 order-xl-2">
                    <div class="card rounded-4 mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" style="width:52px;height:52px;background:#dbeafe;color:#2563eb;font-size:18px" aria-hidden="true">{{ \App\Services\Admin\ContactMessages::initials($item->name) }}</div>
                                <div class="min-w-0">
                                    <p class="campaign-meta-label">{{ __('Sender') }}</p>
                                    <p class="campaign-meta-value mt-0" translate="no">{{ $item->name }}</p>
                                </div>
                            </div>
                            <div class="d-flex flex-column gap-3">
                                <div class="d-flex gap-2"><x-icon name="Mail" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Email') }}</p><p class="campaign-meta-value"><a href="mailto:{{ $item->email }}" translate="no">{{ $item->email }}</a></p></div></div>
                                <div class="d-flex gap-2"><x-icon name="Phone" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Phone') }}</p><p class="campaign-meta-value"><a href="tel:{{ $item->phone }}" translate="no">{{ $item->phone }}</a></p></div></div>
                                <div class="d-flex gap-2"><x-icon name="Type" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Subject') }}</p><p class="campaign-meta-value" translate="no">{{ $item->subject }}</p></div></div>
                                <div class="d-flex gap-2"><x-icon name="User" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Received') }}</p><p class="campaign-meta-value">{{ $received }}</p></div></div>
                            </div>
                        </div>
                    </div>

                    <div class="card rounded-4" data-tone="{{ $tone }}">
                        <div class="campaign-stat">
                            <div class="campaign-stat-icon"><x-icon :name="$item->emailed ? 'MailCheck' : 'MailWarning'" :size="20" aria-hidden="true" /></div>
                            <div class="min-w-0">
                                <p class="campaign-stat-label">{{ __('Notification email') }}</p>
                                <p class="campaign-meta-value mt-1">{{ $item->emailed ? __('Delivered to the team') : __('The email could not be sent. The message is saved here.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-8 order-xl-1">
                    <div class="card rounded-4">
                        <div class="card-body p-4">
                            <h5 class="campaign-section-title">{{ __('Message') }}</h5>
                            <div class="rounded-3 p-4" style="background:#f8fbff;border:1px solid #e2e8f0;white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.7;color:#16233b" translate="no">{{ $item->message }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-admin.panel>
</div>
