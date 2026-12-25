<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('business_variation_values')) {
            return;
        }

        Schema::create('business_variation_values', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('variation_id');
            $table->string('value', 100);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['variation_id', 'deletedAt'], 'business_variation_values_variation_id_deletedAt_idx');
            $table->foreign('variation_id', 'business_variation_values_variation_id_fkey')->references('id')->on('business_variations')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('business_variation_values');
    }
};
