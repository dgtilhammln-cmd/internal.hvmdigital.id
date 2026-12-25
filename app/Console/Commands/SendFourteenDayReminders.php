<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Invoice;
use App\Services\InvoiceMailService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SendFourteenDayReminders extends Command
{
    protected $signature = 'hvm:send-reminders {--dry-run : Tampilkan target tanpa mengirim email}';
    protected $description = 'Kirim pengingat email otomatis H-14 untuk kontrak layanan client dan invoice yang mendekati jatuh tempo';

    public function handle(InvoiceMailService $mailer): int
    {
        $today = Carbon::today();
        $limit = Carbon::today()->addDays(14);
        $dry = (bool) $this->option('dry-run');
        $sentCount = 0;

        // 1. Kontrak Layanan Client (berakhir dalam 0..14 hari ke depan)
        $clients = Client::where('status', 'Active')
            ->whereNotNull('contract_end')
            ->whereBetween('contract_end', [$today->toDateString(), $limit->toDateString()])
            ->get();

        foreach ($clients as $cl) {
            $email = trim((string) ($cl->email ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $endDate = Carbon::parse($cl->contract_end)->toDateString();
            if ($this->alreadySent('contract', (string) $cl->client_id, $endDate)) {
                continue;
            }

            $daysLeft = max(0, (int) $today->diffInDays(Carbon::parse($endDate), false));
            $dateFmt = Carbon::parse($endDate)->translatedFormat('d M Y');
            $svcLabel = trim((string) ($cl->service_type ?: $cl->contract_type ?: 'Layanan Digital'));
            $waLink = 'https://wa.me/6285179982373?text=' . rawurlencode("Halo HVM Digital, kami ingin konfirmasi perpanjangan layanan {$svcLabel} untuk {$cl->company_name} (berakhir {$dateFmt}).");

            $payload = [
                'to'         => $email,
                'subject'    => "Pengingat Layanan ({$daysLeft} Hari Lagi) - {$cl->company_name}",
                'heading'    => $daysLeft === 0 ? 'Pengingat Layanan Hari Ini' : "Pengingat Layanan ({$daysLeft} Hari Lagi)",
                'bodyText'   => "Halo {$cl->company_name}, sekadar pengingat ringan bahwa masa aktif layanan {$svcLabel} akan berakhir pada {$dateFmt}. Kami infokan lebih awal agar website, domain, dan operasional digital Anda tetap berjalan lancar tanpa kendala.",
                'clientName' => $cl->company_name,
                'ctaUrl'     => $waLink,
                'ctaLabel'   => 'Konfirmasi & Perpanjang Layanan',
            ];

            if ($dry) {
                $this->line("[DRY] Contract #{$cl->client_id} -> {$email} ({$endDate})");
                continue;
            }

            $res = $mailer->sendReminder14d($payload);
            if ($res['ok']) {
                $this->markSent('contract', (string) $cl->client_id, $endDate, $email);
                $sentCount++;
            } else {
                $this->warn("Gagal kirim contract #{$cl->client_id}: " . $res['message']);
            }
        }

        // 2. Invoice Belum Lunas (jatuh tempo dalam 0..14 hari ke depan)
        $invoices = Invoice::whereNotNull('due_date')
            ->whereBetween('due_date', [$today->toDateString(), $limit->toDateString()])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'Lunas');
            })
            ->where(function ($q) {
                $q->whereNull('payment_status')->orWhere('payment_status', '!=', 'paid');
            })
            ->get();

        foreach ($invoices as $inv) {
            $email = trim((string) ($inv->email ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($inv->client_ref_id)) {
                $email = trim((string) (Client::where('client_id', $inv->client_ref_id)->value('email') ?? ''));
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $dueDate = Carbon::parse($inv->due_date)->toDateString();
            if ($this->alreadySent('invoice', (string) $inv->inv_no, $dueDate)) {
                continue;
            }

            $displayNo = str_starts_with((string) $inv->inv_no, 'HVM') ? $inv->inv_no : ('HVM-' . $inv->inv_no);
            $daysLeft = max(0, (int) $today->diffInDays(Carbon::parse($dueDate), false));
            $dateFmt = Carbon::parse($dueDate)->translatedFormat('d M Y');
            $nominal = number_format((float) $inv->total, 0, ',', '.');
            $ctaUrl = !empty($inv->payment_link_url)
                ? $inv->payment_link_url
                : ('https://wa.me/6285179982373?text=' . rawurlencode("Halo HVM Digital, saya ingin konfirmasi terkait Invoice {$displayNo} ({$inv->client_name})."));

            $payload = [
                'to'         => $email,
                'subject'    => "Pengingat Invoice {$displayNo} ({$daysLeft} Hari Lagi) - {$inv->client_name}",
                'heading'    => $daysLeft === 0 ? "Pengingat Invoice {$displayNo}" : "Pengingat Invoice ({$daysLeft} Hari Lagi)",
                'bodyText'   => "Halo {$inv->client_name}, sekadar pengingat ringan bahwa tagihan {$displayNo} senilai Rp {$nominal} akan jatuh tempo pada {$dateFmt}. Kami sampaikan lebih awal agar seluruh layanan digital Anda tetap berjalan nyaman tanpa gangguan.",
                'clientName' => $inv->client_name,
                'ctaUrl'     => $ctaUrl,
                'ctaLabel'   => !empty($inv->payment_link_url) ? 'Bayar Sekarang' : 'Hubungi Tim HVM Digital',
            ];

            if ($dry) {
                $this->line("[DRY] Invoice {$displayNo} -> {$email} ({$dueDate})");
                continue;
            }

            $res = $mailer->sendReminder14d($payload);
            if ($res['ok']) {
                $this->markSent('invoice', (string) $inv->inv_no, $dueDate, $email);
                $sentCount++;
            } else {
                $this->warn("Gagal kirim invoice {$displayNo}: " . $res['message']);
            }
        }

        // 3. Meeting Hari Ini & Besok -> kirim ke email PIC yang berangkat (teams_involved)
        if (Schema::hasTable('events')) {
            $tomorrow = Carbon::today()->addDay()->toDateString();
            $meetings = DB::table('events')
                ->whereBetween('event_date', [$today->toDateString(), $tomorrow])
                ->whereNotNull('teams_involved')
                ->where('teams_involved', '!=', '')
                ->get();

            foreach ($meetings as $ev) {
                $evDate = Carbon::parse($ev->event_date)->toDateString();
                if ($this->alreadySent('meeting', (string) $ev->id, $evDate)) {
                    continue;
                }
                if ($dry) {
                    $this->line("[DRY] Meeting #{$ev->id} ({$ev->title}) -> {$ev->teams_involved} ({$evDate})");
                    continue;
                }
                $sent = $mailer->notifyMeetingPic([
                    'title'          => $ev->title,
                    'event_date'     => $evDate,
                    'time_start'     => $ev->time_start ?? '09:00',
                    'meeting_mode'   => $ev->meeting_mode ?? 'Offline',
                    'location'       => $ev->location ?? '',
                    'teams_involved' => $ev->teams_involved,
                ]);
                if ($sent > 0) {
                    $this->markSent('meeting', (string) $ev->id, $evDate, (string) $ev->teams_involved);
                    $sentCount += $sent;
                }
            }
        }

        $this->info("Selesai: {$sentCount} email reminder terkirim.");
        return self::SUCCESS;
    }

    private function alreadySent(string $kind, string $refId, string $targetDate): bool
    {
        if (!Schema::hasTable('reminder_logs')) {
            return false;
        }
        return DB::table('reminder_logs')
            ->where('kind', $kind)
            ->where('ref_id', $refId)
            ->where('target_date', $targetDate)
            ->exists();
    }

    private function markSent(string $kind, string $refId, string $targetDate, string $email): void
    {
        if (!Schema::hasTable('reminder_logs')) {
            return;
        }
        DB::table('reminder_logs')->insertOrIgnore([
            'kind'        => $kind,
            'ref_id'      => $refId,
            'target_date' => $targetDate,
            'email'       => $email,
            'sent_at'     => now(),
        ]);
    }
}
