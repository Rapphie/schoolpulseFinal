<?php

use App\Support\Quarters;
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
        $driver = DB::getDriverName();

        foreach (['grades', 'attendances'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'quarter_int')) {
                continue;
            }

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                try {
                    DB::statement("
                        UPDATE {$table}
                        SET quarter_int = CAST(REGEXP_REPLACE(quarter, '[^0-9]', '') AS UNSIGNED)
                        WHERE quarter_int IS NULL
                          AND quarter IS NOT NULL
                          AND REGEXP_REPLACE(quarter, '[^0-9]', '') REGEXP '^[1-4]$'
                    ");
                } catch (Throwable) {
                    // Fall through to the driver-agnostic chunked backfill below.
                }
            }

            if (! Schema::hasColumn($table, 'id')) {
                continue;
            }

            DB::table($table)
                ->select(['id', 'quarter'])
                ->whereNull('quarter_int')
                ->whereNotNull('quarter')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($table): void {
                    foreach ($rows as $row) {
                        $quarterInt = Quarters::tryFromValue((string) $row->quarter);

                        if ($quarterInt !== null) {
                            DB::table($table)
                                ->where('id', $row->id)
                                ->update(['quarter_int' => $quarterInt]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Data backfill is non-destructive and intentionally not reversed.
    }
};
