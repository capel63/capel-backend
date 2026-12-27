<?php

namespace App\Livewire\Admin\Concerns;

trait BulkStatus
{
    public array $selected = [];

    abstract protected function bulk(): array;

    public function askBulk(bool $activate): void
    {
        ['model' => $model, 'permission' => $permission, 'denied' => $denied, 'none' => $none] = $this->bulk();
        if (! $this->allowed($permission, $denied)) {
            return;
        }
        $ids = $model::whereKey(array_filter($this->selected, fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id))))->pluck('id')->all();
        if (! $ids) {
            $this->selected = [];
            $this->toast('error', $none);

            return;
        }
        $this->confirm = ['kind' => 'bulk', 'ids' => $ids, 'name' => (string) count($ids), 'activate' => $activate];
    }

    public function bulkStatus(): void
    {
        ['service' => $service, 'permission' => $permission, 'denied' => $denied, 'done' => $done, 'same' => $same] = $this->bulk();
        if (($this->confirm['kind'] ?? null) !== 'bulk' || ! $this->allowed($permission, $denied)) {
            return;
        }
        $status = $this->confirm['activate'] ? 'active' : 'inactive';
        $changed = $service::setStatus($this->actor(), $this->confirm['ids'], $this->confirm['activate'] ? 1 : 0);
        $this->toast('success', $changed ? trans_choice($done, $changed, ['count' => $changed, 'status' => __($status)]) : __($same, ['status' => __($status)]));
        $this->fill(['confirm' => null, 'selected' => []]);
    }
}
