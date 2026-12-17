<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prospects')) {
            Schema::table('prospects', function (Blueprint $table) {
                if (!Schema::hasColumn('prospects', 'is_private')) {
                    $table->boolean('is_private')->default(true)->after('pic_team');
                }
                if (!Schema::hasColumn('prospects', 'visible_to_teams')) {
                    $table->longText('visible_to_teams')->nullable()->after('is_private');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prospects')) {
            Schema::table('prospects', function (Blueprint $table) {
                foreach (['visible_to_teams', 'is_private'] as $col) {
                    if (Schema::hasColumn('prospects', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
