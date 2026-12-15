<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Prospect;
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

    public function test_restricted_bd_cannot_see_or_bypass_unassigned_clients_invoices_or_payments(): void
    {
        Team::create([
            'team_id'             => '9981',
            'name'                => 'BD Baru',
            'email'               => 'bd.baru@test.local',
            'password'            => Hash::make('secret123'),
            'role'                => 'staff',
            'status'              => 'active',
            'allowed_pages'       => ['dashboard', 'clients', 'prospects', 'invoice', 'payment', 'performance'],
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

        Invoice::create([
            'id'            => 'inv_secret_9901',
            'inv_no'        => 'HVM/TEST/9901',
            'client_name'   => 'Secret Old Deal PT',
            'client_ref_id' => '9901',
            'inv_date'      => date('Y-m-d'),
            'total'         => 15000000,
            'status'        => 'Lunas',
        ]);
        Invoice::create([
            'id'            => 'inv_allow_9902',
            'inv_no'        => 'HVM/TEST/9902',
            'client_name'   => 'Allowed New Deal PT',
            'client_ref_id' => '9902',
            'inv_date'      => date('Y-m-d'),
            'total'         => 5000000,
            'status'        => 'Lunas',
        ]);

        Payment::create([
            'payment_id'   => 'HVM/TEST/2026/901',
            'company_name' => 'Secret Old Deal PT',
            'amount'       => 15000000,
            'payment_date' => date('Y-m-d'),
            'service_type' => 'SEO',
            'payment_type' => 'New Client',
        ]);
        Payment::create([
            'payment_id'   => 'HVM/TEST/2026/902',
            'company_name' => 'Allowed New Deal PT',
            'amount'       => 5000000,
            'payment_date' => date('Y-m-d'),
            'service_type' => 'SEO',
            'payment_type' => 'New Client',
        ]);

        $session = [
            'admin'         => 'BD Baru',
            'team_id'       => '9981',
            'role'          => 'staff',
            'token_version' => 1,
            '2fa_verified'  => true,
        ];

        // Clients
        $resList = $this->withSession($session)->get('/dashboard/clients');
        $resList->assertStatus(200)->assertSee('Allowed New Deal PT')->assertDontSee('Secret Old Deal PT');
        $this->withSession($session)->get('/dashboard/clients/9901/detail')->assertStatus(403);
        $this->withSession($session)->get('/dashboard/clients/9901/tracker/svc_1/page')->assertStatus(403);
        $this->withSession($session)->get('/dashboard/clients/9902/detail')->assertStatus(200);

        // Invoices
        $resInv = $this->withSession($session)->get('/dashboard/invoice');
        $resInv->assertStatus(200)->assertSee('HVM/TEST/9902')->assertDontSee('HVM/TEST/9901');
        $this->withSession($session)->get('/dashboard/invoice/inv_secret_9901/pdf')->assertStatus(403);
        $this->withSession($session)->get('/dashboard/invoice/inv_allow_9902/pdf')->assertStatus(200);

        // Payments
        $resPay = $this->withSession($session)->get('/dashboard/payment?view=income');
        $resPay->assertStatus(200)->assertSee('Allowed New Deal PT')->assertDontSee('Secret Old Deal PT');

        // Performance
        $this->withSession($session)->get('/dashboard/performance')->assertStatus(200);

        // Prospects & Dashboard Calendar Events for hidden client
        $secretProspect = Prospect::create([
            'company_name' => 'Secret Old Deal PT',
            'pic_team'     => 'BD Baru',
            'status'       => 'Deal',
        ]);
        $allowedProspect = Prospect::create([
            'company_name' => 'Allowed New Deal PT',
            'pic_team'     => 'BD Baru',
            'status'       => 'Deal',
        ]);
        $resPros = $this->withSession($session)->get('/dashboard/prospects');
        $resPros->assertStatus(200)->assertSee('Allowed New Deal PT')->assertDontSee('Secret Old Deal PT');
        $this->withSession($session)->get('/dashboard/prospects/' . $secretProspect->id . '/detail')->assertStatus(403);
        $this->withSession($session)->get('/dashboard/prospects/' . $allowedProspect->id . '/detail')->assertStatus(200);

        DB::table('events')->insert([
            'title'          => 'Meeting Secret Old Deal PT',
            'target_name'    => 'Secret Old Deal PT',
            'event_date'     => date('Y-m-d'),
            'time_start'     => '10:00',
            'location'       => 'Jakarta',
            'teams_involved' => 'BD Baru',
        ]);
        $resMap = $this->withSession($session)->get('/dashboard/events/map?m=' . date('m') . '&y=' . date('Y'));
        $resMap->assertStatus(200)->assertDontSee('Secret Old Deal PT');
    }
}
