<?php

namespace App\Livewire;

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Cookie;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LanguageSwitcher extends Component
{
    public const OPTIONS = [
        'en' => ['label' => 'English', 'name' => 'English', 'badge' => 'EN'],
        'gu' => ['label' => 'ગુજરાતી', 'name' => 'Gujarati', 'badge' => 'ગુ'],
        'hi' => ['label' => 'हिन्दी', 'name' => 'Hindi', 'badge' => 'हि'],
    ];

    #[Locked]
    public string $page = '/';

    public function mount(): void
    {
        $this->page = request()->getRequestUri();
    }

    public function choose(string $language): void
    {
        if (! isset(self::OPTIONS[$language])) {
            return;
        }

        Cookie::queue(SetLocale::COOKIE, $language, 60 * 24 * 365);
        $this->redirect(str_starts_with($this->page, '/') && ! str_starts_with($this->page, '//') ? $this->page : '/', navigate: true);
    }

    public function render()
    {
        return view('livewire.language-switcher', ['options' => self::OPTIONS, 'current' => app()->getLocale()]);
    }
}
