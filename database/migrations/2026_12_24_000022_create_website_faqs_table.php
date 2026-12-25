<?php

use App\Support\MigrationGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_faqs')) {
            return;
        }

        Schema::create('website_faqs', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->integer('id', true);
            $table->string('question', 500);
            $table->text('answer_html');
            $table->integer('sortOrder')->default(1);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('createdAt', 3)->useCurrent();
            $table->dateTime('updatedAt', 3);
            $table->dateTime('deletedAt', 3)->nullable();
            $table->string('question_gu', 500)->nullable();
            $table->text('answer_html_gu')->nullable();
            $table->string('question_hi', 500)->nullable();
            $table->text('answer_html_hi')->nullable();
            $table->index(['deletedAt', 'status', 'sortOrder'], 'website_faqs_deletedAt_status_sortOrder_idx');
        });
    }

    public function down(): void
    {
        MigrationGuard::dropIfEmpty('website_faqs');
    }
};
