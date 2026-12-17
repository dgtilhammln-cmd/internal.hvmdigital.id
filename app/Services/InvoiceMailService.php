<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InvoiceMailService
{
    public function getConfig(): array
    {
        $rows = DB::table('ai_settings')
            ->whereIn('setting_key', [
                'smtp_host',
                'smtp_port',
                'smtp_encryption',
                'smtp_username',
                'smtp_password',
                'smtp_from_address',
                'smtp_from_name',
                'smtp_admin_cc',
            ])
            ->pluck('setting_value', 'setting_key')
            ->toArray();

        $pass = trim((string) ($rows['smtp_password'] ?? ''));
        if ($pass !== '') {
            try {
                $pass = Crypt::decryptString($pass);
            } catch (\Throwable $e) {
            }
        }

        return [
            'host'         => trim((string) ($rows['smtp_host'] ?? '')),
            'port'         => (int) (($rows['smtp_port'] ?? 587) ?: 587),
            'encryption'   => trim((string) ($rows['smtp_encryption'] ?? 'tls')),
            'username'     => trim((string) ($rows['smtp_username'] ?? '')),
            'password'     => $pass,
            'from_address' => trim((string) ($rows['smtp_from_address'] ?? 'bisnis@hvmdigital.id')) ?: 'bisnis@hvmdigital.id',
            'from_name'    => trim((string) ($rows['smtp_from_name'] ?? 'HVM Digital')) ?: 'HVM Digital',
            'admin_cc'     => trim((string) ($rows['smtp_admin_cc'] ?? '')),
        ];
    }

    public function applyConfig(array $cfg): void
    {
        $enc = strtolower((string) ($cfg['encryption'] ?? 'tls'));
        $port = (int) ($cfg['port'] ?: 587);
        $scheme = ($enc === 'ssl' || $port === 465) ? 'smtps' : 'smtp';

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.transport', 'smtp');
        Config::set('mail.mailers.smtp.scheme', $scheme);
        Config::set('mail.mailers.smtp.encryption', ($enc === 'none' || $enc === '') ? null : $enc);
        Config::set('mail.mailers.smtp.host', $cfg['host']);
        Config::set('mail.mailers.smtp.port', $port);
        Config::set('mail.mailers.smtp.username', $cfg['username'] ?: null);
        Config::set('mail.mailers.smtp.password', $cfg['password'] ?: null);
        Config::set('mail.from.address', $cfg['from_address']);
        Config::set('mail.from.name', $cfg['from_name']);

        Mail::purge('smtp');
    }

    public function testConnection(array $cfg, ?string $recipient = null): array
    {
        if (trim((string) ($cfg['host'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'SMTP Host belum diisi.'];
        }
        $to = trim((string) ($recipient ?: ($cfg['admin_cc'] ?: $cfg['from_address'])));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Email tujuan test tidak valid. Isi From Email / Admin CC terlebih dahulu.'];
        }

        try {
            $this->applyConfig($cfg);
            Mail::mailer('smtp')->raw(
                "Halo,\n\nIni adalah email uji coba koneksi SMTP dari internal.hvmdigital.id.\nKonfigurasi SMTP berhasil terhubung.\n\nHVM Digital",
                function ($m) use ($to, $cfg) {
                    $m->to($to)
                      ->from($cfg['from_address'], $cfg['from_name'])
                      ->subject('Test Koneksi SMTP - HVM Digital');
                }
            );

            return ['ok' => true, 'message' => "Email test berhasil dikirim ke {$to}!"];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'SMTP gagal: ' . $e->getMessage()];
        }
    }

    public function sendPaidNotification(Invoice $invoice): bool
    {
        $cfg = $this->getConfig();
        if ($cfg['host'] === '') {
            return false;
        }

        $clientEmail = '';
        if ($invoice->client_ref_type === 'client' && !empty($invoice->client_ref_id)) {
            $cl = Client::where('client_id', $invoice->client_ref_id)->first();
            $clientEmail = trim((string) ($cl?->email ?? ''));
        }
        if ($clientEmail === '' && !empty($invoice->client_name)) {
            $cl = Client::where('company_name', $invoice->client_name)->first();
            $clientEmail = trim((string) ($cl?->email ?? ''));
        }

        $to = filter_var($clientEmail, FILTER_VALIDATE_EMAIL) ? $clientEmail : '';
        $cc = filter_var($cfg['admin_cc'], FILTER_VALIDATE_EMAIL) ? $cfg['admin_cc'] : '';

        if ($to === '' && $cc === '') {
            return false;
        }

        $this->applyConfig($cfg);

        $items = json_decode((string) ($invoice->items_json ?? '[]'), true) ?: [];
        $displayNo = str_starts_with((string) $invoice->inv_no, 'HVM') ? $invoice->inv_no : ('HVM-' . $invoice->inv_no);

        Mail::mailer('smtp')->send('emails.invoice_paid', [
            'invoice'   => $invoice,
            'items'     => $items,
            'displayNo' => $displayNo,
        ], function ($m) use ($to, $cc, $cfg, $displayNo, $invoice) {
            $m->from($cfg['from_address'], $cfg['from_name'])
              ->subject("Pembayaran Berhasil & Invoice Lunas - {$displayNo} ({$invoice->client_name})");

            if ($to !== '') {
                $m->to($to);
                if ($cc !== '' && strcasecmp($cc, $to) !== 0) {
                    $m->cc($cc);
                }
            } else {
                $m->to($cc);
            }
        });

        return true;
    }
}
