<div>
    @if ($this->faqs->isNotEmpty())
        <section id="faq" class="capel-section-white">
            <div class="capel-faq-container">
                <div class="capel-center-head">
                    <span class="capel-kicker">{{ __('Got Questions?') }}</span>
                    <h2 class="capel-section-title">{{ __('Frequently Asked Questions') }}</h2>
                    <p class="capel-section-subtitle">
                        {{ __('Everything you need to know about listing your catalog or discovering products on Capel.') }}
                    </p>
                </div>

                <div class="capel-faq-list">
                    @foreach ($this->faqs as $index => $faq)
                        <div @class(['capel-faq-item', 'open' => $open === $index]) wire:key="faq-{{ $faq['id'] }}">
                            <button type="button" aria-expanded="{{ $open === $index ? 'true' : 'false' }}" wire:click="toggle({{ $index }})" class="capel-faq-trigger">
                                <span class="capel-faq-question" translate="no">{{ $faq['question'] }}</span>
                                <svg class="capel-faq-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="capel-faq-content">
                                <div class="capel-faq-answer" translate="no">{!! $faq['answer'] !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
