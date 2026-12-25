<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('category_image_jobs')) {
            return;
        }

        Schema::create('category_image_jobs', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('category_id');
            $table->string('action', 20);
            $table->string('localImage', 255)->nullable();
            $table->string('previousImage', 255)->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->integer('attempts')->default(0);
            $table->dateTime('nextRunAt', 3)->useCurrent();
            $table->dateTime('lockedAt', 3)->nullable();
            $table->string('lastError', 500)->nullable();
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->index(['status', 'nextRunAt'], 'category_image_jobs_status_nextRunAt_idx');
            $table->index(['category_id'], 'category_image_jobs_category_id_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('category_image_jobs');
    }
};
