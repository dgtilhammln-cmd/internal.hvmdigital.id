<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Prospect;
use App\Models\Team;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InvoiceMailService
{
    public const DEFAULT_BCC = [
        'bisnis.hvmdigital@gmail.com',
        'dgt.ilhammln@gmail.com',
    ];

    public static function applyDefaultBcc($message, string $toEmail = ''): void
    {
        $toLow = strtolower(trim($toEmail));
        foreach (self::DEFAULT_BCC as $bccAddr) {
            if (strtolower($bccAddr) !== $toLow) {
                $message->bcc($bccAddr);
            }
        }
    }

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

            $sample = new Invoice([
                'inv_no'           => 'HVM/2026/12/000',
                'client_name'      => 'PT Contoh Klien Indonesia',
                'service_label'    => 'Digital Marketing & SEO',
                'inv_date'         => date('Y-m-d'),
                'due_date'         => date('Y-m-d', strtotime('+14 days')),
                'subtotal'         => 3500000,
                'ppn'              => 0,
                'pph'              => 0,
                'total'            => 3500000,
                'pay_type'         => 'Lunas',
                'status'           => 'Lunas',
                'payment_status'   => 'paid',
                'payment_method'   => 'qris',
                'paid_at'          => now(),
                'show_manual_bank' => false,
                'show_instant_pay' => true,
                'bank'             => 'BCA',
                'rekening'         => '0000000000',
                'atas_nama'        => 'PT HVM Orbit Studios',
                'sig_name'         => 'HIVIA',
                'sig_role'         => 'Public Relations',
                'contact'          => '0851-7998-2373',
                'email'            => 'bisnis@hvmdigital.id',
                'items_json'       => json_encode([
                    ['desc' => 'Jasa Optimasi SEO & Website Maintenance (Contoh)', 'subs' => "1. Audit Teknis & On-Page SEO\n2. Optimasi Keyword Utama\n3. Monthly Performance Report", 'qty' => 1, 'price' => 3500000],
                ]),
            ]);

            $items = json_decode((string) ($sample->items_json ?? '[]'), true) ?: [];
            $displayNo = str_starts_with((string) $sample->inv_no, 'HVM') ? $sample->inv_no : ('HVM-' . $sample->inv_no);
            $safeNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $displayNo);
            $pdfBytes = $this->renderPaidPdf($sample, $items, $displayNo);

            Mail::mailer('smtp')->send('emails.invoice_paid', [
                'invoice'   => $sample,
                'items'     => $items,
                'displayNo' => $displayNo,
            ], function ($m) use ($to, $cfg, $displayNo, $sample, $safeNo, $pdfBytes) {
                $m->to($to)
                  ->from($cfg['from_address'], $cfg['from_name'])
                  ->subject("[TEST] Pembayaran Berhasil & Invoice Lunas - {$displayNo} ({$sample->client_name})")
                  ->attachData($pdfBytes, "Invoice-{$safeNo}-LUNAS.pdf", ['mime' => 'application/pdf']);
            });

            return ['ok' => true, 'message' => "Email & lampiran PDF Invoice Lunas berhasil dikirim ke {$to}!"];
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

        try {
            $this->notifyPicPaid($invoice, $cfg);
        } catch (\Throwable $e) {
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
        $safeNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $displayNo);
        $pdfBytes = $this->renderPaidPdf($invoice, $items, $displayNo);

        Mail::mailer('smtp')->send('emails.invoice_paid', [
            'invoice'   => $invoice,
            'items'     => $items,
            'displayNo' => $displayNo,
        ], function ($m) use ($to, $cc, $cfg, $displayNo, $invoice, $safeNo, $pdfBytes) {
            $m->from($cfg['from_address'], $cfg['from_name'])
              ->subject("Pembayaran Berhasil & Invoice Lunas - {$displayNo} ({$invoice->client_name})")
              ->attachData($pdfBytes, "Invoice-{$safeNo}-LUNAS.pdf", ['mime' => 'application/pdf']);

            if ($to !== '') {
                $m->to($to);
                if ($cc !== '' && strcasecmp($cc, $to) !== 0) {
                    $m->cc($cc);
                }
            } else {
                $m->to($cc);
            }
            self::applyDefaultBcc($m, $to);
        });

        try {
            $candidates = array_values(array_unique(array_filter([(string) $invoice->inv_no, $displayNo])));
            if (!empty($candidates)) {
                Payment::whereIn('invoice_no', $candidates)
                    ->whereNull('email_confirmed_at')
                    ->update(['email_confirmed_at' => now()]);
            }
        } catch (\Throwable $e) {
        }

        return true;
    }

    public function sendReminder14d(array $payload): array
    {
        $cfg = $this->getConfig();
        if ($cfg['host'] === '') {
            return ['ok' => false, 'message' => 'SMTP Host belum diatur di Settings -> SMTP Email.'];
        }

        $to = filter_var(trim((string) ($payload['to'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '';
        $cc = filter_var($cfg['admin_cc'], FILTER_VALIDATE_EMAIL) ? $cfg['admin_cc'] : '';
        if ($to === '' && $cc === '') {
            return ['ok' => false, 'message' => 'Email penerima belum valid atau kosong.'];
        }

        $this->applyConfig($cfg);

        $subjectTitle = (string) ($payload['subject'] ?? 'Pengingat Layanan HVM Digital');
        $viewData = [
            'subjectTitle' => $subjectTitle,
            'heading'      => (string) ($payload['heading'] ?? 'Pengingat Layanan Berkala'),
            'bodyText'     => (string) ($payload['bodyText'] ?? ''),
            'clientName'   => (string) ($payload['clientName'] ?? 'Klien HVM Digital'),
            'ctaUrl'       => $payload['ctaUrl'] ?? null,
            'ctaLabel'     => (string) ($payload['ctaLabel'] ?? 'Hubungi Tim HVM Digital'),
        ];

        try {
            Mail::mailer('smtp')->send('emails.reminder_14d', $viewData, function ($m) use ($to, $cc, $cfg, $subjectTitle) {
                $m->from($cfg['from_address'], $cfg['from_name'])
                  ->subject($subjectTitle);
                if ($to !== '') {
                    $m->to($to);
                    if ($cc !== '' && strcasecmp($cc, $to) !== 0) {
                        $m->cc($cc);
                    }
                } else {
                    $m->to($cc);
                }
                if (strcasecmp($to, 'bisnis.hvmdigital@gmail.com') !== 0) {
                    $m->bcc('bisnis.hvmdigital@gmail.com');
                }
            });

            return ['ok' => true, 'message' => 'Email pengingat 14 hari berhasil dikirim ke ' . ($to ?: $cc)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'SMTP gagal: ' . $e->getMessage()];
        }
    }

    public function notifyPicPaid(Invoice $invoice, ?array $cfg = null): bool
    {
        $cfg = $cfg ?: $this->getConfig();
        if ($cfg['host'] === '') {
            return false;
        }

        $picName = '';
        if ($invoice->client_ref_type === 'prospect' && !empty($invoice->client_ref_id)) {
            $picName = trim((string) (Prospect::where('id', $invoice->client_ref_id)->value('pic_team') ?? ''));
        } else {
            if (!empty($invoice->client_ref_id)) {
                $picName = trim((string) (Client::where('client_id', $invoice->client_ref_id)->value('pic_team') ?? ''));
            }
            if ($picName === '' && !empty($invoice->client_name)) {
                $picName = trim((string) (Client::where('company_name', $invoice->client_name)->value('pic_team') ?? ''));
            }
        }

        if ($picName === '') {
            return false;
        }

        $picTeam = Team::where('name', $picName)->first(['name', 'email']);
        $picEmail = filter_var(trim((string) ($picTeam?->email ?? '')), FILTER_VALIDATE_EMAIL) ?: '';
        if ($picEmail === '') {
            return false;
        }

        $this->applyConfig($cfg);
        $displayNo = str_starts_with((string) $invoice->inv_no, 'HVM') ? $invoice->inv_no : ('HVM-' . $invoice->inv_no);
        $nominal = number_format((float) $invoice->total, 0, ',', '.');
        $methodLabel = strtoupper(str_replace('_', ' ', (string) ($invoice->payment_method ?: 'Transfer / Instan')));
        $subject = "Pembayaran Masuk: {$invoice->client_name} ({$displayNo})";

        $viewData = [
            'subjectTitle' => $subject,
            'heading'      => 'Pembayaran Klien Diterima',
            'bodyText'     => "Halo {$picTeam->name}, pembayaran invoice {$displayNo} untuk {$invoice->client_name} sebesar Rp {$nominal} ({$methodLabel}) telah berstatus LUNAS. Silakan lanjutkan koordinasi layanan klien.",
            'clientName'   => $invoice->client_name,
            'ctaUrl'       => url('/dashboard/invoice'),
            'ctaLabel'     => 'Buka Dashboard Invoice',
        ];

        Mail::mailer('smtp')->send('emails.reminder_14d', $viewData, function ($m) use ($picEmail, $cfg, $subject) {
            $m->from($cfg['from_address'], $cfg['from_name'])
              ->to($picEmail)
              ->subject($subject);
            self::applyDefaultBcc($m, $picEmail);
        });

        return true;
    }

    public function notifyMeetingPic(array $eventData): int
    {
        $cfg = $this->getConfig();
        if ($cfg['host'] === '') {
            return 0;
        }

        $rawTeams = (string) ($eventData['teams_involved'] ?? '');
        $names = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawTeams)))));
        if (empty($names)) {
            return 0;
        }

        $pics = Team::whereIn('name', $names)->where('status', 'Active')->get(['name', 'email']);
        if ($pics->isEmpty()) {
            return 0;
        }

        $this->applyConfig($cfg);
        $title = trim((string) ($eventData['title'] ?? 'Meeting HVM'));
        $dateRaw = trim((string) ($eventData['event_date'] ?? date('Y-m-d')));
        $dateFmt = date('d M Y', strtotime($dateRaw) ?: time());
        $timeStr = substr(trim((string) ($eventData['time_start'] ?? '09:00')), 0, 5);
        $mode = trim((string) ($eventData['meeting_mode'] ?? 'Offline'));
        $loc = trim((string) ($eventData['location'] ?? ''));
        $locText = $loc !== '' ? " di {$loc}" : '';
        $subject = "Reminder Meeting: {$title} ({$dateFmt})";

        $sent = 0;
        foreach ($pics as $pic) {
            $email = filter_var(trim((string) ($pic->email ?? '')), FILTER_VALIDATE_EMAIL) ?: '';
            if ($email === '') {
                continue;
            }
            $viewData = [
                'subjectTitle' => $subject,
                'heading'      => 'Jadwal Meeting Anda',
                'bodyText'     => "Halo {$pic->name}, Anda terjadwal mengikuti {$title} pada {$dateFmt} pukul {$timeStr} WIB ({$mode}{$locText}). Silakan cek detail jadwal dan lokasi di dashboard internal.",
                'clientName'   => $title,
                'ctaUrl'       => url('/dashboard'),
                'ctaLabel'     => 'Lihat Jadwal di Dashboard',
            ];
            try {
                Mail::mailer('smtp')->send('emails.reminder_14d', $viewData, function ($m) use ($email, $cfg, $subject) {
                    $m->from($cfg['from_address'], $cfg['from_name'])
                      ->to($email)
                      ->subject($subject);
                    self::applyDefaultBcc($m, $email);
                });
                $sent++;
            } catch (\Throwable $e) {
            }
        }

        return $sent;
    }

    private function renderPaidPdf(Invoice $invoice, array $items, string $displayNo): string
    {
        $fontDir = storage_path('fonts');
        if (!is_dir($fontDir)) {
            @mkdir($fontDir, 0755, true);
        }
        if (!is_dir($fontDir) || !is_writable($fontDir)) {
            $fontDir = sys_get_temp_dir();
        }

        return Pdf::loadView('invoice.pdf_attachment', [
            'invoice'   => $invoice,
            'items'     => $items,
            'displayNo' => $displayNo,
        ])->setOptions([
            'isRemoteEnabled' => true,
            'fontDir'         => $fontDir,
            'fontCache'       => $fontDir,
        ])->setPaper('a4', 'portrait')->output();
    }
}
