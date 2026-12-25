<?php

namespace App\Livewire\Business\Auth;

use App\Models\PolicyContent;
use App\Services\Business\BusinessDetails;
use App\Services\Business\BusinessDetailsError;
use App\Services\Business\SignIn;
use App\Services\Business\WhatsApp;
use App\Support\Attempts;
use App\Support\RichText;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('layouts::business')]
class Register extends Component
{
    #[Locked]
    public string $phone = '';

    public string $name = '';

    public string $businessType = '';

    public string $email = '';

    public string $ownerName = '';

    public string $panNumber = '';

    public string $gstNumber = '';

    public string $fssaiNumber = '';

    public string $address = '';

    public string $state = '';

    public string $city = '';

    public string $pincode = '';

    public bool $privacyAccepted = false;

    public bool $termsAccepted = false;

    public bool $policyOpen = false;

    public function mount(SignIn $signIn)
    {
        $challenge = $signIn->registrationChallenge();
        if (! $challenge) {
            return $this->redirect('/business/login', navigate: true);
        }
        $this->phone = $challenge->phone;
    }

    public function updatedState(): void
    {
        $this->city = '';
        $this->resetErrorBag(['state', 'city']);
    }

    public function updated(string $property): void
    {
        if (in_array($property, BusinessDetails::FIELDS, true)) {
            $this->resetErrorBag($property);
        }
    }

    public function submit(SignIn $signIn, WhatsApp $whatsApp)
    {
        if (! $this->checkForm()) {
            return;
        }
        if (! $this->privacyAccepted || ! $this->termsAccepted) {
            $this->policyOpen = true;

            return;
        }

        return $this->register($signIn, $whatsApp);
    }

    public function acceptPolicies(SignIn $signIn, WhatsApp $whatsApp)
    {
        $this->privacyAccepted = true;
        $this->termsAccepted = true;

        if (! $this->checkForm()) {
            $this->policyOpen = false;

            return;
        }

        return $this->register($signIn, $whatsApp);
    }

    private function checkForm(): bool
    {
        $this->resetErrorBag();
        $errors = BusinessDetails::check($this->values());
        foreach ($errors as $field => $message) {
            $this->addError($field, $message);
        }
        if (! $this->privacyAccepted || ! $this->termsAccepted) {
            $this->addError('policy', 'Please accept both Privacy Policy and Terms & Conditions.');
        }

        return $errors === [];
    }

    private function register(SignIn $signIn, WhatsApp $whatsApp)
    {
        if (Attempts::tooMany('business:register', $this->phone, max: 5, ipMax: 10, minutes: 1)) {
            $this->policyOpen = false;

            return $this->toast('error', 'Too many attempts. Please try again later.');
        }

        $challenge = $signIn->registrationChallenge();
        if (! $challenge || $challenge->phone !== $this->phone) {
            session()->flash('toast', ['error', __('Verify your mobile number first.')]);

            return $this->redirect('/business/login', navigate: true);
        }

        try {
            $data = BusinessDetails::cleaned($this->values());
            BusinessDetails::checkLocation($data['state'], $data['city']);
            BusinessDetails::removeUsersOfDeletedBusinesses();
            BusinessDetails::checkDuplicates($data['email'], $data['pan_number'], $data['gst_number'], $this->phone);
            if (\App\Models\Business::where('phone', $this->phone)->exists()) {
                throw new BusinessDetailsError('A business already uses this mobile number.');
            }
            if (! $signIn->consumeRegistration($challenge)) {
                session()->flash('toast', ['error', __('Verify your mobile number first.')]);

                return $this->redirect('/business/login', navigate: true);
            }
            $owner = BusinessDetails::register($this->values(), $this->phone);
        } catch (BusinessDetailsError $e) {
            $this->policyOpen = false;
            if ($e->field && $e->field !== 'phone') {
                $this->addError($e->field, $e->getMessage());

                return;
            }

            return $this->toast('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $this->policyOpen = false;

            return $this->toast('error', 'Unable to process request. Please check your connection.');
        }

        $signIn->startSession($owner);
        $business = $owner->business;
        defer(function () use ($whatsApp, $owner, $business) {
            try {
                $whatsApp->sendRegistrationSuccess($owner->phone, $owner->name, $business->name, $business->business_id);
            } catch (Throwable $e) {
                Log::error("[GUPSHUP REGISTRATION SUCCESS ERROR] {$business->business_id} ".$e->getMessage());
            }
        });

        session()->flash('toast', ['success', __('Business registered successfully!')]);

        return $this->redirect("/businesses/{$owner->business_id}/dashboard", navigate: true);
    }

    public function closePolicies(): void
    {
        $this->policyOpen = false;
    }

    public function cancel()
    {
        session()->forget(SignIn::SESSION_SECRET);

        return $this->redirect('/business/login', navigate: true);
    }

    private function values(): array
    {
        return $this->only(BusinessDetails::FIELDS);
    }

    #[Computed]
    public function locations(): array
    {
        return BusinessDetails::locations();
    }

    #[Computed]
    public function policies(): array
    {
        $policy = PolicyContent::publicFor('business');
        $language = app()->getLocale();
        $pick = function (string $key) use ($policy, $language) {
            $translation = $language !== 'en' ? RichText::clean($policy["{$key}_{$language}"] ?? null, allowTarget: true) : '';

            return trim(str_replace('&nbsp;', '', strip_tags($translation))) !== ''
                ? $translation
                : RichText::clean($policy[$key] ?? null, allowTarget: true);
        };
        $revised = fn (?string $date) => $date ? Carbon::parse($date, 'UTC')->timezone('Asia/Kolkata')->format('d M Y') : null;

        return [
            'privacy' => $pick('privacy_policy'),
            'terms' => $pick('terms_conditions'),
            'privacyRevised' => $revised($policy['privacy_policy_updated_at'] ?? null),
            'termsRevised' => $revised($policy['terms_conditions_updated_at'] ?? null),
        ];
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.business.auth.register', [
            'types' => BusinessDetails::TYPES,
            'states' => array_keys($this->locations),
            'cities' => $this->locations[$this->state] ?? [],
        ])->title(__('Capel - Register Business'));
    }
}
