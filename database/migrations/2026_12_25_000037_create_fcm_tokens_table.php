<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fcm_tokens')) {
            return;
        }

        Schema::create('fcm_tokens', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->text('fcm_token');
            $table->char('token_hash', 64);
            $table->string('device_type', 20);
            $table->string('device_name', 150);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->unique(['token_hash'], 'fcm_tokens_token_hash_key');
            $table->index(['deletedAt'], 'fcm_tokens_deletedAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('fcm_tokens');
    }
};
