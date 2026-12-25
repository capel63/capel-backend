<div class="capel-language-switcher" translate="no" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button type="button" class="capel-language-toggle" aria-haspopup="true" x-bind:aria-expanded="open ? 'true' : 'false'" aria-label="Change language" x-on:click="open = !open">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M3 12h18M12 3c2.5 2.5 3.8 5.5 3.8 9S14.5 18.5 12 21c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3Z"></path>
        </svg>
        <span class="capel-language-current">{{ $options[$current]['label'] }}</span>
        <svg class="capel-language-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6"></path>
        </svg>
    </button>
    <ul class="capel-language-menu" x-show="open" x-cloak>
        @foreach ($options as $value => $option)
            <li>
                <button type="button" @class(['is-active' => $current === $value]) aria-pressed="{{ $current === $value ? 'true' : 'false' }}" title="{{ $option['name'] }}" wire:click="choose('{{ $value }}')" x-on:click="open = false">
                    <span class="capel-language-badge">{{ $option['badge'] }}</span>
                    {{ $option['label'] }}
                    @if ($current === $value)
                        <span class="capel-language-check" aria-hidden="true">✓</span>
                    @endif
                </button>
            </li>
        @endforeach
    </ul>
</div>
