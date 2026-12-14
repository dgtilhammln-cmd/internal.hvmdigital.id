<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SerpRankingTest extends TestCase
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

    public function test_serper_check_updates_keyword_positions_and_status(): void
    {
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'serper_api_key'],
            ['setting_value' => 'test-serper-key-123']
        );

        Client::create([
            'client_id'     => '9998',
            'company_name'  => 'PT Genset Test',
            'status'        => 'Active',
            'link_website'  => 'https://www.globalgenset.co.id',
            'services_data' => json_encode([
                [
                    'id'       => 'svc_seo_test',
                    'type'     => 'SEO',
                    'status'   => 'Active',
                    'keywords' => 'Distributor genset jakarta, Sewa genset murah',
                ],
            ]),
        ]);

        Http::fake([
            'https://google.serper.dev/search' => Http::sequence()
                ->push([
                    'organic' => [
                        ['position' => 1, 'link' => 'https://example.com/a'],
                        ['position' => 4, 'link' => 'https://globalgenset.co.id/distributor-jakarta'],
                    ],
                ], 200)
                ->push([
                    'organic' => [
                        ['position' => 1, 'link' => 'https://other.com/b'],
                    ],
                ], 200),
        ]);

        $res = $this->withSession([
            'admin' => 'SuperTester',
            'role'  => 'super_admin',
        ])->postJson('/dashboard/clients/9998/tracker/svc_seo_test/check-serp', [
            'target_domain' => 'globalgenset.co.id',
            'active_month'  => 1,
            'tracker_data'  => [
                'keywords' => [
                    ['keyword' => 'Distributor genset jakarta', 'start_pos' => '', 'current_pos' => '', 'monthly_pos' => [], 'kw_status' => 'Aktif', 'target_pos' => 'Page 1', 'status' => 'Proses'],
                    ['keyword' => 'Sewa genset murah', 'start_pos' => '', 'current_pos' => '', 'monthly_pos' => [], 'kw_status' => 'Aktif', 'target_pos' => 'Page 1', 'status' => 'Proses'],
                ],
                'months' => [],
            ],
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('checked', 2)
            ->assertJsonPath('found', 1)
            ->assertJsonPath('tracker_data.keywords.0.current_pos', '4')
            ->assertJsonPath('tracker_data.keywords.0.monthly_pos.1', '4')
            ->assertJsonPath('tracker_data.keywords.0.status', 'Page 1')
            ->assertJsonPath('tracker_data.keywords.1.current_pos', '>100')
            ->assertJsonPath('tracker_data.keywords.1.monthly_pos.1', '>100');
    }
}
