<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('business_notice_popups')) {
            Schema::create('business_notice_popups', function (Blueprint $table) {
                $table->engine('InnoDB');
                $table->charset('utf8mb4');
                $table->collation('utf8mb4_unicode_ci');
                $table->integer('id', true);
                $table->string('title', 150);
                $table->text('content');
                $table->string('button_text', 80)->nullable();
                $table->string('redirect_url', 2048)->nullable();
                $table->tinyInteger('status')->default(1)->comment('0: inactive, 1: active');
                $table->char('revision', 36);
                $table->dateTime('createdAt', 3)->useCurrent();
                $table->dateTime('updatedAt', 3);
                $table->dateTime('deletedAt', 3)->nullable();
                $table->index(['status', 'deletedAt'], 'business_notice_popups_status_deletedAt_idx');
            });
        }

        if (! Schema::hasTable('business_notice_popup_businesses')) {
            Schema::create('business_notice_popup_businesses', function (Blueprint $table) {
                $table->engine('InnoDB');
                $table->charset('utf8mb4');
                $table->collation('utf8mb4_unicode_ci');
                $table->integer('id', true);
                $table->integer('popup_id');
                $table->integer('business_id');
                $table->unique(['popup_id', 'business_id'], 'business_notice_popup_businesses_popup_id_business_id_key');
                $table->index('business_id', 'business_notice_popup_businesses_business_id_fkey');
                $table->foreign('popup_id', 'business_notice_popup_businesses_popup_id_fkey')->references('id')->on('business_notice_popups')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreign('business_id', 'business_notice_popup_businesses_business_id_fkey')->references('id')->on('businesses')->cascadeOnUpdate()->cascadeOnDelete();
            });
        }

        $this->moveSetting();
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('business_notice_popup_businesses');
        MigrationGuard::dropIfEmpty('business_notice_popups');
    }

    private function moveSetting(): void
    {
        DB::transaction(function () {
            $setting = DB::table('settings')->where('key', 'business_notice_popup')->lockForUpdate()->first();
            $popup = $setting ? json_decode($setting->value, true) : null;
            if (! is_array($popup) || empty($popup['title']) || empty($popup['content'])) {
                return;
            }
            $id = DB::table('business_notice_popups')->insertGetId([
                'title' => $popup['title'],
                'content' => $popup['content'],
                'button_text' => ($popup['button_text'] ?? '') ?: null,
                'redirect_url' => ($popup['redirect_url'] ?? '') ?: null,
                'status' => 1,
                'revision' => ($popup['revision'] ?? '') ?: (string) Str::uuid(),
                'createdAt' => $setting->createdAt,
                'updatedAt' => $setting->updatedAt,
            ]);
            $businessIds = DB::table('businesses')->whereIn('id', (array) ($popup['business_ids'] ?? []))->pluck('id');
            DB::table('business_notice_popup_businesses')->insert($businessIds->map(fn ($businessId) => ['popup_id' => $id, 'business_id' => $businessId])->all());
            DB::table('settings')->where('id', $setting->id)->delete();
        });
    }
};
