<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Team;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default'                    => 'mysql',
            'database.connections.mysql.database' => 'hvm_internal',
        ]);
        DB::purge('mysql');
        DB::connection('mysql')->beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::connection('mysql')->rollBack();
        parent::tearDown();
    }

    public function test_workspace_full_workflow_tasks_mapping_docs_and_notulen_sync(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'    => '9971',
            'company_name' => 'PT Workspace Test',
            'status'       => 'Active',
        ]);

        $notulenId = DB::table('meeting_ai_insights')->insertGetId([
            'title'      => 'Kickoff Website PT Workspace',
            'client_id'  => '9971',
            'notulen'    => "- Finalisasi sitemap\n- Upload aset ke HVM Cloud",
            'created_at' => now(),
        ]);

        // Index & Create Workspace
        $this->withSession($session)->get('/dashboard/workspace')->assertStatus(200)->assertSee('Workspace');

        $this->withSession($session)->post('/dashboard/workspace', [
            'name'        => 'Project Web PT Workspace',
            'type'        => 'client',
            'client_id'   => '9971',
            'description' => 'Kolaborasi web dev',
        ])->assertRedirect();

        $ws = Workspace::where('client_id', '9971')->first();
        $this->assertNotNull($ws);

        $this->withSession($session)->get("/dashboard/workspace/{$ws->id}")
            ->assertStatus(200)
            ->assertSee('Project Web PT Workspace')
            ->assertSee('Kickoff Website PT Workspace');

        // Tasks & Comment
        $tRes = $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/tasks", [
            'title'    => 'Desain Homepage',
            'status'   => 'todo',
            'priority' => 'high',
        ])->assertStatus(200)->assertJsonPath('ok', true);
        $taskId = $tRes->json('task.id');

        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/tasks/{$taskId}", [
            'status' => 'done',
        ])->assertStatus(200)->assertJsonPath('task.status', 'done');

        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/tasks/{$taskId}/comments", [
            'body' => 'Sudah oke dan siap review.',
        ])->assertStatus(200)->assertJsonPath('ok', true);

        // Mapping & Node-to-Task
        $mRes = $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/maps", [
            'title'    => 'Sitemap Utama',
            'map_type' => 'sitemap',
        ])->assertStatus(200)->assertJsonPath('ok', true);
        $mapId = $mRes->json('map.id');

        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/maps/{$mapId}/node-to-task", [
            'node_id' => 'n_root',
            'title'   => 'Implementasi Sitemap Utama',
        ])->assertStatus(200)->assertJsonPath('ok', true);

        // Docs
        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/docs", [
            'title'    => 'Brief Desain',
            'category' => 'brief',
            'content'  => 'Gunakan tema minimalis.',
        ])->assertStatus(200)->assertJsonPath('ok', true);

        // AI Notulen Sync (Generate Tasks, Map, Doc)
        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/notulen/{$notulenId}/generate-tasks")
            ->assertStatus(200)->assertJsonPath('ok', true)->assertJsonPath('count', 2);

        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/notulen/{$notulenId}/generate-map")
            ->assertStatus(200)->assertJsonPath('ok', true);

        $this->withSession($session)->postJson("/dashboard/workspace/{$ws->id}/notulen/{$notulenId}/import-doc")
            ->assertStatus(200)->assertJsonPath('ok', true);
    }

    public function test_restricted_bd_cannot_access_unassigned_client_workspace(): void
    {
        Client::create([
            'client_id'    => '9972',
            'company_name' => 'PT Rahasia Workspace',
            'status'       => 'Active',
        ]);

        $ws = Workspace::create([
            'slug'      => 'secret-ws-9972',
            'name'      => 'Secret Client Workspace',
            'type'      => 'client',
            'client_id' => '9972',
            'status'    => 'active',
        ]);

        Team::create([
            'team_id'             => '9973',
            'name'                => 'BD Terbatas WS',
            'email'               => 'bdws@test.local',
            'password'            => bcrypt('secret'),
            'role'                => 'staff',
            'status'              => 'Active',
            'client_access_scope' => 'selected',
            'allowed_clients'     => [],
            'allowed_pages'       => ['dashboard', 'workspace'],
        ]);

        $bdSession = ['team_id' => '9973', 'admin' => 'BD Terbatas WS', 'role' => 'staff'];

        $this->withSession($bdSession)->get('/dashboard/workspace')
            ->assertStatus(200)
            ->assertDontSee('Secret Client Workspace');

        $this->withSession($bdSession)->get("/dashboard/workspace/{$ws->id}")
            ->assertStatus(403);
    }
}
