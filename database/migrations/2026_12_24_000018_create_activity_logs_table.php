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
        if (Schema::hasTable('activity_logs')) {
            return;
        }

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('user_id')->nullable();
            $table->string('user_name', 100)->nullable();
            $table->string('action', 50);
            $table->string('module', 50);
            $table->integer('record_id')->nullable();
            $table->text('description');
            $table->longText('old_data')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->longText('new_data')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->string('ip_address', 50)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('createdAt', 3)->useCurrent();
        });
        DB::statement('ALTER TABLE `activity_logs` ADD CONSTRAINT `activity_logs_chk_1` CHECK (json_valid(old_data))');
        DB::statement('ALTER TABLE `activity_logs` ADD CONSTRAINT `activity_logs_chk_2` CHECK (json_valid(new_data))');
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('activity_logs');
    }
};
