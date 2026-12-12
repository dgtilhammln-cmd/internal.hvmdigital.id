<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Support\PageAccess;
use App\Support\TotpService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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

    public function test_security_headers_are_present(): void
    {
        $res = $this->get('/');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($res->headers->get('Content-Security-Policy'));
    }

    public function test_global_per_account_lockout_blocks_distributed_ip_bruteforce(): void
    {
        $email = 'locktest9992@hvmdigital.id';
        Team::create([
            'team_id'       => '9992',
            'name'          => 'Lock Tester',
            'role'          => 'staff',
            'status'        => 'active',
            'email'         => $email,
            'password'      => Hash::make('StrongPass99!'),
            'token_version' => 1,
        ]);

        $accountKey = 'login_acct:' . sha1(strtolower($email));
        RateLimiter::clear($accountKey);

        for ($i = 1; $i <= 10; $i++) {
            $ip = "10.0.0.{$i}";
            RateLimiter::clear(strtolower($email) . '|' . $ip);
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/login', ['username' => $email, 'password' => 'wrong-' . $i])
                ->assertRedirect();
        }

        // 11th attempt from a brand new IP must be blocked by global per-account lockout
        $res = $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.99'])
            ->post('/login', ['username' => $email, 'password' => 'StrongPass99!']);
        $res->assertRedirect();
        $res->assertSessionHas('login_error');

        RateLimiter::clear($accountKey);
    }

    public function test_token_version_mismatch_revokes_active_session(): void
    {
        $staff = Team::create([
            'team_id'       => '9993',
            'name'          => 'Token Tester',
            'role'          => 'staff',
            'status'        => 'active',
            'email'         => 'token9993@hvmdigital.id',
            'password'      => Hash::make('secret123'),
            'allowed_pages' => ['clients'],
            'token_version' => 1,
        ]);

        $session = [
            'admin'         => $staff->name,
            'role'          => 'staff',
            'team_id'       => $staff->team_id,
            'token_version' => 1,
        ];

        $this->withSession($session)->get('/dashboard/clients')->assertOk();

        // Simulate password/role change incrementing token_version
        $staff->update(['token_version' => 2]);
        PageAccess::forgetCache($staff->team_id);

        $this->withSession($session)->get('/dashboard/clients')->assertRedirect('/');
    }

    public function test_repeated_bypass_attempts_trigger_auto_freeze(): void
    {
        $staff = Team::create([
            'team_id'       => '9994',
            'name'          => 'Bypass Tester',
            'role'          => 'staff',
            'status'        => 'active',
            'email'         => 'bypass9994@hvmdigital.id',
            'password'      => Hash::make('secret123'),
            'allowed_pages' => ['clients'],
            'token_version' => 1,
        ]);

        Cache::forget("hvm_bypass_strikes:{$staff->team_id}");

        $session = [
            'admin'         => $staff->name,
            'role'          => 'staff',
            'team_id'       => $staff->team_id,
            'token_version' => 1,
        ];

        for ($i = 1; $i <= 4; $i++) {
            $this->withSession($session)->get('/dashboard/payment')->assertStatus(403);
        }

        // 5th bypass attempt triggers auto_freeze & redirects to login
        $this->withSession($session)->get('/dashboard/payment')->assertRedirect('/');

        $fresh = Team::find($staff->team_id);
        $this->assertSame('inactive', $fresh->status);
        $this->assertSame(2, (int) $fresh->token_version);
    }

    public function test_totp_2fa_challenge_and_verification_for_super_admin(): void
    {
        $secret = TotpService::generateSecret(16);
        $email = 'super2fa9995@hvmdigital.id';
        Team::create([
            'team_id'       => '9995',
            'name'          => 'Super 2FA',
            'role'          => 'super_admin',
            'status'        => 'active',
            'email'         => $email,
            'password'      => Hash::make('SuperPass99!'),
            'totp_secret'   => Crypt::encryptString($secret),
            'totp_enabled'  => true,
            'token_version' => 1,
        ]);

        RateLimiter::clear(strtolower($email) . '|127.0.0.1');
        RateLimiter::clear('login_acct:' . sha1(strtolower($email)));
        RateLimiter::clear('2fa_verify:9995');

        $res = $this->post('/login', ['username' => $email, 'password' => 'SuperPass99!']);
        $res->assertRedirect('/login/2fa');
        $this->assertNull(session('admin'));

        // Wrong OTP fails
        $this->post('/login/2fa', ['code' => '000000'])->assertRedirect();
        $this->assertNull(session('admin'));

        // Valid OTP completes login
        $validCode = TotpService::codeAt($secret, (int) floor(time() / 30));
        $okRes = $this->post('/login/2fa', ['code' => $validCode]);
        $okRes->assertRedirect('/dashboard');
        $this->assertSame('Super 2FA', session('admin'));
    }

    public function test_private_cloud_file_requires_cloud_permission(): void
    {
        $privateDir = storage_path('app/private/cloud_drive');
        if (!is_dir($privateDir)) {
            @mkdir($privateDir, 0755, true);
        }
        $fname = 'test_secret_' . bin2hex(random_bytes(4)) . '.txt';
        $fpath = $privateDir . DIRECTORY_SEPARATOR . $fname;
        file_put_contents($fpath, 'rahasia perusahaan');

        $fileId = DB::table('company_drive_items')->insertGetId([
            'type'       => 'file',
            'name'       => 'Dokumen Rahasia.txt',
            'file_path'  => 'private:' . $fname,
            'file_ext'   => 'txt',
            'file_size'  => 18,
            'created_by' => 'Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $deniedStaff = Team::create([
                'team_id'       => '9996',
                'name'          => 'No Cloud Staff',
                'role'          => 'staff',
                'status'        => 'active',
                'allowed_pages' => ['clients'],
                'token_version' => 1,
            ]);
            $this->withSession([
                'admin'         => $deniedStaff->name,
                'role'          => 'staff',
                'team_id'       => $deniedStaff->team_id,
                'token_version' => 1,
            ])->get('/dashboard/cloud/file/' . $fileId)->assertStatus(403);

            $allowedStaff = Team::create([
                'team_id'       => '9997',
                'name'          => 'Cloud Staff',
                'role'          => 'staff',
                'status'        => 'active',
                'allowed_pages' => ['cloud'],
                'token_version' => 1,
            ]);
            $this->withSession([
                'admin'         => $allowedStaff->name,
                'role'          => 'staff',
                'team_id'       => $allowedStaff->team_id,
                'token_version' => 1,
            ])->get('/dashboard/cloud/file/' . $fileId)->assertOk();
        } finally {
            @unlink($fpath);
        }
    }

    public function test_csp_has_no_unsafe_eval_and_blocks_objects(): void
    {
        $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }
}
