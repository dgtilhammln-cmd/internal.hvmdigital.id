<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('teams') && !Schema::hasColumn('teams', 'token_version')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->unsignedInteger('token_version')->default(1)->after('allowed_pages');
            });
        }

        if (!Schema::hasTable('security_logs')) {
            Schema::create('security_logs', function (Blueprint $table) {
                $table->id();
                $table->string('team_id', 32)->nullable()->index();
                $table->string('actor_name', 120)->nullable();
                $table->string('event_type', 60)->index();
                $table->string('target_url', 255)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->text('details')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('security_logs')) {
            Schema::dropIfExists('security_logs');
        }
        if (Schema::hasTable('teams') && Schema::hasColumn('teams', 'token_version')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropColumn('token_version');
            });
        }
    }
};
