<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\McpToolExecutor;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SocialContentCalendarTest extends TestCase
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

    public function test_social_content_calendar_page_report_and_mcp_planner(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9961',
            'company_name'  => 'PT Sosmed Calendar Test',
            'status'        => 'Active',
            'services_data' => json_encode([
                [
                    'id'     => 'svc_soc_9961',
                    'type'   => 'Social Media',
                    'status' => 'Active',
                ],
            ]),
        ]);

        // Page renders
        $this->withSession($session)
            ->get('/dashboard/clients/9961/tracker/svc_soc_9961/page')
            ->assertStatus(200)
            ->assertSee('Tambah Konten');

        // MCP create_content_plan
        $mcp = app(McpToolExecutor::class);
        $resCreate = $mcp->execute('create_content_plan', [
            'company_name_or_id' => 'PT Sosmed Calendar Test',
            'items'              => [
                [
                    'title'        => 'Hook Edukasi Filter Industri',
                    'publish_date' => date('Y-m-d'),
                    'platform'     => 'IG Reels',
                    'pillar'       => 'Edukasi',
                    'status'       => 'Ide',
                    'caption'      => 'Cek tips memilih filter!',
                ],
            ],
        ], '127.0.0.1');

        $this->assertTrue($resCreate['ok']);
        $this->assertEquals(1, $resCreate['added']);

        // MCP update_content_item
        $resUpd = $mcp->execute('update_content_item', [
            'company_name_or_id' => '9961',
            'title_or_id'        => 'Hook Edukasi Filter Industri',
            'status'             => 'Published',
            'views'              => 5400,
            'likes'              => 320,
        ], '127.0.0.1');
        $this->assertTrue($resUpd['ok']);

        // MCP get_content_calendar
        $resGet = $mcp->execute('get_content_calendar', [
            'company_name_or_id' => '9961',
        ], '127.0.0.1');
        $this->assertTrue($resGet['ok']);
        $this->assertCount(1, $resGet['data']['contents']);

        // Report renders with content item
        $this->withSession($session)
            ->get('/dashboard/clients/9961/tracker/svc_soc_9961/report')
            ->assertStatus(200)
            ->assertSee('Progress Konten &amp; Social Media', false)
            ->assertSee('Hook Edukasi Filter Industri')
            ->assertSee('5,400');
    }
}
