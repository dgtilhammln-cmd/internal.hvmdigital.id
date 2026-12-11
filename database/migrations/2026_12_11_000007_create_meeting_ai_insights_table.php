<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('meeting_ai_insights')) {
            Schema::create('meeting_ai_insights', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->nullable()->index();
                $table->string('client_id', 32)->nullable()->index();
                $table->unsignedBigInteger('prospect_id')->nullable()->index();
                $table->string('title', 200);
                $table->string('mode', 20)->default('mic'); // mic | meet_tab | upload
                $table->longText('transcript')->nullable();
                $table->longText('notulen')->nullable();
                $table->longText('character_analysis')->nullable();
                $table->longText('company_analysis')->nullable();
                $table->longText('pitching_battlecard')->nullable();
                $table->unsignedTinyInteger('deal_score')->nullable();
                $table->string('created_by', 120)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_ai_insights');
    }
};
