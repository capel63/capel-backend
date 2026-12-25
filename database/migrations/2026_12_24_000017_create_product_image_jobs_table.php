<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_image_jobs')) {
            return;
        }

        Schema::create('product_image_jobs', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('product_id');
            $table->integer('product_image_id');
            $table->integer('business_id');
            $table->string('sku', 110);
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
            $table->index(['business_id', 'sku'], 'product_image_jobs_business_id_sku_idx');
            $table->index('product_id', 'product_image_jobs_product_id_idx');
            $table->index(['status', 'nextRunAt'], 'product_image_jobs_status_nextRunAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('product_image_jobs');
    }
};
