<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('teams')) {
            Schema::table('teams', function (Blueprint $table) {
                if (!Schema::hasColumn('teams', 'app_lock_type')) {
                    $table->string('app_lock_type', 20)->default('none')->after('role');
                }
                if (!Schema::hasColumn('teams', 'app_lock_hash')) {
                    $table->string('app_lock_hash', 255)->nullable()->after('app_lock_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('teams')) {
            Schema::table('teams', function (Blueprint $table) {
                $cols = array_filter(['app_lock_type', 'app_lock_hash'], fn ($c) => Schema::hasColumn('teams', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
