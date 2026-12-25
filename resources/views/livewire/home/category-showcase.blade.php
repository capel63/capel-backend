<section id="categories" class="capel-section-white">
    <div class="capel-container">
        <div class="capel-center-head">
            <span class="capel-kicker">{{ __('Explore the App') }}</span>
            <h2 class="capel-section-title">{{ __('Product Categories') }}</h2>
            <p class="capel-section-subtitle">
                {{ __('Click any category below to preview popular subcategories listed by verified Capel merchants.') }}
            </p>
        </div>

        @if ($this->categories->isEmpty())
            <p class="capel-section-subtitle">{{ __('Categories will appear here soon.') }}</p>
        @else
            <div class="capel-category-slider" data-category-slider wire:ignore>
                <button type="button" class="capel-slider-arrow" aria-label="{{ __('Previous categories') }}" disabled>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                </button>
                <div class="capel-category-track">
                    @foreach ($this->categories as $index => $category)
                        <button type="button" data-index="{{ $index }}" @class(['capel-category-btn', 'active' => $index === $selected])>
                            <div class="capel-category-circle {{ \App\Livewire\Home\CategoryShowcase::TONES[$index % 8] }}">
                                @if ($category['image'])
                                    <img src="{{ $category['image'] }}" alt="{{ $category['name'] }}" loading="lazy" />
                                @else
                                    <span class="capel-category-initial">{{ mb_strtoupper(mb_substr(trim($category['name']), 0, 1)) }}</span>
                                @endif
                            </div>
                            <span class="capel-category-name">{{ $category['name'] }}</span>
                        </button>
                    @endforeach
                </div>
                <button type="button" class="capel-slider-arrow" aria-label="{{ __('Next categories') }}">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>
        @endif

        @if ($active)
            <div class="capel-preview-bar">
                <div class="capel-preview-content">
                    <div class="capel-kicker">
                        {{ __('Popular in') }} <span>{{ $active['name'] }}</span>
                    </div>
                    <div class="capel-subcat-list is-single-row">
                        @forelse ($subcategories as $name)
                            <span class="capel-subcat-pill">{{ $name }}</span>
                        @empty
                            <span class="capel-subcat-pill">{{ __('More subcategories coming soon') }}</span>
                        @endforelse
                    </div>
                </div>
                <a href="{{ config('capel.play_store_url') }}" target="_blank" rel="noopener noreferrer" class="capel-browse-btn">
                    {{ __('Browse in App →') }}
                </a>
            </div>
        @endif

        @script
        <script>
            const slider = $wire.$el.querySelector('[data-category-slider]');
            if (slider) {
                const track = slider.querySelector('.capel-category-track');
                const [prev, next] = slider.querySelectorAll('.capel-slider-arrow');
                const originals = Array.from(track.children);
                const count = originals.length;
                let looping = false;
                let paused = false;
                let settle;

                const setWidth = () => (looping ? track.children[count].offsetLeft - track.children[0].offsetLeft : 0);
                const jump = (left) => {
                    track.style.scrollBehavior = 'auto';
                    track.scrollLeft = left;
                    track.style.scrollBehavior = '';
                };
                const copies = () => originals.map((button) => {
                    const clone = button.cloneNode(true);
                    clone.tabIndex = -1;
                    clone.setAttribute('aria-hidden', 'true');
                    clone.dataset.clone = '';
                    return clone;
                });
                const updateArrows = () => {
                    prev.disabled = !looping && track.scrollLeft <= 4;
                    next.disabled = !looping && track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
                };
                const evaluate = () => {
                    if (!looping && track.scrollWidth > track.clientWidth + 4) {
                        track.prepend(...copies());
                        track.append(...copies());
                        looping = true;
                        jump(setWidth());
                    } else if (looping && setWidth() <= track.clientWidth) {
                        track.querySelectorAll('[data-clone]').forEach((clone) => clone.remove());
                        looping = false;
                        jump(0);
                    } else if (looping) {
                        const width = setWidth();
                        if (track.scrollLeft < width * 0.5 || track.scrollLeft > width * 1.5) jump(width);
                    }
                    updateArrows();
                };

                track.addEventListener('scroll', () => {
                    updateArrows();
                    if (!looping) return;
                    clearTimeout(settle);
                    settle = setTimeout(() => {
                        const width = setWidth();
                        if (track.scrollLeft < width * 0.5) jump(track.scrollLeft + width);
                        else if (track.scrollLeft > width * 1.5) jump(track.scrollLeft - width);
                    }, 150);
                }, { passive: true });

                prev.addEventListener('click', () => track.scrollBy({ left: -track.clientWidth * 0.8, behavior: 'smooth' }));
                next.addEventListener('click', () => track.scrollBy({ left: track.clientWidth * 0.8, behavior: 'smooth' }));

                track.addEventListener('click', (event) => {
                    const button = event.target.closest('.capel-category-btn');
                    if (!button) return;
                    const index = Number(button.dataset.index);
                    track.querySelectorAll('.capel-category-btn').forEach((item) => item.classList.toggle('active', Number(item.dataset.index) === index));
                    $wire.select(index);
                });

                for (const [start, end] of [['mouseenter', 'mouseleave'], ['focusin', 'focusout'], ['touchstart', 'touchend']]) {
                    slider.addEventListener(start, () => { paused = true; }, { passive: true });
                    slider.addEventListener(end, () => { paused = false; }, { passive: true });
                }

                if (!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
                    setInterval(() => {
                        if (paused || track.scrollWidth <= track.clientWidth) return;
                        if (!looping && track.scrollLeft + track.clientWidth >= track.scrollWidth - 4) {
                            track.scrollTo({ left: 0, behavior: 'smooth' });
                            return;
                        }
                        const card = track.querySelector('.capel-category-btn');
                        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
                        track.scrollBy({ left: (card?.offsetWidth ?? track.clientWidth) + gap, behavior: 'smooth' });
                    }, 2500);
                }

                window.addEventListener('resize', evaluate);
                window.addEventListener('load', evaluate);
                evaluate();
            }
        </script>
        @endscript
    </div>
</section>
