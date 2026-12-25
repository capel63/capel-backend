<?php

namespace App\Livewire\Admin;

use App\Services\Admin\Activities as ActivityService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class Activities extends Component
{
    private const NO_FILTERS = ['preset' => '', 'from' => '', 'to' => '', 'user' => 'all', 'modules' => [], 'actions' => []];

    public string $search = '';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    #[Locked]
    public array $applied = self::NO_FILTERS;

    public bool $filterOpen = false;

    public string $draftPreset = '';

    public string $draftUser = 'all';

    public array $draftModules = [];

    public array $draftActions = [];

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ActivityService::SORTS, true)) {
            return;
        }
        $this->direction = $this->sort === $field && $this->direction === 'desc' ? 'asc' : 'desc';
        $this->sort = $field;
        $this->page = 1;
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

    public function openFilter(): void
    {
        $this->fill([
            'draftPreset' => $this->applied['preset'], 'draftUser' => $this->applied['user'],
            'draftModules' => $this->applied['modules'], 'draftActions' => $this->applied['actions'], 'filterOpen' => true,
        ]);
    }

    public function closeFilter(): void
    {
        $this->filterOpen = false;
    }

    public function applyFilters(): void
    {
        $preset = in_array($this->draftPreset, ActivityService::PRESETS, true) ? $this->draftPreset : '';
        [$from, $to] = $preset ? ActivityService::presetRange($preset) : ['', ''];
        $strings = fn (array $values) => array_values(array_unique(array_filter(array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', $values))));
        $this->applied = [
            'preset' => $preset, 'from' => $from, 'to' => $to,
            'user' => trim($this->draftUser) === '' ? 'all' : trim($this->draftUser),
            'modules' => $strings($this->draftModules), 'actions' => $strings($this->draftActions),
        ];
        $this->page = 1;
        $this->filterOpen = false;
    }

    public function resetFilters(): void
    {
        $this->applied = self::NO_FILTERS;
        $this->fill(['draftPreset' => '', 'draftUser' => 'all', 'draftModules' => [], 'draftActions' => [], 'page' => 1, 'filterOpen' => false]);
    }

    public function render()
    {
        $actor = auth('admin')->user();
        $load = fn () => ActivityService::page($actor, $this->applied, trim($this->search), $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }
        $applied = $this->applied;

        return view('livewire.admin.activities', $result + [
            'totalPages' => $totalPages,
            'filterCount' => ($applied['preset'] || $applied['from'] ? 1 : 0) + ($applied['user'] !== 'all' ? 1 : 0) + ($applied['modules'] ? 1 : 0) + ($applied['actions'] ? 1 : 0),
            'filtered' => trim($this->search) !== '' || $applied['user'] !== 'all' || $applied['modules'] || $applied['actions'] || $applied['preset'],
            'options' => $this->filterOpen ? ActivityService::filterOptions($actor) : null,
        ])->title(__('Capel - Activity Logs'));
    }
}
