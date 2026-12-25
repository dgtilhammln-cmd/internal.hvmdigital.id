<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('public_report_links')) {
            return;
        }

        Schema::table('public_report_links', function (Blueprint $table) {
            if (!Schema::hasColumn('public_report_links', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('public_report_links', 'access_pin_hash')) {
                $table->string('access_pin_hash', 255)->nullable()->after('expires_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('public_report_links')) {
            return;
        }

        Schema::table('public_report_links', function (Blueprint $table) {
            foreach (['access_pin_hash', 'expires_at'] as $col) {
                if (Schema::hasColumn('public_report_links', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
