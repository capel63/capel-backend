<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('login_rate_limits')) {
            return;
        }

        Schema::create('login_rate_limits', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->string('key', 64);
            $table->integer('count')->default(1);
            $table->dateTime('expiresAt', 3);
            $table->primary(['key']);
            $table->index(['expiresAt'], 'login_rate_limits_expiresAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('login_rate_limits');
    }
};
