<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banners')) {
            return;
        }

        Schema::create('banners', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('code');
            $table->integer('category_id')->nullable();
            $table->string('image', 255);
            $table->integer('sortOrder')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->unique(['code'], 'banners_code_key');
            $table->index(['deletedAt', 'status'], 'banners_deletedAt_status_idx');
            $table->index(['sortOrder'], 'banners_sortOrder_idx');
            $table->index(['category_id'], 'banners_category_id_idx');
            $table->foreign('category_id', 'banners_category_id_fkey')->references('id')->on('categories')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('banners');
    }
};
