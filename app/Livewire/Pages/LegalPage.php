<?php

namespace App\Livewire\Pages;

use App\Models\PolicyContent;
use App\Support\RichText;
use Illuminate\Support\Carbon;
use Livewire\Component;

class LegalPage extends Component
{
    private const PAGES = [
        'privacy' => [
            'document' => 'privacy_policy',
            'pageTitle' => 'Privacy Policy | Capel',
            'heading' => 'Privacy Policy',
            'subtitle' => 'Learn how Capel collects, uses, protects, and handles your information across our mobile application and Merchant Business Portal.',
            'cardTitle' => 'Privacy & Data Protection',
            'cardSubtitle' => 'Official Policy of Capel Marketplace Platform',
            'pendingTitle' => 'Privacy Policy Pending',
            'icon' => 'ShieldCheck',
            'topChip' => 'Your data is protected',
            'bottomChip' => 'Encrypted connection',
        ],
        'terms' => [
            'document' => 'terms_conditions',
            'pageTitle' => 'Terms & Conditions | Capel',
            'heading' => 'Terms & Conditions',
            'subtitle' => 'Please read these terms and conditions carefully before using the Capel mobile application, website, or Merchant Business Portal.',
            'cardTitle' => 'Platform Terms of Use',
            'cardSubtitle' => 'Official Agreement of Capel Marketplace',
            'pendingTitle' => 'Terms & Conditions Pending',
            'icon' => 'ScrollText',
            'topChip' => 'Clear rules',
            'bottomChip' => 'Fair for everyone',
        ],
    ];

    public string $page = 'privacy';

    public string $audience = 'business';

    public function mount(?string $page = null): void
    {
        $this->page = $page ?? (request()->query('tab') === 'terms' ? 'terms' : 'privacy');
        $this->audience = request()->query('audience') === 'user' ? 'user' : 'business';
    }

    public function render()
    {
        $copy = self::PAGES[$this->page];
        $policy = PolicyContent::publicFor($this->audience);
        $key = $copy['document'];
        $revisedAt = $policy[$key.'_updated_at'] ?? null;

        $language = app()->getLocale();
        $translation = $language !== 'en' ? RichText::clean($policy["{$key}_{$language}"] ?? null) : '';
        $hasTranslation = trim(str_replace('&nbsp;', '', strip_tags($translation))) !== '';

        return view('livewire.pages.legal-page', [
            'copy' => $copy,
            'content' => $hasTranslation ? $translation : RichText::clean($policy[$key] ?? null),
            'contentLanguage' => $hasTranslation ? $language : 'en',
            'updatedAt' => $revisedAt ? Carbon::parse($revisedAt, 'UTC')->timezone('Asia/Kolkata')->format('d M Y') : null,
        ])->title(__($copy['pageTitle']));
    }
}
