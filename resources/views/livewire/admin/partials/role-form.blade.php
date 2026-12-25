@php
    $super = $editingId === 1;
    $business = $editing && \App\Services\Admin\Roles::isBusinessRole($editing->name);
    $locked = $super || $business;
    $assignable = collect($modules)->flatMap(fn ($module) => array_column($module['permissions'], 'id'))->all();
    $chosen = array_values(array_intersect($assignable, array_map('intval', $selected)));
    $allChosen = $assignable && count($chosen) === count($assignable);
@endphp
<style>body { overflow: hidden; }</style>
<div class="custom-sidepan-backdrop open"></div>
<div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="roleOffcanvasTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
    <div class="custom-sidepan-header">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB">
                <x-icon name="ShieldCheck" :size="20" />
            </div>
            <div>
                <h5 id="roleOffcanvasTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $super ? __('View Role') : ($editingId ? __('Edit Role') : __('Add New Role')) }}</h5>
                <small class="text-muted" style="font-size:12px">{{ $super ? __('System default role with full access to all permissions') : ($editingId ? __('Update existing role information') : __('Create a new role with specific privileges')) }}</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" wire:click="closeForm" aria-label="{{ __('Close') }}" style="border:none;background:transparent;cursor:pointer">
            <x-icon name="X" :size="20" />
        </button>
    </div>

    <form wire:submit="save" novalidate class="d-flex flex-column flex-grow-1 overflow-hidden m-0">
        <div class="custom-sidepan-body">
            <div class="form-floating form-floating-outline mb-4">
                <input type="text" id="roleName" name="name" @class(['form-control', 'is-invalid' => isset($fieldErrors['name'])]) placeholder="{{ __('Enter role name') }}" maxlength="100"
                    wire:model="name" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" @disabled($locked) @unless ($locked) autofocus @endunless />
                <label for="roleName">{{ __('Role Name') }} <span class="text-danger">*</span></label>
                @isset($fieldErrors['name'])
                    <div class="invalid-feedback d-block">{{ __($fieldErrors['name']) }}</div>
                @endisset
                @if ($super)
                    <small class="text-muted d-block mt-1" style="font-size:11.5px">{{ __('Super Admin role name cannot be modified.') }}</small>
                @elseif ($business)
                    <small class="text-muted d-block mt-1" style="font-size:11.5px">{{ __('Business role name cannot be modified.') }}</small>
                @endif
            </div>

            <label @class(['sidepan-status-card mb-4', 'is-active' => $formStatus === 1]) style="cursor:{{ $locked ? 'not-allowed' : 'pointer' }}">
                <span class="status-label-group">
                    <span class="status-title">{{ __('Status') }}</span>
                    <span class="status-subtitle">{{ $formStatus === 1 ? __('Role is active and can be assigned to users') : __('Role is inactive and cannot be assigned to new users') }}</span>
                    @if ($super)
                        <small class="text-muted d-block mt-1" style="font-size:11px">{{ __('Super Admin role status cannot be deactivated.') }}</small>
                    @elseif ($business)
                        <small class="text-muted d-block mt-1" style="font-size:11px">{{ __('Business role status cannot be deactivated.') }}</small>
                    @endif
                </span>
                <span class="status-control-group">
                    <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                    <span class="custom-table-switch m-0" title="{{ $super ? __('Super Admin role status cannot be changed') : ($business ? __('Business role status cannot be changed') : __('Click to toggle status')) }}" style="cursor:{{ $locked ? 'not-allowed' : 'pointer' }}">
                        <input type="checkbox" role="switch" id="roleStatusSwitch" @checked($formStatus === 1) @disabled($locked) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                        <span class="slider"></span>
                    </span>
                </span>
            </label>

            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div>
                        <label @class(['form-label fw-semibold mb-0', 'text-danger' => isset($fieldErrors['permissions']), 'text-heading' => ! isset($fieldErrors['permissions'])]) style="font-size:14px">{{ __('Role Permissions') }} <span class="text-danger">*</span></label>
                        <div class="text-muted" style="font-size:12px">{{ __('Select the features this role has access to') }}</div>
                    </div>
                    @unless ($super)
                        <div class="d-flex align-items-center gap-2 user-select-none" style="cursor:pointer" wire:click="toggleAll">
                            <input type="checkbox" class="form-check-input mt-0" id="globalSelectAll" wire:key="select-all-{{ count($chosen) }}" @checked($allChosen) x-init="$el.indeterminate = {{ ! $allChosen && $chosen ? 'true' : 'false' }}" style="cursor:pointer;width:16px;height:16px;pointer-events:none" />
                            <label for="globalSelectAll" class="form-check-label fw-medium text-muted mb-0" style="font-size:13px;cursor:pointer;pointer-events:none">{{ __('Select All') }}</label>
                        </div>
                    @endunless
                </div>

                @isset($fieldErrors['permissions'])
                    <div class="d-flex align-items-center gap-2 p-2 px-3 mb-3 rounded-2" style="background-color:#fef2f2;border:1px solid #fecaca;color:#dc2626;font-size:12.5px;font-weight:500">
                        <x-icon name="AlertCircle" :size="15" class="flex-shrink-0" />
                        <span>{{ __($fieldErrors['permissions']) }}</span>
                    </div>
                @endisset
                @if ($super)
                    <div class="alert alert-primary d-flex align-items-center gap-2 py-2 px-3 mb-3" style="font-size:12px;border-radius:8px">
                        <x-icon name="ShieldCheck" :size="16" class="flex-shrink-0" />
                        <span>{{ __('Super Admin automatically has full access to all system permissions.') }}</span>
                    </div>
                @endif

                <div @class(['d-flex flex-column gap-3 rounded-3', 'p-2 rounded-3' => isset($fieldErrors['permissions'])]) @isset($fieldErrors['permissions']) style="border:1px dashed #fca5a5;background-color:#fffbfb" @endisset>
                    @foreach ($modules as $module)
                        @php
                            $ids = array_column($module['permissions'], 'id');
                            $count = count(array_intersect($ids, $chosen));
                            $moduleAll = $super || $count === count($ids);
                            $moduleSome = ! $super && $count > 0 && ! $moduleAll;
                        @endphp
                        <div class="rounded-3 p-3 bg-white" style="border:1px solid #e2e8f0;box-shadow:0 1px 3px rgba(0, 0, 0, 0.02)" wire:key="module-{{ $module['key'] }}">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center" style="gap:12px">
                                    <div class="d-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:32px;height:32px;background-color:#eff6ff;color:#2563eb">
                                        <x-icon :name="$module['icon']" :size="16" />
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-heading" style="font-size:14.5px;line-height:1.2">{{ __($module['title']) }}</div>
                                        <div class="text-muted" style="font-size:12px;margin-top:2px">{{ __(':count permissions', ['count' => count($ids)]) }}</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 user-select-none" style="cursor:{{ $super ? 'default' : 'pointer' }}" @unless ($super) wire:click="toggleModule('{{ $module['key'] }}')" @endunless>
                                    <input type="checkbox" class="form-check-input mt-0" id="mod_select_all_{{ $module['key'] }}" wire:key="mod-all-{{ $module['key'] }}-{{ $count }}" @checked($moduleAll) @disabled($super) x-init="$el.indeterminate = {{ $moduleSome ? 'true' : 'false' }}"
                                        style="cursor:{{ $super ? 'default' : 'pointer' }};width:16px;height:16px;pointer-events:none" />
                                    <label for="mod_select_all_{{ $module['key'] }}" class="form-check-label fw-medium text-muted mb-0" style="font-size:13px;cursor:{{ $super ? 'default' : 'pointer' }};pointer-events:none">{{ __('Select All') }}</label>
                                </div>
                            </div>
                            <div class="role-permission-grid">
                                @foreach ($module['permissions'] as $permission)
                                    @php
                                        $checked = $super || in_array($permission['id'], $chosen, true);
                                    @endphp
                                    <div @class(['d-flex align-items-center gap-2 px-3 py-2 rounded-2 user-select-none perm-pill-box', 'checked' => $checked, 'disabled' => $super])
                                        style="min-height:42px;background-color:{{ $checked ? '#f5f7ff' : '#ffffff' }};border:{{ $checked ? '1px solid #818cf8' : '1px solid #e2e8f0' }};cursor:{{ $super ? 'default' : 'pointer' }}"
                                        @unless ($super) wire:click="togglePermission({{ $permission['id'] }})" @endunless wire:key="perm-{{ $permission['id'] }}">
                                        <input type="checkbox" class="form-check-input mt-0 flex-shrink-0" @checked($checked) @disabled($super) style="cursor:{{ $super ? 'default' : 'pointer' }};width:16px;height:16px;pointer-events:none" />
                                        <span class="fw-medium text-truncate" style="font-size:13px;color:{{ $checked ? '#1e293b' : '#334155' }}" title="{{ __($permission['label']) }}">{{ __($permission['label']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="custom-sidepan-footer">
            <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save">
                @if ($super)
                    <x-icon name="X" :size="15" class="me-2" />{{ __('Close') }}
                @else
                    <x-icon name="RotateCcw" :size="15" class="me-2" />{{ __('Cancel') }}
                @endif
            </button>
            @unless ($super)
                <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>{{ __('Saving...') }}</span>
                    <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" />{{ $editingId ? __('Update Role') : __('Save Role') }}</span></span>
                </button>
            @endunless
        </div>
    </form>
</div>
