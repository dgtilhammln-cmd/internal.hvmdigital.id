<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('workspaces')) {
            Schema::create('workspaces', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('name', 160);
                $table->text('description')->nullable();
                $table->string('type', 20)->default('client'); // client | internal
                $table->string('client_id', 64)->nullable()->index();
                $table->unsignedBigInteger('cloud_folder_id')->nullable();
                $table->string('status', 20)->default('active'); // active | archived
                $table->string('created_by', 120)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('workspace_tasks')) {
            Schema::create('workspace_tasks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('status', 30)->default('todo')->index(); // backlog | todo | in_progress | review | done
                $table->string('priority', 20)->default('medium'); // low | medium | high | urgent
                $table->string('service_label', 60)->nullable();
                $table->string('assignee_team_id', 64)->nullable()->index();
                $table->date('due_date')->nullable();
                $table->integer('position_order')->default(0);
                $table->longText('checklist_json')->nullable();
                $table->text('cloud_file_ids')->nullable();
                $table->unsignedBigInteger('notulen_id')->nullable();
                $table->string('map_node_id', 64)->nullable();
                $table->string('created_by', 120)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('workspace_task_comments')) {
            Schema::create('workspace_task_comments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('task_id')->index();
                $table->string('team_id', 64)->nullable();
                $table->string('author_name', 120);
                $table->text('body');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('workspace_maps')) {
            Schema::create('workspace_maps', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('title', 160);
                $table->string('map_type', 30)->default('mindmap'); // mindmap | sitemap | seo_cluster | funnel | flowchart
                $table->longText('nodes_json')->nullable();
                $table->longText('edges_json')->nullable();
                $table->unsignedBigInteger('notulen_id')->nullable();
                $table->string('created_by', 120)->nullable();
                $table->string('updated_by', 120)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('workspace_docs')) {
            Schema::create('workspace_docs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('title', 200);
                $table->longText('content')->nullable();
                $table->string('category', 40)->default('brief'); // brief | sop | copywriting | meeting_summary | other
                $table->unsignedBigInteger('notulen_id')->nullable();
                $table->string('created_by', 120)->nullable();
                $table->string('updated_by', 120)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('workspace_activities')) {
            Schema::create('workspace_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('actor_name', 120);
                $table->string('action', 60);
                $table->string('summary', 255);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_activities');
        Schema::dropIfExists('workspace_docs');
        Schema::dropIfExists('workspace_maps');
        Schema::dropIfExists('workspace_task_comments');
        Schema::dropIfExists('workspace_tasks');
        Schema::dropIfExists('workspaces');
    }
};
