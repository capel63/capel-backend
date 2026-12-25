<?php

namespace App\Services\Admin;

use App\Models\PolicyContent;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Carbon;

final class Policies
{
    public const FIELDS = [
        'privacyPolicy' => 'privacy_policy', 'termsConditions' => 'terms_conditions',
        'privacyPolicyGu' => 'privacy_policy_gu', 'termsConditionsGu' => 'terms_conditions_gu',
        'privacyPolicyHi' => 'privacy_policy_hi', 'termsConditionsHi' => 'terms_conditions_hi',
    ];

    public static function audience(mixed $value): string
    {
        return $value === 'user' ? 'user' : 'business';
    }

    public static function load(string $audience): PolicyContent
    {
        return PolicyContent::forAudience($audience)
            ?? PolicyContent::create(['audience' => $audience, 'privacy_policy' => '', 'terms_conditions' => '']);
    }

    public static function values(PolicyContent $policy): array
    {
        return array_map(fn (string $column) => (string) $policy->getAttribute($column), self::FIELDS);
    }

    public static function save(User $actor, string $audience, array $values): PolicyContent
    {
        $policy = PolicyContent::forAudience($audience);
        $old = $policy ? self::audit($policy) : null;
        $now = now()->format('Y-m-d H:i:s.v');
        $changes = [];
        foreach (self::FIELDS as $field => $column) {
            if (! array_key_exists($field, $values)) {
                continue;
            }
            $value = (string) $values[$field];
            if ($value !== (string) ($policy?->getAttribute($column) ?? '')) {
                $changes[$column] = $value;
                $changes[str_starts_with($field, 'privacy') ? 'privacy_policy_updated_at' : 'terms_conditions_updated_at'] = $now;
            }
        }
        if (! $policy) {
            $policy = PolicyContent::create(['audience' => $audience, 'privacy_policy' => '', 'terms_conditions' => ''] + $changes);
        } elseif ($changes) {
            $policy->update($changes);
        }
        $label = $audience === 'user' ? 'Users' : 'Business';
        ActivityLogger::log('UPDATE', 'Policy Content', $policy->id, "Updated {$label} Policy Content (Privacy Policy / Terms & Conditions)", $actor->name,
            oldData: $old, newData: self::audit($policy->fresh()), userId: $actor->id);

        return $policy->fresh();
    }

    public static function updatedAt(PolicyContent $policy, string $tab): ?string
    {
        $value = $policy->getRawOriginal($tab === 'terms' ? 'terms_conditions_updated_at' : 'privacy_policy_updated_at');

        return $value ? Carbon::parse($value, 'UTC')->timezone('Asia/Kolkata')->format('d M Y, h:i A') : null;
    }

    private static function audit(PolicyContent $policy): array
    {
        $iso = fn (?string $value) => $value ? Carbon::parse($value, 'UTC')->format('Y-m-d\TH:i:s.v\Z') : null;
        $raw = $policy->getAttributes();

        return ['id' => $policy->id, 'privacyPolicy' => $raw['privacy_policy'] ?? null, 'termsConditions' => $raw['terms_conditions'] ?? null,
            'createdAt' => $iso($raw['created_at'] ?? null), 'updatedAt' => $iso($raw['updated_at'] ?? null),
            'privacyPolicyUpdatedAt' => $iso($raw['privacy_policy_updated_at'] ?? null), 'termsConditionsUpdatedAt' => $iso($raw['terms_conditions_updated_at'] ?? null),
            'privacyPolicyGu' => $raw['privacy_policy_gu'] ?? null, 'termsConditionsGu' => $raw['terms_conditions_gu'] ?? null, 'audience' => $raw['audience'] ?? null,
            'privacyPolicyHi' => $raw['privacy_policy_hi'] ?? null, 'termsConditionsHi' => $raw['terms_conditions_hi'] ?? null];
    }
}
