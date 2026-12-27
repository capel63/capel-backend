<?php

namespace App\Services\Admin;

use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\SiteLogo;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Mailer;
use App\Support\SafeHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class Campaigns
{
    public const STATUSES = ['scheduled', 'sending', 'completed', 'failed', 'interrupted', 'cancelled'];

    public const SORTS = ['id', 'subject', 'status', 'createdAt'];

    public const MAX_IMAGES = 6;

    private const EMAIL = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/';

    private const IMAGE_TYPES = ["\x89PNG" => 'png', "\xFF\xD8\xFF" => 'jpg'];

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage = 10): array
    {
        $search = mb_substr(trim($search), 0, 150);
        $direction = $direction === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'createdAt';
        $query = EmailCampaign::query()
            ->when($search !== '', fn ($q) => $q->where('subject', 'like', '%'.addcslashes($search, '\\%_').'%'))
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status));
        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $totalPages);
        $counts = EmailCampaign::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($count) => (int) $count)->all();

        return [
            'rows' => $query->orderBy($sort, $direction)->orderBy('id', $direction)->forPage($page, $perPage)
                ->get(['id', 'subject', 'status', 'total', 'sent', 'failed', 'scheduled_at', 'createdAt', 'created_by_name']),
            'total' => $total,
            'totalPages' => $totalPages,
            'page' => $page,
            'registeredTotal' => array_sum($counts),
            'counts' => $counts,
        ];
    }

    public static function read(array $input): array
    {
        $subject = trim((string) ($input['subject'] ?? ''));
        $heading = trim((string) ($input['heading'] ?? ''));
        $buttonText = trim((string) ($input['buttonText'] ?? ''));
        $buttonUrl = trim((string) ($input['buttonUrl'] ?? ''));
        $length = mb_strlen($subject);
        if ($length < 3 || $length > 150) {
            throw new AdminError('Subject must be 3 to 150 characters.', 'subject');
        }
        if (mb_strlen($heading) > 150) {
            throw new AdminError('Heading cannot exceed 150 characters.');
        }
        $body = SafeHtml::campaign((string) ($input['bodyHtml'] ?? ''));
        $images = self::countImages($body);
        if (self::plain($body) === '' && ! $images) {
            throw new AdminError('Message is required.', 'bodyHtml');
        }
        if (strlen($body) > 100000) {
            throw new AdminError('Message is too long.', 'bodyHtml');
        }
        if ($images > self::MAX_IMAGES) {
            throw new AdminError('A message can contain up to '.self::MAX_IMAGES.' images.', 'bodyHtml');
        }
        if (($buttonText !== '') !== ($buttonUrl !== '')) {
            throw new AdminError('Enter both button text and a button link, or leave both blank.', 'button');
        }
        if (mb_strlen($buttonText) > 40) {
            throw new AdminError('Button text cannot exceed 40 characters.', 'button');
        }
        if ($buttonUrl !== '' && (mb_strlen($buttonUrl) > 500 || ! preg_match('#^https?://\S+$#i', $buttonUrl))) {
            throw new AdminError('Enter a valid http or https URL.', 'button');
        }

        return ['subject' => $subject, 'heading' => $heading ?: null, 'body_html' => $body, 'button_text' => $buttonText ?: null, 'button_url' => $buttonUrl ?: null];
    }

    public static function plain(string $html): string
    {
        return trim(str_replace('&nbsp;', ' ', preg_replace('/<[^>]*>/', '', $html)));
    }

    public static function countImages(string $html): int
    {
        return preg_match_all('/<img\b/', $html);
    }

    public static function storeImage(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        $head = $path ? (string) file_get_contents($path, false, null, 0, 4) : '';
        $extension = collect(self::IMAGE_TYPES)->first(fn ($ext, $signature) => str_starts_with($head, $signature));
        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw new AdminError('Upload a PNG or JPEG image.');
        }
        if (! $extension || $file->getSize() < 1 || $file->getSize() > 2 * 1024 * 1024 || ($mime === 'image/png') !== ($extension === 'png')) {
            throw new AdminError('Image file is invalid or exceeds 2 MB.');
        }
        $folder = config('capel.uploads_path').DIRECTORY_SEPARATOR.'campaigns';
        File::ensureDirectoryExists($folder);
        $name = Str::uuid().'.'.$extension;
        File::copy($path, $folder.DIRECTORY_SEPARATOR.$name);

        return "/uploads/campaigns/{$name}";
    }

    public static function imageFile(string $name): string
    {
        return config('capel.uploads_path').DIRECTORY_SEPARATOR.'campaigns'.DIRECTORY_SEPARATOR.basename($name);
    }

    public static function preview(array $campaign): string
    {
        return view('mail.campaign', [
            'campaign' => $campaign,
            'logo' => self::activeLogoUrl(),
            'logoHeight' => 43,
            'supportEmail' => config('mail.from.address') ?: 'info@capelinfosys.com',
            'unsubscribeUrl' => config('capel.website_url').'/unsubscribe',
            'year' => now('Asia/Kolkata')->year,
            'embed' => null,
        ])->render();
    }

    private static function activeLogoUrl(): string
    {
        $image = (string) SiteLogo::where('status', 1)->orderByDesc('updatedAt')->orderByDesc('id')->value('image');

        return preg_match('/\.(png|jpe?g)$/i', $image) ? $image : '/assets/img/logo.png';
    }

    public static function sendTest(array $campaign, string $to): string
    {
        $to = mb_strtolower(trim($to));
        if (! preg_match(self::EMAIL, $to) || mb_strlen($to) > 150) {
            throw new AdminError('Please enter a valid email address.');
        }
        if (! Mailer::configured()) {
            throw new AdminError('Email is not set up. Add the MAIL_ settings to the .env file.');
        }
        try {
            Mailer::send(new CampaignMail(['subject' => "[Test] {$campaign['subject']}"] + $campaign, $to));
        } catch (Throwable $e) {
            report($e);
            throw new AdminError('The test email could not be sent. Check the mail settings and try again.');
        }

        return 'Test email sent.';
    }

    public static function scheduleTime(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $time = rescue(fn () => Carbon::createFromFormat('Y-m-d\TH:i', $value, 'Asia/Kolkata'), null, false);
        if (! $time || $time->format('Y-m-d\TH:i') !== $value) {
            throw new AdminError('Enter a valid date and time.');
        }
        if ($time->lt(now()->addMinute())) {
            throw new AdminError('Choose a time at least one minute from now.');
        }
        if ($time->gt(now()->addDays(365))) {
            throw new AdminError('Choose a time within the next year.');
        }

        return $time->utc();
    }

    public static function create(User $actor, array $campaign, ?Carbon $scheduledAt): EmailCampaign
    {
        if (! Mailer::configured()) {
            throw new AdminError('Email is not set up. Add the MAIL_ settings to the .env file.');
        }
        if (! $scheduledAt && EmailCampaign::where('status', 'sending')->exists()) {
            throw new AdminError('Another campaign is still being sent. Please wait for it to finish.');
        }
        $total = Subscriber::count();
        if (! $total) {
            throw new AdminError('There are no subscribers yet.');
        }
        $created = EmailCampaign::create($campaign + [
            'total' => $total, 'sent' => 0, 'failed' => 0, 'status' => $scheduledAt ? 'scheduled' : 'sending',
            'scheduled_at' => $scheduledAt?->format('Y-m-d H:i:s.v'), 'created_by_name' => mb_substr((string) $actor->name, 0, 100) ?: null,
        ]);
        $subject = mb_substr($campaign['subject'], 0, 100);
        ActivityLogger::log('CREATE', 'Subscribers', $created->id, $scheduledAt
            ? "Scheduled email campaign \"{$subject}\" for ".$scheduledAt->format('Y-m-d\TH:i:s.v\Z')
            : "Started email campaign \"{$subject}\" for {$total} subscribers", $actor->name, userId: $actor->id);

        return $created;
    }

    public static function cancel(User $actor, int $id): string
    {
        if (! EmailCampaign::whereKey($id)->where('status', 'scheduled')->update(['status' => 'cancelled', 'completed_at' => now()->format('Y-m-d H:i:s.v')])) {
            throw new AdminError('This campaign can no longer be cancelled.');
        }
        ActivityLogger::log('UPDATE', 'Subscribers', $id, 'Cancelled scheduled email campaign', $actor->name, userId: $actor->id);

        return 'Scheduled campaign cancelled.';
    }

    public static function fields(EmailCampaign $campaign): array
    {
        return ['subject' => $campaign->subject, 'heading' => $campaign->heading, 'body_html' => $campaign->body_html, 'button_text' => $campaign->button_text, 'button_url' => $campaign->button_url];
    }

    public static function ist(?Carbon $time): string
    {
        return $time ? $time->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '-';
    }

    public static function duration(Carbon $from, Carbon $to): string
    {
        $seconds = max(0, (int) round($to->getTimestampMs() / 1000 - $from->getTimestampMs() / 1000));
        if ($seconds < 60) {
            return "{$seconds} sec";
        }
        $minutes = intdiv($seconds, 60);

        return $minutes < 60 ? "{$minutes} min ".($seconds % 60).' sec' : intdiv($minutes, 60).' hr '.($minutes % 60).' min';
    }

    public static function run(?int $max = null): int
    {
        $lock = Cache::lock('email-campaigns', 6 * 3600);
        if (! $lock->get()) {
            return 0;
        }
        $done = 0;
        try {
            foreach (EmailCampaign::where('status', 'sending')->pluck('id') as $id) {
                if (Cache::has("email-campaign:{$id}:started")) {
                    EmailCampaign::whereKey($id)->where('status', 'sending')->update(['status' => 'interrupted', 'completed_at' => now()->format('Y-m-d H:i:s.v')]);
                }
            }
            while ($max === null || $done < $max) {
                $campaign = self::next();
                if (! $campaign) {
                    break;
                }
                self::deliver($campaign);
                $done++;
            }
        } finally {
            $lock->release();
        }

        return $done;
    }

    private static function next(): ?EmailCampaign
    {
        $waiting = EmailCampaign::where('status', 'sending')->orderBy('id')->first();
        if ($waiting) {
            return $waiting;
        }
        while ($due = EmailCampaign::where('status', 'scheduled')->where('scheduled_at', '<=', now()->format('Y-m-d H:i:s.v'))->orderBy('scheduled_at')->orderBy('id')->first()) {
            $total = Subscriber::count();
            $claimed = EmailCampaign::whereKey($due->id)->where('status', 'scheduled')->update($total
                ? ['status' => 'sending', 'total' => $total]
                : ['status' => 'failed', 'total' => 0, 'completed_at' => now()->format('Y-m-d H:i:s.v')]);
            if ($claimed && $total) {
                return $due->fresh();
            }
        }

        return null;
    }

    private static function deliver(EmailCampaign $campaign): void
    {
        Cache::put("email-campaign:{$campaign->id}:started", true, now()->addDays(30));
        $fields = self::fields($campaign);
        $delay = max(0, (int) config('capel.campaign_delay_ms', 200));
        [$sent, $failed, $sinceSave, $status, $after] = [0, 0, 0, 'completed', 0];
        try {
            while ($status !== 'failed') {
                $batch = Subscriber::where('id', '>', $after)->orderBy('id')->limit(50)->get(['id', 'email']);
                if ($batch->isEmpty()) {
                    break;
                }
                $after = $batch->last()->id;
                foreach ($batch as $subscriber) {
                    try {
                        Mail::send(new CampaignMail($fields, $subscriber->email));
                        $sent++;
                    } catch (Throwable $e) {
                        $failed++;
                        logger()->error('campaign email error', ['subscriber' => $subscriber->id, 'error' => $e->getMessage()]);
                        if ($e->getCode() === 535 || str_contains(strtolower($e->getMessage()), 'authenticat')) {
                            $status = 'failed';
                            break;
                        }
                    }
                    if (++$sinceSave >= 10) {
                        $sinceSave = 0;
                        EmailCampaign::whereKey($campaign->id)->update(['sent' => $sent, 'failed' => $failed]);
                    }
                    if ($delay) {
                        usleep($delay * 1000);
                    }
                }
            }
        } catch (Throwable $e) {
            report($e);
            $status = 'failed';
        } finally {
            EmailCampaign::whereKey($campaign->id)->update(['status' => $status, 'sent' => $sent, 'failed' => $failed, 'completed_at' => now()->format('Y-m-d H:i:s.v')]);
            Cache::forget("email-campaign:{$campaign->id}:started");
        }
    }
}
