@props(['name', 'size' => 24, 'strokeWidth' => 2, 'color' => 'currentColor', 'fill' => 'none'])
@php([$iconClass, $iconSvg] = \App\Support\LucideIcons::get($name))
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="{{ $fill }}" stroke="{{ $color }}" stroke-width="{{ $strokeWidth }}" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->class([$iconClass]) }}>{!! $iconSvg !!}</svg>
