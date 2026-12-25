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
        if (Schema::hasTable('users')) {
            return;
        }

        Schema::create('users', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('name', 100);
            $table->string('email', 150);
            $table->string('phone', 20)->nullable();
            $table->string('password', 255);
            $table->integer('role_id');
            $table->integer('tokenVersion')->default(0);
            $table->boolean('twoFactorEnabled')->default(0);
            $table->string('twoFactorSecret', 255)->nullable();
            $table->string('twoFactorTempSecret', 255)->nullable();
            $table->longText('twoFactorRecoveryCodes')->charset('utf8mb4')->collation('utf8mb4_bin')->nullable();
            $table->dateTime('twoFactorActivatedAt', 3)->nullable();
            $table->integer('twoFactorLastStep')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->unique(['email'], 'users_email_key');
            $table->index(['role_id'], 'users_role_id_idx');
            $table->foreign('role_id', 'users_role_id_fkey')->references('id')->on('roles')->cascadeOnUpdate()->restrictOnDelete();
        });

        DB::statement('ALTER TABLE `users` ADD CONSTRAINT `users_chk_1` CHECK (json_valid(twoFactorRecoveryCodes))');
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('users');
    }
};
