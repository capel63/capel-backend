@php
    $query = trim($search);
    $maxSortOrder = $editingId ? $count : $nextSortOrder;
    $preview = fn (string $html) => trim(preg_replace('/\s+/', ' ', str_replace('&nbsp;', ' ', preg_replace('/<[^>]*>/', ' ', $html))));
@endphp
<div>
<x-admin.panel>
<div class="container-fluid flex-grow-1 px-0 pt-1 pb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <x-icon name="CircleHelp" :size="22" class="text-primary" aria-hidden="true" />
            <h4 class="fw-bold mb-0">{{ __('Website FAQ') }}</h4>
        </div>
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1" data-sidepan wire:click="create"><x-icon name="Plus" :size="18" /> {{ __('Add FAQ') }}</button>
    </div>

    <div class="modern-datatable-card">
        <div class="modern-datatable-toolbar">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="table-filter-pills"><span class="table-filter-pill-btn active" aria-live="polite" style="cursor:default">{{ __('All FAQs') }} <span class="pill-count-badge">{{ $count }}</span></span></div>
                </div>
                <div class="d-flex align-items-center gap-2 justify-content-end table-toolbar-right">
                    <div class="position-relative table-search-box-wrapper">
                        <x-icon name="Search" :size="15" class="text-muted position-absolute top-50 translate-middle-y pe-none" style="left:12px;z-index:2" aria-hidden="true" />
                        <input type="text" @class(['form-control form-control-sm modern-table-search-input', 'has-search-value' => $search !== '']) placeholder="{{ __('Search FAQs…') }}" aria-label="{{ __('Search FAQs') }}" maxlength="150"
                            wire:model.live.debounce.300ms="search" style="height:38px;border-radius:8px;font-size:13px;padding-left:36px;padding-right:{{ $search !== '' ? '36px' : '14px' }}" />
                        @if ($search !== '')
                            <button type="button" class="datatable-search-clear-btn position-absolute top-50 translate-middle-y border-0 bg-transparent p-0" style="right:12px;z-index:3" wire:click="$set('search', '')" aria-label="{{ __('Clear search') }}"><x-icon name="X" :size="16" /></button>
                        @endif
                    </div>
                    <x-business.page-size :per-page="$perPage" />
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        @foreach ([['id', '#', 60], ['question', 'Question', null], ['status', 'Status', 130], ['sortOrder', 'Sort Order', 130]] as [$field, $label, $width])
                            <th scope="col" class="sortable" @if ($width) style="width:{{ $width }}px" @endif wire:click="sortBy('{{ $field }}')" @if ($sort === $field) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <button type="button" class="d-flex w-100 align-items-center gap-1 p-0 border-0 bg-transparent text-reset text-uppercase fw-semibold" style="font:inherit" @if ($field === 'id') aria-label="{{ __('Sort by record ID') }}" @endif>{{ __($label) }} <x-business.sort-icon :field="$field" :sort="$sort" :direction="$direction" /></button>
                            </th>
                        @endforeach
                        <th scope="col" class="text-end pe-4" style="width:120px">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $item)
                        <tr wire:key="faq-{{ $item->id }}">
                            <td class="fw-medium text-muted">{{ ($page - 1) * $perPage + $index + 1 }}</td>
                            <td class="text-break" style="min-width:240px">
                                <div class="fw-semibold text-heading">{{ $item->question }}</div>
                                <div class="text-muted small" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">{{ html_entity_decode($preview($item->answer_html)) ?: '—' }}</div>
                            </td>
                            <td><span class="{{ $item->status === 1 ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $item->status === 1 ? 'active' : 'inactive' }}"></span>{{ $item->status === 1 ? __('Active') : __('Inactive') }}</span></td>
                            <td>{{ $item->sortOrder }}</td>
                            <td class="text-end pe-4">
                                <x-business.action-menu>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-heading" data-sidepan wire:click="edit({{ $item->id }})" style="font-size:13px;cursor:pointer"><x-icon name="Pencil" :size="14" class="me-2 text-primary" /><span>{{ __('Edit') }}</span></button></li>
                                    <li><button type="button" class="dropdown-item d-flex align-items-center py-2 px-3 text-danger" wire:click="askDelete({{ $item->id }})" data-confirm="askDelete" data-confirm-name="{{ \Illuminate\Support\Str::limit($item->question, 80, '…') }}" style="font-size:13px;cursor:pointer"><x-icon name="Trash2" :size="14" class="me-2 text-danger" /><span>{{ __('Delete') }}</span></button></li>
                                </x-business.action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background-color:#f1f5f9;color:#94a3b8"><x-icon name="CircleHelp" :size="28" aria-hidden="true" /></div>
                                <h6 class="fw-semibold text-heading mb-1">{{ __('No FAQs found') }}</h6>
                                <p class="text-muted small mb-0">{{ $query !== '' ? __('No FAQs match “:query”.', ['query' => $query]) : __('Add an FAQ to get started.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-business.pagination :page="$page" :total-pages="$totalPages" :total="$total" :per-page="$perPage" :filtered="$query !== ''" />
    </div>

    @if ($drawer)
        <style>body { overflow: hidden; }</style>
        <div class="custom-sidepan-backdrop open"></div>
        <div class="custom-sidepan open" role="dialog" aria-modal="true" aria-labelledby="websiteFaqDrawerTitle" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <div class="custom-sidepan-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:38px;height:38px;background-color:#dbeafe;color:#2563EB"><x-icon name="CircleHelp" :size="20" aria-hidden="true" /></div>
                    <div>
                        <h5 id="websiteFaqDrawerTitle" class="fw-semibold fs-6 mb-0 text-heading">{{ $editingId ? __('Edit FAQ') : __('Add New FAQ') }}</h5>
                        <small class="text-muted" style="font-size:12px">{{ $editingId ? __('Update the question, answer, order, and status.') : __('Add a question and answer for the website.') }}</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle text-muted p-1" aria-label="{{ __('Close') }}" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save" style="border:none;background:transparent;cursor:pointer"><x-icon name="X" :size="20" /></button>
            </div>
            <form class="d-flex flex-column flex-grow-1 overflow-hidden m-0" wire:submit="save" novalidate>
                <div class="custom-sidepan-body">
                    @if ($formError)
                        <div class="alert alert-danger" role="alert">{{ __($formError) }}</div>
                    @endif
                    <ul class="nav nav-tabs mb-3" role="tablist" aria-label="{{ __('Content language') }}">
                        @foreach (['en' => 'English', 'gu' => 'ગુજરાતી', 'hi' => 'हिन्दी'] as $code => $label)
                            <li class="nav-item">
                                <button type="button" role="tab" aria-selected="{{ $language === $code ? 'true' : 'false' }}" @class(['nav-link d-inline-flex align-items-center gap-2 fw-semibold', 'active text-primary' => $language === $code, 'text-muted' => $language !== $code]) wire:click="$set('language', '{{ $code }}')">
                                    <span translate="no">{{ $label }}</span>
                                    @unless ($filled[$code])
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">{{ __('Empty') }}</span>
                                    @endunless
                                </button>
                            </li>
                        @endforeach
                    </ul>

                    @foreach (['gu' => ['questionGu', 'answerGu'], 'hi' => ['questionHi', 'answerHi']] as $code => [$questionModel, $answerModel])
                        <div @class(['d-none' => $language !== $code]) wire:key="faq-lang-{{ $code }}">
                            <div class="form-floating form-floating-outline mb-3">
                                <textarea id="websiteFaqQuestion{{ $code }}" class="form-control" placeholder="{{ __('Question') }}" lang="{{ $code }}" maxlength="500" style="height:110px;resize:vertical" wire:model="{{ $questionModel }}"></textarea>
                                <label for="websiteFaqQuestion{{ $code }}">{{ __('Question') }}</label>
                            </div>
                            <x-business.rich-text wire:model="{{ $answerModel }}" id="websiteFaqAnswer{{ $code }}" label="Answer" />
                        </div>
                    @endforeach

                    <div @class(['d-none' => $language !== 'en']) wire:key="faq-lang-en">
                        <div class="form-floating form-floating-outline mb-3">
                            <textarea id="websiteFaqQuestion" name="question" @class(['form-control', 'is-invalid' => isset($fieldErrors['question'])]) placeholder="{{ __('Question') }}" maxlength="500" style="height:110px;resize:vertical" required
                                wire:model="question" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" @isset($fieldErrors['question']) aria-describedby="websiteFaqQuestionError" @endisset></textarea>
                            <label for="websiteFaqQuestion">{{ __('Question') }} <span class="text-danger">*</span></label>
                            @isset($fieldErrors['question'])<div id="websiteFaqQuestionError" class="invalid-feedback">{{ __($fieldErrors['question']) }}</div>@endisset
                        </div>
                        <x-business.rich-text wire:model="answer" id="websiteFaqAnswer" label="Answer" required :error="$fieldErrors['answer_html'] ?? null" />
                    </div>

                    <div class="form-floating form-floating-outline">
                        <input id="websiteFaqSortOrder" name="sortOrder" type="number" min="1" max="{{ $maxSortOrder }}" step="1" @class(['form-control', 'is-invalid' => isset($fieldErrors['sortOrder'])]) placeholder="{{ __('Sort Order') }}" required @readonly(! $editingId)
                            wire:model="sortOrder" x-on:input.debounce.300ms="$el.classList.contains('is-invalid') && $wire.$commit()" @isset($fieldErrors['sortOrder']) aria-describedby="websiteFaqSortOrderError" @endisset />
                        <label for="websiteFaqSortOrder">{{ __('Sort Order') }} <span class="text-danger">*</span></label>
                        @isset($fieldErrors['sortOrder'])<div id="websiteFaqSortOrderError" class="invalid-feedback">{{ __($fieldErrors['sortOrder']) }}</div>@endisset
                    </div>
                    <label @class(['sidepan-status-card mt-3', 'is-active' => $formStatus === 1]) style="cursor:pointer">
                        <span class="status-label-group"><span class="status-title">{{ __('Status') }}</span><span class="status-subtitle">{{ __('Show this FAQ on the website when active') }}</span></span>
                        <span class="status-control-group">
                            <span class="status-badge-pill {{ $formStatus === 1 ? 'active' : 'inactive' }}"><span class="status-dot"></span>{{ $formStatus === 1 ? __('Active') : __('Inactive') }}</span>
                            <span class="custom-table-switch m-0" title="{{ __('Click to toggle status') }}" style="cursor:pointer">
                                <input type="checkbox" role="switch" @checked($formStatus === 1) wire:click="$set('formStatus', {{ $formStatus === 1 ? 0 : 1 }})" />
                                <span class="slider"></span>
                            </span>
                        </span>
                    </label>
                </div>
                <div class="custom-sidepan-footer">
                    <button type="button" class="btn btn-sidepan-cancel d-inline-flex align-items-center" wire:click="closeForm" wire:loading.attr="disabled" wire:target="save"><x-icon name="RotateCcw" :size="15" class="me-2" /> {{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-sidepan-save d-inline-flex align-items-center" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.flex wire:target="save" class="align-items-center"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> {{ __('Saving...') }}</span>
                        <span wire:loading.remove wire:target="save"><span class="d-inline-flex align-items-center"><x-icon name="Save" :size="16" class="me-2" /> {{ $editingId ? __('Update FAQ') : __('Save FAQ') }}</span></span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    @foreach (\App\Support\ConfirmPreview::with($confirm, ['askDelete' => []]) as $preview => $confirm)
    @if ($confirm)
        <x-business.confirm :preview="$preview" :title="__('Delete :entity?', ['entity' => __('FAQ')])" confirm="delete" cancel="cancelConfirm">
            <div style="font-size:14px;color:#64748b;line-height:1.55">
                {{ __('Are you sure you want to delete') }} {{ __('faq') }} <strong style="color:#0f172a">"{{ $confirm['name'] }}"</strong>?
                <div style="margin-top:10px;font-size:13px;color:#94a3b8">{{ __('This action will soft-delete the :label record.', ['label' => __('faq')]) }}</div>
            </div>
        </x-business.confirm>
    @endif
    @endforeach
</div>
</x-admin.panel>
</div>
