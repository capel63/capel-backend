<?php

namespace App\Livewire\Admin;

use App\Models\Subscriber;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Subscribers')]
class Subscribers extends Component
{
    public string $search = '';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $page = 1;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, ['id', 'email'], true)) {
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
        $query = mb_substr(trim($this->search), 0, 150);
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $builder = Subscriber::query()->when($query !== '', fn ($q) => $q->where('email', 'like', '%'.addcslashes($query, '\\%_').'%'));
        $total = (clone $builder)->count();
        $totalPages = max(1, (int) ceil($total / 10));
        $this->page = min(max(1, $this->page), $totalPages);

        return view('livewire.admin.subscribers', [
            'rows' => $builder->orderBy($this->sort === 'email' ? 'email' : 'id', $direction)->orderBy('id', $direction)->forPage($this->page, 10)->get(['id', 'email']),
            'total' => $total,
            'totalPages' => $totalPages,
            'registeredTotal' => Subscriber::count(),
            'query' => $query,
        ]);
    }
}
