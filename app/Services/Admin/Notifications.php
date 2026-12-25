<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Firebase\Messaging;
use App\Services\GoogleDrive\DriveClient;
use App\Support\SafeHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

final class Notifications
{
    public const EDITABLE = ['DRAFT', 'SCHEDULED', 'QUEUED', 'CANCELLED', 'PAUSED'];

    public const FILTERS = ['all' => 'All Notifications', 'DRAFT' => 'Draft', 'SCHEDULED' => 'Scheduled', 'COMPLETED' => 'Completed', 'FAILED' => 'Failed'];

    public const SORTS = ['id', 'title', 'status', 'scheduled_at', 'delivered', 'failed'];

    private const IMAGE_TYPES = ['image/png' => ['png', "\x89PNG"], 'image/jpeg' => ['jpg', "\xFF\xD8\xFF"], 'image/webp' => ['webp', 'RIFF']];

    public static function editable(?PushNotification $item): bool
    {
        return ! $item || (! $item->started_at && in_array($item->status, self::EDITABLE, true));
    }

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $query = PushNotification::query()
            ->when(trim($search) !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes(trim($search), '\\%_').'%'))
            ->when($status !== 'all' && $status !== '', fn ($q) => $status === 'FAILED' ? $q->whereIn('status', ['FAILED', 'PARTIALLY_FAILED']) : $q->where('status', $status));
        $total = (clone $query)->count();
        $rows = $query->orderByDesc('id')->forPage($page, $perPage)->get()->map(fn (PushNotification $item) => self::settle($item));
        $names = Product::whereIn('id', $rows->pluck('product_id')->filter()->unique())->pluck('name', 'id');
        $rows->each(fn (PushNotification $item) => $item->setAttribute('product_name', $names[$item->product_id] ?? null));
        $rows = $rows->sort(function (PushNotification $a, PushNotification $b) use ($sort, $direction) {
            $field = in_array($sort, self::SORTS, true) ? $sort : 'id';
            $left = $field === 'scheduled_at' ? ($a->scheduled_at?->getTimestampMs() ?? 0) : $a->getAttribute($field);
            $right = $field === 'scheduled_at' ? ($b->scheduled_at?->getTimestampMs() ?? 0) : $b->getAttribute($field);
            if ($left === $right) {
                return 0;
            }
            if ($left === null) {
                return 1;
            }
            if ($right === null) {
                return -1;
            }
            $order = is_string($left) ? strcmp($left, $right) : $left <=> $right;

            return $direction === 'asc' ? $order : -$order;
        })->values();
        $counts = PushNotification::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($count) => (int) $count)->all();

        return ['rows' => $rows, 'total' => $total, 'totalPages' => max(1, (int) ceil($total / $perPage)), 'counts' => $counts];
    }

    public static function settle(PushNotification $item): PushNotification
    {
        if (! $item->started_at || ! in_array($item->status, ['PROCESSING', 'QUEUED'], true)) {
            return $item;
        }
        if ((int) $item->pending === 0 && $item->delivered + $item->failed > 0) {
            $final = $item->failed > 0 ? ($item->delivered > 0 ? 'PARTIALLY_FAILED' : 'FAILED') : 'COMPLETED';
            $completed = $item->completed_at ?? now();
            PushNotification::whereKey($item->id)->whereIn('status', ['PROCESSING', 'QUEUED'])
                ->update(['status' => $final, 'completed_at' => $completed->format('Y-m-d H:i:s.v'), 'worker_id' => null, 'locked_until' => null]);
            $item->status = $final;
            $item->completed_at = $completed;
        }

        return $item;
    }

    public static function find(int $id): PushNotification
    {
        $item = PushNotification::find($id) ?? throw new AdminError('Notification not found.');
        $item = self::settle($item);
        $item->setAttribute('product_name', $item->product_id ? Product::whereKey($item->product_id)->value('name') : null);

        return $item;
    }

    public static function apiOrigin(): string
    {
        return rtrim((string) (config('capel.api_url') ?: url('/')), '/');
    }

    public static function ctaLink(string $type, ?int $productId, ?int $categoryId, string $custom): string
    {
        return match ($type) {
            'product' => $productId ? self::apiOrigin()."/api/app/products/{$productId}" : '',
            'category' => $categoryId ? self::apiOrigin()."/api/app/products/category_id={$categoryId}" : '',
            'custom' => trim($custom),
            default => '',
        };
    }

    public static function parseCta(?string $link): array
    {
        $link = (string) $link;
        if ($link === '') {
            return ['', null];
        }
        if (preg_match('#/api/app/products/([1-9]\d*)$#', $link, $match)) {
            return ['product', (int) $match[1]];
        }
        if (preg_match('#/api/app/products/category_id=([1-9]\d*)$#', $link, $match)) {
            return ['category', (int) $match[1]];
        }

        return ['custom', null];
    }

    public static function content(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $length = mb_strlen($title);
        if ($length < 2 || $length > 150) {
            throw new AdminError($length === 0 ? 'Title is required.' : ($length < 2 ? 'Title must be at least 2 characters.' : 'Title cannot exceed 150 characters.'), 'title');
        }
        $html = SafeHtml::clean((string) ($input['message_html'] ?? ''));
        $text = SafeHtml::text($html);
        if ($text === '' || mb_strlen($text) > 5000) {
            throw new AdminError('Message must contain 1 to 5000 text characters.', 'message');
        }
        $ctaText = trim((string) ($input['cta_text'] ?? '')) ?: null;
        $ctaLink = trim((string) ($input['cta_link'] ?? '')) ?: null;
        if (($ctaText !== null) !== ($ctaLink !== null)) {
            throw new AdminError('Button text and button link must be provided together.', 'cta_text');
        }
        if ($ctaText !== null && mb_strlen($ctaText) > 40) {
            throw new AdminError('Button text cannot exceed 40 characters.', 'cta_text');
        }
        if ($ctaLink !== null && (mb_strlen($ctaLink) > 500 || ! filter_var($ctaLink, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $ctaLink))) {
            throw new AdminError('Button link must be a valid http or https URL.', 'cta_link');
        }

        return ['title' => $title, 'message_html' => $html, 'message_text' => $text, 'product_id' => $input['product_id'] ?? null, 'cta_text' => $ctaText, 'cta_link' => $ctaLink];
    }

    private static function requireFirebase(): void
    {
        if ($issue = Messaging::issue()) {
            throw new AdminError($issue);
        }
    }

    private static function validProduct(?int $productId): void
    {
        if ($productId !== null && ! Product::where('status', 1)->whereKey($productId)->exists()) {
            throw new AdminError('Please select an active product.');
        }
    }

    public static function storeImage(UploadedFile $file): string
    {
        $mime = $file->getMimeType();
        $path = $file->getRealPath();
        $head = $path ? (string) file_get_contents($path, false, null, 0, 12) : '';
        [$extension, $signature] = self::IMAGE_TYPES[$mime] ?? [null, null];
        if (! $extension) {
            throw new AdminError('Upload a PNG, JPEG or WebP image up to 4 MB.', 'image');
        }
        if ($file->getSize() < 1 || $file->getSize() > 4 * 1024 * 1024 || ! str_starts_with($head, $signature)) {
            throw new AdminError('Image file is invalid or exceeds 4 MB.', 'image');
        }
        if ($mime === 'image/webp' && substr($head, 8, 4) !== 'WEBP') {
            throw new AdminError('Image file is invalid.', 'image');
        }
        $folder = config('capel.uploads_path').DIRECTORY_SEPARATOR.'notifications';
        File::ensureDirectoryExists($folder);
        $name = Str::uuid().".{$extension}";
        File::copy($path, $folder.DIRECTORY_SEPARATOR.$name);

        return "/api/uploads/notifications/{$name}";
    }

    public static function isLocal(?string $image): bool
    {
        return (bool) preg_match('#^(?:/api)?/uploads/notifications/#', (string) $image);
    }

    public static function localFile(string $image): string
    {
        return config('capel.uploads_path').DIRECTORY_SEPARATOR.'notifications'.DIRECTORY_SEPARATOR.basename($image);
    }

    public static function removeImage(?string $image): void
    {
        if (self::isLocal($image)) {
            File::delete(self::localFile($image));
        } elseif (preg_match('#^(?:/api)?/google-drive/notification-images/([A-Za-z0-9_-]+)#', (string) $image, $match)) {
            rescue(fn () => app(DriveClient::class)->delete($match[1], 'notification'), report: false);
        }
    }

    public static function create(User $actor, array $input, string $key, ?UploadedFile $image): PushNotification
    {
        self::requireFirebase();
        $content = self::content($input);
        $hash = hash('sha256', $actor->id.':'.strtolower($key));
        $existing = PushNotification::withTrashed()->where('idempotency_hash', $hash)->first();
        if ($existing) {
            if ($existing->trashed()) {
                throw new AdminError('This request was already used. Start a new notification.');
            }

            return $existing;
        }
        self::validProduct($content['product_id']);
        $stored = $image ? self::storeImage($image) : null;
        try {
            $notification = PushNotification::create($content + ['image' => $stored, 'idempotency_key' => $key, 'idempotency_hash' => $hash, 'status' => 'DRAFT', 'send_mode' => 'DRAFT']);
        } catch (Throwable $e) {
            self::removeImage($stored);
            throw $e;
        }
        self::audit($actor, $notification, 'CREATE', 'Created notification draft');

        return $notification;
    }

    public static function update(User $actor, int $id, array $input, ?UploadedFile $image, bool $removeImage): PushNotification
    {
        self::requireFirebase();
        $old = PushNotification::find($id) ?? throw new AdminError('Notification not found.');
        if (! self::editable($old)) {
            throw new AdminError('This notification has already started and cannot be changed.');
        }
        $content = self::content($input);
        if ($content['product_id'] !== $old->product_id) {
            self::validProduct($content['product_id']);
        }
        $stored = $image ? self::storeImage($image) : ($removeImage ? null : $old->image);
        try {
            $old->update($content + ['image' => $stored, 'status' => 'DRAFT', 'send_mode' => 'DRAFT', 'scheduled_at' => null, 'last_error' => null]);
        } catch (Throwable $e) {
            if ($image) {
                self::removeImage($stored);
            }
            throw $e;
        }
        if (($image || $removeImage) && self::isLocal($old->getOriginal('image')) && $old->getOriginal('image') !== $stored) {
            File::delete(self::localFile($old->getOriginal('image')));
        }
        self::audit($actor, $old, 'UPDATE', 'Updated notification and returned it to draft');

        return $old;
    }

    public static function scheduleTime(string $value): Carbon
    {
        $time = rescue(fn () => Carbon::createFromFormat('Y-m-d\TH:i', trim($value), 'Asia/Kolkata'), null, false);
        if (! $time || $time->format('Y-m-d\TH:i') !== trim($value) || $time->lte(now())) {
            throw new AdminError('Choose a future schedule time.', 'date');
        }

        return $time->utc();
    }

    public static function dispatch(User $actor, int $id, ?Carbon $scheduledAt): string
    {
        self::requireFirebase();
        $old = PushNotification::find($id) ?? throw new AdminError('Notification not found.');
        $target = $scheduledAt ? 'SCHEDULED' : 'QUEUED';
        if ($old->status === $target && ! $scheduledAt) {
            return 'Notification already queued';
        }
        if ($old->status !== 'PAUSED' && ! self::editable($old)) {
            throw new AdminError('This notification has already started and cannot be changed.');
        }
        $old->update(['status' => $target, 'send_mode' => $scheduledAt ? 'SCHEDULE' : 'NOW', 'scheduled_at' => $scheduledAt?->format('Y-m-d H:i:s.v'), 'last_error' => null, 'completed_at' => null]);
        self::audit($actor, $old, 'UPDATE', $scheduledAt ? 'Scheduled notification' : 'Queued notification for sending');

        return $scheduledAt ? 'Notification scheduled' : 'Notification queued for sending';
    }

    public static function cancel(User $actor, int $id): string
    {
        $old = PushNotification::find($id) ?? throw new AdminError('Notification not found.');
        if ($old->started_at || ! in_array($old->status, ['DRAFT', 'SCHEDULED', 'QUEUED', 'PAUSED', 'CANCELLED'], true)) {
            throw new AdminError('Sending has already started; cancellation is unavailable.');
        }
        $old->update(['status' => 'CANCELLED', 'scheduled_at' => null]);
        self::audit($actor, $old, 'UPDATE', 'Cancelled notification');

        return 'Notification cancelled';
    }

    public static function delete(User $actor, int $id): string
    {
        $old = PushNotification::find($id) ?? throw new AdminError('Notification not found.');
        if (in_array($old->status, ['PROCESSING', 'QUEUED', 'SCHEDULED'], true)) {
            throw new AdminError('Cancel this notification before deleting it.');
        }
        $old->delete();
        self::audit($actor, $old, 'DELETE', 'Soft deleted notification');

        return 'Notification deleted successfully.';
    }

    public static function productOptions(): array
    {
        return Product::query()->where('status', 1)->with('business:id,name')->orderBy('name')->orderBy('id')->get(['id', 'name', 'business_id'])
            ->mapWithKeys(fn (Product $product) => [$product->id => $product->business?->name ? "{$product->name} ({$product->business->name})" : $product->name])->all();
    }

    public static function categoryOptions(): array
    {
        return Category::where('status', 1)->orderBy('name')->orderBy('id')->pluck('name', 'id')->all();
    }

    private static function audit(User $actor, PushNotification $notification, string $action, string $description): void
    {
        ActivityLogger::log($action, 'Notifications', $notification->id, $description, $actor->name, newData: ['title' => $notification->title, 'status' => $notification->status], userId: $actor->id);
    }

    public static function ist(?Carbon $time): string
    {
        return $time ? $time->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '-';
    }
}
