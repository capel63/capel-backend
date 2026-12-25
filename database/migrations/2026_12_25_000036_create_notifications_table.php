<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('title', 150);
            $table->text('message_html');
            $table->text('message_text');
            $table->string('image', 500)->nullable();
            $table->integer('product_id')->nullable();
            $table->string('cta_text', 40)->nullable();
            $table->string('cta_link', 500)->nullable();
            $table->string('send_mode', 20)->default('DRAFT');
            $table->dateTime('scheduled_at', 3)->nullable();
            $table->string('status', 30)->default('DRAFT');
            $table->string('idempotency_key', 64);
            $table->char('idempotency_hash', 64);
            $table->dateTime('started_at', 3)->nullable();
            $table->dateTime('completed_at', 3)->nullable();
            $table->dateTime('recipients_at', 3)->nullable();
            $table->dateTime('locked_until', 3)->nullable();
            $table->string('worker_id', 64)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->integer('all_user')->default(0);
            $table->integer('delivered')->default(0);
            $table->integer('failed')->default(0);
            $table->integer('opened')->default(0);
            $table->integer('pending')->default(0);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->unique(['idempotency_hash'], 'notifications_idempotency_hash_key');
            $table->index(['status', 'deletedAt', 'scheduled_at', 'locked_until'], 'notifications_status_deletedAt_scheduled_at_locked_until_idx');
            $table->index(['deletedAt', 'createdAt'], 'notifications_deletedAt_createdAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('notifications');
    }
};
