<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('teams') && !Schema::hasColumn('teams', 'allowed_pages')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->json('allowed_pages')->nullable()->after('role');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('teams') && Schema::hasColumn('teams', 'allowed_pages')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropColumn('allowed_pages');
            });
        }
    }
};
