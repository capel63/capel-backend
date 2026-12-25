<?php

namespace App\Livewire\Home;

use App\Livewire\Pages\Home;
use Livewire\Component;

class FeatureTabs extends Component
{
    public string $tab = 'sellers';

    public function show(string $tab): void
    {
        $this->tab = $tab === 'buyers' ? 'buyers' : 'sellers';
    }

    public function render()
    {
        return view('livewire.home.feature-tabs', [
            'cards' => $this->tab === 'buyers' ? Home::BUYER_FEATURES : Home::SELLER_FEATURES,
        ]);
    }
}
