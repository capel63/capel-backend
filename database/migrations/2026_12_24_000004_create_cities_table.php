<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cities')) {
            return;
        }

        Schema::create('cities', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('state_id');
            $table->string('name', 100);
            $table->tinyInteger('status')->default(1)->comment('0: inactive, 1: active');
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->index('state_id', 'cities_state_id_idx');
            $table->unique(['state_id', 'name'], 'cities_state_id_name_key');
            $table->foreign('state_id', 'cities_state_id_fkey')->references('id')->on('states')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('cities');
    }
};
