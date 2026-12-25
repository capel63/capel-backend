<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('policy_contents')) {
            return;
        }

        Schema::create('policy_contents', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->longText('privacy_policy')->nullable();
            $table->longText('terms_conditions')->nullable();
            $table->dateTime('created_at', 3)->useCurrent();
            $table->dateTime('updated_at', 3)->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('privacy_policy_updated_at', 3)->nullable();
            $table->dateTime('terms_conditions_updated_at', 3)->nullable();
            $table->longText('privacy_policy_gu')->nullable();
            $table->longText('terms_conditions_gu')->nullable();
            $table->string('audience', 20)->default('business');
            $table->longText('privacy_policy_hi')->nullable();
            $table->longText('terms_conditions_hi')->nullable();
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('policy_contents');
    }
};
