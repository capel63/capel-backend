<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('role_permissions')) {
            return;
        }

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('role_id');
            $table->integer('permission_id');
            $table->index('permission_id', 'role_permissions_permission_id_fkey');
            $table->unique(['role_id', 'permission_id'], 'role_permissions_role_id_permission_id_key');
            $table->foreign('permission_id', 'role_permissions_permission_id_fkey')->references('id')->on('permissions')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('role_id', 'role_permissions_role_id_fkey')->references('id')->on('roles')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('role_permissions');
    }
};
