<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = DB::select("SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE() AND engine = 'MyISAM'");
        foreach ($tables as $table) {
            DB::statement("ALTER TABLE `{$table->name}` ENGINE = InnoDB");
        }
    }

    public function down(): void {}
};
