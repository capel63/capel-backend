<div @if ($campaign?->status === 'sending') wire:poll.4s @endif>
<x-admin.panel>
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/admin/campaign-details.css') }}" />
    @if (! $campaign)
        <div class="container-fluid px-0 pt-1">
            <div class="alert alert-danger" role="alert">{{ __($error ?: 'Campaign not found.') }}</div>
            <a wire:navigate href="/admin/campaigns" class="btn btn-label-secondary d-inline-flex align-items-center gap-2"><x-icon name="ArrowLeft" :size="16" aria-hidden="true" /> {{ __('Back to Campaigns') }}</a>
        </div>
    @else
        @php
            $service = \App\Services\Admin\Campaigns::class;
            [$statusLabel, $tone] = ['scheduled' => ['Scheduled', 'info'], 'sending' => ['Sending', 'warning'], 'completed' => ['Completed', 'success'], 'failed' => ['Failed', 'danger'], 'interrupted' => ['Interrupted', 'neutral'], 'cancelled' => ['Cancelled', 'neutral']][$campaign->status] ?? [ucfirst($campaign->status), 'neutral'];
            $pending = max(0, $campaign->total - $campaign->sent - $campaign->failed);
            $percent = fn (int $value) => $campaign->total ? round($value / $campaign->total * 1000) / 10 : 0;
            $format = fn ($value) => (string) $value;
            $stats = [
                ['Recipients', $campaign->total, 'info', 'Users'],
                ['Delivered', $campaign->sent, 'success', 'CheckCircle2'],
                ['Failed', $campaign->failed, 'danger', 'XCircle'],
                $campaign->status === 'sending'
                    ? ['Progress', $format($percent($campaign->sent + $campaign->failed)).'%', 'warning', 'Percent']
                    : ['Success Rate', $format($percent($campaign->sent)).'%', 'warning', 'Percent'],
            ];
        @endphp
        <div class="campaign-details container-fluid flex-grow-1 px-0 pt-1 pb-4">
            <div class="campaign-hero d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-4">
                <div class="d-flex align-items-start gap-3 min-w-0">
                    <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:44px;height:44px;background-color:#fff;color:#2563eb;border:1px solid #dbeafe"><x-icon name="Megaphone" :size="22" aria-hidden="true" /></div>
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="campaign-status" data-tone="{{ $tone }}"><span></span>{{ __($statusLabel) }}</span>
                            <span class="text-muted small">{{ __('Campaign #:id', ['id' => $campaign->id]) }}</span>
                        </div>
                        <h4 class="fw-bold text-heading mb-0" translate="no">{{ $campaign->subject }}</h4>
                        @if ($campaign->status === 'scheduled' && $campaign->scheduled_at)
                            <p class="text-muted small mb-0 mt-2 d-flex align-items-center gap-1"><x-icon name="CalendarClock" :size="14" aria-hidden="true" /> {{ __('Will be sent on') }} {{ $service::ist($campaign->scheduled_at) }}</p>
                        @endif
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if ($canSend && $campaign->status === 'scheduled')
                        <button type="button" class="btn btn-outline-danger d-inline-flex align-items-center gap-2" wire:click="askCancel" data-confirm="askCancel" wire:loading.attr="disabled"><x-icon name="Ban" :size="16" aria-hidden="true" /> {{ __('Cancel Sending') }}</button>
                    @endif
                    <a wire:navigate href="/admin/campaigns" class="btn btn-label-secondary d-inline-flex align-items-center gap-2"><x-icon name="ArrowLeft" :size="16" aria-hidden="true" /> {{ __('Back') }}</a>
                </div>
            </div>

            @if ($error)
                <div class="alert alert-danger" role="alert">{{ __($error) }}</div>
            @endif

            <div class="row g-3 mb-4">
                @foreach ($stats as [$label, $value, $statTone, $icon])
                    <div class="col-6 col-xl-3">
                        <div class="card rounded-4 h-100" data-tone="{{ $statTone }}">
                            <div class="campaign-stat">
                                <div class="campaign-stat-icon"><x-icon :name="$icon" :size="20" aria-hidden="true" /></div>
                                <div class="min-w-0">
                                    <p class="campaign-stat-label">{{ __($label) }}</p>
                                    <p class="campaign-stat-value">{{ $value }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h5 class="campaign-section-title mb-0">{{ __('Delivery') }}</h5>
                        @if ($pending > 0 && ! in_array($campaign->status, ['scheduled', 'cancelled'], true))
                            <span class="small text-muted d-inline-flex align-items-center gap-1"><x-icon name="Hourglass" :size="14" aria-hidden="true" /> {{ __(':count not sent', ['count' => $pending]) }}</span>
                        @endif
                    </div>
                    <div class="campaign-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent($campaign->sent + $campaign->failed) }}" aria-label="{{ __('Delivery progress') }}">
                        <div style="width:{{ $percent($campaign->sent) }}%;background:#22c55e"></div>
                        <div style="width:{{ $percent($campaign->failed) }}%;background:#ef4444"></div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                        <span><span class="d-inline-block rounded-circle me-1" style="width:8px;height:8px;background:#22c55e"></span>{{ __('Delivered') }} {{ $campaign->sent }} ({{ $format($percent($campaign->sent)) }}%)</span>
                        <span><span class="d-inline-block rounded-circle me-1" style="width:8px;height:8px;background:#ef4444"></span>{{ __('Failed') }} {{ $campaign->failed }} ({{ $format($percent($campaign->failed)) }}%)</span>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-xl-4 order-xl-2">
                    <div class="card rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h5 class="campaign-section-title">{{ __('Timeline') }}</h5>
                            <ul class="campaign-timeline">
                                <li data-tone="info" style="--tone:#2563eb;--tint:#eff6ff">
                                    <p class="campaign-meta-label">{{ __('Created') }}</p>
                                    <p class="campaign-meta-value">{{ $service::ist($campaign->createdAt) }}</p>
                                </li>
                                @if ($campaign->scheduled_at)
                                    <li style="--tone:#0891b2;--tint:#ecfeff">
                                        <p class="campaign-meta-label">{{ __('Scheduled for') }}</p>
                                        <p class="campaign-meta-value">{{ $service::ist($campaign->scheduled_at) }}</p>
                                    </li>
                                @endif
                                @if ($campaign->completed_at)
                                    <li style="--tone:#16a34a;--tint:#f0fdf4">
                                        <p class="campaign-meta-label">{{ $campaign->status === 'cancelled' ? __('Cancelled') : __('Finished') }}</p>
                                        <p class="campaign-meta-value">{{ $service::ist($campaign->completed_at) }}</p>
                                        @if ($campaign->status !== 'cancelled')
                                            <p class="text-muted small mb-0 d-flex align-items-center gap-1"><x-icon name="Clock" :size="12" aria-hidden="true" /> {{ __('Took') }} {{ $service::duration($campaign->scheduled_at ?? $campaign->createdAt, $campaign->completed_at) }}</p>
                                        @endif
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>

                    <div class="card rounded-4">
                        <div class="card-body p-4">
                            <h5 class="campaign-section-title">{{ __('Email Details') }}</h5>
                            <div class="d-flex flex-column gap-3">
                                <div class="d-flex gap-2"><x-icon name="User" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Sent by') }}</p><p class="campaign-meta-value" translate="no">{{ $campaign->created_by_name ?: '—' }}</p></div></div>
                                <div class="d-flex gap-2"><x-icon name="Mail" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Subject') }}</p><p class="campaign-meta-value" translate="no">{{ $campaign->subject }}</p></div></div>
                                <div class="d-flex gap-2"><x-icon name="Type" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" /><div><p class="campaign-meta-label">{{ __('Heading') }}</p><p class="campaign-meta-value" translate="no">{{ $campaign->heading ?: '—' }}</p></div></div>
                                <div class="d-flex gap-2"><x-icon name="MousePointerClick" :size="16" class="text-muted mt-1 flex-shrink-0" aria-hidden="true" />
                                    <div>
                                        <p class="campaign-meta-label">{{ __('Button') }}</p>
                                        @if ($campaign->button_text && $campaign->button_url)
                                            <p class="campaign-meta-value"><span translate="no">{{ $campaign->button_text }}</span><br><a href="{{ $campaign->button_url }}" target="_blank" rel="noopener noreferrer" class="small fw-normal d-inline-flex align-items-center gap-1">{{ $campaign->button_url }} <x-icon name="ExternalLink" :size="12" aria-hidden="true" /></a></p>
                                        @else
                                            <p class="campaign-meta-value">—</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-8 order-xl-1">
                    <div class="card rounded-4">
                        <div class="card-body p-4">
                            <h5 class="campaign-section-title">{{ __('Email Preview') }}</h5>
                            <iframe class="campaign-preview-frame" title="{{ __('Email content') }}" srcdoc="{{ '<base href="'.url('/').'/">'.$html }}" sandbox="" wire:ignore></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @foreach (\App\Support\ConfirmPreview::with($confirming, ['askCancel' => true]) as $preview => $confirming)
        @if ($confirming)
            <x-business.confirm :preview="$preview" :title="__('Cancel Sending?')" confirm="cancelCampaign" cancel="closeConfirm" confirm-label="Cancel Sending" confirm-icon="ban">
                <div style="font-size:14px;color:#64748b;line-height:1.55">{{ __('Cancel the scheduled campaign') }} <strong style="color:#0f172a">"{{ $campaign->subject }}"</strong>?</div>
            </x-business.confirm>
        @endif
        @endforeach
    @endif
</x-admin.panel>
</div>
