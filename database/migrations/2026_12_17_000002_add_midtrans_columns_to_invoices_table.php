<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('invoices', 'midtrans_order_id')) {
                    $table->string('midtrans_order_id', 120)->nullable()->unique()->after('items_json');
                }
                if (!Schema::hasColumn('invoices', 'payment_link_url')) {
                    $table->string('payment_link_url', 500)->nullable()->after('midtrans_order_id');
                }
                if (!Schema::hasColumn('invoices', 'payment_link_expired_at')) {
                    $table->timestamp('payment_link_expired_at')->nullable()->after('payment_link_url');
                }
                if (!Schema::hasColumn('invoices', 'payment_status')) {
                    $table->string('payment_status', 30)->default('unpaid')->after('payment_link_expired_at');
                }
                if (!Schema::hasColumn('invoices', 'payment_method')) {
                    $table->string('payment_method', 60)->nullable()->after('payment_status');
                }
                if (!Schema::hasColumn('invoices', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable()->after('payment_method');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                foreach (['paid_at', 'payment_method', 'payment_status', 'payment_link_expired_at', 'payment_link_url', 'midtrans_order_id'] as $col) {
                    if (Schema::hasColumn('invoices', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
