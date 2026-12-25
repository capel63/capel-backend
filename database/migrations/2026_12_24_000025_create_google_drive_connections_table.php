<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('google_drive_connections')) {
            return;
        }

        Schema::create('google_drive_connections', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id');
            $table->integer('connectedByUserId');
            $table->string('connectedByUserName', 100);
            $table->string('accountEmail', 150);
            $table->string('accountName', 150)->nullable();
            $table->text('encryptedRefreshToken');
            $table->string('scope', 500);
            $table->dateTime('connectedAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->primary('id');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('google_drive_connections');
    }
};
