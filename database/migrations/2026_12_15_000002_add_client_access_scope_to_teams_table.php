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
                if (!Schema::hasColumn('teams', 'client_access_scope')) {
                    $table->string('client_access_scope', 20)->default('all')->after('allowed_pages');
                }
                if (!Schema::hasColumn('teams', 'allowed_clients')) {
                    $table->longText('allowed_clients')->nullable()->after('client_access_scope');
                }
                if (!Schema::hasColumn('teams', 'prospect_scope')) {
                    $table->string('prospect_scope', 20)->default('all')->after('allowed_clients');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('teams')) {
            Schema::table('teams', function (Blueprint $table) {
                foreach (['prospect_scope', 'allowed_clients', 'client_access_scope'] as $col) {
                    if (Schema::hasColumn('teams', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
