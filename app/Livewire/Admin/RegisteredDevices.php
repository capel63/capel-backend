<?php

namespace App\Livewire\Admin;

use App\Models\FcmToken;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Registered Devices')]
class RegisteredDevices extends Component
{
    public string $search = '';

    public string $sort = 'createdAt';

    public string $direction = 'desc';

    public int $page = 1;

    public int $perPage = 10;

    #[Locked]
    public array $revealed = [];

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, ['device_name', 'device_type', 'createdAt'], true)) {
            $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $field;
            $this->page = 1;
        }
    }

    public function setPerPage(int $size): void
    {
        $this->perPage = in_array($size, [10, 25, 50, 100], true) ? $size : 10;
        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function toggleToken(int $id): void
    {
        if (! auth('admin')->user()->can('fcm_tokens.view_token')) {
            return;
        }
        $this->revealed = in_array($id, $this->revealed, true)
            ? array_values(array_diff($this->revealed, [$id]))
            : [...$this->revealed, $id];
    }

    public function render()
    {
        $query = mb_substr(trim($this->search), 0, 150);
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $builder = FcmToken::query()->when($query !== '', function ($q) use ($query) {
            $like = '%'.addcslashes($query, '\\%_').'%';
            $q->where(fn ($q) => $q->where('device_name', 'like', $like)->orWhere('device_type', 'like', $like));
        });
        $registeredTotal = FcmToken::count();
        $total = $query !== '' ? (clone $builder)->count() : $registeredTotal;
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $this->page = min(max(1, $this->page), $totalPages);
        $canReveal = auth('admin')->user()->can('fcm_tokens.view_token');
        $rows = $builder->orderBy($this->sort, $direction)->orderBy('id', $direction)->forPage($this->page, $this->perPage)
            ->get(['id', 'fcm_token', 'device_type', 'device_name', 'createdAt'])
            ->map(fn (FcmToken $device) => (object) [
                'id' => $device->id, 'device_name' => $device->device_name, 'device_type' => $device->device_type, 'createdAt' => $device->createdAt,
                'preview' => mb_strlen($device->fcm_token) > 8 ? '••••'.mb_substr($device->fcm_token, -8) : '••••',
                'token' => $canReveal && in_array($device->id, $this->revealed, true) ? $device->fcm_token : null,
            ]);

        return view('livewire.admin.registered-devices', [
            'rows' => $rows, 'total' => $total, 'totalPages' => $totalPages, 'query' => $query, 'canReveal' => $canReveal,
            'registeredTotal' => (new \NumberFormatter('en_IN', \NumberFormatter::DECIMAL))->format($registeredTotal),
        ]);
    }
}
