<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reminder_logs')) {
            Schema::create('reminder_logs', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 30); // contract | invoice
                $table->string('ref_id', 80);
                $table->date('target_date')->nullable();
                $table->string('email', 160);
                $table->timestamp('sent_at')->useCurrent();
                $table->unique(['kind', 'ref_id', 'target_date'], 'uniq_reminder_once');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
