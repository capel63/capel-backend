<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('businesses')) {
            return;
        }

        Schema::create('businesses', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('business_id', 20);
            $table->string('name', 150);
            $table->string('email', 150);
            $table->string('phone', 20);
            $table->text('address')->nullable();
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('pincode', 10);
            $table->string('business_type', 100);
            $table->string('pan_number', 20);
            $table->string('gst_number', 30)->nullable();
            $table->string('fssai_number', 30)->nullable();
            $table->tinyInteger('status')->default(1)->comment('0: inactive, 1: active');
            $table->dateTime('blockedAt', 3)->nullable();
            $table->dateTime('blockedUntil', 3)->nullable();
            $table->string('blockType', 100)->nullable();
            $table->text('blockReason')->nullable();
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->boolean('privacyPolicyAccepted')->default(false);
            $table->boolean('termsConditionsAccepted')->default(false);
            $table->dateTime('policyAcceptedAt', 3)->nullable();
            $table->index('business_id', 'businesses_business_id_idx');
            $table->unique('business_id', 'businesses_business_id_key');
            $table->index('name', 'businesses_name_idx');
            $table->index(['status', 'deletedAt', 'blockedUntil'], 'businesses_status_deletedAt_blockedUntil_idx');
            $table->index('status', 'businesses_status_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('businesses');
    }
};
