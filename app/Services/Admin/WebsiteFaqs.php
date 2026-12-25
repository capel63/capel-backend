<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Models\WebsiteFaq;
use App\Services\ActivityLogger;
use App\Support\SafeHtml;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WebsiteFaqs
{
    public const SORTS = ['id', 'question', 'status', 'sortOrder'];

    private const MAX_SORT = 2147483647;

    private const FIELDS = ['id', 'question', 'answer_html', 'question_gu', 'answer_html_gu', 'question_hi', 'answer_html_hi', 'sortOrder', 'status', 'createdAt', 'updatedAt'];

    public static function page(string $search, string $sort, string $direction, int $page, int $perPage): array
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'sortOrder';
        $query = WebsiteFaq::query()->when($search !== '', fn ($q) => $q->where(function ($q) use ($search, $like) {
            foreach (['question', 'answer_html', 'question_gu', 'answer_html_gu', 'question_hi', 'answer_html_hi'] as $column) {
                $q->orWhere($column, 'like', $like);
            }
            if (preg_match('/^\d+$/', $search) && (int) $search >= 1 && (int) $search <= self::MAX_SORT) {
                $q->orWhere('sortOrder', (int) $search);
            }
        }));
        $total = (clone $query)->count();
        $count = WebsiteFaq::count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $rows = $query->orderBy($sort, $direction === 'desc' ? 'desc' : 'asc')->when($sort !== 'id', fn ($q) => $q->orderBy('id'))->forPage($page, $perPage)->get();

        return ['rows' => $rows, 'total' => $total, 'count' => $count, 'nextSortOrder' => $count + 1, 'page' => $page, 'totalPages' => $totalPages];
    }

    public static function text(string $html): string
    {
        return trim(str_replace('&nbsp;', ' ', strip_tags($html)));
    }

    public static function save(User $actor, ?int $id, array $input): WebsiteFaq
    {
        $question = trim((string) ($input['question'] ?? ''));
        if ($question === '' || mb_strlen($question) > 500) {
            throw new AdminError('Question is required and cannot exceed 500 characters.');
        }
        $answer = trim(SafeHtml::clean((string) ($input['answer_html'] ?? ''), true));
        $answerText = self::text($answer);
        if ($answerText === '' || mb_strlen($answerText) > 10000) {
            throw new AdminError('Answer is required and cannot exceed 10000 text characters.');
        }
        $status = (int) ($input['status'] ?? 1);
        if (! in_array($status, [0, 1], true)) {
            throw new AdminError('Invalid FAQ status.');
        }
        $translations = [];
        foreach (['gu', 'hi'] as $lang) {
            $title = trim((string) ($input["question_{$lang}"] ?? ''));
            if (mb_strlen($title) > 500) {
                throw new AdminError('Question is required and cannot exceed 500 characters.');
            }
            $translations["question_{$lang}"] = $title !== '' ? $title : null;
            $html = trim(SafeHtml::clean((string) ($input["answer_html_{$lang}"] ?? ''), true));
            if (mb_strlen(self::text($html)) > 10000) {
                throw new AdminError('Answer is required and cannot exceed 10000 text characters.');
            }
            $translations["answer_html_{$lang}"] = self::text($html) !== '' ? $html : null;
        }

        return DB::transaction(function () use ($actor, $id, $input, $question, $answer, $status, $translations) {
            $existing = $id ? WebsiteFaq::lockForUpdate()->find($id) ?? throw new AdminError('FAQ not found.') : null;
            $ordered = self::ordered();
            $position = $ordered->count() + 1;
            if ($existing) {
                $requested = (int) ($input['sortOrder'] ?? $existing->sortOrder);
                if ($requested < 1 || $requested > $ordered->count()) {
                    throw new AdminError("Sort Order must be between 1 and {$ordered->count()}.");
                }
                $position = $requested;
            }
            $old = $existing ? self::audit($existing) : null;
            $fields = ['question' => $question, 'answer_html' => $answer] + $translations + ['status' => $status, 'sortOrder' => $position];
            $faq = $existing ?? new WebsiteFaq;
            $faq->forceFill($fields)->save();
            $remaining = $ordered->reject(fn ($item) => $item->id === $faq->id)->values()->all();
            array_splice($remaining, $position - 1, 0, [$faq]);
            self::normalize(collect($remaining));
            $faq->refresh();
            ActivityLogger::log($existing ? 'UPDATE' : 'CREATE', 'Settings', $faq->id, ($existing ? 'Updated' : 'Created').' website FAQ "'.mb_substr($faq->question, 0, 100).'"', $actor->name,
                oldData: $old, newData: self::audit($faq), userId: $actor->id);

            return $faq;
        });
    }

    public static function delete(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $faq = WebsiteFaq::lockForUpdate()->find($id) ?? throw new AdminError('FAQ not found.');
            $old = self::audit($faq) + ['deletedAt' => null];
            $faq->forceFill(['deletedAt' => now()])->save();
            self::normalize(self::ordered());
            ActivityLogger::log('DELETE', 'Settings', $id, 'Soft deleted website FAQ "'.mb_substr($faq->question, 0, 100).'"', $actor->name, oldData: $old, userId: $actor->id);
        });
    }

    private static function ordered(): Collection
    {
        return WebsiteFaq::orderBy('sortOrder')->orderBy('id')->get(['id', 'sortOrder']);
    }

    private static function normalize(Collection $faqs): void
    {
        foreach ($faqs->values() as $index => $faq) {
            if ($faq->sortOrder !== $index + 1) {
                WebsiteFaq::whereKey($faq->id)->update(['sortOrder' => $index + 1]);
            }
        }
    }

    private static function audit(WebsiteFaq $faq): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');

        return collect(self::FIELDS)->mapWithKeys(fn ($field) => [$field => in_array($field, ['createdAt', 'updatedAt'], true) ? $iso($faq->{$field}) : $faq->{$field}])->all();
    }
}
