<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_ranges')) {
            return;
        }

        Schema::create('delivery_ranges', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('from_km');
            $table->integer('to_km');
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['deletedAt', 'from_km'], 'delivery_ranges_deletedAt_from_km_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('delivery_ranges');
    }
};
