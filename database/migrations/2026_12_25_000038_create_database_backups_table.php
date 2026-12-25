<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('database_backups')) {
            return;
        }

        Schema::create('database_backups', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('fileName', 255);
            $table->bigInteger('fileSize')->nullable();
            $table->string('driveFileId', 100)->nullable();
            $table->string('driveFolderId', 100)->nullable();
            $table->string('drivePath', 255);
            $table->string('status', 30)->default('SUCCESS');
            $table->text('errorMessage')->nullable();
            $table->integer('createdById')->nullable();
            $table->string('createdByName', 100)->nullable();
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->index(['createdAt'], 'database_backups_createdAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('database_backups');
    }
};
