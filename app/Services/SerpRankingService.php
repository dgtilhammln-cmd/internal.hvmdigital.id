<?php

namespace App\Services;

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

    public function syncKeywords(array $trackerData, string $targetDomain, string $apiKey): array
    {
        $keywords = $trackerData['keywords'] ?? [];
        $checked = 0;
        $found = 0;

        foreach ($keywords as $i => $kw) {
            $term = trim((string) ($kw['keyword'] ?? ''));
            if ($term === '') {
                continue;
            }

            $result = $this->checkKeyword($term, $targetDomain, $apiKey);
            if (!$result['ok']) {
                return ['ok' => false, 'message' => $result['message']];
            }

            $checked++;
            $pos = $result['position'];
            $prevStartNum = (int) preg_replace('/\D+/', '', (string) ($kw['start_pos'] ?? ''));

            if ($pos !== null) {
                $found++;
                $keywords[$i]['current_pos'] = '#' . $pos;
                $keywords[$i]['matched_url'] = $result['found_url'];
                if (trim((string) ($kw['start_pos'] ?? '')) === '') {
                    $keywords[$i]['start_pos'] = '#' . $pos;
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
                $keywords[$i]['status'] = 'Proses';
            }

            $keywords[$i]['last_checked'] = now()->format('Y-m-d H:i');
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
