<?php

namespace App\Livewire\Admin;

use App\Services\Admin\Activities as ActivityService;
use App\Services\Admin\AdminError;
use App\Support\ActivityAudit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class ActivityDetail extends Component
{
    #[Locked]
    public int $activityId;

    public bool $changedOnly = false;

    public function mount(string $id): void
    {
        $this->activityId = ctype_digit($id) ? (int) $id : 0;
    }

    public function render()
    {
        $error = null;
        $activity = null;
        if ($this->activityId < 1) {
            $error = 'Invalid activity ID';
        } else {
            try {
                $activity = ActivityService::find(auth('admin')->user(), $this->activityId);
            } catch (AdminError $e) {
                $error = $e->getMessage();
            }
        }
        $old = $activity && is_array($activity->old_data) ? $activity->old_data : null;
        $new = $activity && is_array($activity->new_data) ? $activity->new_data : null;
        $keys = ActivityAudit::keys($old, $new);
        $changed = array_values(array_filter($keys, fn ($key) => ActivityAudit::changed($old, $new, $key)));

        return view('livewire.admin.activity-detail', [
            'activity' => $activity,
            'error' => $error,
            'old' => $old,
            'new' => $new,
            'keys' => $keys,
            'changedKeys' => $changed,
            'shownKeys' => $this->changedOnly ? $changed : $keys,
        ])->title($this->activityId > 0 ? __('Capel - Activity #:id', ['id' => $this->activityId]) : __('Capel - Activity Details'));
    }
}
