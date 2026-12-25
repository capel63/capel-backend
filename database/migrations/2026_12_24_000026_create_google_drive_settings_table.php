<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('google_drive_settings')) {
            return;
        }

        Schema::create('google_drive_settings', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id');
            $table->string('clientId', 300);
            $table->text('encryptedClientSecret');
            $table->string('redirectUri', 2048);
            $table->integer('updatedByUserId');
            $table->string('updatedByUserName', 100);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->primary('id');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('google_drive_settings');
    }
};
