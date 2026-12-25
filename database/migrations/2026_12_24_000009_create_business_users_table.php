<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('business_users')) {
            return;
        }

        Schema::create('business_users', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->integer('business_id');
            $table->string('name', 100);
            $table->string('email', 150);
            $table->string('phone', 10);
            $table->integer('role_id');
            $table->integer('tokenVersion')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->boolean('privacyPolicyAccepted')->default(false);
            $table->boolean('termsConditionsAccepted')->default(false);
            $table->dateTime('policyAcceptedAt', 3)->nullable();
            $table->index(['business_id', 'role_id'], 'business_users_business_id_role_id_idx');
            $table->unique('email', 'business_users_email_key');
            $table->unique('phone', 'business_users_phone_key');
            $table->index('role_id', 'business_users_role_id_idx');
            $table->foreign('business_id', 'business_users_business_id_fkey')->references('id')->on('businesses')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('role_id', 'business_users_role_id_fkey')->references('id')->on('roles')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('business_users');
    }
};
