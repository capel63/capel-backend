@props(['icon', 'title', 'description', 'footer', 'badge' => null, 'active' => true, 'href' => null, 'click' => null])
<div class="col-12 col-md-6 d-flex">
    <div class="card setting-feature-card border-0 rounded-4 shadow-sm overflow-hidden h-100 w-100" role="button" tabindex="0" aria-label="{{ $footer }}"
        style="cursor:pointer;background:#ffffff;border:1px solid #e2e8f0;transition:all 0.25s cubic-bezier(0.16, 1, 0.3, 1)"
        @if ($href) x-data x-on:click="Livewire.navigate('{{ $href }}')" x-on:keydown.enter.self="Livewire.navigate('{{ $href }}')" @else data-sidepan wire:click="{{ $click }}" x-data x-on:keydown.enter.self="$wire.{{ $click }}" @endif>
        <div style="height:4px;background:linear-gradient(90deg, #2563EB 0%, #3b82f6 100%)"></div>
        <div class="card-body p-4 d-flex flex-column">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:44px;height:44px;background-color:#eff6ff;color:#2563EB;border:1px solid #dbeafe;box-shadow:0 2px 6px rgba(37, 99, 235, 0.12)">
                    <x-icon :name="$icon" :size="22" :stroke-width="2.2" />
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1">
                        <h5 class="fw-bold text-heading mb-0" style="font-size:17px">{{ $title }}</h5>
                        @if ($badge !== null)
                            <span class="{{ $active ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $active ? 'active' : 'inactive' }}"></span>{{ $badge }}</span>
                        @endif
                    </div>
                    <p class="text-muted small mb-0">{{ $description }}</p>
                </div>
            </div>
            {{ $slot }}
            <div class="d-flex align-items-center justify-content-between pt-3 mt-auto border-top border-light">
                <span class="small text-primary fw-semibold d-inline-flex align-items-center gap-1.5"><x-icon name="Edit3" :size="15" :stroke-width="2.2" /><span>{{ $footer }}</span></span>
                <div class="d-flex align-items-center justify-content-center rounded-circle setting-arrow-btn" style="width:28px;height:28px;background-color:#f8fafc;color:#2563EB;border:1px solid #e2e8f0;transition:all 0.2s ease"><x-icon name="ChevronRight" :size="16" :stroke-width="2.5" /></div>
            </div>
        </div>
    </div>
</div>
