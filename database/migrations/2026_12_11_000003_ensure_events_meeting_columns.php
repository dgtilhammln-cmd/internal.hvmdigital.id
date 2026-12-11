<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table) {
                $table->id();
                $table->string('title', 255);
                $table->text('detail')->nullable();
                $table->date('event_date');
                $table->time('time_start')->nullable();
                $table->string('color', 30)->default('green');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'meeting_type')) $table->string('meeting_type', 100)->nullable();
            if (!Schema::hasColumn('events', 'meeting_mode')) $table->string('meeting_mode', 20)->nullable();
            if (!Schema::hasColumn('events', 'target_type'))  $table->string('target_type', 20)->nullable();
            if (!Schema::hasColumn('events', 'target_name'))  $table->string('target_name', 255)->nullable();
            if (!Schema::hasColumn('events', 'target_id'))    $table->integer('target_id')->nullable();
            if (!Schema::hasColumn('events', 'location'))     $table->text('location')->nullable();
            if (!Schema::hasColumn('events', 'log_hasil'))    $table->text('log_hasil')->nullable();
            if (!Schema::hasColumn('events', 'lat'))          $table->float('lat', 10, 6)->nullable();
            if (!Schema::hasColumn('events', 'lng'))          $table->float('lng', 10, 6)->nullable();
            if (!Schema::hasColumn('events', 'coords_raw'))   $table->string('coords_raw', 255)->nullable();
            if (!Schema::hasColumn('events', 'photos'))       $table->text('photos')->nullable();
            if (!Schema::hasColumn('events', 'teams_involved')) $table->text('teams_involved')->nullable();
        });
    }

    public function down(): void
    {
        // Non-destructive
    }
};
