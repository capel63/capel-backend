<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_variants')) {
            return;
        }

        Schema::create('product_variants', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('product_id');
            $table->string('sku', 110);
            $table->string('combinationText', 500);
            $table->decimal('mrp', 12, 2);
            $table->decimal('salePrice', 12, 2);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['product_id', 'deletedAt'], 'product_variants_product_id_deletedAt_idx');
            $table->unique(['product_id', 'sku'], 'product_variants_product_id_sku_key');
            $table->foreign('product_id', 'product_variants_product_id_fkey')->references('id')->on('products')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('product_variants');
    }
};
