<?php

namespace App\Services\Admin;

use App\Models\SiteLogo;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SiteLogos
{
    public static function all(): Collection
    {
        return SiteLogo::orderByDesc('status')->orderByDesc('id')->get();
    }

    public static function create(User $actor, UploadedFile $file, string $name, bool $activate): SiteLogo
    {
        if (! isset(ImageFiles::TYPES[(string) $file->getMimeType()])) {
            throw new AdminError('Upload a PNG, JPEG or WebP image.');
        }
        try {
            $image = ImageFiles::storeUpload('logos', $file);
        } catch (AdminError $e) {
            throw new AdminError('Logo '.lcfirst($e->getMessage()));
        }
        $name = trim($name) !== '' ? mb_substr(trim($name), 0, 100) : (mb_substr(trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 0, 100) ?: 'Site Logo');

        try {
            return DB::transaction(function () use ($actor, $image, $name, $activate) {
                if ($activate) {
                    SiteLogo::where('status', 1)->update(['status' => 0]);
                }
                $logo = SiteLogo::create(['name' => $name, 'image' => $image, 'status' => $activate ? 1 : 0]);
                ActivityLogger::log('CREATE', 'Site Logos', $logo->id, "Uploaded site logo '{$logo->name}'".($activate ? ' and set as active' : ''), $actor->name,
                    newData: self::audit($logo->fresh()), userId: $actor->id);

                return $logo;
            });
        } catch (\Throwable $e) {
            ImageFiles::remove($image, 'logos');
            throw $e;
        }
    }

    public static function setStatus(User $actor, int $id, int $status): array
    {
        return DB::transaction(function () use ($actor, $id, $status) {
            $logo = SiteLogo::find($id) ?? throw new AdminError('Logo not found.');
            $old = self::audit($logo);
            if ($status === 1) {
                SiteLogo::where('status', 1)->whereKeyNot($id)->update(['status' => 0]);
            }
            $logo->update(['status' => $status === 1 ? 1 : 0]);
            ActivityLogger::log('UPDATE', 'Site Logos', $logo->id, ($status === 1 ? 'Activated' : 'Deactivated')." site logo '{$logo->name}'", $actor->name,
                oldData: $old, newData: self::audit($logo->fresh()), userId: $actor->id);

            return [$logo, $status === 1 ? "'{$logo->name}' is now the active logo." : "'{$logo->name}' deactivated. Default logo will be shown."];
        });
    }

    public static function delete(User $actor, int $id): void
    {
        $logo = SiteLogo::find($id) ?? throw new AdminError('Logo not found.');
        $old = self::audit($logo);
        $logo->forceFill(['status' => 0, 'deletedAt' => now()])->save();
        ActivityLogger::log('DELETE', 'Site Logos', $logo->id, "Deleted site logo '{$old['name']}'", $actor->name, oldData: $old, userId: $actor->id);
        ImageFiles::remove($old['image'], 'logos');
    }

    private static function audit(SiteLogo $logo): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');

        return ['id' => $logo->id, 'name' => $logo->name, 'image' => $logo->image, 'status' => $logo->status,
            'createdAt' => $iso($logo->createdAt), 'updatedAt' => $iso($logo->updatedAt), 'deletedAt' => $iso($logo->deletedAt)];
    }
}
