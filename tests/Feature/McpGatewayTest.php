<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\McpAuditLog;
use App\Models\Payment;
use App\Services\McpToolExecutor;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class McpGatewayTest extends TestCase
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
        if (DB::connection('mysql')->transactionLevel() > 0) {
            DB::connection('mysql')->rollBack();
        }
        parent::tearDown();
    }

    public function test_unguessable_mcp_gateway_auth_fuzzy_sanity_update_and_soft_delete(): void
    {
        $mcp = app(McpToolExecutor::class);
        $creds = $mcp->regenerateCredentials();
        DB::table('ai_settings')->updateOrInsert(['setting_key' => 'mcp_enabled'], ['setting_value' => '1']);
        DB::table('ai_settings')->updateOrInsert(['setting_key' => 'mcp_safe_amount_limit'], ['setting_value' => '5000000']);

        $url = '/api/gw/' . $creds['slug'];
        $headers = ['Authorization' => 'Bearer ' . $creds['token']];

        // 1. Guessable / wrong slug returns 404
        $this->postJson('/api/gw/guessable_mcp_endpoint_123456', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], $headers)
            ->assertStatus(404);

        // 2. Wrong bearer token returns 401
        $this->postJson($url, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Authorization' => 'Bearer wrong'])
            ->assertStatus(401);

        // 3. tools/list returns all 32 tools (Read + Action + Meeting + Finance + SEO + Content Calendar + Ads/Visitors)
        $listRes = $this->postJson($url, ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], $headers)
            ->assertStatus(200);
        $this->assertCount(32, $listRes->json('result.tools'));

        // 4. Fuzzy match ambiguity asks for clarification
        Client::create(['client_id' => 'T-MCP-1', 'company_name' => 'PT Abadi Jaya', 'status' => 'Active']);
        Client::create(['client_id' => 'T-MCP-2', 'company_name' => 'PT Abadi Sentosa', 'status' => 'Active']);

        $ambigRes = $this->postJson($url, [
            'jsonrpc' => '2.0',
            'id'      => 3,
            'method'  => 'tools/call',
            'params'  => [
                'name'      => 'create_transaction',
                'arguments' => ['type' => 'income', 'party_name' => 'PT Abadi', 'amount' => 500000],
            ],
        ], $headers)->assertStatus(200);
        $this->assertSame('needs_clarification', $ambigRes->json('result.structuredContent.status'));

        // 5. Sanity check (> 5,000,000) -> draft_pending_review
        $highRes = $this->postJson($url, [
            'jsonrpc' => '2.0',
            'id'      => 4,
            'method'  => 'tools/call',
            'params'  => [
                'name'      => 'create_transaction',
                'arguments' => ['type' => 'income', 'party_name' => 'PT Abadi Jaya', 'client_id' => 'T-MCP-1', 'amount' => 7500000, 'description' => 'DP Web'],
            ],
        ], $headers)->assertStatus(200);
        $payId = $highRes->json('result.structuredContent.id');
        $this->assertSame('draft_pending_review', $highRes->json('result.structuredContent.status'));

        // 6. Update transaction logs old_value and new_value
        $this->postJson($url, [
            'jsonrpc' => '2.0',
            'id'      => 5,
            'method'  => 'tools/call',
            'params'  => [
                'name'      => 'update_transaction',
                'arguments' => ['id' => $payId, 'type' => 'income', 'amount' => 750000],
            ],
        ], $headers)->assertStatus(200);

        $audit = McpAuditLog::where('tool_name', 'update_transaction')->where('target_id', $payId)->first();
        $this->assertNotNull($audit);
        $this->assertSame(7500000.0, (float) $audit->old_value['amount']);
        $this->assertSame(750000.0, (float) $audit->new_value['amount']);

        // 7. Archive transaction uses SoftDeletes (deleted_at set, row preserved)
        $this->postJson($url, [
            'jsonrpc' => '2.0',
            'id'      => 6,
            'method'  => 'tools/call',
            'params'  => [
                'name'      => 'archive_transaction',
                'arguments' => ['id' => $payId, 'reason' => 'Salah input'],
            ],
        ], $headers)->assertStatus(200);

        $trashed = Payment::withTrashed()->where('payment_id', $payId)->first();
        $this->assertNotNull($trashed);
        $this->assertNotNull($trashed->deleted_at);
        $this->assertSame('void', $trashed->approval_status);

        // 8. OAuth flow: unauthenticated -> login page; non-super_admin -> 403; super_admin -> OAuth PKCE token works
        $this->get('/oauth/authorize?redirect_uri=https://claude.ai/api/mcp/auth_callback&client_id=claude')
            ->assertRedirect('/');

        $staff = \App\Models\Team::create([
            'team_id'  => '9901',
            'name'     => 'Staff Test',
            'email'    => 'staff_mcp@test.local',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123!'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);
        $this->withSession([
            'team_id' => $staff->team_id,
            'admin'   => $staff->name,
            'role'    => 'staff',
        ])->get('/oauth/authorize?redirect_uri=https://claude.ai/api/mcp/auth_callback&client_id=claude')
            ->assertStatus(403);

        $super = \App\Models\Team::create([
            'team_id'  => '9902',
            'name'     => 'Super Test',
            'email'    => 'super_mcp@test.local',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret123!'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);
        $verifier = 'test_pkce_verifier_1234567890';
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $approveRes = $this->withSession([
            'team_id' => $super->team_id,
            'admin'   => $super->name,
            'role'    => 'super_admin',
        ])->post('/oauth/authorize/approve', [
            'redirect_uri'          => 'https://claude.ai/api/mcp/auth_callback',
            'state'                 => 'st_abc',
            'client_id'             => 'claude',
            'code_challenge'        => $challenge,
            'code_challenge_method' => 'S256',
        ]);
        $approveRes->assertStatus(200);
        preg_match('/code=([^&"\']+)/', $approveRes->getContent(), $m);
        $this->assertNotEmpty($m[1] ?? '');
        $q = ['code' => urldecode($m[1])];

        $tokRes = $this->postJson('/api/oauth/token', [
            'grant_type'    => 'authorization_code',
            'code'          => $q['code'],
            'redirect_uri'  => 'https://claude.ai/api/mcp/auth_callback',
            'code_verifier' => $verifier,
        ])->assertStatus(200);

        $oauthToken = $tokRes->json('access_token');
        $this->assertStringStartsWith('hvmoauth_', $oauthToken);

        $this->postJson($url, ['jsonrpc' => '2.0', 'id' => 99, 'method' => 'tools/list'], [
            'Authorization' => 'Bearer ' . $oauthToken,
        ])->assertStatus(200);

        // 9. Untrusted redirect_uri phishing attempt blocked with 400
        $this->withSession([
            'team_id' => $super->team_id,
            'admin'   => $super->name,
            'role'    => 'super_admin',
        ])->get('/oauth/authorize?redirect_uri=https://evil-phish.example/cb&client_id=evil')
            ->assertStatus(400);

        // 10. Revoking OAuth token immediately blocks further access (401)
        DB::table('mcp_oauth_tokens')->where('token_hash', hash('sha256', $oauthToken))->update(['revoked_at' => now()]);
        $this->postJson($url, ['jsonrpc' => '2.0', 'id' => 100, 'method' => 'tools/list'], [
            'Authorization' => 'Bearer ' . $oauthToken,
        ])->assertStatus(401);
    }
}
