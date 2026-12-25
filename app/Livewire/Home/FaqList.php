<?php

namespace App\Livewire\Home;

use App\Models\WebsiteFaq;
use App\Support\RichText;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class FaqList extends Component
{
    public ?int $open = 0;

    public function toggle(int $index): void
    {
        $this->open = $this->open === $index ? null : $index;
    }

    #[Computed]
    public function faqs(): Collection
    {
        $language = app()->getLocale();
        $translated = fn (WebsiteFaq $faq, string $field) => $language !== 'en' ? $faq->{"{$field}_{$language}"} : null;

        return WebsiteFaq::published()
            ->get()
            ->filter(fn (WebsiteFaq $faq) => is_string($faq->question) && is_string($faq->answer_html))
            ->map(fn (WebsiteFaq $faq) => [
                'id' => $faq->id,
                'question' => $translated($faq, 'question') ?: $faq->question,
                'answer' => RichText::clean($translated($faq, 'answer_html') ?: $faq->answer_html, allowTarget: true),
            ])
            ->values();
    }

    public function render()
    {
        return view('livewire.home.faq-list');
    }
}
