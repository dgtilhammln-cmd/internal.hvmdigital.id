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
            if (!Schema::hasColumn('public_report_links', 'agreement_mode')) {
                $table->string('agreement_mode', 20)->default('praktis')->after('access_pin_hash');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_status')) {
                $table->string('agreement_status', 20)->default('pending')->after('agreement_mode');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_signed_by')) {
                $table->string('agreement_signed_by', 150)->nullable()->after('agreement_status');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_signed_role')) {
                $table->string('agreement_signed_role', 120)->nullable()->after('agreement_signed_by');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_signature_data')) {
                $table->longText('agreement_signature_data')->nullable()->after('agreement_signed_role');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_otp_hash')) {
                $table->string('agreement_otp_hash', 255)->nullable()->after('agreement_signature_data');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_otp_expires_at')) {
                $table->timestamp('agreement_otp_expires_at')->nullable()->after('agreement_otp_hash');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_audit_json')) {
                $table->text('agreement_audit_json')->nullable()->after('agreement_otp_expires_at');
            }
            if (!Schema::hasColumn('public_report_links', 'agreement_approved_at')) {
                $table->timestamp('agreement_approved_at')->nullable()->after('agreement_audit_json');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('public_report_links')) {
            return;
        }

        Schema::table('public_report_links', function (Blueprint $table) {
            $cols = [
                'agreement_approved_at',
                'agreement_audit_json',
                'agreement_otp_expires_at',
                'agreement_otp_hash',
                'agreement_signature_data',
                'agreement_signed_role',
                'agreement_signed_by',
                'agreement_status',
                'agreement_mode',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('public_report_links', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
