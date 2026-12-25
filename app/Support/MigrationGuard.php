<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class MigrationGuard
{
    public static function dropIfEmpty(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        if (DB::table($table)->exists()) {
            throw new RuntimeException("The {$table} table has data, so the rollback does not drop it. Remove its rows first if it really must go.");
        }
        Schema::drop($table);
    }
}
