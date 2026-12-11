<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('teams')) {
            DB::statement("ALTER TABLE `teams` MODIFY COLUMN `role` VARCHAR(30) DEFAULT 'admin'");
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
