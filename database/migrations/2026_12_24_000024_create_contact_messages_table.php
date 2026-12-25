<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_messages')) {
            return;
        }

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email', 150);
            $table->string('subject', 150);
            $table->text('message');
            $table->boolean('emailed')->default(false);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->index('createdAt', 'contact_messages_createdAt_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('contact_messages');
    }
};
