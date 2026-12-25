<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJson;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class DeviceController extends Controller
{
    private function tokenError(array $body, bool $register): ?JsonResponse
    {
        $bad = fn (string $message) => ApiJson::response(['success' => false, 'message' => $message], 400);
        if (array_diff(array_keys($body), $register ? ['fcm_token', 'device_type', 'device_name'] : ['fcm_token']) !== []) {
            return $bad('Unsupported FCM token field.');
        }
        $token = $body['fcm_token'] ?? null;
        if (! is_string($token) || trim($token) === '' || mb_strlen($token) > 4096 || preg_match('/\s/u', trim($token))) {
            return $bad('Provide a valid FCM token of up to 4096 characters.');
        }
        if ($register) {
            if (! is_string($body['device_type'] ?? null) || ! in_array(trim($body['device_type']), ['Android', 'iOS', 'Web'], true)) {
                return $bad('device_type must be Android, iOS or Web.');
            }
            if (! is_string($body['device_name'] ?? null) || trim($body['device_name']) === '' || mb_strlen($body['device_name']) > 150) {
                return $bad('device_name must contain 1 to 150 characters.');
            }
        }

        return null;
    }

    public function register(Request $request): JsonResponse
    {
        $body = ApiJson::body($request);
        if ($error = $this->tokenError($body, true)) {
            return $error;
        }
        $token = trim($body['fcm_token']);
        $hash = hash('sha256', $token);
        $now = now()->format('Y-m-d H:i:s.v');
        $device = ['fcm_token' => $token, 'device_type' => trim($body['device_type']), 'device_name' => trim($body['device_name']), 'deletedAt' => null, 'updatedAt' => $now];
        try {
            DB::transaction(function () use ($hash, $device) {
                if (DB::table('fcm_tokens')->where('token_hash', $hash)->lockForUpdate()->exists()) {
                    DB::table('fcm_tokens')->where('token_hash', $hash)->update($device);
                } else {
                    DB::table('fcm_tokens')->insert($device + ['token_hash' => $hash]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            DB::table('fcm_tokens')->where('token_hash', $hash)->update($device);
        } catch (Throwable $e) {
            report($e);

            return ApiJson::response(['success' => false, 'message' => 'Internal Server Error'], 500);
        }
        $row = DB::table('fcm_tokens')->where('token_hash', $hash)->first(['id', 'fcm_token', 'device_type', 'device_name', 'createdAt', 'updatedAt', 'deletedAt']);

        return ApiJson::response(['success' => true, 'message' => 'FCM token registered successfully', 'data' => [
            'id' => (int) $row->id, 'fcm_token' => $row->fcm_token, 'device_type' => $row->device_type, 'device_name' => $row->device_name,
            'createdAt' => ApiJson::iso($row->createdAt), 'updatedAt' => ApiJson::iso($row->updatedAt), 'deletedAt' => ApiJson::iso($row->deletedAt),
        ]]);
    }

    public function remove(Request $request): JsonResponse
    {
        $body = ApiJson::body($request);
        if ($error = $this->tokenError($body, false)) {
            return $error;
        }
        $existing = DB::table('fcm_tokens')->where('token_hash', hash('sha256', trim($body['fcm_token'])))->whereNull('deletedAt')->first(['id']);
        if (! $existing) {
            return ApiJson::response(['success' => false, 'message' => 'FCM token not found'], 404);
        }
        DB::table('fcm_tokens')->where('id', $existing->id)->update(['deletedAt' => now()->format('Y-m-d H:i:s.v'), 'updatedAt' => now()->format('Y-m-d H:i:s.v')]);

        return ApiJson::response(['success' => true, 'message' => 'FCM token deleted successfully.']);
    }

    public function referral(Request $request): JsonResponse
    {
        $body = ApiJson::body($request);
        $bad = fn (string $message, int $status = 400) => ApiJson::response(['status' => false, 'message' => $message], $status);
        if (array_diff(array_keys($body), ['device_id', 'business_id']) !== []) {
            return $bad('Unsupported business referral field.');
        }
        $device = $body['device_id'] ?? null;
        if (! is_string($device) || trim($device) === '' || mb_strlen(trim($device)) > 191) {
            return $bad('Provide a valid device_id of up to 191 characters.');
        }
        if (! ApiJson::positiveId($body['business_id'] ?? null)) {
            return $bad('Provide a valid business_id.');
        }
        $device = trim($device);
        $businessId = (int) $body['business_id'];
        try {
            if (! DB::table('businesses')->where('id', $businessId)->whereNull('deletedAt')->where('status', 1)->exists()) {
                return $bad('Active business not found.', 404);
            }
            DB::table('app_device_categories')->where('device_id', $device)->where('business_id', '!=', $businessId)->delete();
            $now = now()->format('Y-m-d H:i:s.v');
            $existing = DB::table('app_device_categories')->where('device_id', $device)->where('business_id', $businessId)->first(['id', 'device_id', 'business_id']);
            $shape = fn ($row) => ['id' => (int) $row->id, 'device_id' => $row->device_id, 'business_id' => (int) $row->business_id];
            if ($existing) {
                DB::table('app_device_categories')->where('id', $existing->id)->update(['updatedAt' => $now]);

                return ApiJson::response(['status' => true, 'alreadyExists' => true, 'message' => 'Business already saved for this device.', 'data' => $shape($existing)]);
            }
            try {
                $id = DB::table('app_device_categories')->insertGetId(['device_id' => $device, 'business_id' => $businessId, 'updatedAt' => $now]);
            } catch (UniqueConstraintViolationException) {
                DB::table('app_device_categories')->where('device_id', $device)->where('business_id', $businessId)->update(['updatedAt' => $now]);
                $record = DB::table('app_device_categories')->where('device_id', $device)->where('business_id', $businessId)->first(['id', 'device_id', 'business_id']);

                return ApiJson::response(['status' => true, 'alreadyExists' => true, 'message' => 'Business already saved for this device.', 'data' => $shape($record)]);
            }

            return ApiJson::response(['status' => true, 'alreadyExists' => false, 'message' => 'Device business saved successfully.', 'data' => ['id' => (int) $id, 'device_id' => $device, 'business_id' => $businessId]], 201);
        } catch (Throwable $e) {
            report($e);

            return $bad('Failed to save device business.', 500);
        }
    }
}
