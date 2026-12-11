<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('prospects')) {
            Schema::create('prospects', function (Blueprint $table) {
                $table->id();
                $table->string('company_name', 255);
                $table->string('pic', 255)->nullable();
                $table->string('jabatan', 255)->nullable();
                $table->string('wa', 50)->nullable();
                $table->text('alamat')->nullable();
                $table->string('domain', 255)->nullable();
                $table->text('link_deck')->nullable();
                $table->text('catatan')->nullable();
                $table->string('tier', 50)->default('UMKM');
                $table->string('status', 50)->default('Prospecting');
                $table->boolean('is_synced')->default(false);
                $table->string('deal_status', 30)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (!Schema::hasTable('bank_accounts')) {
            Schema::create('bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('bank_name', 100);
                $table->string('account_number', 100);
                $table->string('account_name', 255);
                $table->string('npwp', 100)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key', 100)->unique();
                $table->text('setting_value');
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (!Schema::hasTable('internal_settings')) {
            Schema::create('internal_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key', 100)->unique();
                $table->mediumText('setting_value');
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        $prevMode = DB::selectOne("SELECT @@SESSION.sql_mode AS m")?->m ?? '';
        DB::statement("SET SESSION sql_mode = ''");

        try {
            if (Schema::hasTable('clients')) {
                if (!Schema::hasColumn('clients', 'services_data')) {
                    DB::statement("ALTER TABLE `clients` ADD COLUMN `services_data` LONGTEXT NULL");
                }
                if (!Schema::hasColumn('clients', 'credentials_data')) {
                    DB::statement("ALTER TABLE `clients` ADD COLUMN `credentials_data` LONGTEXT NULL");
                }
            }

            if (Schema::hasTable('teams') && !Schema::hasColumn('teams', 'id_card')) {
                DB::statement("ALTER TABLE `teams` ADD COLUMN `id_card` VARCHAR(255) NULL AFTER `photo`");
            }
        } finally {
            DB::statement("SET SESSION sql_mode = ?", [$prevMode]);
        }
    }

    public function down(): void
    {
        // Non-destructive
    }
};
