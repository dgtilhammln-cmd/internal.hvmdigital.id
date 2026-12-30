<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\McpToolExecutor;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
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

    public function test_fetch_social_metrics_youtube_and_tiktok(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9962',
            'company_name'  => 'PT Sosmed Metrics Test',
            'status'        => 'Active',
            'services_data' => json_encode([
                [
                    'id'     => 'svc_soc_9962',
                    'type'   => 'Social Media',
                    'status' => 'Active',
                ],
            ]),
        ]);

        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'youtube_api_key'],
            ['setting_value' => 'test-yt-key']
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'meta_access_token'],
            ['setting_value' => 'test-meta-token']
        );

        Http::fake([
            'www.googleapis.com/youtube/v3/*' => Http::response([
                'items' => [[
                    'statistics' => [
                        'viewCount'    => '12500',
                        'likeCount'    => '840',
                        'commentCount' => '45',
                    ],
                ]],
            ], 200),
            'www.tikwm.com/api/*' => Http::response([
                'code' => 0,
                'data' => [
                    'play_count'    => 9800,
                    'digg_count'    => 610,
                    'comment_count' => 32,
                    'share_count'   => 19,
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/accounts*' => Http::response([
                'data' => [[
                    'id'                         => 'pg_1',
                    'name'                       => 'HVM Client Page',
                    'instagram_business_account' => ['id' => 'ig_100', 'username' => 'hvmclient'],
                ]],
            ], 200),
            'graph.facebook.com/v21.0/ig_100/media*' => Http::response([
                'data' => [[
                    'id'             => 'media_999',
                    'permalink'      => 'https://www.instagram.com/reel/CxYz123AbC/',
                    'like_count'     => 412,
                    'comments_count' => 27,
                    'media_type'     => 'VIDEO',
                ]],
            ], 200),
            'graph.facebook.com/v21.0/media_999/insights*' => Http::response([
                'data' => [
                    ['name' => 'views', 'values' => [['value' => 15200]]],
                    ['name' => 'reach', 'values' => [['value' => 11900]]],
                    ['name' => 'saved', 'values' => [['value' => 88]]],
                    ['name' => 'shares', 'values' => [['value' => 34]]],
                ],
            ], 200),
        ]);

        $this->withSession($session)
            ->postJson('/dashboard/clients/9962/tracker/svc_soc_9962/fetch-social-metrics', [
                'url' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'       => true,
                'platform' => 'YouTube',
                'views'    => 12500,
                'likes'    => 840,
                'comments' => 45,
            ]);

        $this->withSession($session)
            ->postJson('/dashboard/clients/9962/tracker/svc_soc_9962/fetch-social-metrics', [
                'url' => 'https://www.tiktok.com/@hvmdigital/video/7123456789012345678',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'       => true,
                'platform' => 'TikTok',
                'views'    => 9800,
                'likes'    => 610,
                'comments' => 32,
                'shares'   => 19,
            ]);

        $this->withSession($session)
            ->postJson('/dashboard/clients/9962/tracker/svc_soc_9962/fetch-social-metrics', [
                'url' => 'https://www.instagram.com/reel/CxYz123AbC/',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'       => true,
                'platform' => 'Instagram',
                'source'   => 'meta_graph_api',
                'views'    => 15200,
                'reach'    => 11900,
                'likes'    => 412,
                'comments' => 27,
                'shares'   => 34,
                'saves'    => 88,
            ]);

        $this->withSession($session)
            ->postJson('/dashboard/clients/9962/tracker/svc_soc_9962/fetch-social-metrics', [
                'url' => 'not-a-valid-url',
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_public_report_link_ensure_toggle_and_regenerate(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9963',
            'company_name'  => 'PT Public Link Test',
            'status'        => 'Active',
            'services_data' => json_encode([
                [
                    'id'     => 'svc_soc_9963',
                    'type'   => 'Social Media',
                    'status' => 'Active',
                ],
            ]),
        ]);

        $res1 = $this->withSession($session)
            ->postJson('/dashboard/clients/9963/tracker/svc_soc_9963/public-link', ['action' => 'ensure'])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'is_active' => true]);

        $token1 = $res1->json('token');
        $url1 = (string) $res1->json('url');
        $this->assertEquals(16, strlen($token1));
        $this->assertStringContainsString('/ptpubliclinktest/social-media/' . $token1, $url1);

        // Toggle inactive
        $this->withSession($session)
            ->postJson('/dashboard/clients/9963/tracker/svc_soc_9963/public-link', ['action' => 'toggle'])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'is_active' => false, 'token' => $token1]);

        // Regenerate creates a new active token
        $res3 = $this->withSession($session)
            ->postJson('/dashboard/clients/9963/tracker/svc_soc_9963/public-link', ['action' => 'regenerate'])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'is_active' => true]);

        $this->assertNotEquals($token1, $res3->json('token'));

        // Configure expiry + PIN, then clear PIN
        $this->withSession($session)
            ->postJson('/dashboard/clients/9963/tracker/svc_soc_9963/public-link', [
                'action'     => 'configure',
                'expires_at' => '2027-01-31',
                'pin'        => '123456',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'         => true,
                'has_pin'    => true,
                'expires_at' => '2027-01-31',
            ]);

        $this->withSession($session)
            ->postJson('/dashboard/clients/9963/tracker/svc_soc_9963/public-link', [
                'action'     => 'configure',
                'expires_at' => '',
                'clear_pin'  => true,
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'         => true,
                'has_pin'    => false,
                'expires_at' => '',
            ]);
    }

    public function test_pagespeed_fallback_builtin_audit_when_google_returns_429(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9964',
            'company_name'  => 'PT Web Speed Test',
            'link_website'  => 'https://example-client.test',
            'status'        => 'Active',
            'services_data' => json_encode([
                [
                    'id'     => 'svc_web_9964',
                    'type'   => 'Website Development',
                    'status' => 'Active',
                ],
            ]),
        ]);

        Http::fake([
            'www.googleapis.com/pagespeedonline/*' => Http::response(['error' => 'rate limited'], 429),
            'example-client.test*'                 => Http::response(
                '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>PT Web Speed Test - Official Site</title><meta name="description" content="Deskripsi resmi website perusahaan untuk uji kecepatan."><link rel="canonical" href="https://example-client.test/"></head><body><header><nav></nav></header><main><h1>Selamat Datang</h1><img src="/hero.webp" alt="Hero" loading="lazy"></main><footer></footer></body></html>',
                200,
                ['Strict-Transport-Security' => 'max-age=31536000', 'X-Content-Type-Options' => 'nosniff']
            ),
        ]);

        $res = $this->withSession($session)
            ->postJson('/dashboard/clients/9964/tracker/svc_web_9964/check-pagespeed', [
                'url' => 'https://example-client.test',
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'     => true,
                'source' => 'builtin_audit',
            ]);

        $this->assertGreaterThanOrEqual(80, (int) $res->json('ps_desktop'));
        $this->assertEquals(100, (int) $res->json('ps_seo'));
    }

    public function test_send_report_credentials_masks_email_and_validates(): void
    {
        Mail::fake();

        // Invalid token -> 422
        $this->postJson('/api/report/send-credentials', ['token' => 'bad'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9965',
            'company_name'  => 'PT Borneo Iban Jaya Perkasa',
            'email'         => 'borneoibanjayaperkasa@gmail.com',
            'link_website'  => 'https://borneo.example.test',
            'status'        => 'Active',
            'services_data' => json_encode([
                [
                    'id'     => 'svc_web_9965',
                    'type'   => 'Website Development',
                    'status' => 'Active',
                ],
            ]),
        ]);

        DB::table('client_service_trackers')->insert([
            'client_id'    => '9965',
            'service_id'   => 'svc_web_9965',
            'tracker_data' => json_encode([
                'mode' => 'website',
                'meta' => [
                    'live_url'   => 'https://borneo.example.test',
                    'admin_url'  => 'https://borneo.example.test/admin',
                    'admin_user' => 'admin@borneo.test',
                    'admin_pass' => 'RahasiaSuper!123',
                ],
            ]),
            'updated_at'   => now(),
        ]);

        // Ensure SMTP config exists in ai_settings for this transaction
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_host'],
            ['setting_value' => 'smtp.example.test', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_port'],
            ['setting_value' => '465', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_username'],
            ['setting_value' => 'noreply@example.test', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_password'],
            ['setting_value' => Crypt::encryptString('secret-smtp'), 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_encryption'],
            ['setting_value' => 'ssl', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_from_address'],
            ['setting_value' => 'noreply@example.test', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_from_name'],
            ['setting_value' => 'HVM Digital', 'updated_at' => now()]
        );

        $linkRes = $this->withSession($session)
            ->postJson('/dashboard/clients/9965/tracker/svc_web_9965/public-link', ['action' => 'ensure'])
            ->assertStatus(200);
        $token = (string) $linkRes->json('token');

        $res = $this->postJson('/api/report/send-credentials', ['token' => $token])
            ->assertStatus(200)
            ->assertJson([
                'ok'           => true,
                'masked_email' => 'bor*******a@gmail.com',
            ]);

        $this->assertStringContainsString('bor*******a@gmail.com', (string) $res->json('message'));
    }

    public function test_agreement_modes_praktis_and_manual_otp_flow(): void
    {
        Mail::fake();
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9966',
            'company_name'  => 'PT Agreement Test',
            'email'         => 'client-agree@example.test',
            'status'        => 'Active',
            'services_data' => json_encode([
                [
                    'id'     => 'svc_seo_9966',
                    'type'   => 'SEO',
                    'status' => 'Active',
                ],
            ]),
        ]);

        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_host'],
            ['setting_value' => 'smtp.example.test', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_port'],
            ['setting_value' => '465', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_username'],
            ['setting_value' => 'noreply@example.test', 'updated_at' => now()]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_password'],
            ['setting_value' => Crypt::encryptString('secret-smtp'), 'updated_at' => now()]
        );

        $linkRes = $this->withSession($session)
            ->postJson('/dashboard/clients/9966/tracker/svc_seo_9966/public-link', ['action' => 'ensure'])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'agreement_mode' => 'praktis', 'agreement_status' => 'pending']);

        $token = (string) $linkRes->json('token');

        // 1. Praktis mode: 1-click confirm without OTP
        $this->postJson('/api/report/agreement/confirm', [
            'token'       => $token,
            'signer_name' => 'Budi Santoso',
            'signer_role' => 'Direktur',
        ])
            ->assertStatus(200)
            ->assertJson([
                'ok'          => true,
                'status'      => 'approved',
                'signed_by'   => 'Budi Santoso',
                'signed_role' => 'Direktur',
            ]);

        // 2. Admin resets agreement & switches to manual mode
        $this->withSession($session)
            ->postJson('/dashboard/clients/9966/tracker/svc_seo_9966/public-link', [
                'action'          => 'configure',
                'agreement_mode'  => 'manual',
                'reset_agreement' => true,
            ])
            ->assertStatus(200)
            ->assertJson([
                'ok'               => true,
                'agreement_mode'   => 'manual',
                'agreement_status' => 'pending',
            ]);

        $dummySig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // Manual mode without OTP fails with 422
        $this->postJson('/api/report/agreement/confirm', [
            'token'          => $token,
            'signer_name'    => 'Budi Santoso',
            'signature_data' => $dummySig,
        ])->assertStatus(422);

        // Request OTP
        $this->postJson('/api/report/agreement/request-otp', [
            'token'       => $token,
            'signer_name' => 'Budi Santoso',
        ])
            ->assertStatus(200)
            ->assertJson([
                'ok'           => true,
                'masked_email' => 'cli*******e@example.test',
            ]);

        // Simulate known OTP hash in DB and confirm
        DB::table('public_report_links')->where('token', $token)->update([
            'agreement_otp_hash' => password_hash('654321', PASSWORD_BCRYPT),
        ]);

        $this->postJson('/api/report/agreement/confirm', [
            'token'          => $token,
            'signer_name'    => 'Budi Santoso',
            'signer_role'    => 'Direktur',
            'signature_data' => $dummySig,
            'otp'            => '654321',
        ])
            ->assertStatus(200)
            ->assertJson([
                'ok'        => true,
                'status'    => 'approved',
                'signed_by' => 'Budi Santoso',
            ]);
    }

    public function test_mcp_update_seo_visitors_merges_monthly_counts(): void
    {
        Client::create([
            'client_id'     => '9967',
            'company_name'  => 'PT Visitor MCP Test',
            'status'        => 'Active',
            'services_data' => json_encode([
                ['id' => 'svc_seo_9967', 'type' => 'SEO', 'status' => 'Active'],
            ]),
        ]);

        $mcp = app(McpToolExecutor::class);
        $res = $mcp->execute('update_seo_visitors', [
            'company_name_or_id' => '9967',
            'visitors'           => [
                ['label' => 'Mei 26', 'count' => 1240],
                ['label' => 'Jun 26', 'count' => 1680],
            ],
        ]);

        $this->assertTrue($res['ok']);
        $this->assertCount(2, $res['visitors']);

        $res2 = $mcp->execute('update_seo_visitors', [
            'company_name_or_id' => 'PT Visitor MCP Test',
            'visitors'           => [
                ['label' => 'Jul 26', 'count' => 2150],
            ],
        ]);
        $this->assertTrue($res2['ok']);
        $this->assertCount(3, $res2['visitors']);
    }

    public function test_mcp_seo_leads_keyword_matching_and_ads_report(): void
    {
        Client::create([
            'client_id'     => '9968',
            'company_name'  => 'PT Genset Nusantara',
            'status'        => 'Active',
            'services_data' => json_encode([
                ['id' => 'svc_seo_9968', 'type' => 'SEO', 'status' => 'Active'],
                ['id' => 'svc_ads_9968', 'type' => 'Google Ads', 'status' => 'Active'],
            ]),
        ]);

        DB::table('client_service_trackers')->insert([
            'client_id'    => '9968',
            'service_id'   => 'svc_seo_9968',
            'service_type' => 'SEO',
            'progress_pct' => 50,
            'tracker_data' => json_encode([
                'keywords' => [
                    ['keyword' => 'Jasa sewa genset jakarta', 'start_pos' => '25'],
                    ['keyword' => 'Distributor genset murah', 'start_pos' => '15'],
                ],
            ]),
            'updated_at'   => now(),
        ]);

        $mcp = app(McpToolExecutor::class);
        $seoRes = $mcp->execute('update_seo_leads_and_devices', [
            'company_name_or_id' => '9968',
            'leads_by_source'    => [
                ['source' => '/jasa-sewa-genset', 'leads' => 10],
            ],
            'devices' => ['mobile' => 76, 'desktop' => 22, 'tablet' => 2],
        ]);

        $this->assertTrue($seoRes['ok']);
        $this->assertEquals(10, $seoRes['matched_leads']);

        $adsRes = $mcp->execute('update_ads_report', [
            'company_name_or_id' => '9968',
            'summary'            => ['spend' => 5000000, 'impressions' => 45000, 'clicks' => 2250, 'leads' => 35],
            'devices'            => ['mobile' => 82, 'desktop' => 17, 'tablet' => 1],
            'keywords'           => [
                ['keyword' => 'sewa genset jakarta', 'clicks' => 1200, 'impressions' => 20000, 'spend' => 2600000, 'leads' => 22],
            ],
        ]);

        $this->assertTrue($adsRes['ok']);
        $this->assertEquals(35, $adsRes['leads']);
    }

    public function test_dedicated_social_content_crud_page_and_per_platform_metrics(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        Client::create([
            'client_id'     => '9969',
            'company_name'  => 'PT Dedicated CRUD Test',
            'status'        => 'Active',
            'services_data' => json_encode([
                ['id' => 'svc_soc_9969', 'type' => 'Social Media', 'status' => 'Active'],
                ['id' => 'svc_cnt_9969', 'type' => 'Content Creator', 'status' => 'Active'],
            ]),
        ]);

        // Create page renders cleanly
        $this->withSession($session)
            ->get('/dashboard/clients/9969/tracker/svc_soc_9969/content/create')
            ->assertStatus(200)
            ->assertSee('Tambah Konten Baru');

        // Save content with per-platform metrics via unified Content Creator route
        $saveRes = $this->withSession($session)
            ->postJson('/dashboard/clients/9969/tracker/svc_cnt_9969/content', [
                'title'        => 'Reels Edukasi Genset',
                'platform'     => 'IG Reels',
                'status'       => 'Published',
                'publish_date' => '2026-12-30',
                'live_urls'    => [
                    'youtube_shorts' => 'https://youtube.com/shorts/abc123',
                    'ig_reels'       => 'https://www.instagram.com/reel/xyz789/',
                    'tiktok'         => 'https://www.tiktok.com/@hvm/video/111',
                    'threads'        => '',
                ],
                'platform_metrics' => [
                    'youtube_shorts' => ['views' => 1000, 'likes' => 80],
                    'ig_reels'       => ['views' => 2500, 'likes' => 190],
                    'tiktok'         => ['views' => 5000, 'likes' => 420],
                    'threads'        => ['views' => 0, 'likes' => 0],
                ],
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $cid = (string) $saveRes->json('id');
        $row = DB::table('client_service_trackers')
            ->where('client_id', '9969')
            ->where('service_id', 'svc_soc_9969')
            ->first();
        $this->assertNotNull($row);
        $data = json_decode((string) $row->tracker_data, true);
        $this->assertEquals(8500, $data['contents'][0]['metrics']['views']);
        $this->assertEquals(690, $data['contents'][0]['metrics']['likes']);

        // Edit page renders
        $this->withSession($session)
            ->get('/dashboard/clients/9969/tracker/svc_soc_9969/content/' . $cid)
            ->assertStatus(200)
            ->assertSee('Reels Edukasi Genset');

        // Delete item
        $this->withSession($session)
            ->deleteJson('/dashboard/clients/9969/tracker/svc_soc_9969/content/' . $cid)
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }
}
