<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfills `quarter_int` on `grades` and `attendances` rows written via bulk
 * `upsert()` without populating `quarter_int`.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['grades', 'attendances'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'quarter_int')) {
                continue;
            }

            DB::statement("
                UPDATE {$table}
                SET quarter_int = NULLIF(CAST(REGEXP_REPLACE(quarter, '[^0-9]', '') AS UNSIGNED), 0)
                WHERE quarter_int IS NULL
                  AND quarter IS NOT NULL
                  AND REGEXP_REPLACE(quarter, '[^0-9]', '') REGEXP '^[1-4]$'
            ");
        }
    }

    public function down(): void
    {
        // Data backfill is non-destructive and intentionally not reversed.
    }
};
