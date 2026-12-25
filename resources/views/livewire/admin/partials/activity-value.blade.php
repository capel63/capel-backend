@php
    use App\Support\ActivityAudit;
    use App\Support\ProductDetails;
    use App\Support\RichText;

    $lower = strtolower($key);
    $isList = ActivityAudit::isList($value);
    $differs = json_encode($value) !== json_encode($other);
    $pill = 'font-size:11px;padding:3px 8px;font-weight:600';
@endphp
@if ($value === null)
    <span class="text-muted fst-italic">{{ __('Not defined') }}</span>
@elseif ($key === 'permissions' && $isList)
    @php
        $otherList = ActivityAudit::isList($other) ? array_map('strval', $other) : [];
        $current = array_map('strval', $value);
        $groups = ActivityAudit::permissionGroups($current);
        $diff = $otherList ? count(array_diff($current, $otherList)) : 0;
    @endphp
    @if (! $current)
        <span class="text-muted small fst-italic">{{ __('No permissions assigned') }}</span>
    @else
        <div>
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-light-subtle flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill bg-white text-heading border fw-semibold shadow-xs" style="font-size:11.5px;padding:5px 12px">{{ trans_choice(':count Permission|:count Permissions', count($current), ['count' => count($current)]) }}</span>
                    @if (! $isOld && $diff > 0)
                        <span class="badge rounded-pill bg-success text-white fw-semibold shadow-xs" style="font-size:11px;padding:4px 10px">{{ __('+:count Added', ['count' => $diff]) }}</span>
                    @elseif ($isOld && $diff > 0)
                        <span class="badge rounded-pill bg-danger text-white fw-semibold shadow-xs" style="font-size:11px;padding:4px 10px">{{ __('−:count Removed', ['count' => $diff]) }}</span>
                    @endif
                </div>
                <span class="text-muted small fw-medium">{{ trans_choice(':count Module|:count Modules', count($groups), ['count' => count($groups)]) }}</span>
            </div>
            <div class="d-flex flex-column gap-2.5" style="max-height:320px;overflow-y:auto;padding:1px">
                @foreach ($groups as $module => $permissions)
                    <div class="perm-module-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width:26px;height:26px;background-color:#eff6ff;color:#2563eb;border:1px solid #dbeafe"><x-icon :name="ActivityAudit::moduleIcon($module)" :size="14" /></div>
                                <span class="fw-bold text-heading" style="font-size:13px;letter-spacing:0.2px">{{ ucfirst($module) }}</span>
                            </div>
                            <span class="badge rounded-pill bg-white text-muted border fw-normal" style="font-size:10.5px;padding:2px 8px">{{ count($permissions) }} {{ count($permissions) === 1 ? __('perm') : __('perms') }}</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1.5" style="row-gap:6px">
                            @foreach ($permissions as $permission)
                                @php
                                    $marked = $otherList && ! in_array($permission, $otherList, true);
                                @endphp
                                <span class="perm-chip {{ $marked ? ($isOld ? 'perm-chip-removed' : 'perm-chip-added') : 'perm-chip-neutral' }}" title="{{ $permission }}">
                                    @if ($marked)
                                        <span style="font-weight:800;font-size:12px">{{ $isOld ? '−' : '+' }}</span>
                                    @endif
                                    <span>{{ __(ActivityAudit::permissionLabel($permission)) }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@elseif ($key === 'permissions_count')
    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle" style="font-size:12px;padding:4px 10px;font-weight:600">{{ __(':count Permissions', ['count' => is_scalar($value) ? $value : '']) }}</span>
@elseif (str_contains($lower, 'image') && ! $isList)
    @if (ActivityAudit::falsy($value))
        <span class="badge rounded-pill bg-light text-muted border">{{ __('No Image') }}</span>
    @elseif ($isOld)
        <span class="badge rounded-pill {{ $differs ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-muted border' }}" style="{{ $pill }}">{{ $differs ? __('Previous Image') : __('Image Unchanged') }}</span>
    @elseif (ActivityAudit::falsy($other))
        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" style="{{ $pill }}">{{ __('Image Uploaded') }}</span>
    @else
        <span class="badge rounded-pill {{ $differs ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }}" style="{{ $pill }}">{{ $differs ? __('Image Changed') : __('Image Unchanged') }}</span>
    @endif
@elseif ($lower === 'status')
    @php
        $active = strtolower((string) (is_scalar($value) ? $value : '')) === 'active' || $value === 1 || $value === '1' || $value === true;
    @endphp
    <span class="{{ $active ? 'badge-status-active' : 'badge-status-inactive' }}"><span class="status-dot {{ $active ? 'active' : 'inactive' }}"></span>{{ $active ? __('Active') : __('Inactive') }}</span>
@elseif (is_string($value) && preg_match('/^https?:\/\//i', trim($value)))
    <a href="{{ trim($value) }}" target="_blank" rel="noreferrer" class="text-primary text-decoration-none d-inline-flex align-items-center gap-1.5 fw-mono" style="font-size:12.5px;word-break:break-all">
        <span>{{ trim($value) }}</span><x-icon name="ExternalLink" :size="13" class="flex-shrink-0" />
    </a>
@elseif ($key === 'password')
    @if ($isOld)
        <span class="badge rounded-pill bg-secondary-subtle text-secondary border" style="font-size:11.5px;padding:4px 10px;font-weight:500">{{ __('Previous Password') }}</span>
    @else
        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" style="font-size:11.5px;padding:4px 10px;font-weight:600">{{ __('Password Changed') }}</span>
    @endif
@elseif (is_bool($value))
    <span class="badge rounded-pill {{ $value ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border' }}" style="font-size:11px;padding:3px 8px">{{ $value ? __('Yes') : __('No') }}</span>
@elseif ($lower === 'images' && $isList)
    @php
        $count = count($value);
    @endphp
    @if ($count === 0)
        <span class="badge rounded-pill bg-light text-muted border">{{ __('No Images') }}</span>
    @elseif ($isOld)
        <span class="badge rounded-pill {{ $differs ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-muted border' }}" style="{{ $pill }}">{{ $differs ? __('Previous Images (:count)', ['count' => $count]) : __('Images Unchanged (:count)', ['count' => $count]) }}</span>
    @elseif (ActivityAudit::falsy($other) || $other === [])
        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" style="{{ $pill }}">{{ trans_choice(':count Image Uploaded|:count Images Uploaded', $count, ['count' => $count]) }}</span>
    @else
        <span class="badge rounded-pill {{ $differs ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }}" style="{{ $pill }}">{{ $differs ? __('Images Changed (:count)', ['count' => $count]) : __('Images Unchanged (:count)', ['count' => $count]) }}</span>
    @endif
@elseif ($lower === 'offers' && $isList)
    @if (! $value)
        <span class="text-muted fst-italic">{{ __('No offers') }}</span>
    @else
        <div class="d-flex flex-column gap-1.5 py-1">
            @foreach ($value as $index => $offer)
                <div class="d-flex align-items-start gap-2">
                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold flex-shrink-0" style="font-size:10.5px;margin-top:2px">{{ __('Offer :number', ['number' => $index + 1]) }}</span>
                    <span class="small text-dark fw-medium">{{ is_scalar($offer) ? $offer : json_encode($offer) }}</span>
                </div>
            @endforeach
        </div>
    @endif
@elseif (in_array($lower, ['demourls', 'demo_urls'], true) && $isList)
    @if (! $value)
        <span class="text-muted fst-italic">{{ __('No demo URLs') }}</span>
    @else
        <div class="d-flex flex-column gap-1.5 py-1">
            @foreach ($value as $index => $url)
                @php
                    $url = is_scalar($url) ? (string) $url : json_encode($url);
                @endphp
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill bg-info-subtle text-info border border-info-subtle fw-semibold flex-shrink-0" style="font-size:10.5px">{{ __('Link :number', ['number' => $index + 1]) }}</span>
                    @if (preg_match('/^https?:\/\//i', trim($url)))
                        <a href="{{ $url }}" target="_blank" rel="noreferrer" class="text-primary small text-decoration-none d-inline-flex align-items-center gap-1 text-truncate" style="max-width:320px"><span class="text-truncate">{{ $url }}</span><x-icon name="ExternalLink" :size="12" class="flex-shrink-0" /></a>
                    @else
                        <span class="small text-dark fw-medium">{{ $url }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@elseif (in_array($lower, ['additionalinformation', 'additional_information'], true) || (is_string($value) && preg_match('/<[a-z][\s\S]*>/i', $value)))
    <div class="p-2.5 rounded-3 bg-light border text-dark overflow-auto" style="max-height:180px;font-size:13px;line-height:1.5">{!! RichText::clean(is_scalar($value) ? (string) $value : json_encode($value)) !!}</div>
@elseif ($lower === 'description')
    <div class="p-2.5 rounded-3 bg-light border text-dark overflow-auto" style="max-height:180px;font-size:13px;white-space:pre-wrap;line-height:1.5">{{ is_scalar($value) ? $value : json_encode($value) }}</div>
@elseif (in_array($lower, ['isreturnable', 'is_returnable'], true))
    @php
        $returnable = $value === 1 || $value === '1' || $value === true;
    @endphp
    <span class="badge rounded-pill {{ $returnable ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}" style="font-size:11px;padding:3px 9px;font-weight:600">{{ $returnable ? __('Returnable') : __('Non-Returnable') }}</span>
@elseif (in_array($lower, ['returndays', 'return_days'], true))
    <span class="fw-mono text-dark fw-medium">{{ ActivityAudit::falsy($value) ? __('None') : __(':count Days', ['count' => is_scalar($value) ? $value : '']) }}</span>
@elseif (in_array($lower, ['returnhours', 'return_hours'], true))
    <span class="fw-mono text-dark fw-medium">{{ ActivityAudit::falsy($value) ? __('None') : __(':count Hours', ['count' => is_scalar($value) ? $value : '']) }}</span>
@elseif (in_array($lower, ['mrp', 'saleprice', 'sale_price'], true) && is_numeric($value))
    <span class="fw-mono text-dark fw-bold" style="font-size:13px">{{ ProductDetails::inr($value) }}</span>
@elseif (in_array($lower, ['producttype', 'product_type'], true))
    @php
        $variable = strtoupper((string) (is_scalar($value) ? $value : '')) === 'VARIABLE';
    @endphp
    <span class="badge rounded-pill {{ $variable ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-info-subtle text-info border border-info-subtle' }}" style="{{ $pill }}">{{ $variable ? __('Variable') : __('Normal') }}</span>
@elseif (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $value))
    <span class="fw-mono text-dark fw-medium">{{ rescue(fn () => \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Kolkata')->format('d M Y, h:i:s A'), $value, false) }}</span>
@elseif ($lower === 'total' && is_int($value))
    <span class="badge rounded-pill bg-light text-heading border px-2.5 py-1 fw-semibold" style="font-size:12px">{{ trans_choice(':count Total Image|:count Total Images', $value, ['count' => $value]) }}</span>
@elseif (in_array($lower, ['createdcount', 'created_count'], true) && is_int($value))
    <span class="badge rounded-pill px-2.5 py-1 fw-semibold {{ $value > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }}" style="font-size:12px">{{ __(':count Created', ['count' => $value]) }}</span>
@elseif (in_array($lower, ['updatedcount', 'updated_count'], true) && is_int($value))
    <span class="badge rounded-pill px-2.5 py-1 fw-semibold {{ $value > 0 ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }}" style="font-size:12px">{{ __(':count Updated', ['count' => $value]) }}</span>
@elseif (is_array($value))
    <pre class="mb-0 small bg-white p-2 rounded border" style="max-height:180px;overflow-y:auto">{{ ActivityAudit::json($value) }}</pre>
@else
    <span class="fw-mono text-dark fw-medium">{{ is_float($value) && floor($value) === $value ? (int) $value : $value }}</span>
@endif
