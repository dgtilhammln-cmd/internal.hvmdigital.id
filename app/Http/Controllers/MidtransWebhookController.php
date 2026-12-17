<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceMailService;
use App\Services\MidtransPaymentLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, MidtransPaymentLinkService $midtrans): JsonResponse
    {
        $payload = $request->all();
        $orderId     = (string) ($payload['order_id'] ?? '');
        $statusCode  = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $sigKey      = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $sigKey === '') {
            return response()->json(['ok' => false, 'message' => 'Invalid payload'], 400);
        }

        $cfg = $midtrans->getConfig();
        $serverKey = $cfg['server_key'] ?? '';
        if ($serverKey === '') {
            Log::warning('Midtrans webhook rejected: server_key not configured');
            return response()->json(['ok' => false, 'message' => 'Midtrans not configured'], 503);
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (!hash_equals($expected, $sigKey)) {
            Log::warning('Midtrans webhook invalid signature', ['order_id' => $orderId]);
            return response()->json(['ok' => false, 'message' => 'Invalid signature'], 403);
        }

        $invoice = Invoice::where('midtrans_order_id', $orderId)->first();
        if (!$invoice) {
            return response()->json(['ok' => true, 'message' => 'Order not matched'], 200);
        }

        // Idempotency: if already paid, return 200 immediately without duplicating side-effects
        if ($invoice->payment_status === 'paid') {
            return response()->json(['ok' => true, 'message' => 'Already paid'], 200);
        }

        $txStatus    = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
        $payType     = (string) ($payload['payment_type'] ?? '');
        $vaBank      = (string) ($payload['va_numbers'][0]['bank'] ?? '');
        $method      = $vaBank !== '' ? ($vaBank . '_va') : ($payType ?: 'midtrans');

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $invoice->update([
                'payment_status' => 'paid',
                'payment_method' => $method,
                'paid_at'        => now(),
                'status'         => 'Lunas',
            ]);
            app(InvoiceController::class)->syncInvoiceToIncomePublic($invoice, date('Y-m-d'), $method);
            try {
                app(InvoiceMailService::class)->sendPaidNotification($invoice->fresh());
            } catch (\Throwable $e) {
                Log::warning('Invoice paid email notification failed: ' . $e->getMessage());
            }
        } elseif ($txStatus === 'pending') {
            $invoice->update([
                'payment_status' => 'pending',
                'payment_method' => $method,
            ]);
        } elseif ($txStatus === 'expire') {
            $invoice->update(['payment_status' => 'expired']);
        } elseif (in_array($txStatus, ['cancel', 'deny', 'failure'], true)) {
            $invoice->update(['payment_status' => 'failed']);
        }

        return response()->json(['ok' => true]);
    }
}
