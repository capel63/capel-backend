<?php

namespace App\Livewire\Admin;

use App\Services\Admin\ContactMessages as MessageService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Contact Messages')]
class ContactMessages extends Component
{
    public string $search = '';

    public string $sort = 'createdAt';

    public string $direction = 'desc';

    public int $page = 1;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, ['name', 'email', 'subject', 'createdAt'], true)) {
            $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $field;
            $this->page = 1;
        }
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function render()
    {
        $result = MessageService::page($this->search, $this->sort, $this->direction, $this->page);
        $this->page = $result['page'];

        return view('livewire.admin.contact-messages', $result + ['query' => mb_substr(trim($this->search), 0, 150)]);
    }
}
