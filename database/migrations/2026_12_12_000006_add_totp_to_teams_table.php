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
                if (!Schema::hasColumn('teams', 'totp_secret')) {
                    $table->text('totp_secret')->nullable()->after('token_version');
                }
                if (!Schema::hasColumn('teams', 'totp_enabled')) {
                    $table->boolean('totp_enabled')->default(false)->after('totp_secret');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('teams')) {
            Schema::table('teams', function (Blueprint $table) {
                $cols = array_filter(['totp_secret', 'totp_enabled'], fn ($c) => Schema::hasColumn('teams', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
