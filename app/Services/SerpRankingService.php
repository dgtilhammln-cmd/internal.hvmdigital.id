<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

class SerpRankingService
{
    public static function extractDomain(?string $urlOrDomain): string
    {
        $raw = trim((string) $urlOrDomain);
        if ($raw === '') {
            return '';
        }
        if (!preg_match('~^https?://~i', $raw)) {
            $raw = 'https://' . $raw;
        }
        $host = (string) (parse_url($raw, PHP_URL_HOST) ?? '');
        $host = strtolower(trim($host));
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }
        return $host;
    }

    public function checkKeyword(string $keyword, string $targetDomain, string $apiKey): array
    {
        $domain = self::extractDomain($targetDomain);
        if ($domain === '') {
            return ['ok' => false, 'message' => 'Domain website klien belum diisi.'];
        }
        if (trim($apiKey) === '') {
            return ['ok' => false, 'message' => 'Serper API Key belum diisi di Settings.'];
        }

        $res = Http::withHeaders([
            'X-API-KEY'    => trim($apiKey),
            'Content-Type' => 'application/json',
        ])->timeout(15)->post('https://google.serper.dev/search', [
            'q'   => $keyword,
            'gl'  => 'id',
            'hl'  => 'id',
            'num' => 100,
        ]);

        if (!$res->successful()) {
            $err = $res->json('message') ?: ('HTTP ' . $res->status());
            return ['ok' => false, 'message' => 'Serper API error: ' . $err];
        }

        $organic = $res->json('organic') ?? [];
        foreach ($organic as $idx => $item) {
            $link = (string) ($item['link'] ?? '');
            $host = self::extractDomain($link);
            if ($host !== '' && ($host === $domain || str_ends_with($host, '.' . $domain))) {
                $pos = (int) ($item['position'] ?? ($idx + 1));
                return [
                    'ok'        => true,
                    'position'  => $pos,
                    'found_url' => $link,
                ];
            }
        }

        return [
            'ok'        => true,
            'position'  => null,
            'found_url' => null,
        ];
    }

    public function syncKeywords(array $trackerData, string $targetDomain, string $apiKey, int $activeMonth = 1, ?array $onlyIndices = null): array
    {
        $domain = self::extractDomain($targetDomain);
        if ($domain === '') {
            return ['ok' => false, 'message' => 'Domain website klien belum diisi.'];
        }
        $key = trim($apiKey);
        if ($key === '') {
            return ['ok' => false, 'message' => 'Serper API Key belum diisi di Settings.'];
        }

        $keywords = $trackerData['keywords'] ?? [];
        $checked = 0;
        $found = 0;
        $mKey = (string) max(1, $activeMonth);

        $targets = [];
        foreach ($keywords as $i => $kw) {
            if ($onlyIndices !== null && !in_array($i, $onlyIndices, true)) {
                continue;
            }
            if (($kw['kw_status'] ?? 'Aktif') === 'Non Aktif') {
                continue;
            }
            $term = trim((string) ($kw['keyword'] ?? ''));
            if ($term === '') {
                continue;
            }
            $targets[$i] = $term;
        }

        foreach (array_chunk($targets, 10, true) as $batch) {
            $responses = Http::pool(function (Pool $pool) use ($batch, $key) {
                $reqs = [];
                foreach ($batch as $idx => $term) {
                    $reqs[] = $pool->as((string) $idx)
                        ->withHeaders([
                            'X-API-KEY'    => $key,
                            'Content-Type' => 'application/json',
                        ])
                        ->timeout(15)
                        ->post('https://google.serper.dev/search', [
                            'q'   => $term,
                            'gl'  => 'id',
                            'hl'  => 'id',
                            'num' => 100,
                        ]);
                }
                return $reqs;
            });

            foreach ($batch as $i => $term) {
                $res = $responses[(string) $i] ?? null;
                if (!$res || $res instanceof \Throwable || !$res->successful()) {
                    $err = ($res && !($res instanceof \Throwable))
                        ? ($res->json('message') ?: ('HTTP ' . $res->status()))
                        : ($res instanceof \Throwable ? $res->getMessage() : 'Koneksi gagal');
                    return ['ok' => false, 'message' => 'Serper API error: ' . $err];
                }

                $pos = null;
                $foundUrl = null;
                $organic = $res->json('organic') ?? [];
                foreach ($organic as $oIdx => $item) {
                    $link = (string) ($item['link'] ?? '');
                    $host = self::extractDomain($link);
                    if ($host !== '' && ($host === $domain || str_ends_with($host, '.' . $domain))) {
                        $pos = (int) ($item['position'] ?? ($oIdx + 1));
                        $foundUrl = $link;
                        break;
                    }
                }

                $checked++;
                $monthly = is_array($keywords[$i]['monthly_pos'] ?? null) ? $keywords[$i]['monthly_pos'] : [];
                $monthly[$mKey] = $pos !== null ? (string) $pos : '>100';
                $keywords[$i]['monthly_pos'] = $monthly;

                $prevStartNum = (int) preg_replace('/\D+/', '', (string) ($keywords[$i]['start_pos'] ?? ''));

                if ($pos !== null) {
                    $found++;
                    $keywords[$i]['current_pos'] = (string) $pos;
                    $keywords[$i]['matched_url'] = $foundUrl;
                    if (trim((string) ($keywords[$i]['start_pos'] ?? '')) === '') {
                        $keywords[$i]['start_pos'] = (string) $pos;
                    }
                    if ($pos <= 10) {
                        $keywords[$i]['status'] = 'Page 1';
                    } elseif ($prevStartNum > 0 && $pos < $prevStartNum) {
                        $keywords[$i]['status'] = 'Naik';
                    } else {
                        $keywords[$i]['status'] = 'Proses';
                    }
                } else {
                    $keywords[$i]['current_pos'] = '>100';
                    $keywords[$i]['matched_url'] = null;
                    if (trim((string) ($keywords[$i]['start_pos'] ?? '')) === '') {
                        $keywords[$i]['start_pos'] = '>100';
                    }
                    $keywords[$i]['status'] = 'Proses';
                }

                $keywords[$i]['last_checked'] = now()->format('Y-m-d H:i');
            }
        }

        $trackerData['keywords'] = $keywords;
        $trackerData['target_domain'] = self::extractDomain($targetDomain);
        $trackerData['last_serp_sync'] = now()->format('Y-m-d H:i');

        return [
            'ok'           => true,
            'checked'      => $checked,
            'found'        => $found,
            'tracker_data' => $trackerData,
        ];
    }
}
