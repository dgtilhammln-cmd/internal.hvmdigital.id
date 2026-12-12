<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('company_drive_items')) {
            Schema::create('company_drive_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('type', 16)->default('file')->index(); // folder | file
                $table->string('name', 255);
                $table->string('file_path', 500)->nullable();
                $table->string('file_ext', 20)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('created_by', 120)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_drive_items');
    }
};
