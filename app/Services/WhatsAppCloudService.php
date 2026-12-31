<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WhatsAppCloudService
{
    public function getConfig(): array
    {
        $keys = [
            'wa_phone_number_id',
            'wa_access_token',
            'meta_access_token',
            'wa_reminder_template',
            'wa_reminder_lang',
            'wa_auto_reminder_enabled',
        ];
        $rows = DB::table('ai_settings')->whereIn('setting_key', $keys)->pluck('setting_value', 'setting_key');
        $token = trim((string) ($rows['wa_access_token'] ?? ''));
        if ($token === '') {
            $token = trim((string) ($rows['meta_access_token'] ?? ''));
        }

        return [
            'phone_number_id' => trim((string) ($rows['wa_phone_number_id'] ?? '')),
            'token'           => $token,
            'template'        => trim((string) ($rows['wa_reminder_template'] ?? '')) ?: 'invoice_reminder_hvm',
            'lang'            => trim((string) ($rows['wa_reminder_lang'] ?? '')) ?: 'id',
            'auto_enabled'    => (string) ($rows['wa_auto_reminder_enabled'] ?? '0') === '1',
        ];
    }

    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?: '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (!str_starts_with($digits, '62') && strlen($digits) >= 8 && strlen($digits) <= 13) {
            return '62' . $digits;
        }
        return $digits;
    }

    public function resolveClientPhone(Invoice $inv): string
    {
        if (!empty($inv->client_ref_id)) {
            $cl = Client::where('client_id', $inv->client_ref_id)->first(['whatsapp', 'phone']);
            if ($cl) {
                $p = $this->normalizePhone((string) ($cl->whatsapp ?: $cl->phone ?: ''));
                if ($p !== '') {
                    return $p;
                }
            }
        }
        return $this->normalizePhone((string) ($inv->contact ?? ''));
    }

    public function sendInvoiceReminder(Invoice $inv, string $stage = 'manual'): array
    {
        $cfg = $this->getConfig();
        if ($cfg['phone_number_id'] === '' || $cfg['token'] === '') {
            return [
                'ok'      => false,
                'message' => 'Meta WA Phone Number ID atau Access Token belum diisi di Settings.',
            ];
        }

        $to = $this->resolveClientPhone($inv);
        if ($to === '') {
            return [
                'ok'      => false,
                'message' => "Nomor WhatsApp client '{$inv->client_name}' belum tersedia.",
            ];
        }

        $nominal = 'Rp ' . number_format((float) $inv->total, 0, ',', '.');
        $payUrl  = !empty($inv->payment_link_url) ? (string) $inv->payment_link_url : route('invoice.pdf', $inv->id);

        try {
            $resp = Http::timeout(15)
                ->withToken($cfg['token'])
                ->post("https://graph.facebook.com/v22.0/{$cfg['phone_number_id']}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to'                => $to,
                    'type'              => 'template',
                    'template'          => [
                        'name'       => $cfg['template'],
                        'language'   => ['code' => $cfg['lang']],
                        'components' => [[
                            'type'       => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => (string) ($inv->client_name ?: 'Bapak/Ibu')],
                                ['type' => 'text', 'text' => (string) $inv->inv_no],
                                ['type' => 'text', 'text' => (string) ($inv->service_label ?: 'Layanan Digital')],
                                ['type' => 'text', 'text' => $nominal],
                                ['type' => 'text', 'text' => (string) ($inv->due_date ?: '-')],
                                ['type' => 'text', 'text' => $payUrl],
                            ],
                        ]],
                    ],
                ]);

            if ($resp->successful()) {
                $inv->update([
                    'last_wa_reminder_at'    => now(),
                    'last_wa_reminder_stage' => $stage,
                ]);
                return [
                    'ok'      => true,
                    'to'      => $to,
                    'message' => "Reminder WA terkirim ke {$to} untuk {$inv->inv_no}.",
                ];
            }

            $errMsg = (string) ($resp->json('error.message') ?? ('HTTP ' . $resp->status()));
            return [
                'ok'      => false,
                'message' => 'Meta WA API error: ' . $errMsg,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'Gagal menghubungi Meta WA API: ' . $e->getMessage(),
            ];
        }
    }
}
