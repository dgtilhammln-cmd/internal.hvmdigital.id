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

            if (!$accResp->successful()) {
                $err = (string) ($accResp->json('error.message') ?? ('HTTP ' . $accResp->status()));
                $diag = 'Meta Graph API error: ' . $err;
                return null;
            }

            $pages = $accResp->json('data');
            if (!is_array($pages) || empty($pages)) {
                $diag = 'Meta Graph API: token tidak memiliki akses ke Halaman Facebook manapun';
                return null;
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

    private function fetchFacebook(string $url, string $metaToken = ''): array
    {
        if (preg_match('/story\.php\?[^#]*story_fbid=([^&]+)&[^#]*id=([^&]+)/i', $url, $fm)) {
            $url = 'https://www.facebook.com/permalink.php?story_fbid=' . $fm[1] . '&id=' . $fm[2];
        }

        $metaNote = '';
        if (trim($metaToken) !== '') {
            $graphRes = $this->fetchFacebookViaMetaGraph($url, trim($metaToken), $metaNote);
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
                ])
                ->get($url);

            if ($resp->successful()) {
                $body = $resp->body();
                $views = preg_match('/"(?:video_view_count|play_count)":(\d+)/', $body, $m) ? (int) $m[1] : null;
                $likes = preg_match('/"reaction_count":\{"count":(\d+)\}/', $body, $m) ? (int) $m[1]
                    : (preg_match('/"likers":\{"count":(\d+)\}/', $body, $m) ? (int) $m[1] : null);
                $comments = preg_match('/"(?:total_comment_count|comment_count)":(\d+)/', $body, $m) ? (int) $m[1]
                    : (preg_match('/"comment_rendering_instance":\{"comments":\{"total_count":(\d+)/', $body, $m) ? (int) $m[1] : null);
                $shares = preg_match('/"share_count":\{"count":(\d+)\}/', $body, $m) ? (int) $m[1] : null;
                $thumb = preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $m)
                    ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    : '';

                if ($views !== null || $likes !== null || $comments !== null || $shares !== null) {
                    return [
                        'ok'        => true,
                        'platform'  => 'Facebook',
                        'source'    => 'facebook_public',
                        'views'     => $views,
                        'likes'     => $likes,
                        'comments'  => $comments,
                        'shares'    => $shares,
                        'thumbnail' => $thumb,
                        'message'   => 'Metrik Facebook berhasil diambil dari halaman publik.',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        return [
            'ok'       => false,
            'platform' => 'Facebook',
            'message'  => 'Facebook membatasi scraping publik tanpa login.' . ($metaNote !== '' ? ' (' . $metaNote . ')' : ' Hubungkan Meta Graph API di Settings untuk tarik otomatis, atau input metrik manual.'),
        ];
    }

    private function fetchFacebookViaMetaGraph(string $url, string $token, string &$diag = ''): ?array
    {
        try {
            $postToken = '';
            if (preg_match('/(?:story_fbid=|\/reel\/|\/videos\/|\/posts\/(?:[^\/?#]+\/)?)(\d{6,})/i', $url, $m)) {
                $postToken = $m[1];
            } elseif (preg_match('/(?:story_fbid=|\/posts\/|\/reel\/|\/videos\/)([A-Za-z0-9]+)/i', $url, $m)) {
                $postToken = $m[1];
            }
            $urlPageId = preg_match('/[?&]id=(\d+)/i', $url, $pm) ? $pm[1] : '';
            $urlSlug = preg_match('~facebook\.com/([^/?#]+)~i', $url, $sm) ? strtolower($sm[1]) : '';

            $accResp = Http::timeout(8)->get('https://graph.facebook.com/v22.0/me/accounts', [
                'fields'       => 'id,name,username,access_token',
                'limit'        => 50,
                'access_token' => $token,
            ]);
            if (!$accResp->successful()) {
                $diag = 'Meta Graph API FB error: ' . (string) ($accResp->json('error.message') ?? ('HTTP ' . $accResp->status()));
                return null;
            }
            $pages = $accResp->json('data');
            if (!is_array($pages) || empty($pages)) {
                $diag = 'Meta Graph API: tidak ada Halaman FB pada token ini';
                return null;
            }

            // Prioritize matching page first so we don't scan 15+ unrelated pages
            usort($pages, function ($a, $b) use ($urlPageId, $urlSlug) {
                $score = static function ($p) use ($urlPageId, $urlSlug): int {
                    $pid = (string) ($p['id'] ?? '');
                    $uname = strtolower((string) ($p['username'] ?? ''));
                    if ($urlPageId !== '' && $pid === $urlPageId) return 0;
                    if ($urlSlug !== '' && ($uname === $urlSlug || $pid === $urlSlug)) return 1;
                    return 2;
                };
                return $score($a) <=> $score($b);
            });

            foreach ($pages as $page) {
                $pageId = (string) ($page['id'] ?? '');
                $pageTok = (string) ($page['access_token'] ?? $token);
                if ($pageId === '') continue;
                if ($urlPageId !== '' && $pageId !== $urlPageId) {
                    // Only check the exact page if story.php?id=... matched one in our list
                    $hasExact = false;
                    foreach ($pages as $chk) {
                        if ((string) ($chk['id'] ?? '') === $urlPageId) { $hasExact = true; break; }
                    }
                    if ($hasExact) continue;
                }

                $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($pageId, $pageTok, $postToken) {
                    $reqs = [
                        'reels'  => $pool->as('reels')->timeout(6)->get("https://graph.facebook.com/v22.0/{$pageId}/video_reels", [
                            'fields'       => 'id,permalink_url,views,likes.summary(true),comments.summary(true)',
                            'limit'        => 50,
                            'access_token' => $pageTok,
                        ]),
                        'videos' => $pool->as('videos')->timeout(6)->get("https://graph.facebook.com/v22.0/{$pageId}/videos", [
                            'fields'       => 'id,permalink_url,views,likes.summary(true),comments.summary(true)',
                            'limit'        => 50,
                            'access_token' => $pageTok,
                        ]),
                        'posts'  => $pool->as('posts')->timeout(6)->get("https://graph.facebook.com/v22.0/{$pageId}/posts", [
                            'fields'       => 'id,permalink_url,shares,likes.summary(true),comments.summary(true)',
                            'limit'        => 60,
                            'access_token' => $pageTok,
                        ]),
                    ];
                    if ($postToken !== '' && ctype_digit($postToken)) {
                        $reqs['direct'] = $pool->as('direct')->timeout(6)->get("https://graph.facebook.com/v22.0/{$pageId}_{$postToken}", [
                            'fields'       => 'id,permalink_url,shares,likes.summary(true),comments.summary(true)',
                            'access_token' => $pageTok,
                        ]);
                    }
                    return $reqs;
                });

                if (isset($responses['direct']) && $responses['direct'] instanceof \Illuminate\Http\Client\Response && $responses['direct']->successful() && !empty($responses['direct']->json('id'))) {
                    return $this->buildFbGraphResult($responses['direct']->json(), $pageTok);
                }

                foreach (['reels', 'videos'] as $edge) {
                    $vResp = $responses[$edge] ?? null;
                    if ($vResp instanceof \Illuminate\Http\Client\Response && $vResp->successful() && is_array($vResp->json('data'))) {
                        foreach ($vResp->json('data') as $v) {
                            $vid = (string) ($v['id'] ?? '');
                            $perm = (string) ($v['permalink_url'] ?? '');
                            if ($postToken !== '' && (str_contains($vid, $postToken) || str_contains($perm, $postToken))) {
                                return $this->buildFbGraphResult($v, $pageTok, true);
                            }
                        }
                    }
                }

                $postsResp = $responses['posts'] ?? null;
                if ($postsResp instanceof \Illuminate\Http\Client\Response && $postsResp->successful() && is_array($postsResp->json('data'))) {
                    foreach ($postsResp->json('data') as $p) {
                        $pid = (string) ($p['id'] ?? '');
                        $perm = (string) ($p['permalink_url'] ?? '');
                        $matched = $postToken !== '' && (str_contains($pid, $postToken) || str_contains($perm, $postToken));
                        if (!$matched && $perm !== '' && rtrim($perm, '/') !== rtrim($url, '/')) {
                            continue;
                        }
                        return $this->buildFbGraphResult($p, $pageTok);
                    }
                }
            }
            $diag = 'Meta Graph API: postingan FB tidak ditemukan di Page terhubung (link /share/r/ kadang memakai story_fbid berbeda dari ID video/post — coba pakai link langsung facebook.com/reel/... atau /posts/...)';
        } catch (\Throwable $e) {
            $diag = 'FB Graph exception: ' . $e->getMessage();
            return null;
        }
        return null;
    }

    private function buildFbGraphResult(array $p, string $pageTok, bool $isVideo = false): array
    {
        $pid = (string) ($p['id'] ?? '');
        $likes = isset($p['likes']['summary']['total_count']) ? (int) $p['likes']['summary']['total_count'] : null;
        $comments = isset($p['comments']['summary']['total_count']) ? (int) $p['comments']['summary']['total_count'] : null;
        $shares = isset($p['shares']['count']) ? (int) $p['shares']['count'] : null;
        $views = isset($p['views']) ? (int) $p['views'] : null;
        $reach = null;

        if ($pid !== '') {
            $metricsList = $isVideo ? 'post_video_views,post_impressions,post_impressions_unique' : 'post_impressions,post_impressions_unique';
            $insResp = Http::timeout(10)->get("https://graph.facebook.com/v22.0/{$pid}/insights", [
                'metric'       => $metricsList,
                'access_token' => $pageTok,
            ]);
            if ($insResp->successful() && is_array($insResp->json('data'))) {
                foreach ($insResp->json('data') as $ins) {
                    $val = $ins['values'][0]['value'] ?? null;
                    if ($val === null) continue;
                    $nm = (string) ($ins['name'] ?? '');
                    if ($nm === 'post_video_views' && $views === null) $views = (int) $val;
                    if ($nm === 'post_impressions' && $views === null) $views = (int) $val;
                    if ($nm === 'post_impressions_unique') $reach = (int) $val;
                }
            }
        }

        return [
            'ok'       => true,
            'platform' => 'Facebook',
            'source'   => 'meta_graph_api',
            'views'    => $views,
            'reach'    => $reach,
            'likes'    => $likes,
            'comments' => $comments,
            'shares'   => $shares,
            'message'  => 'Metrik Facebook berhasil diambil resmi via Meta Graph API.',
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
