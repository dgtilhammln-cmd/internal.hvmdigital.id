<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients')) {
            Schema::table('clients', function (Blueprint $table) {
                if (!Schema::hasColumn('clients', 'pic_team')) {
                    $table->string('pic_team', 120)->nullable()->after('pic_position');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
