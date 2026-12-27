    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>{{ $title }}</title>

    @verbatim
    <script type="application/ld+json">
      {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Capel Infosys",
        "alternateName": "Capel",
        "url": "https://capelinfosys.com/",
        "logo": "https://capelinfosys.com/assets/img/logo.png",
        "email": "info@capelinfosys.com",
        "telephone": "+91 90676 78300",
        "contactPoint": {
          "@type": "ContactPoint",
          "contactType": "customer support",
          "email": "info@capelinfosys.com",
          "telephone": "+91 90676 78300",
          "hoursAvailable": {
            "@type": "OpeningHoursSpecification",
            "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
            "opens": "10:00",
            "closes": "18:30"
          }
        }
      }
    </script>
    @endverbatim

    <link rel="icon" type="image/png" href="/assets/img/favicon/favicon.png" />
    <link rel="shortcut icon" href="/assets/img/favicon/favicon.ico" />

    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/fonts/fonts.css') }}" />

    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/fonts/iconify-icons.css') }}" />

    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/libs/node-waves/node-waves.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/css/demo.css') }}" />

    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/libs/apex-charts/apex-charts.css') }}" />

    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/css/pages/page-auth.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/assets/vendor/css/pages/page-misc.css') }}" />

    @unless (app()->isLocal())
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-6736739900254104"
      crossorigin="anonymous"></script>
    @endunless

    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/catalog-home.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/catalog-footer.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/page-hero.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/public-policies.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/about-us.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/contact-us.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/public-product-view.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/custom.css') }}" />
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/skeleton.css') }}" />
    <style>
      [x-cloak] { display: none !important; }
      /* Hidden until Livewire shows it while offline (wire:offline.flex sets display: flex inline). */
      [wire\:offline\.flex] { display: none; }
    </style>
    <script data-navigate-once>
      document.addEventListener('livewire:navigated', () => { if (document.body.dataset.lang) document.documentElement.lang = document.body.dataset.lang; });
      (() => {
        const loading = @js(__('Loading...'));
        const ghost = { kind: null, selector: null, els: [], timer: null, observer: null, shownAt: 0 };
        const pending = new Set();
        const overlays = '.product-lightbox-backdrop, .product-video-lightbox-backdrop, .cp-lightbox';
        const selectors = { dialog: '.swal2-container', sidepan: '.custom-sidepan.open' };
        const live = (el) => ! el.classList.contains('capel-ghost') && ! el.classList.contains('capel-closing');
        const real = (kind) => [...document.querySelectorAll(selectors[kind] || ghost.selector)].find(live);
        const settle = (el) => el && el.getAnimations({ subtree: true }).forEach((animation) => { if (animation.effect && animation.effect.getComputedTiming().endTime !== Infinity) animation.finish(); });
        // Continue the loader's slide-in on the real panel, so it never restarts or jumps.
        const follow = (el, from) => {
          const running = from && from.getAnimations()[0];
          if (! el || ! running || running.playState === 'finished') return settle(el);
          el.getAnimations().forEach((animation) => { animation.currentTime = running.currentTime; });
        };
        const make = (className, html = '') => Object.assign(document.createElement('div'), { className, innerHTML: html });
        const skel = (style) => `<span class="capel-skel" style="${style}"></span>`;
        const field = (width) => `<div class="capel-skel-field">${skel(`width:${width}px`)}<span class="capel-skel capel-skel-input"></span></div>`;
        const spinner = `<div class="capel-sidepan-loader"><span class="capel-spinner"></span><span>${loading}</span></div>`;
        const hide = (instant) => {
          if (! ghost.kind) return;
          const els = ghost.els;
          clearTimeout(ghost.timer);
          ghost.observer.disconnect();
          ghost.kind = ghost.selector = null;
          ghost.els = [];
          if (instant) return els.forEach((el) => el.remove());
          els.forEach((el) => el.classList.add('capel-closing'));
          setTimeout(() => els.forEach((el) => el.remove()), 260);
        };
        const show = (kind, value) => {
          if (ghost.kind || real('sidepan') || real('dialog')) return;
          if (kind === 'overlay') {
            if (document.querySelector(value)) return;
            ghost.selector = value;
            ghost.els = [make('capel-overlay-ghost capel-ghost', '<span class="capel-spinner"></span>')];
          } else if (kind === 'dialog') {
            ghost.els = [make('swal2-container swal2-center swal2-backdrop-show swal2-custom-container capel-ghost', `<div class="swal2-popup swal2-modal swal2-show swal2-custom-popup capel-dialog-ghost" aria-busy="true"><span class="capel-skel capel-skel-circle capel-skel-icon"></span>${skel('width:55%;height:18px')}${skel('width:80%')}${skel('width:62%')}${spinner}<div class="capel-dialog-skel-actions">${skel('width:110px;height:40px')}${skel('width:130px;height:40px')}</div></div>`)];
          } else {
            const panel = make('custom-sidepan open capel-ghost', `<div class="custom-sidepan-header"><div class="capel-skel-head"><span class="capel-skel capel-skel-circle"></span><span>${skel('width:170px;height:14px')}${skel('width:230px;height:10px')}</span></div></div><div class="custom-sidepan-body">${spinner}${field(110)}${field(150)}${field(90)}${field(130)}</div>`);
            panel.setAttribute('aria-busy', 'true');
            if (value) panel.style.cssText = `width:${value}px;max-width:94vw`;
            ghost.els = [make('custom-sidepan-backdrop open capel-ghost'), panel];
          }
          ghost.kind = kind;
          ghost.shownAt = performance.now();
          document.body.append(...ghost.els);
          ghost.observer = new MutationObserver(() => {
            const el = real(kind);
            if (! el) return;
            if (kind === 'sidepan') {
              follow(el, ghost.els[1]);
              follow(el.previousElementSibling, ghost.els[0]);
            } else if (kind !== 'dialog' || performance.now() - ghost.shownAt > 250) {
              settle(el);
            }
            hide(true);
          });
          ghost.observer.observe(document.body, { childList: true, subtree: true });
          ghost.timer = setTimeout(() => hide(false), 10000);
        };
        const close = (panel) => {
          panel.classList.add('capel-closing');
          const backdrop = panel.previousElementSibling;
          if (backdrop && backdrop.classList.contains('custom-sidepan-backdrop')) backdrop.classList.add('capel-closing');
        };
        const usable = (el) => ! el.disabled && ! el.classList.contains('disabled') && el.getAttribute('aria-disabled') !== 'true';
        const directive = (event, prefix) => {
          for (let el = event.target; el && el.nodeType === 1; el = el.parentElement) {
            const name = el.getAttributeNames().find((attr) => attr === prefix || attr.startsWith(prefix + '.'));
            if (! name) continue;
            if (name.split('.').includes('self') && el !== event.target) return [null, ''];
            return [el, el.getAttribute(name)];
          }
          return [null, ''];
        };
        document.addEventListener('click', (event) => {
          const opener = event.target.closest('[data-sidepan], [data-overlay]');
          if (opener) return usable(opener) && (opener.hasAttribute('data-overlay') ? show('overlay', opener.dataset.overlay) : show('sidepan', opener.dataset.sidepan));
          const [trigger, action] = directive(event, 'wire:click');
          if (! trigger) return;
          if (/^ask[A-Z]/.test(action)) return usable(trigger) && show('dialog');
          if (! /^(close|cancel)|^\$set\('\w+', (null|false)\)$/i.test(action)) return;
          const overlay = trigger.closest(overlays);
          if (overlay) return overlay.classList.add('capel-closing');
          if (! trigger.closest('.custom-sidepan-header, .custom-sidepan-footer, .swal2-actions')) return;
          const panel = trigger.closest('.custom-sidepan, .swal2-container');
          if (panel) close(panel);
        }, true);
        document.addEventListener('submit', (event) => {
          const [form, action] = directive(event, 'wire:submit');
          if (form && /^ask[A-Z]/.test(action)) show('dialog');
        }, true);
        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape') return;
          const panel = [...document.querySelectorAll('.custom-sidepan.open:not(.capel-closing), .swal2-container:not(.capel-closing)')].reverse()
            .find((el) => /\$wire\.(close|cancel)|\$wire\.\$?set\('\w+', (null|false)\)/i.test(el.getAttribute('x-on:keydown.escape.window') || ''));
          if (panel) close(panel);
        }, true);
        document.addEventListener('livewire:init', () => {
          // Drop the loader only once every request is done: opening can take a second request (dispatched event).
          Livewire.interceptRequest(({ request, onFinish, onCancel }) => {
            pending.add(request);
            const done = () => {
              pending.delete(request);
              const shownAt = ghost.shownAt;
              setTimeout(() => { if (ghost.kind && ghost.shownAt === shownAt && ! pending.size && ! real(ghost.kind)) hide(false); }, 300);
            };
            onFinish(done);
            onCancel(done);
          });
        });
        document.addEventListener('livewire:navigate', () => hide(true));
      })();
    </script>
    <script src="{{ \App\Support\AssetUrl::versioned('/js/skeleton.js') }}" data-navigate-once></script>
    @stack('styles')
