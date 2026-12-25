<?php

namespace App\Services\Firebase;

use App\Models\ActivityLog;
use App\Models\FcmToken;
use App\Models\PushNotification;
use App\Services\Admin\Notifications;
use App\Services\GoogleDrive\DriveClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class NotificationQueue
{
    private const LEASE_SECONDS = 600;

    private const INVALID_TOKEN = ['messaging/invalid-registration-token', 'messaging/registration-token-not-registered', 'messaging/invalid-argument'];

    private const LABELS = [
        'messaging/invalid-registration-token' => 'Invalid device token',
        'messaging/registration-token-not-registered' => 'Device token is no longer registered',
        'messaging/invalid-argument' => 'Firebase rejected the notification request',
        'messaging/invalid-payload' => 'Firebase rejected the notification payload',
        'messaging/payload-size-limit-exceeded' => 'Notification exceeded the Firebase size limit',
        'messaging/mismatched-credential' => 'Device token belongs to another Firebase project',
        'messaging/authentication-error' => 'Firebase authentication failed',
        'app/invalid-credential' => 'Firebase service account credentials were rejected',
        'messaging/third-party-auth-error' => 'Push provider authentication failed',
        'messaging/invalid-apns-credentials' => 'Apple Push credentials were rejected',
        'messaging/quota-exceeded' => 'Firebase sending quota exceeded',
        'messaging/server-unavailable' => 'Firebase messaging was unavailable',
        'messaging/internal-error' => 'Firebase reported an internal error',
        'app/network-error' => 'Network error contacting Firebase',
        'app/network-timeout' => 'Network timeout contacting Firebase',
    ];

    public function __construct(private readonly Messaging $messaging, private readonly DriveClient $drive) {}

    public function run(): int
    {
        if (! Messaging::configured()) {
            return 0;
        }
        $lock = Cache::lock('push-notifications', self::LEASE_SECONDS);
        if (! $lock->get()) {
            return 0;
        }
        try {
            $ids = $this->due()->orderBy('id')->limit(20)->pluck('id');
            foreach ($ids as $id) {
                $this->process($id);
            }

            return $ids->count();
        } finally {
            $lock->release();
        }
    }

    private function due()
    {
        $now = now()->format('Y-m-d H:i:s.v');

        return PushNotification::query()->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('status', 'QUEUED')->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<=', $now)))
            ->orWhere(fn ($q) => $q->where('status', 'SCHEDULED')->where('scheduled_at', '<=', $now))
            ->orWhere(fn ($q) => $q->where('status', 'PROCESSING')->where('locked_until', '<=', $now)));
    }

    private function audit(PushNotification $notification, string $status, string $description): void
    {
        ActivityLog::create(['user_name' => 'System', 'action' => 'STATUS_CHANGE', 'module' => 'Notifications', 'record_id' => $notification->id, 'description' => $description, 'new_data' => ['status' => $status]]);
    }

    private function stamp(int $seconds = 0): string
    {
        return now()->addSeconds($seconds)->format('Y-m-d H:i:s.v');
    }

    private function process(int $id): void
    {
        $worker = (string) Str::uuid();
        $notification = DB::transaction(function () use ($id, $worker) {
            if (! $this->due()->whereKey($id)->update(['status' => 'PROCESSING', 'worker_id' => $worker, 'locked_until' => $this->stamp(self::LEASE_SECONDS)])) {
                return null;
            }
            $item = PushNotification::find($id);
            if (! $item->started_at) {
                $item->update(['started_at' => $this->stamp(), 'last_error' => null]);
                $this->audit($item, 'PROCESSING', 'Started notification broadcast');
            }

            return $item;
        });
        if (! $notification) {
            return;
        }
        $this->moveImage($notification);
        $owned = fn () => PushNotification::whereKey($id)->where('worker_id', $worker)->where('status', 'PROCESSING');
        try {
            $devices = FcmToken::query()->orderBy('id')->get(['id', 'fcm_token']);
            $total = $devices->count();
            $owned()->update(['all_user' => $total, 'pending' => $total, 'recipients_at' => $this->stamp()]);
            if ($total === 0) {
                $owned()->update(['status' => 'COMPLETED', 'last_error' => null, 'completed_at' => $this->stamp(), 'pending' => 0, 'worker_id' => null, 'locked_until' => null]);

                return;
            }
            [$delivered, $failed, $failures] = [0, 0, []];
            foreach ($devices->chunk(500) as $chunk) {
                if (! $owned()->update(['locked_until' => $this->stamp(self::LEASE_SECONDS)])) {
                    return;
                }
                $chunk = $chunk->values();
                try {
                    $results = $this->messaging->send($notification, $chunk->pluck('fcm_token')->all());
                } catch (Throwable) {
                    $results = array_fill(0, $chunk->count(), ['success' => false, 'code' => null]);
                }
                foreach ($chunk as $index => $device) {
                    $result = $results[$index] ?? null;
                    if ($result && $result['success']) {
                        $delivered++;

                        continue;
                    }
                    $failed++;
                    $reason = ! $result ? 'Firebase returned no delivery result' : (self::LABELS[$result['code']] ?? 'Delivery failed without a specific provider reason');
                    $failures[$reason] = ($failures[$reason] ?? 0) + 1;
                    if ($result && in_array($result['code'], self::INVALID_TOKEN, true)) {
                        FcmToken::whereKey($device->id)->update(['deletedAt' => $this->stamp()]);
                    }
                }
            }
            $final = $failed > 0 ? ($delivered > 0 ? 'PARTIALLY_FAILED' : 'FAILED') : 'COMPLETED';
            DB::transaction(function () use ($owned, $delivered, $failed, $total, $final, $failures, $notification) {
                $updated = $owned()->update([
                    'delivered' => $delivered, 'failed' => $failed, 'pending' => max(0, $total - $delivered - $failed), 'status' => $final,
                    'last_error' => $this->summary($failures), 'completed_at' => $this->stamp(), 'worker_id' => null, 'locked_until' => null,
                ]);
                if ($updated) {
                    $this->audit($notification, $final, 'Completed notification broadcast');
                }
            });
        } catch (Throwable $e) {
            report($e);
            $owned()->update(['status' => 'QUEUED', 'worker_id' => null, 'locked_until' => $this->stamp(60), 'last_error' => 'Processing interrupted; retry scheduled.']);
        }
    }

    private function moveImage(PushNotification $notification): void
    {
        $image = trim((string) $notification->image);
        if (! Notifications::isLocal($image)) {
            return;
        }
        $extension = strtolower(pathinfo($image, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'][$extension] ?? null;
        $file = Notifications::localFile($image);
        if (! $mime || ! is_file($file)) {
            return;
        }
        try {
            $id = $this->drive->uploadImage((string) file_get_contents($file), $mime, $extension === 'jpeg' ? 'jpg' : $extension, 'Notification', 'notification');
            $url = "/api/google-drive/notification-images/{$id}";
            PushNotification::whereKey($notification->id)->update(['image' => $url]);
            $notification->image = $url;
            File::delete($file);
        } catch (Throwable $e) {
            logger()->warning('Notification image upload to Google Drive failed', ['notification' => $notification->id, 'error' => $e->getMessage()]);
        }
    }

    private function summary(array $failures): ?string
    {
        if (! $failures) {
            return null;
        }
        arsort($failures);
        $lines = [];
        foreach (array_slice($failures, 0, 5, true) as $reason => $count) {
            $lines[] = "{$reason} ({$count})";
        }
        $remaining = array_sum(array_slice($failures, 5));
        if ($remaining) {
            $lines[] = "Other delivery failures ({$remaining})";
        }

        return implode("\n", $lines);
    }
}
