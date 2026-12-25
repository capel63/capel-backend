<?php

namespace App\Livewire\Business;

use App\Models\Business;
use App\Services\Business\BusinessDetails;
use App\Services\Business\BusinessDetailsError;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class Profile extends Component
{
    #[Locked]
    public string $page = '/';

    public bool $open = false;

    public string $name = '';

    public string $businessType = '';

    public string $email = '';

    public string $ownerName = '';

    #[Locked]
    public string $phone = '';

    public string $panNumber = '';

    public string $gstNumber = '';

    public string $fssaiNumber = '';

    public string $address = '';

    public string $state = '';

    public string $city = '';

    public string $pincode = '';

    public function mount(): void
    {
        $this->page = request()->getRequestUri();
    }

    #[On('open-business-profile')]
    public function show(): void
    {
        $user = auth('business')->user();
        $business = $this->business();
        if (BusinessDetails::owner($business)?->id !== $user->id) {
            $this->dispatch('toast', type: 'error', message: __('Only the business owner can edit the profile.'));

            return;
        }

        $this->fill(BusinessDetails::values($business, $user) + ['phone' => (string) $business->phone]);
        $this->resetErrorBag();
        $this->open = true;
    }

    public function updatedState(): void
    {
        $this->city = '';
    }

    public function save()
    {
        $this->resetErrorBag();
        foreach (BusinessDetails::check($this->only(BusinessDetails::FIELDS)) as $field => $message) {
            $this->addError($field, $message);
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $user = auth('business')->user();
        $business = $this->business();
        if (BusinessDetails::owner($business)?->id !== $user->id) {
            return $this->dispatch('toast', type: 'error', message: __('Only the business owner can update this profile.'));
        }

        try {
            BusinessDetails::updateProfile($business, $user, $this->only(BusinessDetails::FIELDS));
        } catch (BusinessDetailsError $e) {
            if ($e->field) {
                $this->addError($e->field, $e->getMessage());

                return;
            }

            return $this->dispatch('toast', type: 'error', message: __($e->getMessage()));
        } catch (Throwable $e) {
            report($e);

            return $this->dispatch('toast', type: 'error', message: __('Unable to process request. Please check your connection.'));
        }

        session()->flash('toast', ['success', __('Business profile updated successfully.')]);

        return $this->redirect(str_starts_with($this->page, '/') && ! str_starts_with($this->page, '//') ? $this->page : '/', navigate: true);
    }

    private function business(): Business
    {
        return Business::findOrFail(auth('business')->user()->business_id);
    }

    #[Computed]
    public function locations(): array
    {
        return BusinessDetails::locations();
    }

    public function render()
    {
        $business = $this->open ? $this->business() : null;

        return view('livewire.business.profile', [
            'business' => $business,
            'types' => BusinessDetails::TYPES,
            'states' => $this->open ? array_keys($this->locations) : [],
            'cities' => $this->open ? ($this->locations[$this->state] ?? []) : [],
        ]);
    }
}
