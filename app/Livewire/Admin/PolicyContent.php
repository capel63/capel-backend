<?php

namespace App\Livewire\Admin;

use App\Services\Admin\Policies;
use App\Support\RichText;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Policy Content')]
class PolicyContent extends Component
{
    #[Locked]
    public string $audience = 'business';

    public string $tab = 'privacy';

    public string $lang = 'en';

    public bool $preview = false;

    public string $privacyPolicy = '';

    public string $termsConditions = '';

    public string $privacyPolicyGu = '';

    public string $termsConditionsGu = '';

    public string $privacyPolicyHi = '';

    public string $termsConditionsHi = '';

    public function mount(): void
    {
        $this->audience = Policies::audience(request()->query('audience'));
        $this->fill(Policies::values(Policies::load($this->audience)));
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'terms' ? 'terms' : 'privacy';
    }

    public function setLang(string $lang): void
    {
        $this->lang = in_array($lang, ['en', 'gu', 'hi'], true) ? $lang : 'en';
    }

    public function setPreview(bool $preview): void
    {
        $this->preview = $preview;
    }

    public function save(): void
    {
        $actor = auth('admin')->user();
        if (! $actor->can('policy_content.update')) {
            return;
        }
        $saved = Policies::values(Policies::load($this->audience));
        $changed = array_filter(array_keys(Policies::FIELDS), fn (string $field) => $this->{$field} !== $saved[$field]);
        $policy = Policies::save($actor, $this->audience, array_intersect_key($this->all(), array_flip($changed)));
        $this->fill(Policies::values($policy));
        $this->dispatch('toast', type: 'success', message: __('Policy content updated successfully.'));
    }

    private function field(?string $lang = null): string
    {
        return ($this->tab === 'terms' ? 'termsConditions' : 'privacyPolicy').['en' => '', 'gu' => 'Gu', 'hi' => 'Hi'][$lang ?? $this->lang];
    }

    public static function chars(string $html): int
    {
        return mb_strlen(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function render()
    {
        $policy = Policies::load($this->audience);
        $saved = Policies::values($policy);
        $current = $this->{$this->field()};

        return view('livewire.admin.policy-content', [
            'actor' => auth('admin')->user(),
            'field' => $this->field(),
            'fields' => ['en' => $this->field('en'), 'gu' => $this->field('gu'), 'hi' => $this->field('hi')],
            'current' => $current,
            'rendered' => $this->preview ? RichText::clean($current) : '',
            'updatedAt' => Policies::updatedAt($policy, $this->tab),
            'dirty' => collect(array_keys(Policies::FIELDS))->contains(fn (string $field) => $this->{$field} !== $saved[$field]),
            'publicUrl' => url($this->tab === 'terms' ? '/terms-and-conditions' : '/privacy-policy').($this->audience === 'user' ? '?audience=user' : ''),
        ]);
    }
}
