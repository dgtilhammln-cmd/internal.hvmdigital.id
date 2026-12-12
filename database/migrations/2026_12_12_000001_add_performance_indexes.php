<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $targets = [
            'payments'        => ['payment_date', 'type', 'client_id'],
            'calendar_events' => ['event_date'],
            'invoices'        => ['inv_date', 'client_id'],
            'clients'         => ['status'],
        ];

        foreach ($targets as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $existing = collect(DB::select("SHOW INDEX FROM `{$table}`"))->pluck('Column_name')->all();
            foreach ($columns as $col) {
                if (Schema::hasColumn($table, $col) && !in_array($col, $existing, true)) {
                    try {
                        Schema::table($table, function (Blueprint $t) use ($col) {
                            $t->index($col);
                        });
                    } catch (\Throwable $e) {
                        // Skip if index exists or column type unsupported
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive index migration
    }
};
