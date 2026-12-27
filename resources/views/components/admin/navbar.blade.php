@props(['user'])
@php($initial = mb_strtoupper(mb_substr(trim($user->name ?: $user->email ?: 'C'), 0, 1)))
<nav class="layout-navbar navbar navbar-expand-xl align-items-center app-navbar-card" id="layout-navbar" style="background-color:#ffffff;border:1px solid #e7e7e8;box-shadow:0 2px 6px 0 rgba(67, 89, 102, 0.08);border-radius:8px">
    <div class="d-flex align-items-center gap-2">
        <div class="layout-menu-toggle navbar-nav align-items-xl-center d-xl-none">
            <button type="button" class="btn btn-link nav-item nav-link p-0 text-heading d-flex align-items-center justify-content-center" x-on:click="menuOpen = !menuOpen" aria-label="{{ __('Toggle navigation menu') }}" style="cursor:pointer;border:none;background:transparent;width:38px;height:38px;border-radius:6px">
                <x-icon name="Menu" :size="22" class="text-heading" />
            </button>
        </div>
        <button type="button" class="btn navbar-back-btn d-inline-flex align-items-center justify-content-center" title="{{ __('Go back') }}" aria-label="{{ __('Go back') }}"
            x-on:click="history.length > 1 ? history.back() : (location.href = '/admin/dashboard')">
            <x-icon name="ArrowLeft" :size="18" :stroke-width="2.2" />
        </button>
    </div>

    <div class="navbar-nav-right d-flex align-items-center justify-content-end w-100">
        <ul class="navbar-nav flex-row align-items-center ms-auto list-unstyled mb-0">
            <li class="nav-item me-3">
                <livewire:language-switcher />
            </li>
            <li class="nav-item navbar-dropdown dropdown-user dropdown position-relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
                <a class="nav-link dropdown-toggle hide-arrow p-0" role="button" x-on:click="open = !open" x-bind:aria-expanded="open ? 'true' : 'false'" style="cursor:pointer">
                    <div class="avatar avatar-online" style="width:38px;height:38px">
                        <span class="avatar-initial rounded-circle text-white fw-bold d-flex align-items-center justify-content-center" style="background:linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);font-size:16px;box-shadow:0 2px 6px rgba(37, 99, 235, 0.35)">{{ $initial }}</span>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2 user-profile-dropdown-menu" x-bind:class="{ show: open }" style="min-width:220px;border-radius:10px;right:0;left:auto">
                    <li>
                        <div class="py-2 px-3" style="cursor:default;user-select:none">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar avatar-online" style="width:40px;height:40px">
                                        <span class="avatar-initial rounded-circle text-white fw-bold d-flex align-items-center justify-content-center" style="background:linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);font-size:17px;box-shadow:0 2px 6px rgba(37, 99, 235, 0.35)">{{ $initial }}</span>
                                    </div>
                                </div>
                                <div class="flex-grow-1" style="min-width:0">
                                    <h6 class="mb-0 fw-semibold text-heading text-truncate" translate="no">{{ $user->name ?: 'Capel' }}</h6>
                                    <small class="text-muted d-block text-truncate">{{ __($user->role?->name ?? 'Super Admin') }}</small>
                                </div>
                            </div>
                        </div>
                    </li>
                    <li><div class="dropdown-divider my-1"></div></li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="cursor:pointer;transition:all 0.15s ease" data-sidepan x-on:click="open = false; $dispatch('open-change-password')">
                            <x-icon name="KeyRound" :size="16" class="me-2 text-primary" :stroke-width="2.2" />
                            <span class="align-middle fw-medium">{{ __('Change Password') }}</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" style="cursor:pointer;transition:all 0.15s ease" data-sidepan x-on:click="open = false; $dispatch('open-recovery-codes')">
                            <x-icon name="Key" :size="16" class="me-2 text-primary" :stroke-width="2.2" />
                            <span class="align-middle fw-medium">{{ __('2FA Recovery Codes') }}</span>
                        </button>
                    </li>
                    <li>
                        <form method="POST" action="/admin/logout" x-data="{ busy: false }" x-on:submit.prevent="busy = true; fetch($el.action, { method: 'POST', body: new FormData($el), headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then((response) => Livewire.navigate(response.ok ? new URL(response.url).pathname : '/admin/login')).catch(() => $el.submit())">
                            @csrf
                            <button type="submit" class="dropdown-item d-flex align-items-center text-danger py-2 px-3" style="cursor:pointer;transition:all 0.15s ease">
                                <x-icon name="LogOut" :size="16" class="me-2" :stroke-width="2.2" />
                                <span class="align-middle fw-medium">{{ __('Logout') }}</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>

    <livewire:admin.change-password />
    <livewire:admin.recovery-codes />
</nav>
