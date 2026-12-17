<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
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

    public function test_webhook_validates_signature_updates_invoice_syncs_payment_and_is_idempotent(): void
    {
        $serverKey = 'SB-Mid-server-TESTKEY123';
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'midtrans_server_key'],
            ['setting_value' => Crypt::encryptString($serverKey)]
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'midtrans_is_production'],
            ['setting_value' => '0']
        );

        $inv = Invoice::create([
            'id'                => 'inv_mt_test_1',
            'inv_no'            => 'HVM/MT/2026/001',
            'client_name'       => 'PT Midtrans Test',
            'inv_date'          => date('Y-m-d'),
            'total'             => 400000,
            'status'            => 'Pending',
            'midtrans_order_id' => 'HVM-MT-001',
            'payment_link_url'  => 'https://app.sandbox.midtrans.com/payment-links/test',
            'payment_status'    => 'unpaid',
        ]);

        // 1. Forged signature -> 403
        $this->postJson('/api/webhooks/midtrans', [
            'order_id'           => 'HVM-MT-001',
            'status_code'        => '200',
            'gross_amount'       => '400000.00',
            'signature_key'      => 'forged_sig',
            'transaction_status' => 'settlement',
        ])->assertStatus(403);

        // 2. Valid SHA512 signature -> 200, invoice paid, payment synced
        $validSig = hash('sha512', 'HVM-MT-001' . '200' . '400000.00' . $serverKey);
        $this->postJson('/api/webhooks/midtrans', [
            'order_id'           => 'HVM-MT-001',
            'status_code'        => '200',
            'gross_amount'       => '400000.00',
            'signature_key'      => $validSig,
            'transaction_status' => 'settlement',
            'payment_type'       => 'bank_transfer',
            'va_numbers'         => [['bank' => 'bca', 'va_number' => '123456']],
        ])->assertStatus(200);

        $inv->refresh();
        $this->assertSame('paid', $inv->payment_status);
        $this->assertSame('bca_va', $inv->payment_method);
        $this->assertSame('Lunas', $inv->status);
        $this->assertNotNull($inv->paid_at);
        $this->assertSame(1, Payment::where('invoice_no', 'HVM/MT/2026/001')->count());

        // 3. Duplicate webhook -> 200 idempotent, still only 1 payment
        $this->postJson('/api/webhooks/midtrans', [
            'order_id'           => 'HVM-MT-001',
            'status_code'        => '200',
            'gross_amount'       => '400000.00',
            'signature_key'      => $validSig,
            'transaction_status' => 'settlement',
        ])->assertStatus(200);

        $this->assertSame(1, Payment::where('invoice_no', 'HVM/MT/2026/001')->count());
    }
}
