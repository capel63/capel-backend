<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('business_login_challenges')) {
            return;
        }

        Schema::create('business_login_challenges', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->string('key', 64);
            $table->string('phone', 10);
            $table->boolean('verified')->default(false);
            $table->dateTime('expiresAt', 3);
            $table->string('codeHash', 64)->nullable();
            $table->integer('attempts')->default(0);
            $table->boolean('privacyPolicyAccepted')->default(false);
            $table->boolean('termsConditionsAccepted')->default(false);
            $table->primary('key');
            $table->index('expiresAt', 'business_login_challenges_expiresAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('business_login_challenges');
    }
};
