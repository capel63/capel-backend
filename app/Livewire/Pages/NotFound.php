<?php

namespace App\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('404 - Page Not Found | Capel')]
class NotFound extends Component
{
    public function render()
    {
        return view('livewire.pages.not-found');
    }
}
