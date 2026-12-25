@php
    use App\Services\Admin\Activities as ActivityService;
    use App\Support\ActivityAudit;
    use Illuminate\Support\Js;

    $moduleItems = collect($options['modules'])->map(function ($module) {
        [$bg, $color, $border] = ActivityAudit::listModuleStyle($module);

        return ['value' => $module, 'label' => $module, 'style' => "background-color:{$bg};color:{$color};border:1px solid {$border}"];
    })->values();
    $actionItems = collect($options['actions'])->map(function ($action) {
        [$bg, $color, $border] = ActivityAudit::listActionStyle($action);

        return ['value' => $action, 'label' => ActivityService::actionLabel($action), 'style' => "background-color:{$bg};color:{$color};border:1px solid {$border}"];
    })->values();
    $presets = ['today' => ['Calendar', 'Today'], 'yesterday' => ['Clock', 'Yesterday'], '7days' => ['CalendarDays', 'Last 7 Days'], '30days' => ['CalendarRange', 'Last 30 Days']];
@endphp
<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open" aria-hidden="true"></div>
<div class="custom-sidepan activity-filter-sidepan open" role="dialog" aria-modal="true" aria-labelledby="activityFilterSidepanTitle" x-on:keydown.escape.window="$wire.closeFilter()"
    x-data="{
        preset: $wire.entangle('draftPreset'),
        user: $wire.entangle('draftUser'),
        modules: $wire.entangle('draftModules'),
        actions: $wire.entangle('draftActions'),
        menu: null,
        upward: false,
        query: '',
        users: {{ Js::from($options['users']) }},
        moduleItems: {{ Js::from($moduleItems) }},
        actionItems: {{ Js::from($actionItems) }},
        get chosenUser() { return this.users.find((item) => String(item.id) === String(this.user)) },
        get userLabel() { return this.user === 'all' ? {{ Js::from(__('All Users')) }} : (this.chosenUser ? this.chosenUser.name : {{ Js::from(__('User #:id')) }}.replace(':id', this.user)) },
        get userInitial() { return this.user === 'all' ? null : (this.chosenUser?.name ? this.chosenUser.name.charAt(0).toUpperCase() : 'U') },
        get matchingUsers() {
            const query = this.query.trim().toLowerCase();
            return query ? this.users.filter((item) => item.name.toLowerCase().includes(query) || (item.email && item.email.toLowerCase().includes(query))) : this.users;
        },
        matching(items) {
            const query = this.query.trim().toLowerCase();
            return query ? items.filter((item) => item.label.toLowerCase().includes(query.replace(/_/g, ' '))) : items;
        },
        allChosen(list, items) { return this[list].length === 0 || this[list].length === items.length },
        summary(list, items, all) { return this.allChosen(list, items) ? all : {{ Js::from(__(':count selected out of :total')) }}.replace(':count', this[list].length).replace(':total', items.length) },
        toggleMenu(name) {
            if (this.menu === name) return this.closeMenu();
            const box = this.$refs['menu_' + name].getBoundingClientRect();
            this.upward = window.innerHeight - box.bottom < 260 && box.top > window.innerHeight - box.bottom;
            this.query = '';
            this.menu = name;
            this.$nextTick(() => this.$refs['search_' + name]?.focus());
        },
        closeMenu() { this.menu = null; this.query = '' },
        pick(list, value) { this[list] = this[list].includes(value) ? this[list].filter((item) => item !== value) : [...this[list], value] },
        setPreset(value) { this.preset = this.preset === value ? '' : value }
    }"
    x-on:keydown.escape.window="closeMenu()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:40px;height:40px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe">
                <x-icon name="Filter" :size="18" />
            </div>
            <div>
                <h5 id="activityFilterSidepanTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ __('Filter Activity Logs') }}</h5>
                <small class="text-muted" style="font-size:12px">{{ __('Refine logs by date presets, user, module and action') }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeFilter" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <div class="custom-sidepan-body d-flex flex-column gap-3 p-4">
        <div class="p-3 rounded-3 border bg-white" style="border-color:#e2e8f0">
            <div class="d-flex align-items-center mb-2.5">
                <span class="fw-semibold text-heading d-flex align-items-center gap-2" style="font-size:13px"><x-icon name="Calendar" :size="14" class="text-primary" /><span>{{ __('Quick Presets:') }}</span></span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @foreach ($presets as $key => [$icon, $label])
                    <button type="button" class="filter-preset-pill d-inline-flex align-items-center" x-bind:class="{ active: preset === '{{ $key }}' }" x-on:click="setPreset('{{ $key }}')">
                        <x-icon :name="$icon" :size="12" class="me-1.5 flex-shrink-0" /><span>{{ __($label) }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="position-relative" x-ref="menu_user" x-on:click.outside="menu === 'user' && closeMenu()">
            <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="{ 'is-open': menu === 'user' }">
                <button type="button" id="userDropdownTrigger" class="form-control custom-searchable-select d-flex align-items-center justify-content-between text-start" x-bind:class="{ 'is-open': menu === 'user' }"
                    x-on:click="toggleMenu('user')" aria-haspopup="listbox" x-bind:aria-expanded="menu === 'user' ? 'true' : 'false'">
                    <span class="d-flex align-items-center gap-2 text-truncate">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" x-show.important="userInitial" x-text="userInitial" style="width:22px;height:22px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe;font-size:11px"></span>
                        <span class="flex-shrink-0 d-inline-flex" x-show.important="!userInitial"><x-icon name="User" :size="15" class="text-muted" /></span>
                        <span class="text-truncate fw-medium text-heading" x-text="userLabel"></span>
                    </span>
                    <span class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                        <span role="button" class="text-muted p-0 me-1 d-flex align-items-center justify-content-center" title="{{ __('Clear user filter') }}" x-show.important="user !== 'all'" x-on:click.stop="user = 'all'" style="cursor:pointer"><x-icon name="X" :size="14" /></span>
                        <x-icon name="ChevronDown" :size="16" class="text-muted flex-shrink-0" x-bind:style="{ transform: menu === 'user' ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
                    </span>
                </button>
                <label for="userDropdownTrigger">{{ __('Filter by User') }}</label>
            </div>
            <template x-if="menu === 'user'">
                <div class="position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg" data-smart-dropdown="true" x-bind:style="(upward ? 'bottom: 100%; margin-bottom: 4px;' : 'top: 100%; margin-top: 4px;') + 'z-index: 1050; border-color: #e2e8f0; overflow: hidden'">
                    <div class="p-2 border-bottom position-relative bg-white">
                        <x-icon name="Search" :size="15" class="text-muted position-absolute" style="left:18px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                        <input x-ref="search_user" type="text" class="form-control role-dropdown-search-input" placeholder="{{ __('Search available users...') }}" x-model="query" />
                        <button type="button" class="role-dropdown-search-clear-btn" x-show="query" x-on:click="query = ''; $refs.search_user.focus()" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="15" /></button>
                    </div>
                    <div style="max-height:210px;overflow-y:auto">
                        <div class="d-flex align-items-center justify-content-between px-3 py-2 custom-dropdown-list-item" x-bind:class="user === 'all' ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading'" style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" x-on:click="user = 'all'; closeMenu()">
                            <span class="d-flex align-items-center gap-2"><x-icon name="User" :size="15" x-bind:class="user === 'all' ? 'text-primary' : 'text-muted'" /><span>{{ __('All Users') }}</span></span>
                            <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="user === 'all'" />
                        </div>
                        <template x-for="item in matchingUsers" x-bind:key="String(item.id)">
                            <div class="d-flex align-items-center justify-content-between px-3 py-2 custom-dropdown-list-item" x-bind:class="String(user) === String(item.id) ? 'bg-primary-subtle text-primary fw-semibold' : 'text-heading'" style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" x-on:click="user = String(item.id); closeMenu()">
                                <div class="d-flex align-items-center text-truncate" style="gap:10px">
                                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fw-bold" x-text="item.name.charAt(0).toUpperCase()" x-bind:style="{ backgroundColor: String(user) === String(item.id) ? '#dbeafe' : '#eff6ff' }" style="width:28px;height:28px;color:#2563EB;border:1px solid #bfdbfe;font-size:11px"></div>
                                    <div class="d-flex flex-column text-truncate text-start">
                                        <span class="text-truncate fw-medium" style="font-size:13px" x-text="item.name"></span>
                                        <small class="text-muted text-truncate" style="font-size:11.5px" x-show="item.email" x-text="item.email"></small>
                                    </div>
                                </div>
                                <x-icon name="Check" :size="16" class="text-primary flex-shrink-0" x-show="String(user) === String(item.id)" />
                            </div>
                        </template>
                        <div class="text-muted small text-center py-3" x-show="matchingUsers.length === 0">{{ __('No matching users found') }}</div>
                    </div>
                </div>
            </template>
        </div>

        @foreach ([['module', 'modules', 'moduleItems', 'Layers', 'Filter by Module', 'All Modules', 'Search module...', 'No matching modules found', 'Clear module filter', '11.5px', 500], ['action', 'actions', 'actionItems', 'Activity', 'Filter by Action', 'All Actions', 'Search action...', 'No matching actions found', 'Clear action filter', '11px', 600]] as [$menu, $list, $items, $icon, $label, $all, $searchText, $empty, $clear, $fontSize, $weight])
            <div class="position-relative" x-ref="menu_{{ $menu }}" x-on:click.outside="menu === '{{ $menu }}' && closeMenu()" wire:key="filter-{{ $menu }}">
                <div class="form-floating form-floating-outline position-relative role-floating-select" x-bind:class="{ 'is-open': menu === '{{ $menu }}' }">
                    <button type="button" id="{{ $menu }}DropdownTrigger" class="form-control custom-searchable-select d-flex align-items-center justify-content-between text-start" x-bind:class="{ 'is-open': menu === '{{ $menu }}' }"
                        x-on:click="toggleMenu('{{ $menu }}')" aria-haspopup="listbox" x-bind:aria-expanded="menu === '{{ $menu }}' ? 'true' : 'false'">
                        <span class="d-flex align-items-center gap-2 text-truncate">
                            <x-icon :name="$icon" :size="15" class="text-muted flex-shrink-0" />
                            <span class="text-truncate fw-medium text-heading" x-text="summary('{{ $list }}', {{ $items }}, {{ Js::from(__($all)) }})"></span>
                        </span>
                        <span class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                            <span role="button" class="text-muted p-0 me-1 d-flex align-items-center justify-content-center" title="{{ __($clear) }}" x-show.important="!allChosen('{{ $list }}', {{ $items }})" x-on:click.stop="{{ $list }} = []" style="cursor:pointer"><x-icon name="X" :size="14" /></span>
                            <x-icon name="ChevronDown" :size="16" class="text-muted flex-shrink-0" x-bind:style="{ transform: menu === '{{ $menu }}' ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease' }" />
                        </span>
                    </button>
                    <label for="{{ $menu }}DropdownTrigger">{{ __($label) }}</label>
                </div>
                <template x-if="menu === '{{ $menu }}'">
                    <div class="position-absolute start-0 end-0 bg-white border rounded-3 shadow-lg" data-smart-dropdown="true" x-bind:style="(upward ? 'bottom: 100%; margin-bottom: 4px;' : 'top: 100%; margin-top: 4px;') + 'z-index: 1050; border-color: #e2e8f0; overflow: hidden'">
                        <div class="p-2 border-bottom position-relative bg-white">
                            <x-icon name="Search" :size="15" class="text-muted position-absolute" style="left:18px;top:50%;transform:translateY(-50%);pointer-events:none;z-index:2" />
                            <input x-ref="search_{{ $menu }}" type="text" class="form-control role-dropdown-search-input" placeholder="{{ __($searchText) }}" x-model="query" />
                            <button type="button" class="role-dropdown-search-clear-btn" x-show="query" x-on:click="query = ''; $refs.search_{{ $menu }}.focus()" title="{{ __('Clear search') }}" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="15" /></button>
                        </div>
                        <div style="max-height:210px;overflow-y:auto">
                            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom custom-dropdown-list-item" x-bind:class="{ 'bg-primary-subtle': allChosen('{{ $list }}', {{ $items }}) }" style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" x-on:click="{{ $list }} = []">
                                <div class="d-flex align-items-center" style="gap:10px">
                                    <div class="d-flex align-items-center justify-content-center rounded flex-shrink-0" x-bind:style="allChosen('{{ $list }}', {{ $items }}) ? 'border: 1.5px solid #2563EB; background-color: #2563EB' : 'border: 1.5px solid #cbd5e1; background-color: #ffffff'" style="width:18px;height:18px;color:#ffffff;transition:all 0.15s ease">
                                        <x-icon name="Check" :size="12" stroke-width="3" x-show="allChosen('{{ $list }}', {{ $items }})" />
                                    </div>
                                    <span class="fw-medium" x-bind:class="allChosen('{{ $list }}', {{ $items }}) ? 'text-primary' : 'text-heading'">{{ __($all) }}</span>
                                </div>
                            </div>
                            <template x-for="item in matching({{ $items }})" x-bind:key="item.value">
                                <div class="d-flex align-items-center justify-content-between px-3 py-2 custom-dropdown-list-item" x-bind:class="{ 'bg-primary-subtle': {{ $list }}.includes(item.value) }" style="font-size:13.5px;cursor:pointer;transition:background-color 0.15s ease" x-on:click="pick('{{ $list }}', item.value)">
                                    <div class="d-flex align-items-center" style="gap:10px">
                                        <div class="d-flex align-items-center justify-content-center rounded flex-shrink-0" x-bind:style="{{ $list }}.includes(item.value) ? 'border: 1.5px solid #2563EB; background-color: #2563EB' : 'border: 1.5px solid #cbd5e1; background-color: #ffffff'" style="width:18px;height:18px;color:#ffffff;transition:all 0.15s ease">
                                            <x-icon name="Check" :size="12" stroke-width="3" x-show="{{ $list }}.includes(item.value)" />
                                        </div>
                                        <span class="badge" x-bind:style="item.style" style="font-size:{{ $fontSize }};font-weight:{{ $weight }};padding:3px 8px;border-radius:5px;text-transform:none" x-text="item.label"></span>
                                    </div>
                                </div>
                            </template>
                            <div class="text-muted small text-center py-3" x-show="matching({{ $items }}).length === 0">{{ __($empty) }}</div>
                        </div>
                    </div>
                </template>
            </div>
        @endforeach
    </div>

    <div class="custom-sidepan-footer justify-content-between">
        <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" wire:click="resetFilters" style="border-radius:8px;font-size:13.5px;padding:0.55rem 1rem">
            <x-icon name="RotateCcw" :size="14" /><span>{{ __('Reset') }}</span>
        </button>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center gap-2" wire:click="closeFilter" style="border-radius:8px;font-size:13.5px;padding:0.55rem 1.15rem">
                <x-icon name="X" :size="15" /><span>{{ __('Cancel') }}</span>
            </button>
            <button type="button" class="btn btn-sidepan-save d-inline-flex align-items-center gap-2" wire:click="applyFilters" wire:loading.attr="disabled" wire:target="applyFilters" style="border-radius:8px;font-size:13.5px;padding:0.55rem 1.35rem">
                <x-icon name="Check" :size="16" /><span>{{ __('Apply Filters') }}</span>
            </button>
        </div>
    </div>
</div>
