<?php

namespace Tests\Feature;

use App\Models\BalanceSheetRecord;
use App\Models\Payment;
use App\Models\Spending;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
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

    public function test_login_page_and_auth_redirect(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Welcome Back!');
        $this->get('/dashboard/payment')->assertRedirect('/');
    }

    public function test_non_super_admin_receives_403(): void
    {
        $this->withSession(['admin' => 'Staff', 'role' => 'admin'])
            ->get('/dashboard/performance/neraca')
            ->assertStatus(403)
            ->assertSee('AKSES DIBATASI');
    }

    public function test_super_admin_can_access_all_finance_pages(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin', 'team_id' => '0001'];

        $this->withSession($session)->get('/dashboard')->assertStatus(200)->assertSee('MONTHLY TARGET');
        $this->withSession($session)->get('/dashboard/clients')->assertStatus(200)->assertSee('Clients');
        $this->withSession($session)->get('/dashboard/prospects')->assertStatus(200)->assertSee('Prospects');
        $this->withSession($session)->get('/dashboard/invoice')->assertStatus(200)->assertSee('Invoice');
        $this->withSession($session)->get('/dashboard/teams')->assertStatus(200)->assertSee('Teams');
        $this->withSession($session)->get('/dashboard/settings')->assertStatus(200)->assertSee('Settings');
        $this->withSession($session)->get('/dashboard/payment?view=income')->assertStatus(200)->assertSee('Finance Overview');
        $this->withSession($session)->get('/dashboard/payment?view=expense')->assertStatus(200)->assertSee('Finance Overview');
        $this->withSession($session)->get('/dashboard/performance')->assertStatus(200)->assertSee('Performance');
        $this->withSession($session)->get('/dashboard/performance/neraca')->assertStatus(200)->assertSee('AKTIVA');
        $this->withSession($session)->get('/dashboard/performance/panduan')->assertStatus(200)->assertSee('Panduan Resmi');
        $this->withSession($session)->get('/dashboard/payment/export?type=income&format=excel')->assertStatus(200);
        $this->withSession($session)->get('/dashboard/payment/export?type=mutasi&format=pdf')->assertStatus(200);
    }

    public function test_edit_income_and_expense_does_not_multiply_decimal_zeros(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];
        $payment = Payment::firstOrFail();
        $spending = Spending::firstOrFail();

        $this->withSession($session)->post('/dashboard/payment/income/update', [
            'payment_id'   => $payment->payment_id,
            'payment_date' => '2026-06-15',
            'company_name' => $payment->company_name,
            'amount'       => '2500000.00',
            'payment_type' => 'Recurring',
        ])->assertRedirect();

        $this->assertEquals(2500000.0, (float) Payment::find($payment->payment_id)->amount);

        $this->withSession($session)->post('/dashboard/payment/expense/update', [
            'spending_id'   => $spending->id,
            'spending_date' => '2026-06-15',
            'type'          => 'gaji',
            'detail'        => 'Test Gaji',
            'amount'        => '1500000.00',
        ])->assertRedirect();

        $this->assertEquals(1500000.0, (float) Spending::find($spending->id)->amount);
    }

    public function test_neraca_save_and_sync_preserves_amount(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        $this->withSession($session)->post('/dashboard/performance/neraca/save', [
            'period_year'      => 2026,
            'period_type'      => 'annual',
            'account_name'     => 'Kas Operasional Test',
            'account_code'     => 'kas_test_laravel',
            'account_category' => 'asset_current',
            'amount'           => '75000000.00',
        ])->assertRedirect();

        $rec = BalanceSheetRecord::where('period_year', 2026)
            ->where('period_type', 'annual')
            ->where('account_code', 'kas_test_laravel')
            ->first();

        $this->assertNotNull($rec);
        $this->assertEquals(75000000.0, (float) $rec->amount);

        $this->withSession($session)->post('/dashboard/performance/neraca/sync', [
            'period_year' => 2026,
            'period_type' => 'annual',
        ])->assertRedirect();
    }

    public function test_store_income_and_expense_succeeds(): void
    {
        $session = ['admin' => 'Ilham Maulana', 'role' => 'super_admin'];

        $this->withSession($session)->post('/dashboard/payment/income', [
            'payment_date' => '2026-12-11',
            'company_name' => 'PT Test Regression',
            'email'        => 'test@example.com',
            'amount'       => '500000',
            'service_type' => ['SEO'],
            'payment_type' => 'New Client',
        ])->assertRedirect();

        $p = Payment::where('company_name', 'PT Test Regression')->first();
        $this->assertNotNull($p);
        $this->assertEquals(500000.0, (float) $p->amount);
        $p->delete();

        $this->withSession($session)->post('/dashboard/payment/expense', [
            'spending_date' => '2026-12-11',
            'type'          => 'operasional',
            'detail'        => 'Test Expense Regression',
            'vendor'        => 'Vendor Test',
            'amount'        => '250000',
        ])->assertRedirect();

        $s = Spending::where('detail', 'Test Expense Regression')->first();
        $this->assertNotNull($s);
        $this->assertEquals(250000.0, (float) $s->amount);
        $s->delete();
    }
}
