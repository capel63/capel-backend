@php($panel = $panel ?? false)
<div @class(['p-3 rounded-3 d-flex align-items-center gap-3 border', 'mb-3' => $panel, 'mb-4' => ! $panel]) style="background:#fffbeb;border-color:#fde68a !important;box-shadow:0 2px 8px rgba(245, 158, 11, 0.05)">
    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:32px;height:32px;background:#fef3c7;color:#d97706">
        <x-icon name="ShieldCheck" :size="18" :stroke-width="2.3" />
    </div>
    <div style="font-size:12px;color:#92400e;line-height:1.45">
        {{ __('Each recovery code can only be used') }} <strong>{{ __('one single time') }}</strong>. {{ __('Download the text file or copy and store them in a secure place.') }}
    </div>
</div>

<div @class(['rounded-3 border overflow-hidden', 'mb-3' => $panel, 'mb-4' => ! $panel]) style="background:#ffffff;border-color:#e2e8f0 !important;box-shadow:0 4px 16px rgba(15, 23, 42, 0.04)">
    <div class="px-4 py-3 d-flex align-items-center justify-content-between border-bottom" style="background:linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%)">
        <div class="d-flex align-items-center gap-2.5">
            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:28px;height:28px;background:#dbeafe;color:#2563eb">
                <x-icon name="Key" :size="14" :stroke-width="2.4" />
            </div>
            <span class="fw-bold text-heading" style="font-size:13.5px">{{ __('Backup Recovery Codes') }}</span>
        </div>
        <span class="badge" style="background:#eff6ff;color:#2563eb;font-size:11px;font-weight:600;padding:5px 10px;border-radius:6px;border:1px solid #dbeafe">{{ __('8 Single-Use') }}</span>
    </div>
    <div @class(['p-3' => ! $panel]) style="background:#f8fafc;{{ $panel ? 'padding:16px' : '' }}">
        <div @class(['capel-recovery-grid' => ! $panel]) @if ($panel) style="display:grid;grid-template-columns:repeat(2, 1fr);column-gap:12px;row-gap:10px" @endif>
            @foreach ($codes as $index => $code)
                <div class="d-flex align-items-center justify-content-between rounded-2" style="padding:10px 14px;background:#ffffff;border:1px solid #e2e8f0;box-shadow:0 1px 3px rgba(15, 23, 42, 0.04)">
                    <span class="text-muted fw-bold font-monospace" style="font-size:11px;color:#94a3b8">#{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="font-monospace fw-bold user-select-all" style="font-size:13px;letter-spacing:0.8px;color:#0f172a">{{ $code }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
