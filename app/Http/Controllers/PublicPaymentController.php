<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\MidtransPaymentLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PublicPaymentController extends Controller
{
    public function finishRedirect(Request $request, string $orderId, MidtransPaymentLinkService $midtrans): RedirectResponse
    {
        $cfg = $midtrans->getConfig();
        $waNum = preg_replace('/\D+/', '', (string) ($cfg['wa_number'] ?? '6285179982373')) ?: '6285179982373';
        if (str_starts_with($waNum, '0')) {
            $waNum = '62' . substr($waNum, 1);
        }

        $invoice = Invoice::where('midtrans_order_id', $orderId)->first();
        if (!$invoice) {
            return redirect()->away("https://wa.me/{$waNum}");
        }

        $method = (string) ($invoice->payment_method ?: '');
        $paidAt = $invoice->paid_at;

        // If webhook hasn't arrived yet, query transaction status directly
        if ($method === '' && !empty($cfg['server_key'])) {
            try {
                $res = Http::withBasicAuth($cfg['server_key'], '')
                    ->timeout(6)
                    ->get($cfg['api_base'] . '/v2/' . urlencode($orderId) . '/status');
                if ($res->successful()) {
                    $d = $res->json();
                    $vaBank = (string) ($d['va_numbers'][0]['bank'] ?? '');
                    $payType = (string) ($d['payment_type'] ?? '');
                    $method = $vaBank !== '' ? ($vaBank . '_va') : $payType;
                    if (!empty($d['settlement_time'])) {
                        $paidAt = \Carbon\Carbon::parse($d['settlement_time']);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $methodLabel = $method !== ''
            ? strtoupper(str_replace('_', ' ', $method))
            : 'Pembayaran Instan';
        $waktuStr = ($paidAt ? \Carbon\Carbon::parse($paidAt) : now())
            ->timezone('Asia/Jakarta')
            ->format('d M Y, H:i') . ' WIB';
        $nominalStr = 'Rp ' . number_format((float) $invoice->total, 0, ',', '.');
        $displayNo = str_starts_with((string) $invoice->inv_no, 'HVM')
            ? $invoice->inv_no
            : ('HVM-' . $invoice->inv_no);

        $tpl = trim((string) ($cfg['wa_template'] ?? ''));
        if ($tpl === '') {
            $tpl = "Halo HVM Digital, saya sudah menyelesaikan pembayaran:\n"
                . "- Invoice: {inv_no}\n"
                . "- Klien: {client}\n"
                . "- Nominal: {nominal}\n"
                . "- Metode: {metode}\n"
                . "- Waktu: {waktu}\n"
                . "Mohon konfirmasinya. Terima kasih.";
        }

        $msg = str_replace(
            ['{inv_no}', '{client}', '{nominal}', '{layanan}', '{metode}', '{waktu}'],
            [$displayNo, (string) $invoice->client_name, $nominalStr, (string) ($invoice->service_label ?: 'Layanan Digital'), $methodLabel, $waktuStr],
            $tpl
        );

        return redirect()->away("https://wa.me/{$waNum}?text=" . rawurlencode($msg));
    }
}
