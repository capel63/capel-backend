<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_images')) {
            return;
        }

        Schema::create('product_images', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('product_id');
            $table->integer('product_variant_id')->nullable();
            $table->string('image', 255);
            $table->tinyInteger('isPrimary')->default(0);
            $table->integer('sortOrder')->default(0);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['product_id', 'deletedAt'], 'product_images_product_id_deletedAt_idx');
            $table->index(['product_variant_id', 'deletedAt'], 'product_images_product_variant_id_deletedAt_idx');
            $table->foreign('product_id', 'product_images_product_id_fkey')->references('id')->on('products')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('product_variant_id', 'product_images_product_variant_id_fkey')->references('id')->on('product_variants')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('product_images');
    }
};
