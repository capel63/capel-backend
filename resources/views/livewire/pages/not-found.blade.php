<div class="not-found-screen position-relative min-vh-100 w-100 d-flex flex-column align-items-center justify-content-center overflow-hidden" x-data="{
        loaded: false,
        returnUrl: null,
        init() {
            this.animation = window.lottie.loadAnimation({ container: this.$refs.animation, renderer: 'svg', loop: true, autoplay: true, path: '/assets/lottie/404.json' });
            this.animation.addEventListener('DOMLoaded', () => this.loaded = true);
        },
        destroy() { this.animation?.destroy() },
        goBack() { this.returnUrl ? window.location.href = this.returnUrl : window.history.back() },
        reload() { this.returnUrl ? window.location.href = this.returnUrl : window.location.reload() }
    }">
    @push('scripts')
        <script src="{{ \App\Support\AssetUrl::versioned('/assets/vendor/libs/lottie/lottie.min.js') }}"></script>
    @endpush

    <div class="nf-bg-orb nf-orb-1"></div>
    <div class="nf-bg-orb nf-orb-2"></div>
    <div class="nf-bg-orb nf-orb-3"></div>
    <div class="nf-grid-pattern"></div>

    <div class="container position-relative z-2 py-4">
        <div class="row justify-content-center align-items-center">
            <div class="col-12 col-lg-10 col-xl-9 text-center">
                <div class="position-relative d-flex justify-content-center align-items-center my-2 my-md-3">
                    <div x-ref="animation" class="nf-lottie-box" style="width:100%;max-width:480px;min-height:260px;transition:opacity 0.4s ease-in-out;opacity:0.7" x-bind:style="{ opacity: loaded ? 1 : 0.7 }"></div>
                </div>

                <h1 class="nf-title fw-bolder mb-2 text-heading">
                    {{ __('Page Not Found') }}
                </h1>

                <p class="nf-description mx-auto text-muted mb-4 fs-6">
                    {{ __('Oops! The coordinates you navigated to don\'t exist, might have been relocated, or are temporarily unavailable. Let\'s get you back on track!') }}
                </p>

                <div class="d-flex align-items-center justify-content-center gap-3 flex-wrap">
                    <a wire:navigate href="/" class="btn btn-primary d-inline-flex align-items-center gap-2">
                        <x-icon name="Home" :size="16" />
                        <span>{{ __('Back to Home') }}</span>
                    </a>

                    <button type="button" x-on:click="goBack" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                        <x-icon name="ArrowLeft" :size="16" />
                        <span>{{ __('Go Back') }}</span>
                    </button>

                    <button type="button" x-on:click="reload" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" title="{{ __('Refresh Page') }}">
                        <x-icon name="RefreshCw" :size="16" />
                        <span>{{ __('Reload') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .not-found-screen {
          background: linear-gradient(135deg, #f8f9ff 0%, #f4f5fa 50%, #eef1f8 100%);
          color: #384551;
        }

        /* Dark mode support if parent has dark theme class */
        [data-bs-theme="dark"] .not-found-screen,
        .dark-style .not-found-screen {
          background: linear-gradient(135deg, #1b1c2b 0%, #232438 50%, #1e1f30 100%);
          color: #dbdade;
        }

        .nf-title {
          font-size: clamp(2rem, 4vw, 2.75rem);
          letter-spacing: -0.5px;
          animation: nfFadeUp 0.7s ease-out both;
        }

        .nf-description {
          max-width: 580px;
          line-height: 1.65;
          animation: nfFadeUp 0.8s ease-out both;
        }

        .nf-lottie-box {
          animation: nfFloat 6s ease-in-out infinite, nfFadeIn 0.9s ease-out both;
          filter: drop-shadow(0 15px 25px rgba(37, 99, 235, 0.15));
        }

        /* Ambient glowing orbs */
        .nf-bg-orb {
          position: absolute;
          border-radius: 50%;
          filter: blur(80px);
          pointer-events: none;
          z-index: 1;
          opacity: 0.55;
        }

        .nf-orb-1 {
          width: 380px;
          height: 380px;
          background: radial-gradient(circle, rgba(37, 99, 235, 0.25) 0%, rgba(37, 99, 235, 0) 70%);
          top: -100px;
          left: -80px;
          animation: orbDrift1 14s ease-in-out infinite alternate;
        }

        .nf-orb-2 {
          width: 440px;
          height: 440px;
          background: radial-gradient(circle, rgba(59, 130, 246, 0.18) 0%, rgba(59, 130, 246, 0) 70%);
          bottom: -120px;
          right: -100px;
          animation: orbDrift2 16s ease-in-out infinite alternate;
        }

        .nf-orb-3 {
          width: 280px;
          height: 280px;
          background: radial-gradient(circle, rgba(147, 197, 253, 0.18) 0%, rgba(147, 197, 253, 0) 70%);
          top: 40%;
          right: 15%;
          animation: orbDrift1 12s ease-in-out infinite alternate-reverse;
        }

        /* Subtle modern dotted mesh grid */
        .nf-grid-pattern {
          position: absolute;
          inset: 0;
          background-image: radial-gradient(rgba(37, 99, 235, 0.08) 1.2px, transparent 1.2px);
          background-size: 28px 28px;
          pointer-events: none;
          z-index: 1;
          mask-image: radial-gradient(ellipse at center, rgba(0, 0, 0, 1) 40%, rgba(0, 0, 0, 0) 80%);
          -webkit-mask-image: radial-gradient(ellipse at center, rgba(0, 0, 0, 1) 40%, rgba(0, 0, 0, 0) 80%);
        }

        /* Animations */
        @keyframes nfFloat {
          0%, 100% {
            transform: translateY(0px);
          }
          50% {
            transform: translateY(-10px);
          }
        }

        @keyframes nfFadeIn {
          from { opacity: 0; transform: scale(0.96); }
          to { opacity: 1; transform: scale(1); }
        }

        @keyframes nfFadeUp {
          from { opacity: 0; transform: translateY(16px); }
          to { opacity: 1; transform: translateY(0); }
        }

        @keyframes nfFadeDown {
          from { opacity: 0; transform: translateY(-12px); }
          to { opacity: 1; transform: translateY(0); }
        }

        @keyframes orbDrift1 {
          0% { transform: translate(0, 0); }
          100% { transform: translate(40px, 50px) scale(1.1); }
        }

        @keyframes orbDrift2 {
          0% { transform: translate(0, 0); }
          100% { transform: translate(-50px, -40px) scale(1.15); }
        }
    </style>
</div>
