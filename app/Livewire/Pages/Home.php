<?php

namespace App\Livewire\Pages;

use Livewire\Component;

class Home extends Component
{
    public const SELLER_FEATURES = [
        [
            'title' => 'Verified Business Profile',
            'description' => 'Keep your company name, GSTIN, PAN, and contact details verified in one trusted merchant workspace.',
            'tone' => 'tone-blue',
            'icon' => 'M3.85 8.62a4 4 0 014.78-4.77 4 4 0 016.74 0 4 4 0 014.78 4.78 4 4 0 010 6.74 4 4 0 01-4.77 4.78 4 4 0 01-6.75 0 4 4 0 01-4.78-4.77 4 4 0 010-6.76zM9 12l2 2 4-4',
        ],
        [
            'title' => 'Catalog & SKU Structure',
            'description' => 'Organize items into clean categories, subcategories, unique SKU codes, and live active/inactive status.',
            'tone' => 'tone-indigo',
            'icon' => 'M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M8 7v10M12 7v10M17 7v10',
        ],
        [
            'title' => 'Pricing & Variations',
            'description' => 'Configure sizes, colors, capacities, and pack quantities with variable pricing and bulk order discounts.',
            'tone' => 'tone-emerald',
            'icon' => 'M15 5l6.3 6.3a2.4 2.4 0 010 3.4L17 19M9.586 5.586A2 2 0 008.172 5H3a1 1 0 00-1 1v5.172a2 2 0 00.586 1.414l5.704 5.704a2.426 2.426 0 003.42 0l3.58-3.58a2.426 2.426 0 000-3.42zM6.5 9.5h.01',
        ],
        [
            'title' => 'Rich Product Media',
            'description' => 'Showcase high-resolution photos, detailed fabric/technical specs, and product demo videos for every listing.',
            'tone' => 'tone-amber',
            'icon' => 'M18 22H4a2 2 0 01-2-2V6M22 13l-1.296-1.296a2.41 2.41 0 00-3.408 0L11 18M14 8a2 2 0 11-4 0 2 2 0 014 0zM8 2h12a2 2 0 012 2v12a2 2 0 01-2 2H8a2 2 0 01-2-2V4a2 2 0 012-2z',
        ],
    ];

    public const BUYER_FEATURES = [
        [
            'title' => 'Direct Seller Connect',
            'description' => 'Tap Call Seller or WhatsApp directly from any product page to ask questions, negotiate, and order.',
            'tone' => 'tone-emerald',
            'icon' => 'M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92zM14.05 2a9 9 0 018 7.94M14.05 6A5 5 0 0118 10',
        ],
        [
            'title' => 'Smart Search & Filters',
            'description' => 'Narrow down thousands of items instantly using the price range slider, brand checkboxes, and color filters.',
            'tone' => 'tone-blue',
            'icon' => 'M18 11a7 7 0 11-14 0 7 7 0 0114 0zM21 21l-4.35-4.35M8 8.5h6M9 11h4M10 13.5h2',
        ],
        [
            'title' => 'Top Sellers & Best Offers',
            'description' => 'Explore curated monthly top merchants, seasonal flash deals, and bulk-buy discounts across categories.',
            'tone' => 'tone-rose',
            'icon' => 'M11.562 3.266a.5.5 0 01.876 0L15.39 8.87a1 1 0 001.516.294L21.183 5.5a.5.5 0 01.798.519l-2.834 10.246a1 1 0 01-.956.734H5.81a1 1 0 01-.957-.734L2.02 6.02a.5.5 0 01.798-.519l4.276 3.664a1 1 0 001.516-.294zM5 21h14',
        ],
        [
            'title' => 'Zero Checkout Friction',
            'description' => 'Browse the entire Capel catalog freely without forced sign-ups, OTP walls, or mandatory account creation.',
            'tone' => 'tone-violet',
            'icon' => 'M7 11V7a5 5 0 019.9-1M5 11h14a2 2 0 012 2v7a2 2 0 01-2 2H5a2 2 0 01-2-2v-7a2 2 0 012-2z',
        ],
    ];

    public const BUSINESS_SEGMENTS = [
        [
            'title' => 'Retailers',
            'description' => 'Refresh seasonal collections in minutes by updating photos, discount badges, and size/color options in one workspace—and receive direct WhatsApp inquiries from local and regional shoppers.',
            'tags' => ['Seasonal Updates', 'Size & Color Variants'],
            'tone' => 'tone-blue',
            'icon' => 'M15 21v-5a1 1 0 00-1-1h-4a1 1 0 00-1 1v5M17.774 10.31a1.12 1.12 0 00-1.549 0 2.5 2.5 0 01-3.451 0 1.12 1.12 0 00-1.548 0 2.5 2.5 0 01-3.452 0 1.12 1.12 0 00-1.549 0 2.5 2.5 0 01-3.77-3.248l2.889-4.184A2 2 0 017 2h10a2 2 0 011.653.873l2.895 4.192a2.5 2.5 0 01-3.774 3.244M4 10.95V19a2 2 0 002 2h12a2 2 0 002-2v-8.05',
        ],
        [
            'title' => 'Manufacturers',
            'description' => 'Document technical specifications, capacities, and material details for every SKU. Attach demo videos so B2B and retail buyers understand your build quality before calling.',
            'tags' => ['SKU Specs', 'Demo Videos'],
            'tone' => 'tone-indigo',
            'icon' => 'M12 16h.01M16 16h.01M3 19a2 2 0 002 2h14a2 2 0 002-2V8.5a.5.5 0 00-.769-.422l-4.462 2.844A.5.5 0 0115 10.5v-2a.5.5 0 00-.769-.422L9.77 10.922A.5.5 0 019 10.5V5a2 2 0 00-2-2H5a2 2 0 00-2 2zM8 16h.01',
        ],
        [
            'title' => 'Wholesalers & Distributors',
            'description' => 'Configure units, multipacks, and bulk-buy discounts (like "Buy 10 & Get 10% Extra Off") with zero marketplace commission—closing deals directly on Call or WhatsApp.',
            'tags' => ['Bulk Pricing', '0% Commission'],
            'tone' => 'tone-emerald',
            'icon' => 'M14 18V6a2 2 0 00-2-2H4a2 2 0 00-2 2v11a1 1 0 001 1h2M15 18H9M19 18h2a1 1 0 001-1v-3.65a1 1 0 00-.22-.624l-3.48-4.35A1 1 0 0017.52 8H14M9 18a2 2 0 11-4 0 2 2 0 014 0zM19 18a2 2 0 11-4 0 2 2 0 014 0z',
        ],
    ];

    public const GETTING_STARTED_STEPS = [
        [
            'title' => '1. Open your workspace',
            'description' => 'Sign in through Business Login, verify your GSTIN/PAN, and set up your company contact details.',
        ],
        [
            'title' => '2. List your first product',
            'description' => 'Choose a category, upload clear product photos, add SKUs and pricing, and configure variations.',
        ],
        [
            'title' => '3. Get direct Call & WhatsApp leads',
            'description' => 'Your catalog goes live on the Capel Play Store app so buyers can reach you directly with one tap.',
        ],
    ];

    public function render()
    {
        return view('livewire.pages.home', [
            'businessSegments' => self::BUSINESS_SEGMENTS,
            'gettingStartedSteps' => self::GETTING_STARTED_STEPS,
        ])->title(__('CAPEL — Product Discovery App & Merchant Catalog Portal'));
    }
}
