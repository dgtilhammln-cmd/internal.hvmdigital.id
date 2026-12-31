<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\WhatsAppCloudService;
use Illuminate\Console\Command;

class SendInvoiceWaReminders extends Command
{
    protected $signature = 'hvm:send-invoice-wa-reminders';
    protected $description = 'Kirim auto-reminder invoice belum lunas (H-3, Hari-H, Overdue) via Meta WhatsApp Cloud API';

    public function handle(WhatsAppCloudService $wa): int
    {
        $cfg = $wa->getConfig();
        if (!$cfg['auto_enabled']) {
            $this->info('Auto-reminder WA invoice tidak aktif di Settings.');
            return self::SUCCESS;
        }
        if ($cfg['phone_number_id'] === '' || $cfg['token'] === '') {
            $this->warn('WA Phone Number ID atau Access Token belum dikonfigurasi.');
            return self::SUCCESS;
        }

        $today = date('Y-m-d');
        $stageMap = [
            3  => 'h-3',
            0  => 'due-today',
            -3 => 'overdue-3',
            -7 => 'overdue-7',
        ];

        $invoices = Invoice::whereNotIn('status', ['Lunas', 'Paid'])
            ->whereNotNull('due_date')
            ->get();

        $sent = 0;
        $failed = 0;
        foreach ($invoices as $inv) {
            $diff = (int) round((strtotime((string) $inv->due_date) - strtotime($today)) / 86400);
            if (!isset($stageMap[$diff])) {
                continue;
            }
            $stage = $stageMap[$diff];
            if ((string) $inv->last_wa_reminder_stage === $stage) {
                continue;
            }

            $res = $wa->sendInvoiceReminder($inv, $stage);
            if (!empty($res['ok'])) {
                $sent++;
                $this->line("[OK] {$inv->inv_no} ({$stage}) => {$res['to']}");
            } else {
                $failed++;
                $this->warn("[ERR] {$inv->inv_no}: {$res['message']}");
            }
        }

        $this->info("Selesai: {$sent} terkirim, {$failed} gagal.");
        return self::SUCCESS;
    }
}
