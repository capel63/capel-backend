<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscribers')) {
            return;
        }

        Schema::create('subscribers', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('email', 150);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->unique('email', 'subscribers_email_key');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('subscribers');
    }
};
