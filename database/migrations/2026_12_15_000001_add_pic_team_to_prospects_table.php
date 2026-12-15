<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prospects') && !Schema::hasColumn('prospects', 'pic_team')) {
            Schema::table('prospects', function (Blueprint $table) {
                $table->string('pic_team', 120)->nullable()->after('jabatan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prospects') && Schema::hasColumn('prospects', 'pic_team')) {
            Schema::table('prospects', function (Blueprint $table) {
                $table->dropColumn('pic_team');
            });
        }
    }
};
