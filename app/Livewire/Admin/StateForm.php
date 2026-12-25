<?php

namespace App\Livewire\Admin;

use App\Services\Admin\AdminError;
use App\Services\Admin\States as StateService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class StateForm extends Component
{
    #[Locked]
    public ?int $stateId = null;

    #[Locked]
    public ?string $loadError = null;

    public string $name = '';

    public int $formStatus = 1;

    #[Locked]
    public array $cities = [];

    public array $fieldErrors = [];

    public string $search = '';

    public string $status = 'all';

    public string $sort = 'name';

    public string $direction = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $cityDrawer = false;

    #[Locked]
    public ?string $cityKey = null;

    public string $cityName = '';

    public int $cityStatus = 1;

    public ?string $cityError = null;

    #[Locked]
    public ?array $confirm = null;

    public function mount(?string $id = null): void
    {
        $this->stateId = $id !== null && ctype_digit($id) ? (int) $id : null;
        if ($id !== null) {
            $this->load();
        }
    }

    public function load(): void
    {
        $this->loadError = null;
        try {
            $state = StateService::find((int) $this->stateId);
        } catch (AdminError $e) {
            $this->loadError = $e->getMessage();

            return;
        }
        $this->name = $state->name;
        $this->formStatus = $state->status;
        $this->cities = array_map(fn ($city) => $city + ['key' => "city-{$city['id']}"], StateService::cities($state));
    }

    private function canEdit(): bool
    {
        $actor = auth('admin')->user();

        return $this->stateId ? $actor->can('states.update') && $actor->can('states.read') : $actor->can('states.create');
    }

    public function updated(string $property): void
    {
        unset($this->fieldErrors[$property]);
        if (in_array($property, ['search', 'status'], true)) {
            $this->page = 1;
        }
        if ($property === 'cityName') {
            $this->cityError = null;
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, ['name', 'status'], true)) {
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

    public function toggleCity(string $key): void
    {
        foreach ($this->cities as &$city) {
            if ($city['key'] === $key) {
                $city['status'] = $city['status'] === 1 ? 0 : 1;
            }
        }
        unset($this->fieldErrors[$key]);
    }

    public function addCity(): void
    {
        if (count($this->cities) < 1000) {
            $this->fill(['cityDrawer' => true, 'cityKey' => null, 'cityName' => '', 'cityStatus' => 1, 'cityError' => null]);
        }
    }

    public function editCity(string $key): void
    {
        $city = collect($this->cities)->firstWhere('key', $key);
        if ($city) {
            $this->fill(['cityDrawer' => true, 'cityKey' => $key, 'cityName' => $city['name'], 'cityStatus' => $city['status'], 'cityError' => null]);
        }
    }

    public function closeCity(): void
    {
        $this->cityDrawer = false;
    }

    public function saveCity(): void
    {
        $name = trim($this->cityName);
        $key = StateService::key($name);
        $this->cityError = match (true) {
            $name === '' => 'City name is required.',
            mb_strlen($name) < 2 => 'City name must be at least 2 characters long.',
            mb_strlen($name) > 100 => 'City name cannot exceed 100 characters.',
            collect($this->cities)->contains(fn ($city) => $city['key'] !== $this->cityKey && StateService::key(trim($city['name'])) === $key) => 'This city is already listed.',
            default => null,
        };
        if ($this->cityError) {
            return;
        }
        if ($this->cityKey) {
            foreach ($this->cities as &$city) {
                if ($city['key'] === $this->cityKey) {
                    $city['name'] = $name;
                    $city['status'] = $this->cityStatus;
                }
            }
            unset($city, $this->fieldErrors[$this->cityKey]);
            $this->toast('success', __('City ":name" updated. Save State to apply this change.', ['name' => $name]));
        } else {
            $row = ['name' => $name, 'status' => $this->cityStatus, 'key' => (string) Str::uuid()];
            $this->cities[] = $row;
            $ordered = collect($this->cities)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
            $this->fill(['search' => '', 'status' => 'all', 'sort' => 'name', 'direction' => 'asc']);
            $this->page = intdiv($ordered->search(fn ($city) => $city['key'] === $row['key']), $this->perPage) + 1;
            $this->toast('success', __('City ":name" added. Save State to apply this change.', ['name' => $name]));
        }
        $this->cityDrawer = false;
    }

    public function askDeleteCity(string $key): void
    {
        $city = collect($this->cities)->firstWhere('key', $key);
        if ($city) {
            $this->confirm = ['key' => $key, 'name' => $city['name']];
        }
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function deleteCity(): void
    {
        if ($this->confirm) {
            $this->cities = array_values(array_filter($this->cities, fn ($city) => $city['key'] !== $this->confirm['key']));
            unset($this->fieldErrors[$this->confirm['key']]);
            $this->toast('success', __('City ":name" deleted. Save State to apply this change.', ['name' => $this->confirm['name']]));
            $this->confirm = null;
        }
    }

    public function save()
    {
        if (! $this->canEdit() || $this->loadError) {
            return null;
        }
        $errors = [];
        if (mb_strlen(trim($this->name)) < 2 || mb_strlen(trim($this->name)) > 100) {
            $errors['name'] = 'State name must contain 2 to 100 characters.';
        }
        $names = [];
        foreach ($this->cities as $city) {
            $cityName = trim($city['name']);
            $key = StateService::key($cityName);
            if (mb_strlen($cityName) < 2 || mb_strlen($cityName) > 100) {
                $errors[$city['key']] = 'City name must contain 2 to 100 characters.';
            } elseif (isset($names[$key])) {
                $errors[$city['key']] = 'This city is already listed.';
            }
            $names[$key] = true;
        }
        $this->fieldErrors = $errors;
        if ($errors) {
            return null;
        }
        try {
            StateService::save(auth('admin')->user(), $this->stateId, $this->name, $this->formStatus,
                array_map(fn ($city) => array_filter(['id' => $city['id'] ?? null, 'name' => trim($city['name']), 'status' => $city['status']], fn ($value) => $value !== null), $this->cities));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return null;
        }
        session()->flash('toast', ['success', __($this->stateId ? 'State and cities updated successfully.' : 'State and cities created successfully.')]);

        return $this->redirect('/admin/states', navigate: true);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $search = mb_strtolower(trim($this->search));
        $filtered = collect($this->cities)
            ->filter(fn ($city) => ($search === '' || str_contains(mb_strtolower($city['name']), $search)) && ($this->status === 'all' || $city['status'] === ($this->status === 'active' ? 1 : 0)))
            ->sort(function ($a, $b) {
                $result = $this->sort === 'name' ? strnatcasecmp($a['name'], $b['name']) : $a['status'] <=> $b['status'];

                return $this->direction === 'asc' ? $result : -$result;
            })->values();
        $totalPages = max(1, (int) ceil($filtered->count() / $this->perPage));
        $page = min($this->page, $totalPages);

        return view('livewire.admin.state-form', [
            'canEdit' => $this->canEdit(),
            'visible' => $filtered->slice(($page - 1) * $this->perPage, $this->perPage)->values(),
            'filteredCount' => $filtered->count(),
            'cityPage' => $page,
            'totalPages' => $totalPages,
            'counts' => ['all' => count($this->cities), 'active' => collect($this->cities)->where('status', 1)->count(), 'inactive' => collect($this->cities)->where('status', 0)->count()],
            'rowErrors' => collect($this->fieldErrors)->except('name')->filter()->isNotEmpty(),
        ])->title(__($this->stateId ? 'Capel - Edit State' : 'Capel - Add State'));
    }
}
