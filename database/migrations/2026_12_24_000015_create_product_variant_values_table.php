<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_variant_values')) {
            return;
        }

        Schema::create('product_variant_values', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('product_variant_id');
            $table->integer('business_variation_id');
            $table->integer('business_variation_value_id');
            $table->index('product_variant_id', 'product_variant_values_product_variant_id_idx');
            $table->foreign('product_variant_id', 'product_variant_values_product_variant_id_fkey')->references('id')->on('product_variants')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('business_variation_id', 'product_variant_values_business_variation_id_fkey')->references('id')->on('business_variations')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('business_variation_value_id', 'product_variant_values_business_variation_value_id_fkey')->references('id')->on('business_variation_values')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('product_variant_values');
    }
};
