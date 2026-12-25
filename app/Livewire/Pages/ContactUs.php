<?php

namespace App\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Contact Us | Capel')]
class ContactUs extends Component
{
    public function render()
    {
        return view('livewire.pages.contact-us');
    }
}
