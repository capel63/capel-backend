(() => {
  const DELAY = 120;
  const PAGE_DELAY = 300;
  const FADE = 180;
  const LIMIT = 60000;
  const IDLE_LIMIT = 3000;
  const LIST_ACTIONS = ['gotoPage', 'sortBy', 'setPerPage', 'setFilter', 'applyFilters', 'resetFilters'];

  const bar = (width, height = 12, style = '') => `<span class="capel-skel" style="width:${width};height:${height}px;${style}"></span>`;
  const repeat = (count, html) => Array(count).fill(html).join('');
  const card = (html) => `<div class="capel-page-skel-card">${html}</div>`;
  const stack = (html) => `<div class="capel-page-skel-stack">${html}</div>`;
  const row = (html, name = '') => `<div class="capel-page-skel-row ${name}">${html}</div>`;
  const heading = row(`${stack(bar('220px', 22) + bar('320px'))}${bar('130px', 40)}`, 'is-heading');
  const line = `<div class="capel-page-skel-line">${bar('32px')}${bar('38px', 38)}${stack(bar('60%') + bar('35%', 10))}${bar('90px')}${bar('70px', 24)}${bar('28px', 28)}</div>`;
  const table = (rows) => card(row(bar('240px', 36) + bar('220px', 36), 'is-toolbar') + `<div style="height:20px"></div>` + repeat(rows, line));
  const field = stack(bar('110px') + bar('100%', 42));
  const tile = card(stack(bar('44px', 44) + bar('55%') + bar('35%', 24)));
  const text = stack(bar('45%', 32) + bar('100%') + bar('94%') + bar('80%') + bar('160px', 44));

  const templates = {
    list: () => heading + table(8),
    dashboard: () => heading + `<div class="capel-page-skel-grid">${repeat(4, tile)}</div>` + table(5),
    form: () => heading + card(`<div class="capel-page-skel-split">${repeat(8, field)}</div>`),
    detail: () => heading + `<div class="capel-page-skel-split">${card(bar('100%', 320))}${card(stack(repeat(8, bar('100%', 20))))}</div>`,
    content: () => `<div class="capel-page-skel-split">${text}${bar('100%', 340)}</div><div class="capel-page-skel-grid">${repeat(3, tile)}</div>`,
    article: () => stack(bar('40%', 34) + repeat(12, bar('100%', 14))),
    product: () => `<div class="capel-page-skel-split">${bar('100%', 420)}${stack(bar('70%', 28) + bar('40%') + bar('30%', 30) + repeat(5, bar('100%')) + bar('180px', 46))}</div>`,
    login: () => `<div class="capel-page-skel-login">${card(bar('180px', 44, 'margin:0 auto') + field + field + bar('100%', 44))}</div>`,
  };

  const isLogin = (path) => /^\/admin\/(login|setup-2fa|verify-2fa)$|^\/business\/(login|register|verify-otp)$/.test(path);
  const isPanel = (path) => ! isLogin(path) && /^\/(admin|businesses)(\/|$)/.test(path);

  const templateFor = (path) => {
    if (isLogin(path)) return 'login';
    if (! isPanel(path)) {
      if (path.startsWith('/product/')) return 'product';
      return /polic|terms/.test(path) ? 'article' : 'content';
    }
    if (path.endsWith('/dashboard')) return 'dashboard';
    if (/\/(add|new|edit)$|\/settings\/(system|google-drive)$|\/policy-content$/.test(path)) return 'form';
    if (/\/\d+(\/view)?$/.test(path)) return 'detail';
    return 'list';
  };

  const page = { el: null, timer: null, watcher: null, place: null };

  const hidePage = () => {
    clearTimeout(page.timer);
    clearInterval(page.watcher);
    if (page.place) {
      window.removeEventListener('scroll', page.place, true);
      window.removeEventListener('resize', page.place);
      page.place = null;
    }
    page.el?.remove();
    page.el = null;
  };

  const showPage = (path) => {
    const el = document.createElement('div');
    const layout = isPanel(path) ? document.querySelector('.layout-page') : null;
    const header = isLogin(path) ? null : document.querySelector(layout ? '#layout-navbar' : '.capel-header');
    const template = templateFor(path);
    el.className = 'capel-page-skel';
    el.classList.toggle('is-public', ! isPanel(path) && ! isLogin(path));
    el.classList.toggle('is-full', ! layout && ! header);
    page.place = () => {
      el.style.left = `${layout ? Math.max(0, layout.getBoundingClientRect().left) : 0}px`;
      el.style.top = `${header ? Math.max(0, header.getBoundingClientRect().bottom) : 0}px`;
    };
    page.place();
    window.addEventListener('scroll', page.place, { capture: true, passive: true });
    window.addEventListener('resize', page.place);
    ['wheel', 'touchmove'].forEach((name) => el.addEventListener(name, (event) => event.preventDefault(), { passive: false }));
    el.setAttribute('aria-hidden', 'true');
    el.innerHTML = template === 'login' ? templates.login() : `<div class="capel-page-skel-body">${templates[template]()}</div>`;
    document.body.append(el);
    page.el = el;

    const startedAt = Date.now();
    let activeAt = startedAt;
    page.watcher = setInterval(() => {
      const now = Date.now();
      if (document.getElementById('nprogress')) activeAt = now;
      if (now - activeAt > IDLE_LIMIT || now - startedAt > LIMIT) hidePage();
    }, 300);
  };

  document.addEventListener('livewire:navigate', (event) => {
    hidePage();
    if (event.detail.cached) return;
    const path = new URL(event.detail.url, location.href).pathname.replace(/(.)\/$/, '$1');
    page.timer = setTimeout(() => {
      if (! event.defaultPrevented) showPage(path);
    }, PAGE_DELAY);
  });
  const sidebarMenu = () => document.querySelector('.sidebar-menu-scroll');
  const fadeIn = () => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelector('main, .capel-login-card')?.animate([{ opacity: 0 }, { opacity: 1 }], { duration: FADE, easing: 'ease-out' });
  };

  document.addEventListener('livewire:navigating', (event) => {
    const scrollTop = sidebarMenu()?.scrollTop ?? 0;
    hidePage();
    event.detail.onSwap(() => {
      const menu = sidebarMenu();
      if (menu) menu.scrollTop = scrollTop;
      fadeIn();
    });
  });
  window.addEventListener('pageshow', hidePage);

  const markImage = (img) => {
    if (img.complete) img.classList.remove('capel-img-skel');
    else img.classList.add('capel-img-skel');
  };
  const markImages = () => document.querySelectorAll('img').forEach(markImage);
  const clearImage = (event) => {
    if (event.target instanceof HTMLImageElement) event.target.classList.remove('capel-img-skel');
  };
  document.addEventListener('load', clearImage, true);
  document.addEventListener('error', clearImage, true);
  document.addEventListener('DOMContentLoaded', markImages);
  document.addEventListener('livewire:navigated', () => {
    hidePage();
    markImages();
  });

  const refreshesList = (message) => 'search' in (message.updates || {}) || message.getActions().some(({ name, params }) =>
    LIST_ACTIONS.includes(name) || (name === 'setStatus' && params.length === 1 && typeof params[0] === 'string'));

  const targets = (message) => {
    const root = message.component.el;
    const own = (selector) => [...root.querySelectorAll(selector)].filter((el) => el.closest('[wire\\:id]') === root);
    if (refreshesList(message)) return own('.modern-table').map((el) => [el, 'capel-table-skel']);
    if (message.getActions().some(({ name }) => name === 'select')) return own('.capel-subcat-list').map((el) => [el, 'capel-pills-skel']);
    return [];
  };

  const syncSwitches = (root) => root.querySelectorAll('input[type="checkbox"]').forEach((el) => {
    const bound = el.getAttributeNames().some((name) => name.startsWith('wire:model') || name.startsWith('x-model'));
    if (! bound) el.checked = el.defaultChecked;
  });

  document.addEventListener('livewire:init', () => {
    Livewire.interceptMessage(({ message, onSend, onCancel, onSuccess, onFinish }) => {
      let marked = [];
      let timer;
      const clear = () => {
        clearTimeout(timer);
        marked.forEach(([el, name]) => el.classList.remove(name));
        marked = [];
        markImages();
      };
      onSend(() => {
        timer = setTimeout(() => {
          marked = targets(message);
          marked.forEach(([el, name]) => el.classList.add(name));
        }, DELAY);
      });
      onSuccess(({ onMorphed }) => onMorphed(() => syncSwitches(message.component.el)));
      onCancel(clear);
      onFinish(clear);
    });
  });
})();
