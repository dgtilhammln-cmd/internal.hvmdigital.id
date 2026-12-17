<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mcp_audit_logs')) {
            Schema::create('mcp_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('tool_name', 80);
                $table->string('action_type', 30);
                $table->string('target_table', 60)->nullable();
                $table->string('target_id', 80)->nullable();
                $table->string('status', 40)->default('success');
                $table->json('old_value')->nullable();
                $table->json('new_value')->nullable();
                $table->text('receipt_text')->nullable();
                $table->string('client_ip', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'approval_status')) {
                    $table->string('approval_status', 40)->default('approved');
                }
                if (!Schema::hasColumn('payments', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (Schema::hasTable('spendings')) {
            Schema::table('spendings', function (Blueprint $table) {
                if (!Schema::hasColumn('spendings', 'approval_status')) {
                    $table->string('approval_status', 40)->default('approved');
                }
                if (!Schema::hasColumn('spendings', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (Schema::hasTable('prospects')) {
            Schema::table('prospects', function (Blueprint $table) {
                if (!Schema::hasColumn('prospects', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('invoices', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_audit_logs');
    }
};
