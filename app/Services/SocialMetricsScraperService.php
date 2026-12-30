<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SocialMetricsScraperService
{
    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    public function fetch(string $url, ?string $youtubeApiKey = null, ?string $igSessionId = null, ?string $metaAccessToken = null): array
    {
        $url = trim($url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'ok' => false,
                'platform' => 'unknown',
                'message' => 'URL postingan tidak valid. Pastikan diawali https://',
            ];
        }

        $url = $this->resolveShortUrl($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
            $apiKey = $youtubeApiKey ?? $this->getSetting('youtube_api_key');
            return $this->fetchYouTube($url, $apiKey);
        }

        if (str_contains($host, 'tiktok.com')) {
            return $this->fetchTikTok($url);
        }

        if (str_contains($host, 'instagram.com')) {
            $metaToken = $metaAccessToken ?? $this->getSetting('meta_access_token');
            $sessionId = $igSessionId ?? $this->getSetting('instagram_session_id');
            return $this->fetchInstagram($url, $sessionId, $metaToken);
        }

        return [
            'ok' => false,
            'platform' => 'unknown',
            'message' => 'Platform belum didukung untuk auto-fetch. Saat ini mendukung YouTube (Shorts/Video), TikTok, dan Instagram.',
        ];
    }

    private function fetchYouTube(string $url, string $apiKey): array
    {
        $videoId = $this->extractYouTubeId($url);
        if ($videoId === null) {
            return [
                'ok' => false,
                'platform' => 'YouTube',
                'message' => 'ID video YouTube tidak ditemukan pada URL tersebut.',
            ];
        }

        if (trim($apiKey) !== '') {
            try {
                $resp = Http::timeout(12)->get('https://www.googleapis.com/youtube/v3/videos', [
                    'part' => 'statistics',
                    'id' => $videoId,
                    'key' => trim($apiKey),
                ]);

                if ($resp->successful()) {
                    $stats = $resp->json('items.0.statistics');
                    if (is_array($stats)) {
                        return [
                            'ok' => true,
                            'platform' => 'YouTube',
                            'source' => 'youtube_api',
                            'views' => isset($stats['viewCount']) ? (int) $stats['viewCount'] : null,
                            'likes' => isset($stats['likeCount']) ? (int) $stats['likeCount'] : null,
                            'comments' => isset($stats['commentCount']) ? (int) $stats['commentCount'] : null,
                            'shares' => null,
                            'thumbnail' => "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
                            'message' => 'Metrik YouTube berhasil diambil via YouTube Data API v3.',
                        ];
                    }
                }
            } catch (\Throwable) {
                // Fallback to public page parser below
            }
        }

        try {
            $resp = Http::timeout(12)
                ->withHeaders([
                    'User-Agent' => self::BROWSER_UA,
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get('https://www.youtube.com/watch?v=' . $videoId);

            if ($resp->successful()) {
                $body = $resp->body();
                $views = null;
                $likes = null;
                $comments = null;

                if (preg_match('/"viewCount":"(\d+)"/', $body, $m)) {
                    $views = (int) $m[1];
                } elseif (preg_match('/"views":\{"simpleText":"([\d,\.]+)/', $body, $m)) {
                    $views = (int) preg_replace('/\D+/', '', $m[1]);
                }

                if (preg_match('/"likeCount":(\d+)/', $body, $m)) {
                    $likes = (int) $m[1];
                } elseif (preg_match('/"accessibilityText":"([\d,\.]+)\s+likes?"/i', $body, $m)) {
                    $likes = (int) preg_replace('/\D+/', '', $m[1]);
                }

                if (preg_match('/"commentCount":\s*\{"simpleText":\s*"([\d,\.KMBkmb]+)"/i', $body, $m)) {
                    $comments = $this->parseCompactCount($m[1]);
                } elseif (preg_match('/"commentCount"\s*:\s*"?(\d+)"?/i', $body, $m)) {
                    $comments = (int) $m[1];
                }

                if ($views !== null || $likes !== null || $comments !== null) {
                    return [
                        'ok' => true,
                        'platform' => 'YouTube',
                        'source' => 'youtube_public',
                        'views' => $views,
                        'likes' => $likes,
                        'comments' => $comments,
                        'shares' => null,
                        'thumbnail' => "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
                        'message' => 'Metrik publik YouTube berhasil diambil.',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through to error
        }

        return [
            'ok' => false,
            'platform' => 'YouTube',
            'message' => 'Gagal mengambil metrik YouTube. Pastikan video bersifat publik atau isi YouTube Data API Key di Settings.',
        ];
    }

    private function fetchTikTok(string $url): array
    {
        try {
            $resp = Http::timeout(12)
                ->withHeaders(['User-Agent' => self::BROWSER_UA])
                ->get('https://www.tikwm.com/api/', ['url' => $url]);

            if ($resp->successful() && (int) $resp->json('code', -1) === 0) {
                $d = $resp->json('data');
                if (is_array($d) && (isset($d['play_count']) || isset($d['digg_count']))) {
                    return [
                        'ok' => true,
                        'platform' => 'TikTok',
                        'source' => 'tiktok_tikwm',
                        'views' => isset($d['play_count']) ? (int) $d['play_count'] : null,
                        'likes' => isset($d['digg_count']) ? (int) $d['digg_count'] : null,
                        'comments' => isset($d['comment_count']) ? (int) $d['comment_count'] : null,
                        'shares' => isset($d['share_count']) ? (int) $d['share_count'] : null,
                        'thumbnail' => (string) ($d['cover'] ?? $d['origin_cover'] ?? ''),
                        'message' => 'Metrik TikTok berhasil diambil otomatis.',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fallback to direct HTML JSON extraction
        }

        try {
            $resp = Http::timeout(12)
                ->withHeaders([
                    'User-Agent' => self::BROWSER_UA,
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get($url);

            if ($resp->successful()) {
                $body = $resp->body();
                if (preg_match('/"playCount":(\d+),"collectCount":\d+/', $body) || preg_match('/"playCount":(\d+)/', $body)) {
                    $views = preg_match('/"playCount":(\d+)/', $body, $m) ? (int) $m[1] : null;
                    $likes = preg_match('/"diggCount":(\d+)/', $body, $m) ? (int) $m[1] : null;
                    $comments = preg_match('/"commentCount":(\d+)/', $body, $m) ? (int) $m[1] : null;
                    $shares = preg_match('/"shareCount":(\d+)/', $body, $m) ? (int) $m[1] : null;

                    if ($views !== null || $likes !== null) {
                        return [
                            'ok' => true,
                            'platform' => 'TikTok',
                            'source' => 'tiktok_public',
                            'views' => $views,
                            'likes' => $likes,
                            'comments' => $comments,
                            'shares' => $shares,
                            'message' => 'Metrik TikTok berhasil diambil dari halaman publik.',
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            // Fall through to error
        }

        return [
            'ok' => false,
            'platform' => 'TikTok',
            'message' => 'Gagal mengambil metrik TikTok. Pastikan link video valid & akun tidak private, atau coba lagi beberapa detik.',
        ];
    }

    private function fetchInstagram(string $url, string $sessionId, string $metaToken = ''): array
    {
        $shortcode = $this->extractInstagramShortcode($url);
        if ($shortcode === null) {
            return [
                'ok' => false,
                'platform' => 'Instagram',
                'message' => 'Shortcode postingan Instagram tidak ditemukan pada URL tersebut.',
            ];
        }

        if (trim($metaToken) !== '') {
            $graphRes = $this->fetchInstagramViaMetaGraph($shortcode, trim($metaToken));
            if ($graphRes !== null) {
                return $graphRes;
            }
        }

        if (trim($sessionId) !== '') {
            try {
                $resp = Http::timeout(12)
                    ->withHeaders([
                        'User-Agent' => self::BROWSER_UA,
                        'Cookie' => 'sessionid=' . trim($sessionId) . ';',
                        'x-ig-app-id' => '936619743392459',
                    ])
                    ->get('https://www.instagram.com/p/' . $shortcode . '/?__a=1&__d=dis');

                if ($resp->successful()) {
                    $item = $resp->json('items.0') ?? $resp->json('graphql.shortcode_media');
                    if (is_array($item)) {
                        $views = $item['play_count'] ?? $item['video_view_count'] ?? $item['view_count'] ?? null;
                        $likes = $item['like_count'] ?? ($item['edge_media_preview_like']['count'] ?? null);
                        $comments = $item['comment_count'] ?? ($item['edge_media_to_comment']['count'] ?? null);
                        if ($views !== null || $likes !== null || $comments !== null) {
                            return [
                                'ok' => true,
                                'platform' => 'Instagram',
                                'source' => 'instagram_session',
                                'views' => $views !== null ? (int) $views : null,
                                'likes' => $likes !== null ? (int) $likes : null,
                                'comments' => $comments !== null ? (int) $comments : null,
                                'shares' => null,
                                'message' => 'Metrik Instagram berhasil diambil menggunakan Session Cookie.',
                            ];
                        }
                    }
                }
            } catch (\Throwable) {
                // Fallback to public embed check
            }
        }

        try {
            $resp = Http::timeout(10)
                ->withHeaders(['User-Agent' => self::BROWSER_UA])
                ->get('https://www.instagram.com/p/' . $shortcode . '/embed/captioned/');

            if ($resp->successful()) {
                $body = html_entity_decode($resp->body(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $likes = null;
                $comments = null;

                if (preg_match('/([\d,\.]+)\s+likes?/i', $body, $m)) {
                    $likes = $this->parseCompactCount($m[1]);
                }
                if (preg_match('/([\d,\.]+)\s+comments?/i', $body, $m)) {
                    $comments = $this->parseCompactCount($m[1]);
                }

                if ($likes !== null || $comments !== null) {
                    return [
                        'ok' => true,
                        'platform' => 'Instagram',
                        'source' => 'instagram_embed',
                        'views' => null,
                        'likes' => $likes,
                        'comments' => $comments,
                        'shares' => null,
                        'message' => 'Likes & Comments Instagram berhasil diambil dari embed publik (untuk Views/Insights lengkap, hubungkan Meta Graph API).',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        return [
            'ok' => false,
            'platform' => 'Instagram',
            'message' => 'Instagram membatasi akses otomatis tanpa login/token. Input metrik manual dulu, atau isi Instagram Session Cookie di Settings / hubungkan Meta Graph API.',
        ];
    }

    private function fetchInstagramViaMetaGraph(string $shortcode, string $token): ?array
    {
        try {
            $accResp = Http::timeout(12)->get('https://graph.facebook.com/v21.0/me/accounts', [
                'fields'       => 'id,name,instagram_business_account{id,username}',
                'limit'        => 50,
                'access_token' => $token,
            ]);

            if (!$accResp->successful()) {
                return null;
            }

            $pages = $accResp->json('data');
            if (!is_array($pages)) {
                return null;
            }

            foreach ($pages as $page) {
                $igId = $page['instagram_business_account']['id'] ?? null;
                if (!$igId) {
                    continue;
                }

                $mediaResp = Http::timeout(12)->get("https://graph.facebook.com/v21.0/{$igId}/media", [
                    'fields'       => 'id,permalink,like_count,comments_count,media_type',
                    'limit'        => 50,
                    'access_token' => $token,
                ]);
                if (!$mediaResp->successful()) {
                    continue;
                }

                $items = $mediaResp->json('data');
                if (!is_array($items)) {
                    continue;
                }

                foreach ($items as $item) {
                    $permalink = (string) ($item['permalink'] ?? '');
                    if ($permalink === '' || !str_contains($permalink, '/' . $shortcode)) {
                        continue;
                    }

                    $mediaId = (string) ($item['id'] ?? '');
                    $likes = isset($item['like_count']) ? (int) $item['like_count'] : null;
                    $comments = isset($item['comments_count']) ? (int) $item['comments_count'] : null;
                    $views = null;
                    $reach = null;
                    $shares = null;
                    $saves = null;

                    if ($mediaId !== '') {
                        $insResp = Http::timeout(12)->get("https://graph.facebook.com/v21.0/{$mediaId}/insights", [
                            'metric'       => 'views,reach,saved,shares',
                            'access_token' => $token,
                        ]);
                        if (!$insResp->successful()) {
                            $insResp = Http::timeout(12)->get("https://graph.facebook.com/v21.0/{$mediaId}/insights", [
                                'metric'       => 'plays,reach,saved,shares',
                                'access_token' => $token,
                            ]);
                        }
                        if ($insResp->successful() && is_array($insResp->json('data'))) {
                            foreach ($insResp->json('data') as $metric) {
                                $mName = (string) ($metric['name'] ?? '');
                                $mVal = $metric['values'][0]['value'] ?? null;
                                if ($mVal === null) {
                                    continue;
                                }
                                if (in_array($mName, ['views', 'plays'], true)) {
                                    $views = (int) $mVal;
                                } elseif ($mName === 'reach') {
                                    $reach = (int) $mVal;
                                } elseif ($mName === 'shares') {
                                    $shares = (int) $mVal;
                                } elseif ($mName === 'saved') {
                                    $saves = (int) $mVal;
                                }
                            }
                        }
                    }

                    return [
                        'ok'       => true,
                        'platform' => 'Instagram',
                        'source'   => 'meta_graph_api',
                        'views'    => $views,
                        'reach'    => $reach,
                        'likes'    => $likes,
                        'comments' => $comments,
                        'shares'   => $shares,
                        'saves'    => $saves,
                        'message'  => 'Metrik Instagram lengkap berhasil diambil resmi via Meta Graph API.',
                    ];
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function extractYouTubeId(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = (string) parse_url($url, PHP_URL_QUERY);
        parse_str($query, $q);

        if (!empty($q['v']) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string) $q['v'])) {
            return (string) $q['v'];
        }
        if (preg_match('#/(?:shorts|embed|live|v)/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
            return $m[1];
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (str_contains($host, 'youtu.be') && preg_match('#^/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    private function resolveShortUrl(string $url): string
    {
        if (!preg_match('/(vt\.tiktok\.com|vm\.tiktok\.com|instagram\.com\/share\/|facebook\.com\/share\/|fb\.watch)/i', $url)) {
            return $url;
        }
        if (function_exists('curl_init')) {
            $ua = stripos($url, 'instagram.com/share/') !== false ? 'curl/8.0' : self::BROWSER_UA;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_HTTPGET        => true,
                CURLOPT_RANGE          => '0-1024',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 6,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT      => $ua,
            ]);
            @curl_exec($ch);
            $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            curl_close($ch);
            if ($final !== '' && $final !== $url) {
                return $final;
            }
        }
        return $url;
    }

    private function extractInstagramShortcode(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('#/(?:p|reel|reels|tv)/([A-Za-z0-9_-]{5,30})#i', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    private function parseCompactCount(string $raw): int
    {
        return (int) preg_replace('/\D+/', '', $raw);
    }

    private function getSetting(string $key): string
    {
        try {
            return (string) (DB::table('ai_settings')->where('setting_key', $key)->value('setting_value') ?? '');
        } catch (\Throwable) {
            return '';
        }
    }
}
