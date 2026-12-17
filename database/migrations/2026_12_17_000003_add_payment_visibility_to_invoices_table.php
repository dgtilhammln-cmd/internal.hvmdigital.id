<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'show_manual_bank')) {
                $table->boolean('show_manual_bank')->default(true)->after('atas_nama');
            }
            if (!Schema::hasColumn('invoices', 'show_instant_pay')) {
                $table->boolean('show_instant_pay')->default(true)->after('show_manual_bank');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'show_instant_pay')) {
                $table->dropColumn('show_instant_pay');
            }
            if (Schema::hasColumn('invoices', 'show_manual_bank')) {
                $table->dropColumn('show_manual_bank');
            }
        });
    }
};
