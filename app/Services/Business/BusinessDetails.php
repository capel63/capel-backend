<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\City;
use App\Models\Role;
use App\Models\State;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessDetails
{
    public const TYPES = ['Individual', 'Proprietorship', 'Partnership', 'Company'];

    public const PAN = '/^[A-Z]{3}[ABCFGHLJPT][A-Z][0-9]{4}[A-Z]$/';

    public const GST = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

    public const FSSAI = '/^[12][0-9]{13}$/';

    public const FIELDS = ['name', 'ownerName', 'email', 'businessType', 'panNumber', 'gstNumber', 'fssaiNumber', 'address', 'state', 'city', 'pincode'];

    public static function check(array $values): array
    {
        $value = fn (string $field) => trim((string) ($values[$field] ?? ''));
        $errors = [];

        $name = $value('name');
        if ($name === '') {
            $errors['name'] = 'Business name is required.';
        } elseif (mb_strlen($name) < 2) {
            $errors['name'] = 'Business name must be at least 2 characters.';
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Business name cannot exceed 150 characters.';
        }

        if ($value('email') === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (! preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $value('email'))) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($value('ownerName') === '') {
            $errors['ownerName'] = 'Business owner name is required.';
        }
        if ($value('businessType') === '') {
            $errors['businessType'] = 'Business type is required.';
        }

        $pan = strtoupper($value('panNumber'));
        if ($pan === '') {
            $errors['panNumber'] = 'PAN number is required.';
        } elseif (! preg_match(self::PAN, $pan)) {
            $errors['panNumber'] = 'Please enter a valid 10-character PAN (e.g. ABCDE1234F).';
        }

        $gst = strtoupper($value('gstNumber'));
        if ($gst !== '') {
            if (! preg_match(self::GST, $gst)) {
                $errors['gstNumber'] = 'Please enter a valid 15-character GSTIN (e.g. 24ABCDE1234F1Z5).';
            } elseif (preg_match(self::PAN, $pan) && substr($gst, 2, 10) !== $pan) {
                $errors['gstNumber'] = 'The PAN in GSTIN does not match the entered PAN number.';
            }
        }

        if ($value('fssaiNumber') !== '' && ! preg_match(self::FSSAI, $value('fssaiNumber'))) {
            $errors['fssaiNumber'] = 'Please enter a valid 14-digit FSSAI number starting with 1 or 2.';
        }

        foreach (['address' => 'Address is required.', 'city' => 'City is required.', 'state' => 'State is required.', 'pincode' => 'Pincode is required.'] as $field => $message) {
            if ($value($field) === '') {
                $errors[$field] = $message;
            }
        }

        return $errors;
    }

    public static function locations(): array
    {
        return State::active()
            ->with(['cities' => fn ($query) => $query->active()->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (State $state) => [$state->name => $state->cities->pluck('name')->all()])
            ->all();
    }

    public static function register(array $values, string $phone): BusinessUser
    {
        $data = self::cleaned($values);
        self::checkLocation($data['state'], $data['city']);
        self::removeUsersOfDeletedBusinesses();
        self::checkDuplicates($data['email'], $data['pan_number'], $data['gst_number'], $phone);

        $roleId = Role::where('name', 'Business')->where('status', 1)->value('id')
            ?? throw new BusinessDetailsError('Business role is unavailable.');

        return DB::transaction(function () use ($data, $phone, $roleId) {
            $acceptedAt = now();
            $business = Business::create([
                'business_id' => self::uniqueBusinessId(),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $phone,
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'business_type' => $data['business_type'],
                'pan_number' => $data['pan_number'],
                'gst_number' => $data['gst_number'],
                'fssai_number' => $data['fssai_number'],
                'privacyPolicyAccepted' => true,
                'termsConditionsAccepted' => true,
                'policyAcceptedAt' => $acceptedAt,
                'status' => 1,
            ]);
            $owner = BusinessUser::create([
                'business_id' => $business->id,
                'name' => $data['owner_name'],
                'email' => $business->email,
                'phone' => $business->phone,
                'role_id' => $roleId,
                'tokenVersion' => 0,
                'status' => 1,
                'privacyPolicyAccepted' => true,
                'termsConditionsAccepted' => true,
                'policyAcceptedAt' => $acceptedAt,
            ]);

            ActivityLogger::log('REGISTER', 'Businesses', $business->id,
                "New business '{$business->name}' ({$business->business_id}) registered by '{$owner->name}'",
                "{$owner->name} ({$business->name})",
                newData: [
                    'id' => $business->id,
                    'business_id' => $business->business_id,
                    'name' => $business->name,
                    'owner_name' => $owner->name,
                    'email' => $business->email,
                    'phone' => $business->phone,
                    'city' => $business->city,
                    'state' => $business->state,
                    'pincode' => $business->pincode,
                    'business_type' => $business->business_type,
                    'pan_number' => $business->pan_number,
                    'gst_number' => $business->gst_number,
                    'fssai_number' => $business->fssai_number,
                    'status' => 'Active',
                ]);

            return $owner->setRelation('business', $business);
        });
    }

    public static function owner(Business $business): ?BusinessUser
    {
        return BusinessUser::where('business_id', $business->id)
            ->whereHas('role', fn ($query) => $query->where('name', 'Business'))
            ->orderBy('id')
            ->first();
    }

    public static function values(Business $business, ?BusinessUser $owner): array
    {
        return [
            'name' => $business->name,
            'ownerName' => (string) $owner?->name,
            'email' => $business->email,
            'businessType' => $business->business_type,
            'panNumber' => $business->pan_number,
            'gstNumber' => (string) $business->gst_number,
            'fssaiNumber' => (string) $business->fssai_number,
            'address' => (string) $business->address,
            'state' => $business->state,
            'city' => $business->city,
            'pincode' => $business->pincode,
        ];
    }

    public static function updateProfile(Business $business, BusinessUser $owner, array $values): Business
    {
        $data = self::cleaned($values);
        self::checkLocation($data['state'], $data['city']);

        $otherBusinesses = fn () => Business::query()->whereKeyNot($business->id);
        if ($otherBusinesses()->where('email', $data['email'])->exists()) {
            throw new BusinessDetailsError('Another business with this email already exists', 'email');
        }
        if ($otherBusinesses()->where('pan_number', $data['pan_number'])->exists()) {
            throw new BusinessDetailsError('Another business with this PAN number already exists', 'panNumber');
        }
        if ($data['gst_number'] && $otherBusinesses()->where('gst_number', $data['gst_number'])->exists()) {
            throw new BusinessDetailsError('Another business with this GST number already exists', 'gstNumber');
        }
        if (BusinessUser::where('email', $data['email'])->where('business_id', '!=', $business->id)
            ->whereHas('business', fn ($query) => $query->whereNull('deletedAt'))->exists()) {
            throw new BusinessDetailsError('A business user with this email already exists.', 'email');
        }

        $old = self::logData($business);

        return DB::transaction(function () use ($business, $owner, $data, $old) {
            $business->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'business_type' => $data['business_type'],
                'pan_number' => $data['pan_number'],
                'gst_number' => $data['gst_number'],
                'fssai_number' => $data['fssai_number'],
            ]);
            $owner->update(['name' => $data['owner_name'], 'email' => $data['email']]);

            ActivityLogger::log('UPDATE', 'Businesses', $business->id,
                "Updated business '{$business->name}' ({$business->business_id})",
                "{$owner->name} ({$business->name})",
                oldData: $old, newData: self::logData($business));

            return $business;
        });
    }

    private static function logData(Business $business): array
    {
        return [
            'id' => $business->id,
            'business_id' => $business->business_id,
            'name' => $business->name,
            'email' => $business->email,
            'phone' => $business->phone,
            'city' => $business->city,
            'state' => $business->state,
            'pincode' => $business->pincode,
            'business_type' => $business->business_type,
            'pan_number' => $business->pan_number,
            'gst_number' => $business->gst_number,
            'fssai_number' => $business->fssai_number,
            'status' => $business->status === 1 ? 'Active' : 'Inactive',
        ];
    }

    public static function cleaned(array $values): array
    {
        $value = fn (string $field) => trim((string) ($values[$field] ?? ''));

        return [
            'name' => $value('name'),
            'owner_name' => $value('ownerName'),
            'email' => mb_strtolower($value('email')),
            'business_type' => $value('businessType'),
            'pan_number' => strtoupper($value('panNumber')),
            'gst_number' => $value('gstNumber') !== '' ? strtoupper($value('gstNumber')) : null,
            'fssai_number' => $value('fssaiNumber') !== '' ? $value('fssaiNumber') : null,
            'address' => $value('address'),
            'city' => $value('city'),
            'state' => $value('state'),
            'pincode' => $value('pincode'),
        ];
    }

    public static function checkLocation(string $stateName, string $cityName): void
    {
        $state = State::active()->where('name', $stateName)->first();
        if (! $state) {
            throw new BusinessDetailsError('The selected state is either inactive or does not exist', 'state');
        }
        if (! City::active()->where('state_id', $state->id)->where('name', $cityName)->exists()) {
            throw new BusinessDetailsError('The selected city is either inactive or does not belong to the selected state', 'city');
        }
    }

    public static function checkDuplicates(string $email, string $pan, ?string $gst, ?string $phone, ?int $exceptBusinessId = null, ?int $exceptUserId = null): void
    {
        $others = fn () => Business::query()->when($exceptBusinessId, fn ($query) => $query->whereKeyNot($exceptBusinessId));

        if ($others()->where('email', $email)->exists()) {
            throw new BusinessDetailsError('A business with this email already exists', 'email');
        }
        if ($others()->where('pan_number', $pan)->exists()) {
            throw new BusinessDetailsError('A business with this PAN number already exists', 'panNumber');
        }
        if ($gst && $others()->where('gst_number', $gst)->exists()) {
            throw new BusinessDetailsError('A business with this GST number already exists', 'gstNumber');
        }

        $users = fn () => BusinessUser::query()->whereHas('business', fn ($query) => $query->whereNull('deletedAt'))
            ->when($exceptUserId, fn ($query) => $query->whereKeyNot($exceptUserId));
        if ($users()->where('email', $email)->exists()) {
            throw new BusinessDetailsError('A business user with this email already exists.', 'email');
        }
        if ($phone && $users()->where('phone', $phone)->exists()) {
            throw new BusinessDetailsError('A business user with this phone already exists.', 'phone');
        }
    }

    public static function removeUsersOfDeletedBusinesses(): void
    {
        BusinessUser::withTrashed()
            ->where(fn ($query) => $query->whereNotNull('deletedAt')
                ->orWhereHas('business', fn ($business) => $business->whereNotNull('deletedAt')))
            ->forceDelete();
    }

    public static function uniqueBusinessId(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = now('Asia/Kolkata')->format('ym').random_int(1000, 9999);
            if (! Business::withTrashed()->where('business_id', $candidate)->exists()) {
                return $candidate;
            }
        }
        do {
            $candidate = (string) random_int(10000000, 99999999);
        } while (Business::withTrashed()->where('business_id', $candidate)->exists());

        return $candidate;
    }
}
