<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PolicyContent;
use App\Support\ApiJson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ContentController extends Controller
{
    private const NOTIFICATION_FIELDS = ['id', 'title', 'message_html', 'message_text', 'image', 'product_id', 'cta_text', 'cta_link', 'started_at'];

    private function sentNotifications()
    {
        return DB::table('notifications')->whereNull('deletedAt')->whereNotNull('started_at')->whereNotIn('status', ['DRAFT', 'CANCELLED']);
    }

    public function appNotifications(Request $request): JsonResponse
    {
        $perPageText = $request->query('per_page', '10');
        $pageText = $request->query('page_no', '1');
        $perPage = (int) $perPageText;
        $page = (int) $pageText;
        if (! preg_match('/^\d+$/', $perPageText) || $perPage < 1 || $perPage > 100 || ! preg_match('/^\d+$/', $pageText) || $page < 1 || ! ApiJson::safeInteger((float) ($page - 1) * $perPage)) {
            return ApiJson::response(['status' => false, 'message' => 'Use per_page from 1 to 100 and a positive page_no.'], 400);
        }
        try {
            $rows = $this->sentNotifications()->orderByDesc('started_at')->orderByDesc('id')->offset(($page - 1) * $perPage)->limit($perPage + 1)->get(self::NOTIFICATION_FIELDS);
        } catch (Throwable $e) {
            report($e);

            return ApiJson::response(['status' => false, 'message' => 'Failed to fetch notifications.'], 500);
        }
        $data = $rows->take($perPage)->map(fn ($n) => [
            'id' => (int) $n->id, 'title' => $n->title, 'body' => $n->message_text, 'message_html' => $n->message_html, 'image' => $n->image ?? '',
            'product_id' => $n->product_id === null ? null : (int) $n->product_id,
            'link' => $n->product_id === null ? '' : "https://capelinfosys.com/product/{$n->product_id}",
            'cta_text' => $n->cta_text ?? '', 'cta_link' => $n->cta_link ?? '', 'sent_at' => ApiJson::iso($n->started_at),
        ])->values()->all();

        return ApiJson::response(['status' => true, 'data' => $data, 'hasMore' => $rows->count() > $perPage]);
    }

    public function notification(string $notificationId): JsonResponse
    {
        $id = ApiJson::jsNumber($notificationId);
        if (! is_finite($id)) {
            return ApiJson::response(['success' => false, 'message' => 'Notification not found.'], 404);
        }
        $row = floor($id) === $id && abs($id) <= 2147483647 ? $this->sentNotifications()->where('id', (int) $id)->first(self::NOTIFICATION_FIELDS) : null;
        if (! $row) {
            return ApiJson::response(['success' => false, 'message' => 'Notification not found.'], 404);
        }

        return ApiJson::response(['success' => true, 'data' => [
            'id' => (int) $row->id, 'title' => $row->title, 'message_html' => $row->message_html, 'message_text' => $row->message_text, 'image' => $row->image,
            'product_id' => $row->product_id === null ? null : (int) $row->product_id, 'cta_text' => $row->cta_text, 'cta_link' => $row->cta_link,
            'started_at' => ApiJson::iso($row->started_at),
        ]]);
    }

    public function stats(Request $request, ?string $notificationId = null): JsonResponse
    {
        $body = ApiJson::body($request);
        $invalid = fn () => ApiJson::response(['success' => false, 'message' => 'Invalid request.'], 400);
        if (array_diff(array_keys($body), ['notification_id', 'id', 'delivered', 'failed', 'opened', 'pending', 'all_user']) !== []) {
            return ApiJson::response(['success' => false, 'message' => 'Unsupported notification stats field.'], 400);
        }
        $raw = $notificationId ?? $body['notification_id'] ?? $body['id'] ?? null;
        $id = $raw === null || is_array($raw) ? NAN : ApiJson::jsNumber($raw);
        if (! ApiJson::safeInteger($id) || $id <= 0) {
            return $invalid();
        }
        $notification = $id <= 2147483647 ? DB::table('notifications')->where('id', (int) $id)->whereNull('deletedAt')->first() : null;
        if (! $notification) {
            return ApiJson::response(['success' => false, 'message' => 'Notification not found.'], 404);
        }
        $reported = [];
        foreach (['delivered', 'failed', 'opened', 'pending', 'all_user'] as $field) {
            if (! array_key_exists($field, $body)) {
                continue;
            }
            $value = $body[$field] === null ? 0.0 : (is_array($body[$field]) ? (count($body[$field]) === 0 ? 0.0 : (count($body[$field]) === 1 && ! is_array(reset($body[$field])) ? ApiJson::jsNumber(reset($body[$field])) : NAN)) : ApiJson::jsNumber($body[$field]));
            if (! ApiJson::safeInteger($value) || $value < 0) {
                return $invalid();
            }
            $reported[$field] = (int) $value;
        }
        if (($reported['opened'] ?? 0) > 0 && ! in_array($notification->status, ['DRAFT', 'SCHEDULED', 'QUEUED', 'CANCELLED', 'PAUSED'], true)) {
            DB::table('notifications')->where('id', $notification->id)->whereNull('deletedAt')->whereColumn('opened', '<', 'all_user')
                ->update(['opened' => DB::raw('opened + 1'), 'updatedAt' => now()->format('Y-m-d H:i:s.v')]);
        }
        $updated = DB::table('notifications')->where('id', $notification->id)->first();

        return ApiJson::response(['success' => true, 'message' => 'Notification stats updated successfully', 'data' => [
            'notification_id' => (int) $updated->id, 'all_user' => (int) $updated->all_user, 'delivered' => (int) $updated->delivered,
            'failed' => (int) $updated->failed, 'opened' => (int) $updated->opened, 'pending' => (int) $updated->pending, 'status' => $updated->status,
        ]]);
    }
    private function appPolicy(Request $request, string $field, string $title): JsonResponse
    {
        try {
            $policy = PolicyContent::publicFor('user');
            $suffix = ['gu' => '_gu', 'hi' => '_hi'][$request->query('lang')] ?? null;
            $translated = $suffix ? ($policy[$field.$suffix] ?? '') : '';

            return ApiJson::response(['status' => true, 'data' => ($translated ?: ($policy[$field] ?? '')) ?: ''], 200, ['Cache-Control' => 'public, max-age=60']);
        } catch (Throwable $e) {
            report($e);

            return ApiJson::response(['status' => false, 'message' => 'Failed to fetch '.strtolower($title).'.'], 500);
        }
    }

    public function privacy(Request $request): JsonResponse
    {
        return $this->appPolicy($request, 'privacy_policy', 'Privacy Policy');
    }

    public function terms(Request $request): JsonResponse
    {
        return $this->appPolicy($request, 'terms_conditions', 'Terms and Conditions');
    }

    private function specificationValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $trimmed = trim($value);
        $lower = strtolower($trimmed);
        if (in_array($lower, ['true', 'false', 'null'], true)) {
            return ['true' => true, 'false' => false, 'null' => null][$lower];
        }
        if ((str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) || (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']'))) {
            $decoded = json_decode($trimmed);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        }

        return $value;
    }

    public function specifications(Request $request): JsonResponse
    {
        $key = $request->query('key');
        $rows = DB::table('app_specifications')->whereNull('deletedAt')->orderBy('sortOrder')->orderBy('id');
        $headers = ['Cache-Control' => 'no-store'];
        if (is_string($key) && $key !== '') {
            $spec = $rows->where('key', trim($key))->first(['key', 'value']);
            if (! $spec) {
                return ApiJson::response(['success' => false, 'message' => 'Specification not found for key: '.trim($key)], 404);
            }

            return ApiJson::response(['success' => true, 'data' => [$spec->key => $this->specificationValue($spec->value)]], 200, $headers);
        }
        $data = [];
        foreach ($rows->get(['key', 'value']) as $spec) {
            $data[$spec->key] = $this->specificationValue($spec->value);
        }

        return ApiJson::response(['success' => true, 'data' => (object) $data], 200, $headers);
    }

}
