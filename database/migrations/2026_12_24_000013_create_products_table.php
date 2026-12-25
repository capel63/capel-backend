<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            return;
        }

        Schema::create('products', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('business_id');
            $table->integer('category_id');
            $table->integer('subcategory_id')->nullable();
            $table->string('productType', 20);
            $table->string('name', 150);
            $table->string('subtitle', 255)->nullable();
            $table->string('sku', 100);
            $table->string('brand', 100)->nullable();
            $table->longText('offers')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->longText('demoUrls')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->longText('description')->nullable();
            $table->longText('additionalInformation')->nullable();
            $table->longText('specifications')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->decimal('mrp', 12, 2)->nullable();
            $table->decimal('salePrice', 12, 2)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('isReturnable')->default(1);
            $table->integer('returnDays')->nullable();
            $table->integer('returnHours')->nullable();
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['business_id', 'deletedAt', 'status'], 'products_business_id_deletedAt_status_idx');
            $table->unique(['business_id', 'sku'], 'products_business_id_sku_key');
            $table->foreign('business_id', 'products_business_id_fkey')->references('id')->on('businesses')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('category_id', 'products_category_id_fkey')->references('id')->on('categories')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('subcategory_id', 'products_subcategory_id_fkey')->references('id')->on('subcategories')->cascadeOnUpdate()->restrictOnDelete();
        });
        DB::statement('ALTER TABLE `products` ADD CONSTRAINT `products_chk_1` CHECK (json_valid(offers))');
        DB::statement('ALTER TABLE `products` ADD CONSTRAINT `products_chk_2` CHECK (json_valid(demoUrls))');
        DB::statement('ALTER TABLE `products` ADD CONSTRAINT `products_chk_3` CHECK (json_valid(specifications))');
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('products');
    }
};
