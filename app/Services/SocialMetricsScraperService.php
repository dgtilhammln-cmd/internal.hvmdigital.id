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

        $rawHost = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (str_contains($rawHost, 'facebook.com') || str_contains($rawHost, 'fb.watch')) {
            $metaToken = $metaAccessToken ?? $this->getSetting('meta_access_token');
            return $this->fetchFacebook($url, $metaToken);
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

        if (str_contains($host, 'facebook.com') || str_contains($host, 'fb.watch')) {
            $metaToken = $metaAccessToken ?? $this->getSetting('meta_access_token');
            return $this->fetchFacebook($url, $metaToken);
        }

        if (str_contains($host, 'threads.net') || str_contains($host, 'threads.com')) {
            $metaToken = $metaAccessToken ?? $this->getSetting('meta_access_token');
            return $this->fetchThreads($url, $metaToken);
        }

        return [
            'ok' => false,
            'platform' => 'unknown',
            'message' => 'Platform belum didukung untuk auto-fetch. Saat ini mendukung YouTube, TikTok, Instagram, Facebook, dan Threads.',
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

        $metaNote = '';
        if (trim($metaToken) !== '') {
            $graphRes = $this->fetchInstagramViaMetaGraph($shortcode, trim($metaToken), $metaNote);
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
                        'message' => 'Likes & Comments Instagram diambil dari embed publik.' . ($metaNote !== '' ? ' (' . $metaNote . ')' : ' (untuk Views/Insights lengkap, hubungkan Meta Graph API).'),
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

    private function fetchInstagramViaMetaGraph(string $shortcode, string $token, string &$diag = ''): ?array
    {
        try {
            $accResp = Http::timeout(12)->get('https://graph.facebook.com/v22.0/me/accounts', [
                'fields'       => 'id,name,instagram_business_account{id,username}',
                'limit'        => 50,
                'access_token' => $token,
            ]);

            $pages = $accResp->successful() ? $accResp->json('data') : null;
            if (!is_array($pages) || empty($pages)) {
                $meResp = Http::timeout(8)->get('https://graph.facebook.com/v22.0/me', [
                    'fields'       => 'id,name,instagram_business_account{id,username}',
                    'access_token' => $token,
                ]);
                if ($meResp->successful() && !empty($meResp->json('instagram_business_account.id'))) {
                    $pages = [$meResp->json()];
                } elseif (!$accResp->successful()) {
                    $err = (string) ($accResp->json('error.message') ?? ('HTTP ' . $accResp->status()));
                    $diag = 'Meta Graph API error: ' . $err;
                    return null;
                } else {
                    $diag = 'Meta Graph API: token tidak memiliki akses ke Halaman Facebook manapun';
                    return null;
                }
            }

            $igCount = 0;
            foreach ($pages as $page) {
                $igId = $page['instagram_business_account']['id'] ?? null;
                if (!$igId) {
                    continue;
                }
                $igCount++;

                $mediaResp = Http::timeout(12)->get("https://graph.facebook.com/v22.0/{$igId}/media", [
                    'fields'       => 'id,shortcode,permalink,like_count,comments_count,media_type,thumbnail_url',
                    'limit'        => 100,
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
                    $itemCode = (string) ($item['shortcode'] ?? '');
                    if ($itemCode !== $shortcode && ($permalink === '' || !str_contains($permalink, '/' . $shortcode))) {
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
                        $insResp = Http::timeout(12)->get("https://graph.facebook.com/v22.0/{$mediaId}/insights", [
                            'metric'       => 'views,reach,saved,shares',
                            'access_token' => $token,
                        ]);
                        if (!$insResp->successful()) {
                            $insResp = Http::timeout(12)->get("https://graph.facebook.com/v22.0/{$mediaId}/insights", [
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
                        'ok'        => true,
                        'platform'  => 'Instagram',
                        'source'    => 'meta_graph_api',
                        'views'     => $views,
                        'reach'     => $reach,
                        'likes'     => $likes,
                        'comments'  => $comments,
                        'shares'    => $shares,
                        'saves'     => $saves,
                        'thumbnail' => (string) ($item['thumbnail_url'] ?? ''),
                        'message'   => 'Metrik Instagram lengkap berhasil diambil resmi via Meta Graph API.',
                    ];
                }
            }
            $diag = $igCount === 0
                ? 'Meta Graph API: Halaman FB di token belum tertaut ke akun IG Business'
                : 'Meta Graph API: postingan belum ditemukan di 100 media terbaru akun IG terhubung';
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function fetchFacebook(string $rawUrl, string $metaToken = ''): array
    {
        $unfurl = $this->unfurlFacebookUrl($rawUrl);
        $url = $unfurl['resolved_url'] !== '' ? $unfurl['resolved_url'] : $rawUrl;

        $metaNote = '';
        if (trim($metaToken) !== '') {
            $graphRes = $this->fetchFacebookViaMetaGraph($unfurl, trim($metaToken), $metaNote);
            if ($graphRes !== null) {
                return $graphRes;
            }
        }

        try {
            $resp = Http::timeout(10)
                ->withHeaders([
                    'User-Agent'      => 'curl/8.0',
                    'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8',
                    'Accept'          => 'text/html,application/xhtml+xml',
                ])
                ->get($url);

            if ($resp->successful()) {
                $body = $resp->body();
                $views = preg_match('/"(?:video_view_count|play_count)":(\d+)/', $body, $m) ? (int) $m[1] : null;
                $likes = preg_match('/"(?:reaction_count|unified_reactors)":\{"count":(\d+)\}/', $body, $m) ? (int) $m[1]
                    : (preg_match('/"likers":\{"count":(\d+)\}/', $body, $m) ? (int) $m[1] : null);
                $comments = preg_match('/"(?:total_comment_count|comment_count)":(\d+)/', $body, $m) ? (int) $m[1]
                    : (preg_match('/"comment_rendering_instance":\{"comments":\{"total_count":(\d+)/', $body, $m) ? (int) $m[1] : null);
                $shares = preg_match('/"share_count":\{"count":(\d+)\}/', $body, $m) ? (int) $m[1] : null;
                $thumb = preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $m)
                    ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    : $unfurl['thumbnail'];

                if ($views !== null || $likes !== null || $comments !== null || $shares !== null) {
                    return [
                        'ok'           => true,
                        'platform'     => 'Facebook',
                        'source'       => 'facebook_public',
                        'views'        => $views ?? 0,
                        'likes'        => $likes ?? 0,
                        'comments'     => $comments ?? 0,
                        'shares'       => $shares ?? 0,
                        'thumbnail'    => $thumb,
                        'resolved_url' => $unfurl['resolved_url'],
                        'message'      => 'Metrik publik Facebook berhasil diambil (Likes/Comments/Shares).' . ($metaNote !== '' ? ' Catatan Views: ' . $metaNote : ''),
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        return [
            'ok'           => false,
            'platform'     => 'Facebook',
            'thumbnail'    => $unfurl['thumbnail'],
            'resolved_url' => $unfurl['resolved_url'],
            'message'      => 'Facebook membatasi scraping publik tanpa login.' . ($metaNote !== '' ? ' (' . $metaNote . ')' : ' Hubungkan Meta Graph API di Settings untuk tarik otomatis, atau input metrik manual.'),
        ];
    }

    private function unfurlFacebookUrl(string $rawUrl): array
    {
        $ids = [];
        $pfbids = [];
        $pageId = '';
        $pageSlug = '';
        $pageTitle = '';
        $caption = '';
        $urlCaptionSlug = '';
        $thumb = '';
        $isVideo = false;

        $extractFromUrl = static function (string $u) use (&$ids, &$pfbids, &$pageId, &$pageSlug, &$urlCaptionSlug, &$isVideo): void {
            if ($u === '') return;
            if (preg_match_all('/(?:story_fbid|fbid|v)=(\d{6,})/i', $u, $mm)) {
                foreach ($mm[1] as $d) $ids[$d] = $d;
            }
            if (preg_match('/[?&]v=\d{6,}/i', $u) || preg_match('~/(?:share/r|reel|reels|videos|watch)(?:/|\?|$)~i', $u)) {
                $isVideo = true;
            }
            if ($urlCaptionSlug === '' && preg_match('~/(?:posts|videos|photos)/([a-z0-9-]{8,})/\d{6,}~i', $u, $ucm)) {
                $urlCaptionSlug = $ucm[1];
            }
            if (preg_match_all('~/(reel|reels|videos|posts|photos)/(?:[^/?#]+/)?(\d{6,})~i', $u, $pm)) {
                foreach ($pm[2] as $idx => $d) {
                    $ids[$d] = $d;
                    if (in_array(strtolower($pm[1][$idx]), ['reel', 'reels', 'videos'], true)) {
                        $isVideo = true;
                    }
                }
            }
            if (preg_match_all('/(pfbid[A-Za-z0-9]{10,})/i', $u, $pfm)) {
                foreach ($pfm[1] as $pf) $pfbids[$pf] = $pf;
            }
            if ($pageId === '' && preg_match('/[?&]id=(\d{6,})/i', $u, $idm)) {
                $pageId = $idm[1];
            }
            if ($pageId === '' && preg_match('~facebook\.com/(\d{8,})/(?:posts|videos|photos|reels)~i', $u, $pidm)) {
                $pageId = $pidm[1];
            }
            if ($pageSlug === '' && preg_match('~facebook\.com/([^/?#]+)~i', $u, $sm)) {
                $candSlug = strtolower(trim($sm[1]));
                $reserved = [
                    'share', 'reel', 'reels', 'watch', 'story.php', 'permalink.php',
                    'photo.php', 'video.php', 'login', 'login.php', 'checkpoint',
                    'plugins', 'groups', 'events', 'people', 'profile.php', 'pages',
                    'unsupportedbrowser', 'recover',
                ];
                if ($candSlug !== '' && !ctype_digit($candSlug) && !in_array($candSlug, $reserved, true)) {
                    $pageSlug = $candSlug;
                }
            }
        };

        $cleanFbUrl = static function (string $u): string {
            if ($u === '' || preg_match('~/(?:login(?:\.php)?|checkpoint|unsupportedbrowser|recover|share)(?:[/?#]|$)~i', $u)) {
                return '';
            }
            if (preg_match('/story\.php\?[^#]*story_fbid=([^&]+)&[^#]*id=([^&]+)/i', $u, $fm)) {
                return 'https://www.facebook.com/permalink.php?story_fbid=' . $fm[1] . '&id=' . $fm[2];
            }
            $clean = preg_replace('~/(posts|videos|photos)/[^/?#]+/(\d{6,})(/?)~i', '/$1/$2$3', $u) ?? $u;
            $clean = preg_replace('/([?&])(?:mibextid|rdid|share_url|__cft__\[0\]|__tn__)=[^&#]*/i', '$1', $clean) ?? $clean;
            $clean = preg_replace('/\?&+/', '?', $clean) ?? $clean;
            $clean = preg_replace('/&{2,}/', '&', $clean) ?? $clean;
            return rtrim($clean, '?&');
        };

        $extractFromUrl($rawUrl);
        $bestResolved = $cleanFbUrl($rawUrl);

        $needsUnfurl = empty($ids)
            || $bestResolved === ''
            || $pageSlug === ''
            || preg_match('~(?:facebook\.com/share/|fb\.watch|pfbid)~i', $rawUrl);

        if ($needsUnfurl && function_exists('curl_init')) {
            $uas = [
                'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
                'WhatsApp/2.23.20.0',
                'curl/8.0',
            ];
            foreach ($uas as $ua) {
                $ch = curl_init($rawUrl);
                curl_setopt_array($ch, [
                    CURLOPT_HTTPGET        => true,
                    CURLOPT_HEADER         => true,
                    CURLOPT_RANGE          => '0-24576',
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 6,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_USERAGENT      => $ua,
                ]);
                $rawResp = (string) @curl_exec($ch);
                $hdrSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                $finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                curl_close($ch);

                $hdrBlob = $hdrSize > 0 ? substr($rawResp, 0, $hdrSize) : '';
                $body = $hdrSize > 0 ? substr($rawResp, $hdrSize) : $rawResp;

                if ($hdrBlob !== '' && preg_match_all('/^location:\s*([^\r\n]+)/im', $hdrBlob, $lm)) {
                    foreach ($lm[1] as $loc) {
                        $loc = trim($loc);
                        if (str_starts_with($loc, '/')) {
                            $loc = 'https://www.facebook.com' . $loc;
                        }
                        $extractFromUrl($loc);
                        if ($bestResolved === '') {
                            $cLoc = $cleanFbUrl($loc);
                            if ($cLoc !== '') $bestResolved = $cLoc;
                        }
                    }
                }

                if ($finalUrl !== '') {
                    $extractFromUrl($finalUrl);
                    if ($bestResolved === '') {
                        $cFinal = $cleanFbUrl($finalUrl);
                        if ($cFinal !== '') {
                            $bestResolved = $cFinal;
                        }
                    }
                }

                if ($body !== '') {
                    foreach ([
                        '/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i',
                        '/<meta[^>]+property=["\']og:url["\'][^>]+content=["\']([^"\']+)["\']/i',
                    ] as $urlRx) {
                        if (preg_match($urlRx, $body, $cm)) {
                            $candU = html_entity_decode(trim($cm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            $extractFromUrl($candU);
                            $cClean = $cleanFbUrl($candU);
                            if ($cClean !== '' && ($bestResolved === '' || str_contains($bestResolved, 'permalink.php') || str_contains($bestResolved, 'pfbid'))) {
                                $bestResolved = $cClean;
                            }
                        }
                    }
                    if ($thumb === '' && preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $im)) {
                        $thumb = html_entity_decode(trim($im[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }
                    if ($pageTitle === '' && preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $tm)) {
                        $pageTitle = html_entity_decode(trim($tm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }
                    if ($caption === '' && (preg_match('/<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $dm)
                        || preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $dm))) {
                        $caption = html_entity_decode(trim($dm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }
                    if (preg_match('/<meta[^>]+property=["\']og:type["\'][^>]+content=["\']([^"\']*video[^"\']*)["\']/i', $body)) {
                        $isVideo = true;
                    }
                }

                if (!empty($ids) && $bestResolved !== '' && $pageSlug !== '') {
                    break;
                }
            }
        }

        $rawCapSource = $caption !== '' ? preg_replace('/(?:\.{2,}|…)\s*$/u', '', trim($caption)) : $urlCaptionSlug;
        $normCap = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', (string) $rawCapSource));
        if (strlen($normCap) > 96) {
            $normCap = substr($normCap, 0, 96);
        }
        $imgAssetId = ($thumb !== '' && preg_match('/\/(\d{6,}_\d{6,})_\d+_[a-z]\./i', $thumb, $iam)) ? $iam[1] : '';

        return [
            'raw_url'         => $rawUrl,
            'resolved_url'    => $bestResolved,
            'candidate_ids'   => array_values($ids),
            'pfbids'          => array_values($pfbids),
            'page_id'         => $pageId,
            'page_slug'       => $pageSlug,
            'page_title'      => $pageTitle,
            'caption_snippet' => $normCap,
            'img_asset_id'    => $imgAssetId,
            'thumbnail'       => $thumb,
            'is_video'        => $isVideo,
        ];
    }

    private function fetchFacebookViaMetaGraph(array $unfurl, string $token, string &$diag = ''): ?array
    {
        try {
            $candidateIds = $unfurl['candidate_ids'] ?? [];
            $pfbids = $unfurl['pfbids'] ?? [];
            $urlPageId = (string) ($unfurl['page_id'] ?? '');
            $urlSlug = strtolower((string) ($unfurl['page_slug'] ?? ''));
            $normTitle = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', (string) ($unfurl['page_title'] ?? '')));
            $capSnippet = (string) ($unfurl['caption_snippet'] ?? '');
            $imgAssetId = (string) ($unfurl['img_asset_id'] ?? '');

            $accResp = Http::timeout(8)->get('https://graph.facebook.com/v22.0/me/accounts', [
                'fields'       => 'id,name,username,access_token',
                'limit'        => 100,
                'access_token' => $token,
            ]);
            $pages = $accResp->successful() ? $accResp->json('data') : null;
            if (!is_array($pages) || empty($pages)) {
                // Fallback if user pasted a Page Access Token directly instead of a User Access Token
                $meResp = Http::timeout(8)->get('https://graph.facebook.com/v22.0/me', [
                    'fields'       => 'id,name,username',
                    'access_token' => $token,
                ]);
                if ($meResp->successful() && !empty($meResp->json('id'))) {
                    $meData = $meResp->json();
                    $meData['access_token'] = $token;
                    $pages = [$meData];
                } elseif (!$accResp->successful()) {
                    $diag = 'Meta Graph API FB error: ' . (string) ($accResp->json('error.message') ?? ('HTTP ' . $accResp->status()));
                    return null;
                } else {
                    $diag = 'Meta Graph API: tidak ada Halaman FB pada token ini';
                    return null;
                }
            }

            $scorePage = static function (array $p) use ($urlPageId, $urlSlug, $normTitle): int {
                $pid = (string) ($p['id'] ?? '');
                $uname = strtolower((string) ($p['username'] ?? ''));
                $normName = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', (string) ($p['name'] ?? '')));
                $normUname = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $uname));
                $normSlug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $urlSlug));

                if ($urlPageId !== '' && $pid === $urlPageId) return 0;
                if ($urlSlug !== '' && ($uname === $urlSlug || $pid === $urlSlug || ($normSlug !== '' && ($normName === $normSlug || $normUname === $normSlug)))) return 0;
                if ($normSlug !== '' && strlen($normSlug) >= 4 && (str_contains($normName, $normSlug) || str_contains($normSlug, $normName))) return 1;
                if ($normTitle !== '' && strlen($normTitle) >= 4 && $normName !== '' && (str_contains($normName, $normTitle) || str_contains($normTitle, $normName))) return 1;
                return 2;
            };

            usort($pages, static fn ($a, $b) => $scorePage($a) <=> $scorePage($b));

            // Discovery uses pure metadata fields only (no reactions/comments/views) so #100 and #10 never block post/reel discovery
            $videoFields = 'id,permalink_url,description,picture';
            $postFields  = 'id,permalink_url,message,full_picture,shares,attachments{target{id},media_type}';

            $matchesVideoById = static function (array $v) use ($candidateIds): bool {
                $vid = (string) ($v['id'] ?? '');
                $perm = (string) ($v['permalink_url'] ?? '');
                foreach ($candidateIds as $cid) {
                    if ($cid !== '' && ($vid === $cid || str_contains($perm, $cid))) return true;
                }
                return false;
            };

            $matchesPostById = static function (array $p, string $extraTargetId = '') use ($candidateIds, $pfbids, $unfurl): bool {
                $pid = (string) ($p['id'] ?? '');
                $perm = (string) ($p['permalink_url'] ?? '');
                $checkIds = $candidateIds;
                if ($extraTargetId !== '') $checkIds[] = $extraTargetId;

                foreach ($checkIds as $cid) {
                    if ($cid !== '' && (str_contains($pid, $cid) || str_contains($perm, $cid))) return true;
                }
                if (!empty($p['attachments']['data']) && is_array($p['attachments']['data'])) {
                    foreach ($p['attachments']['data'] as $att) {
                        $tid = (string) ($att['target']['id'] ?? '');
                        if ($tid !== '' && in_array($tid, $checkIds, true)) return true;
                    }
                }
                foreach ($pfbids as $pf) {
                    if (str_contains($perm, $pf)) return true;
                }
                $resU = rtrim((string) ($unfurl['resolved_url'] ?? ''), '/');
                if ($resU !== '' && $perm !== '' && rtrim($perm, '/') === $resU) {
                    return true;
                }
                return false;
            };

            // Pass 2 fallback scorer: matches caption/description or CDN image asset ID when FB /share/r/ gave story_fbid instead of reel video_id
            $scoreFallbackMatch = static function (string $rawText, string $picUrl) use ($capSnippet, $imgAssetId): int {
                $score = 0;
                if ($imgAssetId !== '' && $picUrl !== '' && str_contains($picUrl, $imgAssetId)) {
                    $score += 1000;
                }
                if (strlen($capSnippet) >= 6 && $rawText !== '') {
                    $itemCap = substr(strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $rawText)), 0, 96);
                    if ($itemCap !== '') {
                        $minLen = min(strlen($capSnippet), strlen($itemCap));
                        $common = 0;
                        for ($i = 0; $i < $minLen; $i++) {
                            if ($capSnippet[$i] !== $itemCap[$i]) break;
                            $common++;
                        }
                        if ($common >= 22 || ($minLen >= 6 && $common === $minLen)) {
                            $score += 100 + $common;
                        }
                    }
                }
                return $score;
            };

            $apiErrors = [];
            $checkedNames = [];
            $edgeCounts = [];

            $scanSinglePage = function (array $page) use (
                $token, $candidateIds, $videoFields, $postFields, $matchesVideoById, $matchesPostById, $scoreFallbackMatch, $unfurl, &$apiErrors, &$checkedNames, &$edgeCounts
            ): ?array {
                $pageId = (string) ($page['id'] ?? '');
                $pageTok = (string) ($page['access_token'] ?? $token);
                if ($pageId === '') return null;
                $pUname = (string) ($page['username'] ?? '');
                $checkedNames[] = (string) ($page['name'] ?? $pageId) . ($pUname !== '' ? " (@{$pUname})" : '');

                $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($pageId, $pageTok, $candidateIds, $videoFields, $postFields) {
                    $reqs = [
                        'reels'     => $pool->as('reels')->timeout(8)->get("https://graph.facebook.com/v22.0/{$pageId}/video_reels", [
                            'fields' => $videoFields, 'limit' => 100, 'access_token' => $pageTok,
                        ]),
                        'videos'    => $pool->as('videos')->timeout(8)->get("https://graph.facebook.com/v22.0/{$pageId}/videos", [
                            'fields' => $videoFields, 'limit' => 100, 'access_token' => $pageTok,
                        ]),
                        'pub_posts' => $pool->as('pub_posts')->timeout(8)->get("https://graph.facebook.com/v22.0/{$pageId}/published_posts", [
                            'fields' => $postFields, 'limit' => 100, 'access_token' => $pageTok,
                        ]),
                        'posts'     => $pool->as('posts')->timeout(8)->get("https://graph.facebook.com/v22.0/{$pageId}/posts", [
                            'fields' => $postFields, 'limit' => 100, 'access_token' => $pageTok,
                        ]),
                    ];
                    foreach ($candidateIds as $cid) {
                        if (!ctype_digit((string) $cid)) continue;
                        $reqs["dp_{$cid}"] = $pool->as("dp_{$cid}")->timeout(6)->get("https://graph.facebook.com/v22.0/{$pageId}_{$cid}", [
                            'fields' => $postFields, 'access_token' => $pageTok,
                        ]);
                        $reqs["di_{$cid}"] = $pool->as("di_{$cid}")->timeout(6)->get("https://graph.facebook.com/v22.0/{$pageId}_{$cid}/insights", [
                            'metric' => 'post_media_view,post_reactions_by_type_total', 'access_token' => $pageTok,
                        ]);
                        $reqs["dv_{$cid}"] = $pool->as("dv_{$cid}")->timeout(6)->get("https://graph.facebook.com/v22.0/{$cid}", [
                            'fields' => $videoFields, 'access_token' => $pageTok,
                        ]);
                    }
                    return $reqs;
                });

                $foundPost = null;
                $foundVideo = null;

                foreach ($candidateIds as $cid) {
                    $dp = $responses["dp_{$cid}"] ?? null;
                    if ($foundPost === null && $dp instanceof \Illuminate\Http\Client\Response && $dp->successful() && !empty($dp->json('id'))) {
                        $foundPost = $dp->json();
                    }
                    $di = $responses["di_{$cid}"] ?? null;
                    if ($foundPost === null && $di instanceof \Illuminate\Http\Client\Response && $di->successful() && !empty($di->json('data'))) {
                        $foundPost = ['id' => "{$pageId}_{$cid}"];
                    }
                    $dv = $responses["dv_{$cid}"] ?? null;
                    if ($foundVideo === null && $dv instanceof \Illuminate\Http\Client\Response && $dv->successful() && !empty($dv->json('id'))) {
                        $vData = $dv->json();
                        if (isset($vData['permalink_url']) || isset($vData['picture']) || isset($vData['description'])) {
                            $foundVideo = $vData;
                        }
                    }
                }

                $allVideos = [];
                foreach (['reels', 'videos'] as $vEdge) {
                    $vResp = $responses[$vEdge] ?? null;
                    if ($vResp instanceof \Illuminate\Http\Client\Response) {
                        if ($vResp->successful() && is_array($vResp->json('data'))) {
                            $vList = $vResp->json('data');
                            $edgeCounts[$vEdge] = ($edgeCounts[$vEdge] ?? 0) + count($vList);
                            foreach ($vList as $v) {
                                if (!is_array($v)) continue;
                                $allVideos[] = $v;
                                if ($foundVideo === null && $matchesVideoById($v)) {
                                    $foundVideo = $v;
                                }
                            }
                        } elseif ($vResp->status() >= 400 && count($apiErrors) < 3) {
                            $errMsg = (string) ($vResp->json('error.message') ?? '');
                            if ($errMsg !== '' && !str_contains($errMsg, 'Unsupported get request')) {
                                $apiErrors[] = "{$vEdge}: {$errMsg}";
                            }
                        }
                    }
                }

                // Pass 2 on videos/reels: match by caption/description or image asset ID (crucial when /share/r/ only exposed story_fbid)
                if ($foundVideo === null && !empty($allVideos)) {
                    $bestVScore = 0;
                    foreach ($allVideos as $v) {
                        $sc = $scoreFallbackMatch((string) ($v['description'] ?? ''), (string) ($v['picture'] ?? ''));
                        if ($sc > $bestVScore) {
                            $bestVScore = $sc;
                            $foundVideo = $v;
                        }
                    }
                }

                $vidIdForPost = (string) ($foundVideo['id'] ?? '');
                $allPosts = [];
                foreach (['pub_posts', 'posts'] as $pEdge) {
                    $pResp = $responses[$pEdge] ?? null;
                    if ($pResp instanceof \Illuminate\Http\Client\Response) {
                        if ($pResp->successful() && is_array($pResp->json('data'))) {
                            $pList = $pResp->json('data');
                            $edgeCounts[$pEdge] = ($edgeCounts[$pEdge] ?? 0) + count($pList);
                            foreach ($pList as $p) {
                                if (!is_array($p)) continue;
                                $allPosts[] = $p;
                                if ($foundPost === null && $matchesPostById($p, $vidIdForPost)) {
                                    $foundPost = $p;
                                }
                            }
                        } elseif ($pResp->status() >= 400 && count($apiErrors) < 3) {
                            $errMsg = (string) ($pResp->json('error.message') ?? '');
                            if ($errMsg !== '' && !str_contains($errMsg, 'Unsupported get request')) {
                                $apiErrors[] = "{$pEdge}: {$errMsg}";
                            }
                        }
                    }
                }

                // Pass 2 on posts: match by caption/message or image asset ID
                if ($foundPost === null && !empty($allPosts)) {
                    $bestPScore = 0;
                    foreach ($allPosts as $p) {
                        $sc = $scoreFallbackMatch((string) ($p['message'] ?? ''), (string) ($p['full_picture'] ?? ''));
                        if ($sc > $bestPScore) {
                            $bestPScore = $sc;
                            $foundPost = $p;
                        }
                    }
                }

                if ($foundPost !== null || $foundVideo !== null) {
                    return $this->buildFbGraphResult($foundPost, $foundVideo, $pageTok, $unfurl);
                }
                return null;
            };

            $primaryPages = [];
            $secondaryPages = [];
            foreach ($pages as $p) {
                if ($scorePage($p) <= 1) {
                    $primaryPages[] = $p;
                } else {
                    $secondaryPages[] = $p;
                }
            }

            foreach ($primaryPages as $p) {
                $res = $scanSinglePage($p);
                if ($res !== null) return $res;
            }

            if (!empty($secondaryPages) && !empty($candidateIds)) {
                $sweep = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($secondaryPages, $candidateIds, $token, $postFields, $videoFields) {
                    $reqs = [];
                    foreach ($secondaryPages as $idx => $sp) {
                        $pid = (string) ($sp['id'] ?? '');
                        $ptok = (string) ($sp['access_token'] ?? $token);
                        if ($pid === '') continue;
                        foreach ($candidateIds as $cid) {
                            if (!ctype_digit((string) $cid)) continue;
                            $reqs["p_{$idx}_{$cid}"] = $pool->as("p_{$idx}_{$cid}")->timeout(6)->get("https://graph.facebook.com/v22.0/{$pid}_{$cid}", [
                                'fields' => $postFields, 'access_token' => $ptok,
                            ]);
                            $reqs["pi_{$idx}_{$cid}"] = $pool->as("pi_{$idx}_{$cid}")->timeout(6)->get("https://graph.facebook.com/v22.0/{$pid}_{$cid}/insights", [
                                'metric' => 'post_media_view,post_reactions_by_type_total', 'access_token' => $ptok,
                            ]);
                            $reqs["v_{$idx}_{$cid}"] = $pool->as("v_{$idx}_{$cid}")->timeout(6)->get("https://graph.facebook.com/v22.0/{$cid}", [
                                'fields' => $videoFields, 'access_token' => $ptok,
                            ]);
                        }
                    }
                    return $reqs;
                });

                foreach ($secondaryPages as $idx => $sp) {
                    $spId = (string) ($sp['id'] ?? '');
                    $ptok = (string) ($sp['access_token'] ?? $token);
                    $fp = null;
                    $fv = null;
                    foreach ($candidateIds as $cid) {
                        $rp = $sweep["p_{$idx}_{$cid}"] ?? null;
                        if ($fp === null && $rp instanceof \Illuminate\Http\Client\Response && $rp->successful() && !empty($rp->json('id'))) {
                            $fp = $rp->json();
                        }
                        $rpi = $sweep["pi_{$idx}_{$cid}"] ?? null;
                        if ($fp === null && $spId !== '' && $rpi instanceof \Illuminate\Http\Client\Response && $rpi->successful() && !empty($rpi->json('data'))) {
                            $fp = ['id' => "{$spId}_{$cid}"];
                        }
                        $rv = $sweep["v_{$idx}_{$cid}"] ?? null;
                        if ($fv === null && $rv instanceof \Illuminate\Http\Client\Response && $rv->successful() && !empty($rv->json('id'))) {
                            $vd = $rv->json();
                            if (isset($vd['permalink_url']) || isset($vd['picture']) || isset($vd['description'])) {
                                $fv = $vd;
                            }
                        }
                    }
                    if ($fp !== null || $fv !== null) {
                        return $this->buildFbGraphResult($fp, $fv, $ptok, $unfurl);
                    }
                }
            }

            if (empty($primaryPages)) {
                foreach (array_slice($secondaryPages, 0, 15) as $sp) {
                    $res = $scanSinglePage($sp);
                    if ($res !== null) return $res;
                }
            }

            $resInfo = $unfurl['resolved_url'] !== '' ? $unfurl['resolved_url'] : 'unresolved';
            $idInfo = !empty($candidateIds) ? implode(',', $candidateIds) : (!empty($pfbids) ? implode(',', $pfbids) : 'none');
            $cntInfo = !empty($edgeCounts) ? ' | items=' . json_encode($edgeCounts) : '';
            $errInfo = !empty($apiErrors) ? ' | err=' . implode('; ', array_unique($apiErrors)) : '';
            $pageInfo = !empty($checkedNames) ? implode(', ', array_slice($checkedNames, 0, 4)) : count($pages) . ' page';
            $diag = "Meta Graph API: postingan tidak ditemukan (resolved={$resInfo}; ids={$idInfo}; slug={$urlSlug}; page={$pageInfo}{$cntInfo}{$errInfo})";
        } catch (\Throwable $e) {
            $diag = 'FB Graph exception: ' . $e->getMessage();
            return null;
        }
        return null;
    }

    private function buildFbGraphResult(?array $postNode, ?array $videoNode, string $pageTok, array $unfurl): array
    {
        $postId = (string) ($postNode['id'] ?? '');
        $videoId = (string) ($videoNode['id'] ?? '');

        $likesCandidates = [];
        $commentsCandidates = [];
        $shares = $postNode !== null && isset($postNode['shares']['count']) ? (int) $postNode['shares']['count'] : null;

        $thumb = (string) ($postNode['full_picture'] ?? $videoNode['picture'] ?? ($unfurl['thumbnail'] ?? ''));
        $resolvedUrl = (string) (($unfurl['resolved_url'] ?? '') ?: ($videoNode['permalink_url'] ?? $postNode['permalink_url'] ?? ''));
        if ($resolvedUrl !== '' && str_starts_with($resolvedUrl, '/')) {
            $resolvedUrl = 'https://www.facebook.com' . $resolvedUrl;
        }

        $views = null;
        $reach = null;

        if ($videoId !== '' || $postId !== '') {
            // Every metric/edge is isolated in its own sub-request so a #10 or #100 on one field never blocks the others
            $insPool = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($videoId, $postId, $pageTok) {
                $reqs = [];
                if ($videoId !== '') {
                    $reqs['v_likes'] = $pool->as('v_likes')->timeout(6)->get("https://graph.facebook.com/v22.0/{$videoId}", [
                        'fields' => 'likes.limit(0).summary(true)', 'access_token' => $pageTok,
                    ]);
                    $reqs['v_comments'] = $pool->as('v_comments')->timeout(6)->get("https://graph.facebook.com/v22.0/{$videoId}", [
                        'fields' => 'comments.limit(0).summary(true)', 'access_token' => $pageTok,
                    ]);
                    $reqs['v_ins_all'] = $pool->as('v_ins_all')->timeout(6)->get("https://graph.facebook.com/v22.0/{$videoId}/video_insights", [
                        'access_token' => $pageTok,
                    ]);
                    $reqs['v_reels'] = $pool->as('v_reels')->timeout(6)->get("https://graph.facebook.com/v22.0/{$videoId}/video_insights", [
                        'metric' => 'fb_reels_total_plays,blue_reels_play_count', 'access_token' => $pageTok,
                    ]);
                    $reqs['v_std'] = $pool->as('v_std')->timeout(6)->get("https://graph.facebook.com/v22.0/{$videoId}/video_insights", [
                        'metric' => 'total_video_views,total_video_impressions_unique', 'access_token' => $pageTok,
                    ]);
                }
                if ($postId !== '') {
                    $reqs['p_likes'] = $pool->as('p_likes')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}", [
                        'fields' => 'likes.limit(0).summary(true),shares', 'access_token' => $pageTok,
                    ]);
                    $reqs['p_react'] = $pool->as('p_react')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}", [
                        'fields' => 'reactions.limit(0).summary(true)', 'access_token' => $pageTok,
                    ]);
                    $reqs['p_comments'] = $pool->as('p_comments')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}", [
                        'fields' => 'comments.limit(0).summary(true)', 'access_token' => $pageTok,
                    ]);
                    $reqs['p_media'] = $pool->as('p_media')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}/insights", [
                        'metric' => 'post_media_view', 'access_token' => $pageTok,
                    ]);
                    $reqs['p_react_ins'] = $pool->as('p_react_ins')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}/insights", [
                        'metric' => 'post_reactions_by_type_total', 'access_token' => $pageTok,
                    ]);
                    $reqs['p_vid'] = $pool->as('p_vid')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}/insights", [
                        'metric' => 'post_video_views', 'access_token' => $pageTok,
                    ]);
                    $reqs['p_imp'] = $pool->as('p_imp')->timeout(6)->get("https://graph.facebook.com/v22.0/{$postId}/insights", [
                        'metric' => 'post_impressions,post_impressions_unique', 'access_token' => $pageTok,
                    ]);
                }
                return $reqs;
            });

            foreach (['v_likes', 'p_likes', 'p_react'] as $lkKey) {
                $r = $insPool[$lkKey] ?? null;
                if ($r instanceof \Illuminate\Http\Client\Response && $r->successful()) {
                    $j = $r->json();
                    if (isset($j['likes']['summary']['total_count'])) {
                        $likesCandidates[] = (int) $j['likes']['summary']['total_count'];
                    }
                    if (isset($j['reactions']['summary']['total_count'])) {
                        $likesCandidates[] = (int) $j['reactions']['summary']['total_count'];
                    }
                    if ($shares === null && isset($j['shares']['count'])) {
                        $shares = (int) $j['shares']['count'];
                    }
                }
            }

            foreach (['v_comments', 'p_comments'] as $cmKey) {
                $r = $insPool[$cmKey] ?? null;
                if ($r instanceof \Illuminate\Http\Client\Response && $r->successful()) {
                    $j = $r->json();
                    if (isset($j['comments']['summary']['total_count'])) {
                        $commentsCandidates[] = (int) $j['comments']['summary']['total_count'];
                    }
                }
            }

            $metricVals = [];
            foreach (['v_ins_all', 'v_reels', 'v_std', 'p_media', 'p_react_ins', 'p_vid', 'p_imp'] as $insKey) {
                $resp = $insPool[$insKey] ?? null;
                if (!$resp instanceof \Illuminate\Http\Client\Response || !$resp->successful() || !is_array($resp->json('data'))) {
                    continue;
                }
                foreach ($resp->json('data') as $ins) {
                    $nm = (string) ($ins['name'] ?? '');
                    $val = $ins['values'][0]['value'] ?? ($ins['total_value']['value'] ?? null);
                    if ($nm === '') continue;
                    if (is_numeric($val)) {
                        $metricVals[$nm] = max((int) ($metricVals[$nm] ?? 0), (int) $val);
                    } elseif (is_array($val) && in_array($nm, ['post_reactions_by_type_total', 'total_video_reactions_by_type_total', 'post_video_likes_by_reaction_type'], true)) {
                        $sum = 0;
                        foreach ($val as $rv) {
                            if (is_numeric($rv)) $sum += (int) $rv;
                        }
                        $likesCandidates[] = $sum;
                    } elseif (is_array($val) && $nm === 'fb_reels_total_plays') {
                        foreach ($val as $rv) {
                            if (is_numeric($rv)) $metricVals[$nm] = max((int) ($metricVals[$nm] ?? 0), (int) $rv);
                        }
                    }
                }
            }

            foreach (['fb_reels_total_plays', 'blue_reels_play_count', 'total_video_views', 'post_video_views', 'post_media_view', 'post_impressions'] as $vk) {
                if (isset($metricVals[$vk])) {
                    $views = $views === null ? $metricVals[$vk] : max($views, $metricVals[$vk]);
                }
            }
            foreach (['post_impressions_unique', 'total_video_impressions_unique'] as $rk) {
                if (isset($metricVals[$rk])) {
                    $reach = $reach === null ? $metricVals[$rk] : max($reach, $metricVals[$rk]);
                }
            }
        }

        $likes = !empty($likesCandidates) ? max($likesCandidates) : 0;
        $comments = !empty($commentsCandidates) ? max($commentsCandidates) : 0;

        return [
            'ok'           => true,
            'platform'     => 'Facebook',
            'source'       => 'meta_graph_api',
            'views'        => $views ?? 0,
            'reach'        => $reach,
            'likes'        => $likes,
            'comments'     => $comments,
            'shares'       => $shares ?? 0,
            'thumbnail'    => $thumb,
            'resolved_url' => $resolvedUrl,
            'message'      => 'Metrik Facebook berhasil diambil resmi via Meta Graph API.',
        ];
    }

    private function fetchThreads(string $url, string $metaToken = ''): array
    {
        $normUrl = preg_replace('/threads\.com/i', 'threads.net', $url) ?? $url;
        if (trim($metaToken) !== '') {
            $graphRes = $this->fetchThreadsViaMetaGraph($normUrl, trim($metaToken));
            if ($graphRes !== null) {
                return $graphRes;
            }
        }

        try {
            $resp = Http::timeout(10)
                ->withHeaders([
                    'User-Agent'      => self::BROWSER_UA,
                    'Accept-Language' => 'en-US,en;q=0.9',
                    'Accept'          => 'text/html,application/xhtml+xml',
                    'Sec-Fetch-Mode'  => 'navigate',
                ])
                ->get($normUrl);

            if ($resp->successful()) {
                $body = $resp->body();
                $views = preg_match('/"(?:view_count|play_count)":(\d+)/', $body, $m) ? (int) $m[1] : null;
                $likes = preg_match('/"like_count":(\d+)/', $body, $m) ? (int) $m[1] : null;
                $comments = preg_match('/"(?:direct_reply_count|reply_count)":(\d+)/', $body, $m) ? (int) $m[1] : null;
                $reposts = preg_match('/"repost_count":(\d+)/', $body, $m) ? (int) $m[1] : 0;
                $quotes = preg_match('/"quote_count":(\d+)/', $body, $m) ? (int) $m[1] : 0;
                $shares = ($reposts > 0 || $quotes > 0) ? ($reposts + $quotes) : null;
                $thumb = preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $m)
                    ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    : '';

                if ($views !== null || $likes !== null || $comments !== null || $shares !== null) {
                    return [
                        'ok'        => true,
                        'platform'  => 'Threads',
                        'source'    => 'threads_public',
                        'views'     => $views,
                        'likes'     => $likes,
                        'comments'  => $comments,
                        'shares'    => $shares,
                        'thumbnail' => $thumb,
                        'message'   => 'Metrik Threads berhasil diambil dari halaman publik.',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        return [
            'ok'       => false,
            'platform' => 'Threads',
            'message'  => 'Threads membatasi akses otomatis pada link ini. Hubungkan Meta/Threads API di Settings atau input metrik manual.',
        ];
    }

    private function fetchThreadsViaMetaGraph(string $url, string $token): ?array
    {
        try {
            $code = preg_match('#/post/([A-Za-z0-9_-]+)#i', $url, $m) ? $m[1] : '';
            $listResp = Http::timeout(12)->get('https://graph.threads.net/v1.0/me/threads', [
                'fields'       => 'id,permalink,shortcode',
                'limit'        => 50,
                'access_token' => $token,
            ]);
            if (!$listResp->successful() || !is_array($listResp->json('data'))) {
                return null;
            }
            foreach ($listResp->json('data') as $th) {
                $perm = (string) ($th['permalink'] ?? '');
                $sc = (string) ($th['shortcode'] ?? '');
                if ($code !== '' && $sc !== $code && !str_contains($perm, $code)) {
                    continue;
                }
                $tid = (string) ($th['id'] ?? '');
                if ($tid === '') continue;

                $insResp = Http::timeout(10)->get("https://graph.threads.net/v1.0/{$tid}/insights", [
                    'metric'       => 'views,likes,replies,reposts,quotes',
                    'access_token' => $token,
                ]);
                if (!$insResp->successful() || !is_array($insResp->json('data'))) {
                    return null;
                }
                $views = null; $likes = null; $comments = null; $reposts = 0; $quotes = 0;
                foreach ($insResp->json('data') as $ins) {
                    $val = $ins['values'][0]['value'] ?? null;
                    if ($val === null) continue;
                    $nm = (string) ($ins['name'] ?? '');
                    if ($nm === 'views') $views = (int) $val;
                    elseif ($nm === 'likes') $likes = (int) $val;
                    elseif ($nm === 'replies') $comments = (int) $val;
                    elseif ($nm === 'reposts') $reposts = (int) $val;
                    elseif ($nm === 'quotes') $quotes = (int) $val;
                }
                return [
                    'ok'       => true,
                    'platform' => 'Threads',
                    'source'   => 'threads_graph_api',
                    'views'    => $views,
                    'likes'    => $likes,
                    'comments' => $comments,
                    'shares'   => ($reposts + $quotes) > 0 ? ($reposts + $quotes) : null,
                    'message'  => 'Metrik Threads berhasil diambil resmi via Threads API.',
                ];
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
        if (!preg_match('/(vt\.tiktok\.com|vm\.tiktok\.com|instagram\.com\/share\/|facebook\.com\/share\/|fb\.watch|facebook\.com\/.*pfbid)/i', $url)) {
            return $url;
        }
        if (function_exists('curl_init')) {
            $isMetaShare = stripos($url, 'instagram.com/share/') !== false || stripos($url, 'facebook.com/') !== false;
            $ua = $isMetaShare ? 'curl/8.0' : self::BROWSER_UA;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_HTTPGET        => true,
                CURLOPT_RANGE          => $isMetaShare ? '0-16384' : '0-1024',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 6,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT      => $ua,
            ]);
            $body = (string) @curl_exec($ch);
            $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            curl_close($ch);

            if (stripos($final ?: $url, 'facebook.com/') !== false && $body !== '') {
                if (preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i', $body, $cm)
                    || preg_match('/<meta[^>]+property=["\']og:url["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $cm)) {
                    $canon = html_entity_decode(trim($cm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (stripos($canon, 'facebook.com/') !== false && stripos($canon, '/share/') === false && stripos($canon, 'login.php') === false) {
                        return $canon;
                    }
                }
            }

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
