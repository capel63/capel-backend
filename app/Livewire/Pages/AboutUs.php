<?php

namespace App\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('About Us | Capel')]
class AboutUs extends Component
{
    private const VALUES = [
        ['icon' => 'Search', 'tone' => 'tone-blue', 'title' => 'Easy Discovery', 'text' => 'Buyers find products by category, search and filters without creating an account.'],
        ['icon' => 'Handshake', 'tone' => 'tone-emerald', 'title' => 'Direct Connection', 'text' => 'Call or WhatsApp the seller directly. There is no middle step between you.'],
        ['icon' => 'ShieldCheck', 'tone' => 'tone-amber', 'title' => 'Trust & Safety', 'text' => 'Fake or misleading listings can be reported, and we act on those reports.'],
        ['icon' => 'Languages', 'tone' => 'tone-violet', 'title' => 'In Your Language', 'text' => 'Use the website and business panel in English, Gujarati or Hindi.'],
    ];

    private const GOALS = [
        ['icon' => 'Target', 'tone' => 'tone-blue', 'title' => 'Our Mission', 'text' => 'To help every local business present its products online in a simple and affordable way.'],
        ['icon' => 'Eye', 'tone' => 'tone-emerald', 'title' => 'Our Vision', 'text' => 'A marketplace where anyone can discover trusted local sellers and talk to them in their own language.'],
    ];

    private const STEPS = [
        ['icon' => 'Store', 'tone' => 'tone-blue', 'title' => 'Businesses list products', 'text' => 'A business registers, then adds its products with photos, variations and prices.'],
        ['icon' => 'Search', 'tone' => 'tone-indigo', 'title' => 'Buyers explore', 'text' => 'Buyers browse the Capel mobile app and compare what local sellers offer.'],
        ['icon' => 'MessageCircle', 'tone' => 'tone-emerald', 'title' => 'They talk directly', 'text' => 'Price, payment and delivery are agreed directly between buyer and seller.'],
    ];

    public function render()
    {
        return view('livewire.pages.about-us', [
            'values' => self::VALUES,
            'goals' => self::GOALS,
            'steps' => self::STEPS,
        ]);
    }
}
