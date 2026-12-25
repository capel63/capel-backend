<div wire:poll.60s>
    @if ($message)
        <section class="business-announcement" aria-label="{{ __('Announcement') }}" tabindex="0">
            <div class="business-announcement-viewport" x-data x-init="
                const measure = () => {
                    const track = $refs.track;
                    if (! track) return;
                    track.style.setProperty('--announcement-width', $el.clientWidth + 'px');
                    track.style.setProperty('--announcement-duration', Math.max(20, track.scrollWidth / 2 / 45) + 's');
                };
                const observer = new ResizeObserver(() => $el.isConnected ? measure() : observer.disconnect());
                observer.observe($el);
                measure();
            ">
                <div class="business-announcement-track" x-ref="track">
                    <div class="business-announcement-message">{!! $message !!}</div>
                    <div class="business-announcement-message" aria-hidden="true">{!! $message !!}</div>
                </div>
            </div>
        </section>
    @endif
</div>
