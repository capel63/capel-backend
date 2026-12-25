<?php

namespace App\Services\Admin;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\BusinessVariation;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Business\BusinessDetails;
use App\Services\Business\BusinessDetailsError;
use App\Services\Business\WhatsApp;
use Illuminate\Support\Facades\DB;

class Businesses
{
    public const SORTS = ['id', 'business_id', 'name', 'email', 'phone', 'city', 'state', 'business_type', 'status', 'createdAt', 'updatedAt'];

    public const BLOCK_TYPES = ['Temporary Review (7 Days)', 'Policy Compliance Verification', 'Immediate Suspension', 'Administrative Review'];

    public const TEMPORARY_BLOCK = 'Temporary Review (7 Days)';

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $query = Business::query()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($like) {
                foreach (['business_id', 'name', 'email', 'phone', 'city', 'state', 'pincode', 'pan_number', 'gst_number', 'business_type'] as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            }));
        $total = (clone $query)->count();
        $rows = $query->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'id', $direction === 'asc' ? 'asc' : 'desc')->forPage($page, $perPage)->get();
        $groups = Business::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function find(int $id): Business
    {
        return Business::find($id) ?? throw new AdminError('Business not found');
    }

    public static function values(Business $business): array
    {
        return BusinessDetails::values($business, BusinessDetails::owner($business)) + ['phone' => (string) $business->phone, 'formStatus' => $business->status];
    }

    public static function check(array $values): array
    {
        $errors = BusinessDetails::check($values);
        $phone = trim((string) ($values['phone'] ?? ''));
        if ($phone === '') {
            $errors['phone'] = 'Phone number is required.';
        } elseif (strlen($phone) !== 10) {
            $errors['phone'] = 'Please enter a valid 10-digit phone number.';
        }

        return $errors;
    }

    public static function create(User $actor, array $values, int $status): Business
    {
        $data = BusinessDetails::cleaned($values);
        $phone = self::phone($values);
        BusinessDetails::checkLocation($data['state'], $data['city']);
        BusinessDetails::removeUsersOfDeletedBusinesses();
        BusinessDetails::checkDuplicates($data['email'], $data['pan_number'], $data['gst_number'], $phone);
        $roleId = self::businessRole();

        return DB::transaction(function () use ($actor, $data, $phone, $status, $roleId) {
            $business = Business::create([
                'business_id' => BusinessDetails::uniqueBusinessId(),
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $phone, 'address' => $data['address'],
                'city' => $data['city'], 'state' => $data['state'], 'pincode' => $data['pincode'], 'business_type' => $data['business_type'],
                'pan_number' => $data['pan_number'], 'gst_number' => $data['gst_number'], 'fssai_number' => $data['fssai_number'],
                'privacyPolicyAccepted' => false, 'termsConditionsAccepted' => false, 'policyAcceptedAt' => null,
                'status' => $status === 0 ? 0 : 1,
            ]);
            $owner = BusinessUser::create([
                'business_id' => $business->id, 'name' => $data['owner_name'], 'email' => $business->email, 'phone' => $business->phone,
                'role_id' => $roleId, 'tokenVersion' => 0, 'status' => 1,
                'privacyPolicyAccepted' => false, 'termsConditionsAccepted' => false, 'policyAcceptedAt' => null,
            ]);
            ActivityLogger::log('CREATE', 'Businesses', $business->id, "Created business '{$business->name}' with ID {$business->business_id}", "{$owner->name} ({$business->name})",
                newData: array_slice(self::audit($business), 0, 3, true) + ['owner_name' => $owner->name] + self::audit($business), userId: $actor->id);

            return $business;
        });
    }

    public static function update(User $actor, int $id, array $values, int $status, ?string $blockType = null, ?string $reason = null): Business
    {
        $business = self::find($id);
        $data = BusinessDetails::cleaned($values);
        $phone = self::phone($values);
        BusinessDetails::checkLocation($data['state'], $data['city']);
        BusinessDetails::removeUsersOfDeletedBusinesses();
        $others = fn () => Business::query()->whereKeyNot($business->id);
        if ($others()->where('email', $data['email'])->exists()) {
            throw new BusinessDetailsError('Another business with this email already exists', 'email');
        }
        if ($others()->where('pan_number', $data['pan_number'])->exists()) {
            throw new BusinessDetailsError('Another business with this PAN number already exists', 'panNumber');
        }
        if ($data['gst_number'] && $others()->where('gst_number', $data['gst_number'])->exists()) {
            throw new BusinessDetailsError('Another business with this GST number already exists', 'gstNumber');
        }
        $users = fn () => BusinessUser::where('business_id', '!=', $business->id)->whereHas('business', fn ($q) => $q->whereNull('deletedAt'));
        if ($users()->where('email', $data['email'])->exists()) {
            throw new BusinessDetailsError('A business user with this email already exists.', 'email');
        }
        if ($users()->where('phone', $phone)->exists()) {
            throw new BusinessDetailsError('A business user with this phone already exists.', 'phone');
        }

        $next = $status === 1 ? 1 : 0;
        $changed = $business->status !== $next;
        $blockType ??= 'Administrative Review';
        if ($changed && $next === 0 && ! in_array($blockType, self::BLOCK_TYPES, true)) {
            throw new AdminError('Invalid business block type');
        }
        $old = self::audit($business);
        $updated = DB::transaction(function () use ($business, $data, $phone, $next, $changed, $blockType, $reason) {
            $business->forceFill([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $phone, 'address' => $data['address'],
                'city' => $data['city'], 'state' => $data['state'], 'pincode' => $data['pincode'], 'business_type' => $data['business_type'],
                'pan_number' => $data['pan_number'], 'gst_number' => $data['gst_number'], 'fssai_number' => $data['fssai_number'], 'status' => $next,
            ] + ($changed ? self::blockState($next, $blockType, $reason ?? 'Policy compliance verification') : []))->save();
            self::setChildren($business->id, $next);
            $owner = BusinessUser::where('business_id', $business->id)->orderBy('id')->first();
            if ($owner) {
                $owner->forceFill(['name' => $data['owner_name'], 'email' => $data['email'], 'phone' => $phone, 'status' => $next])->save();
            } else {
                BusinessUser::create(['business_id' => $business->id, 'name' => $data['owner_name'], 'email' => $data['email'], 'phone' => $phone, 'role_id' => self::businessRole(), 'tokenVersion' => 0, 'status' => $next]);
            }

            return $business;
        });
        ActivityLogger::log('UPDATE', 'Businesses', $updated->id, "Updated business '{$updated->name}' ({$updated->business_id})", $actor->name,
            oldData: $old, newData: self::audit($updated), userId: $actor->id);

        if ($changed) {
            $next === 0
                ? app(WhatsApp::class)->sendBusinessBlocked($updated->phone, $updated->name, $updated->business_id, $blockType, $reason ?? 'Policy compliance verification')
                : app(WhatsApp::class)->sendBusinessUnblocked($updated->phone, $updated->name, $updated->business_id);
        }

        return $updated;
    }

    public static function toggle(User $actor, int $id): Business
    {
        $business = self::find($id);
        $next = $business->status === 1 ? 0 : 1;
        $before = $business->status === 1 ? 'Active' : 'Inactive';
        DB::transaction(function () use ($business, $next) {
            $business->forceFill(['status' => $next] + self::blockState($next, 'Administrative Review', 'Policy compliance verification'))->save();
            self::setChildren($business->id, $next);
        });
        $label = $next === 1 ? 'Active' : 'Inactive';
        ActivityLogger::log('STATUS_CHANGE', 'Businesses', $business->id, "Changed status of business '{$business->name}' to {$label}", $actor->name,
            oldData: ['id' => $business->id, 'name' => $business->name, 'status' => $before],
            newData: ['id' => $business->id, 'name' => $business->name, 'status' => $label], userId: $actor->id);

        return $business;
    }

    public static function delete(User $actor, int $id): Business
    {
        $business = self::find($id);
        $deletedAt = now();
        DB::transaction(function () use ($business, $deletedAt) {
            BusinessUser::withTrashed()->where('business_id', $business->id)->forceDelete();
            $business->forceFill(['deletedAt' => $deletedAt])->save();
        });
        ActivityLogger::log('DELETE', 'Businesses', $business->id, "Deleted business '{$business->name}' ({$business->business_id})", $actor->name,
            oldData: ['id' => $business->id, 'business_id' => $business->business_id, 'name' => $business->name, 'email' => $business->email, 'phone' => $business->phone, 'status' => $business->status === 1 ? 'Active' : 'Inactive'],
            newData: ['deleted' => true, 'deletedAt' => $deletedAt->utc()->format('Y-m-d\TH:i:s.v\Z')], userId: $actor->id);

        return $business;
    }

    public static function unblockExpired(): int
    {
        $due = fn () => Business::query()->where('status', 0)->where('blockType', self::TEMPORARY_BLOCK)->where('blockedUntil', '<=', now()->format('Y-m-d H:i:s.v'));
        $processed = 0;
        foreach ($due()->pluck('id') as $id) {
            try {
                $business = DB::transaction(function () use ($due, $id) {
                    if ($due()->whereKey($id)->update(['status' => 1] + self::blockState(1, self::TEMPORARY_BLOCK, '')) !== 1) {
                        return null;
                    }
                    $restored = Business::find($id);
                    self::setChildren($id, 1);
                    ActivityLogger::log('STATUS_CHANGE', 'Businesses', $id, "Automatically unblocked business '{$restored->name}' after 7 days", 'System',
                        oldData: ['status' => 'Inactive', 'blockType' => self::TEMPORARY_BLOCK], newData: ['status' => 'Active']);

                    return $restored;
                });
            } catch (\Throwable $e) {
                report($e);

                continue;
            }
            if (! $business) {
                continue;
            }
            $processed++;
            if ($business->phone) {
                rescue(fn () => app(WhatsApp::class)->sendBusinessUnblocked($business->phone, $business->name, (string) $business->business_id));
            }
        }

        return $processed;
    }
    public static function setChildren(int $businessId, int $status): void
    {
        Product::where('business_id', $businessId)->update(['status' => $status]);
        $products = Product::withTrashed()->where('business_id', $businessId)->pluck('id');
        if ($products->isNotEmpty()) {
            ProductVariant::whereIn('product_id', $products)->update(['status' => $status]);
        }
        BusinessVariation::where('business_id', $businessId)->update(['status' => $status]);
        $users = BusinessUser::where('business_id', $businessId);
        $status === 0 ? $users->update(['status' => 0, 'tokenVersion' => DB::raw('tokenVersion + 1')]) : $users->update(['status' => 1]);
    }

    public static function blockState(int $status, string $blockType, string $reason): array
    {
        if ($status === 1) {
            return ['blockedAt' => null, 'blockedUntil' => null, 'blockType' => null, 'blockReason' => null];
        }
        $now = now();

        return ['blockedAt' => $now, 'blockedUntil' => $blockType === self::TEMPORARY_BLOCK ? $now->copy()->addDays(7) : null, 'blockType' => $blockType, 'blockReason' => $reason];
    }

    private static function phone(array $values): string
    {
        return trim((string) ($values['phone'] ?? ''));
    }

    private static function businessRole(): int
    {
        return Role::where('name', 'Business')->where('status', 1)->value('id') ?? throw new AdminError('Business role is unavailable.');
    }

    private static function audit(Business $business): array
    {
        return [
            'id' => $business->id, 'business_id' => $business->business_id, 'name' => $business->name, 'email' => $business->email, 'phone' => $business->phone,
            'city' => $business->city, 'state' => $business->state, 'pincode' => $business->pincode, 'business_type' => $business->business_type,
            'pan_number' => $business->pan_number, 'gst_number' => $business->gst_number, 'fssai_number' => $business->fssai_number,
            'status' => $business->status === 1 ? 'Active' : 'Inactive',
        ];
    }
}
