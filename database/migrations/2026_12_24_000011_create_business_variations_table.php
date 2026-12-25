<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('business_variations')) {
            return;
        }

        Schema::create('business_variations', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('business_id');
            $table->integer('category_id')->nullable();
            $table->string('name', 100);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['business_id', 'deletedAt'], 'business_variations_business_id_deletedAt_idx');
            $table->index(['business_id', 'deletedAt', 'status'], 'business_variations_business_id_deletedAt_status_idx');
            $table->index('category_id', 'business_variations_category_id_idx');
            $table->foreign('category_id', 'business_variations_category_id_fkey')->references('id')->on('categories')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('business_id', 'business_variations_business_id_fkey')->references('id')->on('businesses')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('business_variations');
    }
};
