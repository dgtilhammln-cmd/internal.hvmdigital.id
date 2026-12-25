<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public_report_links')) {
            return;
        }

        Schema::create('public_report_links', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('client_id', 32)->index();
            $table->string('service_id', 64)->index();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_report_links');
    }
};
