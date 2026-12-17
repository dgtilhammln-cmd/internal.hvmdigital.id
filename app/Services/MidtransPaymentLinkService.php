<?php

namespace App\Services;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MidtransPaymentLinkService
{
    public function getConfig(): array
    {
        $rows = DB::table('ai_settings')
            ->whereIn('setting_key', [
                'midtrans_is_production',
                'midtrans_server_key',
                'midtrans_client_key',
                'midtrans_finish_url',
            ])
            ->pluck('setting_value', 'setting_key')
            ->toArray();

        $decryptSafe = function (?string $val): string {
            $v = trim((string) $val);
            if ($v === '') return '';
            try {
                return Crypt::decryptString($v);
            } catch (\Throwable $e) {
                return $v;
            }
        };

        $isProd    = ($rows['midtrans_is_production'] ?? '0') === '1';
        $serverKey = $decryptSafe($rows['midtrans_server_key'] ?? '');
        $clientKey = $decryptSafe($rows['midtrans_client_key'] ?? '');
        $defaultFinish = 'https://wa.me/6285179982373?text=Halo%20HVM%20Digital%2C%20pembayaran%20invoice%20saya%20sudah%20berhasil.';
        $finishUrl = trim((string) ($rows['midtrans_finish_url'] ?? $defaultFinish)) ?: $defaultFinish;

        return [
            'is_production' => $isProd,
            'server_key'    => $serverKey,
            'client_key'    => $clientKey,
            'finish_url'    => $finishUrl,
            'api_base'      => $isProd ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com',
        ];
    }

    public function testConnection(string $serverKey, bool $isProduction): array
    {
        $serverKey = trim($serverKey);
        if ($serverKey === '') {
            return ['ok' => false, 'message' => 'Server Key Midtrans belum diisi.'];
        }
        $base = $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        try {
            $res = Http::withBasicAuth($serverKey, '')
                ->timeout(12)
                ->get($base . '/v2/HVM-CONN-CHECK/status');

            $code = $res->status();
            if ($code === 401) {
                return ['ok' => false, 'message' => 'Server Key ditolak Midtrans (401 Unauthorized). Cek Sandbox/Production mode.'];
            }
            return [
                'ok'      => true,
                'message' => 'Koneksi Midtrans ' . ($isProduction ? 'Production' : 'Sandbox') . ' berhasil terautentikasi!',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()];
        }
    }

    public function createPaymentLink(Invoice $invoice, bool $forceRegenerate = false): array
    {
        $cfg = $this->getConfig();
        if ($cfg['server_key'] === '') {
            return ['ok' => false, 'message' => 'Midtrans Server Key belum diatur di Settings.'];
        }

        if (!$forceRegenerate && !empty($invoice->payment_link_url) && ($invoice->payment_status ?? 'unpaid') !== 'expired') {
            return ['ok' => true, 'url' => $invoice->payment_link_url, 'order_id' => $invoice->midtrans_order_id];
        }

        $total = (float) $invoice->total;
        if ($invoice->pay_type === 'DP' && $invoice->dp1_pct > 0 && $invoice->dp1_pct < 100) {
            $grossAmount = (int) round($total * ((int) $invoice->dp1_pct / 100));
        } else {
            $grossAmount = (int) round($total);
        }

        if ($grossAmount <= 0) {
            return ['ok' => false, 'message' => 'Nominal tagihan harus lebih dari 0 untuk membuat Payment Link.'];
        }

        $cleanNo = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $invoice->inv_no);
        $orderId = substr('HVM-' . $cleanNo . '-' . substr(uniqid(), -5), 0, 48);

        $dueCarbon = !empty($invoice->due_date)
            ? Carbon::parse($invoice->due_date)->endOfDay()
            : now()->addDays(14)->endOfDay();
        if ($dueCarbon->isPast()) {
            $dueCarbon = now()->addDays(7)->endOfDay();
        }
        $days = max(1, min(30, (int) ceil(now()->diffInHours($dueCarbon) / 24)));

        $svcLabel = trim((string) ($invoice->service_label ?: 'Layanan Digital HVM'));
        $payLabel = $invoice->pay_type === 'DP' ? " (DP {$invoice->dp1_pct}%)" : '';

        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id'       => substr((string) $invoice->id, 0, 40),
                    'name'     => mb_substr($svcLabel . $payLabel . ' - ' . $invoice->inv_no, 0, 50),
                    'price'    => $grossAmount,
                    'quantity' => 1,
                ],
            ],
            'customer_details' => [
                'first_name' => mb_substr((string) ($invoice->client_name ?: 'Client HVM'), 0, 50),
                'email'      => 'billing@hvmdigital.id',
                'phone'      => preg_replace('/[^0-9+]/', '', (string) ($invoice->contact ?: '085162612373')) ?: '085162612373',
            ],
            'usage_limit' => 1,
            'expiry'      => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'duration'   => $days,
                'unit'       => 'days',
            ],
            'callbacks' => [
                'finish' => $cfg['finish_url'],
            ],
        ];

        try {
            $res = Http::withBasicAuth($cfg['server_key'], '')
                ->acceptJson()
                ->timeout(15)
                ->post($cfg['api_base'] . '/v1/payment-links', $payload);

            if (!$res->successful()) {
                $err = $res->json('error_messages.0') ?? $res->json('status_message') ?? $res->body();
                return ['ok' => false, 'message' => 'Midtrans error (' . $res->status() . '): ' . $err];
            }

            $data = $res->json();
            $url  = $data['payment_url'] ?? null;
            if (!$url) {
                return ['ok' => false, 'message' => 'Midtrans tidak mengembalikan payment_url.'];
            }

            $invoice->update([
                'midtrans_order_id'       => $orderId,
                'payment_link_url'        => $url,
                'payment_link_expired_at' => $dueCarbon,
                'payment_status'          => 'unpaid',
            ]);

            return ['ok' => true, 'url' => $url, 'order_id' => $orderId];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Koneksi Midtrans gagal: ' . $e->getMessage()];
        }
    }
}
