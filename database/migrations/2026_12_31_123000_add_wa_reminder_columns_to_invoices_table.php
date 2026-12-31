<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'last_wa_reminder_at')) {
                $table->timestamp('last_wa_reminder_at')->nullable()->after('paid_at');
            }
            if (!Schema::hasColumn('invoices', 'last_wa_reminder_stage')) {
                $table->string('last_wa_reminder_stage', 40)->nullable()->after('last_wa_reminder_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            foreach (['last_wa_reminder_at', 'last_wa_reminder_stage'] as $col) {
                if (Schema::hasColumn('invoices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
