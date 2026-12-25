<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_specifications')) {
            return;
        }

        Schema::create('app_specifications', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('key', 100);
            $table->text('value');
            $table->integer('sortOrder')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3)->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index(['deletedAt'], 'app_specifications_deletedAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('app_specifications');
    }
};
