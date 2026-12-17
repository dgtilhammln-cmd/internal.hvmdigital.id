<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'email_confirmed_at')) {
                    $table->timestamp('email_confirmed_at')->nullable()->after('approval_status');
                }
                if (!Schema::hasColumn('payments', 'wa_group_confirmed')) {
                    $table->boolean('wa_group_confirmed')->default(false)->after('email_confirmed_at');
                }
                if (!Schema::hasColumn('payments', 'wa_group_confirmed_at')) {
                    $table->timestamp('wa_group_confirmed_at')->nullable()->after('wa_group_confirmed');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                foreach (['email_confirmed_at', 'wa_group_confirmed', 'wa_group_confirmed_at'] as $col) {
                    if (Schema::hasColumn('payments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
