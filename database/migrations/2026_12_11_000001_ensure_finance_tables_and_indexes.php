<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('balance_sheet_records')) {
            Schema::create('balance_sheet_records', function (Blueprint $table) {
                $table->id();
                $table->integer('period_year');
                $table->string('period_type', 20)->default('annual');
                $table->string('account_code', 50);
                $table->string('account_name', 150);
                $table->string('account_category', 50);
                $table->decimal('amount', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->boolean('is_auto')->default(false);
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique(['period_year', 'period_type', 'account_code'], 'uk_period_account');
            });
        }

        if (!Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->string('id', 20)->primary();
                $table->string('parent_id', 20)->nullable();
                $table->string('inv_no', 50)->nullable();
                $table->string('client_name', 255)->nullable();
                $table->string('npwp', 100)->nullable();
                $table->string('hvm_npwp', 100)->nullable();
                $table->string('client_ref_type', 20)->default('');
                $table->string('client_ref_id', 50)->nullable();
                $table->string('service_label', 255)->nullable();
                $table->date('inv_date')->nullable();
                $table->date('due_date')->nullable();
                $table->bigInteger('subtotal')->default(0);
                $table->tinyInteger('ppn')->default(11);
                $table->string('ppn_bearer', 20)->default('client');
                $table->float('pph')->default(0);
                $table->string('pph_bearer', 20)->default('hvm');
                $table->bigInteger('total')->default(0);
                $table->string('status', 30)->default('Pending');
                $table->string('bank', 100)->nullable();
                $table->string('rekening', 100)->nullable();
                $table->string('atas_nama', 255)->nullable();
                $table->string('pay_type', 50)->default('Lunas');
                $table->tinyInteger('dp1_pct')->default(100);
                $table->string('sig_name', 100)->nullable();
                $table->string('sig_role', 100)->nullable();
                $table->string('contact', 100)->nullable();
                $table->string('email', 255)->nullable();
                $table->text('note')->nullable();
                $table->longText('items_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (!Schema::hasTable('finance_audit_log')) {
            Schema::create('finance_audit_log', function (Blueprint $table) {
                $table->id();
                $table->string('action', 50)->nullable();
                $table->string('table_name', 50)->nullable();
                $table->string('record_id', 100)->nullable();
                $table->text('description')->nullable();
                $table->string('user_name', 100)->nullable();
                $table->string('ip', 50)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->string('type', 50)->nullable();
                $table->text('message')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->boolean('is_read')->default(false);
            });
        }

        // Temporarily relax sql_mode for legacy '0000-00-00' dates during ALTER TABLE
        $prevMode = DB::selectOne("SELECT @@SESSION.sql_mode AS m")?->m ?? '';
        DB::statement("SET SESSION sql_mode = ''");

        try {
            // Widen legacy ENUM/VARCHAR columns so all categories & multi-services save cleanly
            if (Schema::hasTable('spendings')) {
                DB::statement("ALTER TABLE `spendings` MODIFY COLUMN `type` VARCHAR(50) NULL DEFAULT 'operasional'");
                $this->ensureIndex('spendings', 'idx_spendings_date', 'spending_date');
                $this->ensureIndex('spendings', 'idx_spendings_type', 'type');
            }

            if (Schema::hasTable('payments')) {
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `service_type` VARCHAR(255) NULL");
                $this->ensureIndex('payments', 'idx_payments_date', 'payment_date');
                $this->ensureIndex('payments', 'idx_payments_type', 'payment_type');
            }

            if (Schema::hasTable('clients')) {
                $this->ensureIndex('clients', 'idx_clients_status', 'status');
                $this->ensureIndex('clients', 'idx_clients_created_at', 'created_at');
            }
        } finally {
            DB::statement("SET SESSION sql_mode = ?", [$prevMode]);
        }
    }

    public function down(): void
    {
        // Non-destructive: keep legacy tables intact
    }

    private function ensureIndex(string $table, string $indexName, string $column): void
    {
        $exists = DB::select("SHOW INDEX FROM `$table` WHERE Key_name = ?", [$indexName]);
        if (empty($exists)) {
            DB::statement("ALTER TABLE `$table` ADD INDEX `$indexName` (`$column`)");
        }
    }
};
