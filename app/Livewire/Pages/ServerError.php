<?php

namespace App\Livewire\Pages;

use Livewire\Attributes\Locked;
use Livewire\Component;

class ServerError extends Component
{
    public int $code = 500;

    public string $title = 'Internal Server Error';

    public string $message = 'Something went wrong on our end. Our system encountered an unexpected condition. Please try again or head back to safety.';

    #[Locked]
    public ?string $returnUrl = null;

    public function mount(): void
    {
        $from = request()->query('from');
        $this->returnUrl = is_string($from) && str_starts_with($from, '/') && ! str_starts_with($from, '//')
            && ! str_starts_with($from, '/500') && ! str_starts_with($from, '/error') && $from !== request()->getPathInfo()
            ? $from : null;
    }

    public function render()
    {
        return view('livewire.pages.server-error')->title("{$this->code} - {$this->title} | Capel");
    }
}
