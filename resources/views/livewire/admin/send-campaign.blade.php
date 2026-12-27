@php
    $clear = "\$el.classList.contains('is-invalid') && \$wire.\$commit()";
    $busy = 'showPreview,sendTest,send,askSend';
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-1">
            <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:36px;height:36px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe"><x-icon name="Send" :size="20" aria-hidden="true" /></div>
            <h4 class="fw-bold mb-0 text-heading">{{ __('Send Campaign') }}</h4>
        </div>
        <p class="text-muted small mb-0">{{ __('Write one email and send it to every subscriber') }} ({{ $subscribers }})</p>
    </div>

    <form wire:submit="askSend" novalidate>
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold text-heading mb-1" style="font-size:16px">{{ __('Campaign Content') }}</h5>
                        <p class="text-muted small mb-0">{{ __('Subject, heading and the message with images') }}</p>
                    </div>
                    <div class="card-body p-4">
                        <fieldset class="border-0 p-0 m-0" wire:loading.attr="disabled" wire:target="{{ $busy }}">
                            <div class="form-floating form-floating-outline mb-3">
                                <input id="campaignSubject" name="subject" @class(['form-control', 'is-invalid' => isset($fieldErrors['subject'])]) placeholder="{{ __('Subject of the email') }}" maxlength="150" wire:model="subject" x-on:input.debounce.300ms="{{ $clear }}" />
                                <label for="campaignSubject">{{ __('Subject') }} <span class="text-danger">*</span></label>
                                @isset($fieldErrors['subject'])
                                    <div class="invalid-feedback d-block">{{ __($fieldErrors['subject']) }}</div>
                                @endisset
                            </div>
                            <div class="form-floating form-floating-outline mb-3">
                                <input id="campaignHeading" name="heading" class="form-control" placeholder="{{ __('Optional heading') }}" maxlength="150" wire:model="heading" />
                                <label for="campaignHeading">{{ __('Heading (shown on the blue banner)') }}</label>
                            </div>
                            <x-business.rich-text wire:model="bodyHtml" id="campaignMessage" label="Message" required :min-height="280" image-upload="storeImage"
                                placeholder="Write your message. Use the image button to add pictures." :error="$fieldErrors['bodyHtml'] ?? null" />
                            <div class="text-muted small">{{ __('Images: PNG or JPEG, up to 2 MB each, maximum 6 per email.') }}</div>
                        </fieldset>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-heading mb-2" style="font-size:16px">{{ __('Button') }}</h5>
                        <p class="text-muted small mb-3">{{ __('Optional button at the end of the email') }}</p>
                        <fieldset class="border-0 p-0 m-0" wire:loading.attr="disabled" wire:target="{{ $busy }}">
                            <div class="form-floating form-floating-outline mb-3">
                                <input id="campaignButtonText" name="buttonText" @class(['form-control', 'is-invalid' => isset($fieldErrors['button'])]) placeholder="{{ __('e.g. Visit Capel') }}" maxlength="40" wire:model="buttonText" x-on:input.debounce.300ms="{{ $clear }}" />
                                <label for="campaignButtonText">{{ __('Button text') }}</label>
                            </div>
                            <div class="form-floating form-floating-outline">
                                <input id="campaignButtonUrl" name="buttonUrl" @class(['form-control', 'is-invalid' => isset($fieldErrors['button'])]) placeholder="https://" maxlength="500" wire:model="buttonUrl" x-on:input.debounce.300ms="{{ $clear }}" />
                                <label for="campaignButtonUrl">{{ __('Button link') }}</label>
                                @isset($fieldErrors['button'])
                                    <div class="invalid-feedback d-block">{{ __($fieldErrors['button']) }}</div>
                                @endisset
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-heading mb-2" style="font-size:16px">{{ __('Send') }}</h5>
                        <p class="text-muted small mb-3">{{ __('Send a test to yourself first') }}</p>
                        <div class="form-floating form-floating-outline mb-3">
                            <input id="campaignTestEmail" type="email" name="testEmail" class="form-control" placeholder="{{ __('Your email address') }}" maxlength="150" wire:model="testEmail" wire:loading.attr="disabled" wire:target="{{ $busy }}" />
                            <label for="campaignTestEmail">{{ __('Your email address') }}</label>
                        </div>
                        <div class="form-floating form-floating-outline mb-3">
                            <input id="campaignSendAt" type="datetime-local" name="sendAt" class="form-control" wire:model="sendAt" wire:loading.attr="disabled" wire:target="{{ $busy }}" />
                            <label for="campaignSendAt">{{ __('Send later') }}</label>
                            <div class="form-text">{{ __('Leave blank to send right away.') }}</div>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <button type="submit" class="btn btn-primary d-inline-flex align-items-center justify-content-center py-2.5 shadow-sm" wire:loading.attr="disabled" wire:target="{{ $busy }}">
                                <span wire:loading wire:target="askSend,send" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                <span wire:loading.remove wire:target="askSend,send"><x-icon name="Send" :size="16" class="me-2" aria-hidden="true" /></span>
                                <span x-text="$wire.sendAt ? @js(__('Schedule Campaign')) : @js(__('Send Campaign'))">{{ $sendAt !== '' ? __('Schedule Campaign') : __('Send Campaign') }}</span>
                            </button>
                            <button type="button" class="btn btn-label-secondary d-inline-flex align-items-center justify-content-center py-2.5" wire:click="sendTest" wire:loading.attr="disabled" wire:target="{{ $busy }}">
                                <span wire:loading wire:target="sendTest" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                <span wire:loading.remove wire:target="sendTest"><x-icon name="Mail" :size="16" class="me-2" aria-hidden="true" /></span>
                                <span>{{ __('Send Test') }}</span>
                            </button>
                            <button type="button" class="btn btn-label-secondary d-inline-flex align-items-center justify-content-center py-2.5" wire:click="showPreview" wire:loading.attr="disabled" wire:target="{{ $busy }}">
                                <span wire:loading wire:target="showPreview" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                <span wire:loading.remove wire:target="showPreview"><x-icon name="Eye" :size="16" class="me-2" aria-hidden="true" /></span>
                                <span>{{ __('Preview') }}</span>
                            </button>
                            <a wire:navigate href="/admin/campaigns" class="btn btn-sidepan-cancel d-inline-flex align-items-center justify-content-center py-2.5"><x-icon name="RotateCcw" :size="15" class="me-2" aria-hidden="true" /><span>{{ __('Cancel') }}</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @if ($preview !== '')
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between pt-4 px-4">
                <h5 class="fw-bold text-heading mb-0" style="font-size:16px">{{ __('Preview') }}</h5>
                <button type="button" class="btn btn-sm btn-icon text-muted p-1 border-0 bg-transparent" wire:click="closePreview" aria-label="{{ __('Close preview') }}"><x-icon name="X" :size="18" /></button>
            </div>
            <iframe title="{{ __('Email preview') }}" srcdoc="{{ '<base href="'.url('/').'/">'.$preview }}" sandbox="" style="width:100%;height:720px;border:0"></iframe>
        </div>
    @endif

    @if ($confirm)
        <x-business.confirm :title="$confirm['scheduled'] ? __('Schedule this campaign?') : __('Send this campaign?')" confirm="send" cancel="closeConfirm" confirm-label="Send Campaign" confirm-class="swal2-custom-primary-btn" icon-color="#3b82f6" confirm-icon="send">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                @if ($confirm['scheduled'])
                    {{ __('This email will be sent to every subscriber on') }} <strong style="color:#0f172a">{{ $confirm['scheduled'] }}</strong>.
                @else
                    {{ __('Are you sure you want to send this email to every subscriber?') }}
                @endif
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('It will be emailed to') }} <strong style="color:#0f172a">{{ $confirm['subscribers'] }}</strong> {{ __('subscribers. This cannot be undone.') }}</div>
            </div>
        </x-business.confirm>
    @endif
</div>
</x-admin.panel>
</div>
