<?php

namespace App\Services\Admin;

use App\Models\ContactMessage;

final class ContactMessages
{
    public const SORTS = ['id', 'name', 'email', 'subject', 'createdAt'];

    public static function page(string $search, string $sort, string $direction, int $page, int $perPage = 10): array
    {
        $search = mb_substr(trim($search), 0, 150);
        $direction = $direction === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'createdAt';
        $query = ContactMessage::query()->when($search !== '', function ($q) use ($search) {
            $like = '%'.addcslashes($search, '\\%_').'%';
            $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('subject', 'like', $like));
        });
        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $totalPages);

        return [
            'rows' => $query->orderBy($sort, $direction)->orderBy('id', $direction)->forPage($page, $perPage)->get(),
            'total' => $total,
            'totalPages' => $totalPages,
            'page' => $page,
            'registeredTotal' => ContactMessage::count(),
        ];
    }

    public static function ist(ContactMessage $message): string
    {
        return $message->createdAt->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A');
    }

    public static function initials(string $name): string
    {
        $parts = array_slice(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY), 0, 2);

        return implode('', array_map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)), $parts)) ?: '?';
    }
}
