<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_device_categories')) {
            return;
        }

        Schema::create('app_device_categories', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('device_id', 191);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->integer('business_id');
            $table->unique(['device_id', 'business_id'], 'app_device_categories_device_id_business_id_key');
            $table->index(['device_id', 'updatedAt', 'id'], 'app_device_categories_device_id_updatedAt_id_idx');
            $table->index(['business_id'], 'app_device_categories_business_id_idx');
            $table->foreign('business_id', 'app_device_categories_business_id_fkey')->references('id')->on('businesses')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('app_device_categories');
    }
};
