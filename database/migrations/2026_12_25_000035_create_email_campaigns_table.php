<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_campaigns')) {
            return;
        }

        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('subject', 150);
            $table->string('heading', 150)->nullable();
            $table->longText('body_html');
            $table->string('button_text', 40)->nullable();
            $table->string('button_url', 500)->nullable();
            $table->string('status', 20)->default('sending');
            $table->integer('total')->default(0);
            $table->integer('sent')->default(0);
            $table->integer('failed')->default(0);
            $table->string('created_by_name', 100)->nullable();
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('completed_at', 3)->nullable();
            $table->dateTime('scheduled_at', 3)->nullable();
            $table->index(['createdAt'], 'email_campaigns_createdAt_idx');
            $table->index(['status', 'scheduled_at'], 'email_campaigns_status_scheduled_at_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('email_campaigns');
    }
};
