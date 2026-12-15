<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientAccessScopeTest extends TestCase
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

    public function test_restricted_bd_cannot_see_or_bypass_unassigned_clients(): void
    {
        Team::create([
            'team_id'             => '9981',
            'name'                => 'BD Baru',
            'email'               => 'bd.baru@test.local',
            'password'            => Hash::make('secret123'),
            'role'                => 'staff',
            'status'              => 'active',
            'allowed_pages'       => ['clients', 'prospects'],
            'client_access_scope' => 'selected',
            'allowed_clients'     => ['9902'],
            'prospect_scope'      => 'own',
            'token_version'       => 1,
        ]);

        Client::create([
            'client_id'    => '9901',
            'company_name' => 'Secret Old Deal PT',
            'status'       => 'Active',
        ]);
        Client::create([
            'client_id'    => '9902',
            'company_name' => 'Allowed New Deal PT',
            'status'       => 'Active',
        ]);

        $session = [
            'admin'         => 'BD Baru',
            'team_id'       => '9981',
            'role'          => 'staff',
            'token_version' => 1,
            '2fa_verified'  => true,
        ];

        $resList = $this->withSession($session)->get('/dashboard/clients');
        $resList->assertStatus(200);
        $resList->assertSee('Allowed New Deal PT');
        $resList->assertDontSee('Secret Old Deal PT');

        $this->withSession($session)->get('/dashboard/clients/9901/detail')->assertStatus(403);
        $this->withSession($session)->get('/dashboard/clients/9901/tracker/svc_1/page')->assertStatus(403);
        $this->withSession($session)->get('/dashboard/clients/9902/detail')->assertStatus(200);
    }
}
