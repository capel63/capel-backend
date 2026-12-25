@props(['badge', 'title' => null, 'highlight', 'subtitle', 'visual'])
<section class="capel-landing capel-hero capel-page-hero">
    <div class="capel-container capel-page-hero-grid">
        <div class="capel-page-hero-copy">
            <div class="capel-hero-badge">
                <span class="capel-pulse-dot"></span>
                {{ $badge }}
            </div>
            <h1 class="capel-hero-title">
                @if ($title){{ $title }} @endif<span>{{ $highlight }}</span>
            </h1>
            <p class="capel-hero-lead">{{ $subtitle }}</p>
            {{ $slot }}
        </div>
        <div class="capel-page-hero-visual">{{ $visual }}</div>
    </div>
</section>
