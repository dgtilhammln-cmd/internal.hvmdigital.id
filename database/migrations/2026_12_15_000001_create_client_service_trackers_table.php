<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('client_service_trackers')) {
            Schema::create('client_service_trackers', function (Blueprint $table) {
                $table->id();
                $table->string('client_id', 32)->index();
                $table->string('service_id', 64)->index();
                $table->string('service_type', 80)->default('SEO');
                $table->unsignedTinyInteger('progress_pct')->default(0);
                $table->longText('tracker_data')->nullable();
                $table->string('updated_by', 120)->nullable();
                $table->timestamps();

                $table->unique(['client_id', 'service_id'], 'cst_client_service_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_service_trackers');
    }
};
