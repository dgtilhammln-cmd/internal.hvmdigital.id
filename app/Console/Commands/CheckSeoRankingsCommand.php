<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\SerpRankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckSeoRankingsCommand extends Command
{
    protected $signature = 'seo:check-rankings {--force : Cek semua layanan SEO aktif tanpa menunggu tanggal auto-cek}';
    protected $description = 'Auto-cek ranking keyword SEO via Serper.dev sesuai tanggal report bulanan klien';

    public function handle(SerpRankingService $serp): int
    {
        $apiKey = (string) DB::table('ai_settings')->where('setting_key', 'serper_api_key')->value('setting_value');
        if (trim($apiKey) === '') {
            $this->info('Serper.dev API Key belum diatur di Settings. Melewati auto-cek.');
            return self::SUCCESS;
        }

        if (!Schema::hasTable('client_service_trackers')) {
            return self::SUCCESS;
        }

        $todayDay = (int) now()->day;
        $force = (bool) $this->option('force');
        $clients = Client::where('status', 'Active')->get();
        $totalUpdated = 0;

        foreach ($clients as $client) {
            $svcs = json_decode((string) ($client->services_data ?? '[]'), true) ?: [];
            foreach ($svcs as $idx => $s) {
                $type = (string) ($s['type'] ?? '');
                if (!str_contains(strtolower($type), 'seo')) continue;
                if (($s['status'] ?? 'Active') !== 'Active') continue;

                $serviceId = (string) ($s['id'] ?? ('svc_' . $idx));
                $row = DB::table('client_service_trackers')
                    ->where('client_id', $client->client_id)
                    ->where('service_id', $serviceId)
                    ->first();

                $data = $row && !empty($row->tracker_data) ? (json_decode($row->tracker_data, true) ?: []) : [];
                if (empty($data['keywords'])) {
                    $raw = trim((string) ($s['keywords'] ?? $s['notes'] ?? ''));
                    if ($raw === '') continue;
                    $kws = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $raw) ?: [])));
                    $data['keywords'] = array_map(fn ($k) => [
                        'keyword' => $k, 'start_pos' => '', 'current_pos' => '', 'target_pos' => 'Page 1', 'status' => 'Proses',
                    ], $kws);
                }

                $schedDay = (int) ($data['auto_check_day'] ?? (!empty($s['start']) ? date('j', strtotime($s['start'])) : 1));
                $schedDay = min(28, max(1, $schedDay));
                if (!$force && $todayDay !== $schedDay) {
                    continue;
                }

                $domain = trim((string) ($data['target_domain'] ?? $client->link_website ?? ''));
                if ($domain === '') continue;

                $activeMonth = !empty($s['start']) ? max(1, (int) \Carbon\Carbon::parse($s['start'])->diffInMonths(now()) + 1) : 1;
                $res = $serp->syncKeywords($data, $domain, $apiKey, $activeMonth);
                if (!$res['ok']) {
                    $this->warn("Gagal cek {$client->company_name}: {$res['message']}");
                    continue;
                }

                DB::table('client_service_trackers')->updateOrInsert(
                    ['client_id' => $client->client_id, 'service_id' => $serviceId],
                    [
                        'service_type' => mb_substr($type, 0, 80),
                        'tracker_data' => json_encode($res['tracker_data'], JSON_UNESCAPED_UNICODE),
                        'updated_by'   => 'Auto-SERP Bot',
                        'updated_at'   => now(),
                        'created_at'   => $row->created_at ?? now(),
                    ]
                );

                if (Schema::hasTable('notifications')) {
                    DB::table('notifications')->insert([
                        'type'       => 'info',
                        'title'      => 'Auto SEO Ranking Selesai',
                        'message'    => "{$client->company_name}: {$res['checked']} keyword dicek ({$res['found']} masuk Top 100 Google).",
                        'created_at' => now(),
                    ]);
                }

                $totalUpdated++;
                $this->info("Updated {$client->company_name} ({$res['found']}/{$res['checked']} found).");
            }
        }

        $this->info("Selesai. Total tracker diperbarui: {$totalUpdated}");
        return self::SUCCESS;
    }
}
