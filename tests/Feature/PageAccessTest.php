<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Support\PageAccess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PageAccessTest extends TestCase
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

    private function createTestStaff(array $overrides = []): Team
    {
        return Team::create(array_merge([
            'team_id'       => '9991',
            'name'          => 'Staff Tester',
            'position'      => 'Staff',
            'role'          => 'staff',
            'status'        => 'active',
            'email'         => 'staff9991@hvmdigital.id',
            'password'      => Hash::make('secret123'),
            'allowed_pages' => ['clients', 'cloud'],
        ], $overrides));
    }

    public function test_staff_can_only_access_checked_pages_and_cannot_bypass_by_url(): void
    {
        $staff = $this->createTestStaff();
        $session = [
            'admin'   => $staff->name,
            'role'    => 'staff',
            'team_id' => $staff->team_id,
        ];

        $this->withSession($session)->get('/dashboard/clients')->assertOk();
        $this->withSession($session)->get('/dashboard/cloud')->assertOk();

        // /dashboard redirects to first allowed page when dashboard is unchecked
        $this->withSession($session)->get('/dashboard')->assertRedirect('/dashboard/clients');

        // Direct URL bypass attempts must return 403
        foreach ([
            '/dashboard/prospects',
            '/dashboard/teams',
            '/dashboard/ai-meeting',
            '/dashboard/payment',
            '/dashboard/performance',
            '/dashboard/performance/neraca',
            '/dashboard/invoice',
            '/dashboard/settings',
        ] as $blockedUrl) {
            Cache::forget("hvm_bypass_strikes:{$staff->team_id}");
            $this->withSession($session)->get($blockedUrl)->assertStatus(403);
        }

        Cache::forget("hvm_bypass_strikes:{$staff->team_id}");
        // AJAX/JSON bypass attempts must return 403 JSON
        $this->withSession($session)
            ->postJson('/dashboard/payment/income', [])
            ->assertStatus(403);

        Cache::forget("hvm_bypass_strikes:{$staff->team_id}");
        // Staff cannot mutate teams even if granted teams view later
        $this->withSession($session)
            ->post('/dashboard/teams', ['name' => 'Hacker'])
            ->assertStatus(403);
    }

    public function test_revoking_page_access_or_deactivating_takes_effect_immediately(): void
    {
        $staff = $this->createTestStaff(['allowed_pages' => ['clients', 'invoice']]);
        $session = [
            'admin'   => $staff->name,
            'role'    => 'staff',
            'team_id' => $staff->team_id,
        ];

        $this->withSession($session)->get('/dashboard/invoice')->assertOk();
        $this->withSession($session)->get('/dashboard/clients')->assertOk();

        // Revoke invoice immediately
        $staff->update(['allowed_pages' => ['clients']]);
        PageAccess::forgetCache($staff->team_id);

        $this->withSession($session)->get('/dashboard/invoice')->assertStatus(403);

        // Deactivate account immediately invalidates active session
        $staff->update(['status' => 'inactive']);
        PageAccess::forgetCache($staff->team_id);

        $this->withSession($session)->get('/dashboard/clients')->assertRedirect('/');
    }
}
