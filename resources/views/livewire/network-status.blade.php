<div>
    <div class="network-offline-overlay" wire:offline.flex>
        <div class="network-offline-modal animate-scale-up">
            <div class="network-offline-icon-wrapper">
                <div class="network-offline-icon-pulse"></div>
                <div class="network-offline-icon-circle">
                    <x-icon name="WifiOff" :size="36" :stroke-width="2.2" />
                </div>
            </div>

            <h3 class="network-offline-title">{{ __('No Internet Connection') }}</h3>
            <p class="network-offline-desc">
                {{ __('Your device appears to be offline. Please check your Wi-Fi, Ethernet cable, or cellular data connection.') }}
            </p>

            <div class="network-offline-note">
                <span>{{ __('Keep this page open to preserve your form inputs. This message will close when your browser reconnects.') }}</span>
            </div>

            <div class="d-flex align-items-center justify-content-center gap-2 mt-4">
                <button type="button" wire:click="$refresh" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2 px-4 py-2.5 rounded-pill shadow-sm" style="min-width:170px;font-weight:600;font-size:14px">
                    <x-icon name="RefreshCw" :size="16" />
                    <span>{{ __('Try Again') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>
