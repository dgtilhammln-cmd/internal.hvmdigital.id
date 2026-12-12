<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_drive_items')) {
            Schema::table('company_drive_items', function (Blueprint $table) {
                if (!Schema::hasColumn('company_drive_items', 'color')) {
                    $table->string('color', 32)->default('#27272a')->after('name');
                }
                if (!Schema::hasColumn('company_drive_items', 'category')) {
                    $table->string('category', 60)->default('Umum')->after('color');
                }
                if (!Schema::hasColumn('company_drive_items', 'icon')) {
                    $table->string('icon', 60)->nullable()->after('category');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_drive_items')) {
            Schema::table('company_drive_items', function (Blueprint $table) {
                $cols = array_filter(['color', 'category', 'icon'], fn ($c) => Schema::hasColumn('company_drive_items', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
