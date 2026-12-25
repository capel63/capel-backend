<?php

namespace App\Livewire\Business\Concerns;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\User;
use App\Services\ActivityLogger;
use Livewire\Attributes\Locked;

trait BusinessContext
{
    #[Locked]
    public ?int $adminBusinessId = null;

    public function bootBusinessContext(): void
    {
        if ($this->adminBusinessId === null && request()->is('admin/businesses/*')) {
            $id = (int) request()->route('business');
            abort_unless(Business::whereKey($id)->exists(), 404);
            $this->adminBusinessId = $id;
        }
        ActivityLogger::$defaultUserId = $this->adminBusinessId ? auth('admin')->id() : null;
    }

    protected function actor(): User|BusinessUser
    {
        return $this->adminBusinessId ? auth('admin')->user() : auth('business')->user();
    }

    protected function businessId(): int
    {
        return $this->adminBusinessId ?? auth('business')->user()->business_id;
    }

    protected function userName(): string
    {
        $user = $this->actor();

        return $this->adminBusinessId ? $user->name : "{$user->name} ({$user->business->name})";
    }

    protected function base(): string
    {
        return ($this->adminBusinessId ? '/admin' : '').'/businesses/'.$this->businessId();
    }

    protected function panelLayout(): string
    {
        return $this->adminBusinessId ? 'layouts::admin' : 'layouts::business';
    }
}
