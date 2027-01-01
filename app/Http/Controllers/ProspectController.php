<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Prospect;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public static function ensureSocialColumns(): void
    {
        if (!Schema::hasTable('prospects')) return;
        $add = [
            'source_method'      => fn ($t) => $t->string('source_method', 20)->default('non_sosmed')->index(),
            'social_platform'    => fn ($t) => $t->string('social_platform', 30)->nullable()->index(),
            'social_username'    => fn ($t) => $t->string('social_username', 120)->nullable(),
            'social_post_url'    => fn ($t) => $t->text('social_post_url')->nullable(),
            'social_snippet'     => fn ($t) => $t->text('social_snippet')->nullable(),
            'social_stage'       => fn ($t) => $t->string('social_stage', 40)->nullable(),
            'next_followup_date' => fn ($t) => $t->date('next_followup_date')->nullable(),
            'social_screenshot'  => fn ($t) => $t->string('social_screenshot', 255)->nullable(),
            'social_avatar'      => fn ($t) => $t->string('social_avatar', 255)->nullable(),
            'social_views'       => fn ($t) => $t->unsignedBigInteger('social_views')->default(0),
            'social_likes'       => fn ($t) => $t->unsignedBigInteger('social_likes')->default(0),
            'social_comments'    => fn ($t) => $t->unsignedBigInteger('social_comments')->default(0),
            'social_reposts'     => fn ($t) => $t->unsignedBigInteger('social_reposts')->default(0),
            'social_metrics_at'  => fn ($t) => $t->timestamp('social_metrics_at')->nullable(),
            'social_views'       => fn ($t) => $t->unsignedBigInteger('social_views')->default(0),
            'social_likes'       => fn ($t) => $t->unsignedBigInteger('social_likes')->default(0),
            'social_comments'    => fn ($t) => $t->unsignedBigInteger('social_comments')->default(0),
            'social_reposts'     => fn ($t) => $t->unsignedBigInteger('social_reposts')->default(0),
            'social_metrics_at'  => fn ($t) => $t->timestamp('social_metrics_at')->nullable(),
        ];
        foreach ($add as $col => $def) {
            if (!Schema::hasColumn('prospects', $col)) {
                Schema::table('prospects', function (\Illuminate\Database\Schema\Blueprint $t) use ($def) {
                    $def($t);
                });
            }
        }
    }

    private function socialPayloadFromRequest(Request $request): array
    {
        $method = $request->input('source_method') === 'sosmed' ? 'sosmed' : 'non_sosmed';
        $allowedPlats = ['threads', 'facebook', 'instagram', 'tiktok', 'linkedin', 'x'];
        $plat = strtolower(trim((string) $request->input('social_platform', '')));
        if (!in_array($plat, $allowedPlats, true)) $plat = null;
        $allowedStages = ['Ditemukan', 'Sudah Komen', 'Lanjut DM / WA'];
        $stage = trim((string) $request->input('social_stage', ''));
        if (!in_array($stage, $allowedStages, true)) $stage = $method === 'sosmed' ? 'Ditemukan' : null;
        $postUrl = trim(strip_tags((string) $request->input('social_post_url', '')));
        if ($postUrl !== '' && !preg_match('/^https?:\/\//i', $postUrl)) $postUrl = '';
        $followDate = trim((string) $request->input('next_followup_date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $followDate)) $followDate = null;

        $data = [
            'source_method'      => $method,
            'social_platform'    => $method === 'sosmed' ? $plat : null,
            'social_username'    => $method === 'sosmed' ? mb_substr(trim(strip_tags((string) $request->input('social_username', ''))), 0, 120) : null,
            'social_post_url'    => $method === 'sosmed' ? $postUrl : null,
            'social_snippet'     => $method === 'sosmed' ? mb_substr(trim(strip_tags((string) $request->input('social_snippet', ''))), 0, 1500) : null,
            'social_stage'       => $method === 'sosmed' ? $stage : null,
            'next_followup_date' => $followDate,
        ];
        $avatarIn = trim((string) $request->input('social_avatar', ''));
        if ($method === 'sosmed' && $avatarIn !== '' && str_starts_with($avatarIn, '/uploads/prospects/')) {
            $data['social_avatar'] = mb_substr($avatarIn, 0, 255);
        }

        $file = $request->file('social_screenshot');
        if ($file && $file->isValid()) {
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && (int) $file->getSize() <= 5 * 1024 * 1024) {
                $dir = public_path('uploads/prospects');
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $fname = 'ss_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $file->move($dir, $fname);
                $data['social_screenshot'] = '/uploads/prospects/' . $fname;
            }
        }
        return $data;
    }

    public static function ensureInvoiceRequestsTable(): void
    {
        if (!Schema::hasTable('invoice_requests')) {
            Schema::create('invoice_requests', function (\Illuminate\Database\Schema\Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('prospect_id')->nullable()->index();
                $t->string('client_name', 180);
                $t->string('client_email', 160)->nullable();
                $t->string('service_name', 100);
                $t->string('payment_type', 40)->default('DP');
                $t->decimal('amount', 15, 2)->default(0);
                $t->date('due_date')->nullable();
                $t->text('notes')->nullable();
                $t->string('requested_by', 100)->nullable();
                $t->string('status', 24)->default('pending')->index();
                $t->timestamps();
            });
        }
    }

    public function issueBriefWeb(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            return response()->json(['ok' => false, 'message' => 'Tidak memiliki akses ke prospek ini.'], 403);
        }

        Team::ensureVisibilityScopeColumn();
        $isSuper = $request->session()->get('role') === 'super_admin';
        $client = Client::where('company_name', $prospect->company_name)->first();
        $serviceId = null;

        if (!$client) {
            $maxId = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
            $newId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);
            $serviceId = 'svc_' . bin2hex(random_bytes(6));
            $services = [[
                'id'     => $serviceId,
                'type'   => 'Web Development',
                'name'   => 'Web Development',
                'status' => 'Active',
                'value'  => 0,
            ]];
            $client = Client::create([
                'client_id'        => $newId,
                'company_name'     => $prospect->company_name,
                'pic_name'         => $prospect->pic,
                'pic_position'     => $prospect->jabatan,
                'pic_team'         => $prospect->pic_team ?: (string) $request->session()->get('admin', ''),
                'whatsapp'         => $prospect->wa,
                'address'          => $prospect->alamat,
                'link_website'     => $prospect->domain,
                'service_type'     => 'Web Development',
                'services_data'    => json_encode($services, JSON_UNESCAPED_UNICODE),
                'status'           => 'Active',
                'visibility_scope' => $isSuper ? 'core' : 'shared',
            ]);
            $prospect->is_synced = true;
            $prospect->save();
        } else {
            $services = json_decode((string) ($client->services_data ?? '[]'), true) ?: [];
            foreach ($services as $idx => $sv) {
                if (str_contains(strtolower((string) ($sv['type'] ?? $sv['name'] ?? '')), 'web')) {
                    $serviceId = (string) ($sv['id'] ?? ('svc_' . $idx));
                    break;
                }
            }
            if (!$serviceId) {
                $serviceId = 'svc_' . bin2hex(random_bytes(6));
                $services[] = ['id' => $serviceId, 'type' => 'Web Development', 'name' => 'Web Development', 'status' => 'Active', 'value' => 0];
                $client->services_data = json_encode($services, JSON_UNESCAPED_UNICODE);
                $client->save();
            }
        }

        // Ensure public_report_links token
        $linkRow = Schema::hasTable('public_report_links')
            ? DB::table('public_report_links')->where('client_id', $client->client_id)->where('service_id', $serviceId)->first()
            : null;
        if (!$linkRow && Schema::hasTable('public_report_links')) {
            $token = bin2hex(random_bytes(8));
            DB::table('public_report_links')->insert([
                'client_id'  => $client->client_id,
                'service_id' => $serviceId,
                'token'      => $token,
                'is_active'  => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $token = (string) ($linkRow->token ?? '');
            if ($linkRow && empty($linkRow->is_active)) {
                DB::table('public_report_links')->where('id', $linkRow->id)->update(['is_active' => 1, 'updated_at' => now()]);
            }
        }

        $companySlug = \Illuminate\Support\Str::slug((string) $client->company_name, '') ?: 'client';
        $briefUrl = 'https://report.hvmdigital.id/' . $companySlug . '/web-dev/brief' . $token;

        return response()->json([
            'ok'        => true,
            'brief_url' => $briefUrl,
            'message'   => 'Link Brief Website berhasil diterbitkan!',
        ]);
    }

    public function requestInvoice(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        self::ensureInvoiceRequestsTable();
        if (Schema::hasTable('invoice_requests') && !Schema::hasColumn('invoice_requests', 'client_email')) {
            Schema::table('invoice_requests', function (\Illuminate\Database\Schema\Blueprint $t) {
                $t->string('client_email', 160)->nullable()->after('client_name');
            });
        }
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            return response()->json(['ok' => false, 'message' => 'Tidak memiliki akses ke prospek ini.'], 403);
        }

        $clientEmail = strtolower(trim(strip_tags((string) $request->input('client_email', ''))));
        if ($clientEmail === '' || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Lengkapi email klien yang valid terlebih dahulu untuk kerapian data & auto-reminder via email.'], 422);
        }

        $service = trim(strip_tags((string) $request->input('service_name', 'Web Development')));
        $ptype   = trim(strip_tags((string) $request->input('payment_type', 'DP')));
        $amount  = (float) preg_replace('/[^0-9.]/', '', str_replace('.', '', (string) $request->input('amount', '0')));
        $due     = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('due_date', '')) ? (string) $request->input('due_date') : null;
        $notes   = mb_substr(trim(strip_tags((string) $request->input('notes', ''))), 0, 1000);
        $actor   = trim((string) ($request->session()->get('admin') ?? 'Tim'));

        if ($amount <= 0) {
            return response()->json(['ok' => false, 'message' => 'Nominal harus lebih dari 0.'], 422);
        }

        DB::table('invoice_requests')->insert([
            'prospect_id'  => $prospect->id,
            'client_name'  => $prospect->company_name,
            'client_email' => $clientEmail,
            'service_name' => $service,
            'payment_type' => $ptype,
            'amount'       => $amount,
            'due_date'     => $due,
            'notes'        => $notes,
            'requested_by' => $actor,
            'status'       => 'pending',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        \App\Services\SuperAdminNotifier::notify(
            $actor,
            'Request Invoice',
            'Mengajukan Invoice',
            $prospect->company_name . ' • ' . $service . ' • Rp ' . number_format($amount, 0, ',', '.'),
            (string) $prospect->id
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Request invoice berhasil dikirim ke tim keuangan untuk direview & diterbitkan.',
        ]);
    }

    public function refreshSocialMetrics(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        self::ensureSocialColumns();
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            return response()->json(['ok' => false, 'message' => 'Tidak memiliki akses ke prospek ini.'], 403);
        }
        $url = trim((string) ($prospect->social_post_url ?? ''));
        if ($url === '') {
            return response()->json(['ok' => false, 'message' => 'Link postingan belum diisi.'], 422);
        }

        $views = (int) ($prospect->social_views ?? 0);
        $likes = (int) ($prospect->social_likes ?? 0);
        $comments = (int) ($prospect->social_comments ?? 0);
        $reposts = (int) ($prospect->social_reposts ?? 0);
        $message = 'Interaksi berhasil diperbarui.';

        try {
            $scraper = app(\App\Services\SocialMetricsScraperService::class);
            $res = $scraper->fetch($url);
            if (!empty($res['ok']) && is_array($res['metrics'] ?? null)) {
                $m = $res['metrics'];
                $views    = max(0, (int) ($m['views'] ?? $views));
                $likes    = max(0, (int) ($m['likes'] ?? $likes));
                $comments = max(0, (int) ($m['comments'] ?? $comments));
                $reposts  = max(0, (int) ($m['shares'] ?? $reposts));
                $message  = (string) ($res['message'] ?? $message);
            } elseif (!empty($res['message'])) {
                $message = (string) $res['message'];
            }
        } catch (\Throwable $e) {
            $message = 'Gagal menarik metrik otomatis dari platform.';
        }

        // Fallback regex scan for Threads / public JSON counts if scraper returned 0s
        if ($likes === 0 && $comments === 0 && (str_contains($url, 'threads.net') || str_contains($url, 'threads.com'))) {
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(8)
                    ->withHeaders([
                        'User-Agent'      => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
                        'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
                    ])
                    ->get($url);
                if ($resp->successful()) {
                    $body = (string) $resp->body();
                    if (preg_match('/"like_count"\s*:\s*(\d+)/', $body, $lm)) $likes = (int) $lm[1];
                    if (preg_match('/"direct_reply_count"\s*:\s*(\d+)/', $body, $cm)) $comments = (int) $cm[1];
                    if (preg_match('/"repost_count"\s*:\s*(\d+)/', $body, $rm)) $reposts = (int) $rm[1];
                }
            } catch (\Throwable) {}
        }

        $prospect->social_views = $views;
        $prospect->social_likes = $likes;
        $prospect->social_comments = $comments;
        $prospect->social_reposts = $reposts;
        $prospect->social_metrics_at = now();
        $prospect->save();

        return response()->json([
            'ok'        => true,
            'message'   => $message,
            'views'     => $views,
            'likes'     => $likes,
            'comments'  => $comments,
            'reposts'   => $reposts,
            'synced_at' => now()->format('d M Y, H:i'),
        ]);
    }

    public function fetchSocialPost(Request $request): \Illuminate\Http\JsonResponse
    {
        $url = trim((string) $request->input('url', ''));
        if ($url === '' || !preg_match('/^https?:\/\//i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json(['ok' => false, 'message' => 'Masukkan URL postingan yang valid (https://...).'], 422);
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $hostClean = preg_replace('/^(www\.|m\.|web\.|mobile\.)/', '', $host) ?? $host;

        $platformMap = [
            'threads.net'   => 'threads',
            'threads.com'   => 'threads',
            'facebook.com'  => 'facebook',
            'fb.com'        => 'facebook',
            'instagram.com' => 'instagram',
            'tiktok.com'    => 'tiktok',
            'x.com'         => 'x',
            'twitter.com'   => 'x',
            'linkedin.com'  => 'linkedin',
        ];
        $platform = $platformMap[$hostClean] ?? null;
        if (!$platform) {
            return response()->json(['ok' => false, 'message' => 'Domain harus dari Threads, Facebook, Instagram, TikTok, X, atau LinkedIn.'], 422);
        }

        // Parse username directly from URL path
        $path = (string) parse_url($url, PHP_URL_PATH);
        $username = '';
        if (preg_match('/\/@([A-Za-z0-9._-]+)/', $path, $m)) {
            $username = '@' . $m[1];
        } elseif ($platform === 'x' && preg_match('/^\/([A-Za-z0-9_]+)\/status\//', $path, $m)) {
            $username = '@' . $m[1];
        } elseif ($platform === 'facebook' && preg_match('/^\/([A-Za-z0-9.]+)\/(?:posts|videos|photos)\//', $path, $m)) {
            if (!in_array(strtolower($m[1]), ['share', 'permalink.php', 'watch', 'reel', 'groups'], true)) {
                $username = $m[1];
            }
        } elseif ($platform === 'linkedin' && preg_match('/\/in\/([A-Za-z0-9._-]+)/', $path, $m)) {
            $username = $m[1];
        }

        $title = '';
        $snippet = '';
        $ogImage = '';
        $note = 'Data berhasil ditarik otomatis.';
        $userAgents = [
            'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            'WhatsApp/2.23.20.0',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        ];

        $extractMeta = static function (string $html, string $key): string {
            // Order-independent meta tag extraction (handles both property/content and content/property)
            if (preg_match_all('/<meta\b[^>]*>/i', $html, $tags)) {
                foreach ($tags[0] as $tag) {
                    if (preg_match('/(?:property|name)\s*=\s*["\']' . preg_quote($key, '/') . '["\']/i', $tag)
                        && preg_match('/content\s*=\s*(["\'])(.*?)\1/is', $tag, $cm)) {
                        return trim(html_entity_decode($cm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    }
                }
            }
            return '';
        };

        $urlsToTry = [$url];
        if ($platform === 'threads' && str_contains($url, 'threads.com')) {
            $urlsToTry[] = str_replace('threads.com', 'threads.net', $url);
        }

        foreach ($urlsToTry as $tryUrl) {
            foreach ($userAgents as $ua) {
                try {
                    $resp = \Illuminate\Support\Facades\Http::timeout(8)
                        ->withOptions(['allow_redirects' => true])
                        ->withHeaders([
                            'User-Agent'      => $ua,
                            'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                            'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
                        ])
                        ->get($tryUrl);
                    if (!$resp->successful()) continue;
                    $html = (string) $resp->body();
                    $candTitle = $extractMeta($html, 'og:title');
                    $candDesc  = $extractMeta($html, 'og:description') ?: $extractMeta($html, 'description');
                    $candImg   = $extractMeta($html, 'og:image');
                    if ($candTitle !== '' && !in_array(strtolower($candTitle), ['threads', 'instagram', 'facebook', 'tiktok', 'x', 'twitter', 'linkedin'], true)) {
                        $title = $candTitle;
                    }
                    if ($candDesc !== '') {
                        $snippet = $candDesc;
                    }
                    if ($candImg !== '' && $ogImage === '') {
                        $ogImage = $candImg;
                    }
                    if ($snippet !== '') {
                        break 2;
                    }
                } catch (\Throwable) {
                    // Try next UA/URL
                }
            }
        }

        if ($username === '' && preg_match('/@([A-Za-z0-9._-]{2,40})/', $title, $um)) {
            $username = '@' . $um[1];
        }

        $companyName = trim(preg_replace('/\s*\(@[^)]+\).*$|\s+(?:on|di)\s+(Threads|Instagram|Facebook|TikTok|X|LinkedIn).*$|\s*\|\s*(Threads|Instagram|Facebook|TikTok|X|LinkedIn).*$/i', '', $title) ?? '');
        if ($companyName === '' || in_array(strtolower($companyName), ['threads', 'instagram', 'facebook', 'tiktok', 'x', 'twitter', 'linkedin'], true)) {
            $companyName = $username !== '' ? ltrim($username, '@') : '';
        }
        if ($snippet === '') {
            $note = 'Platform membatasi pengambilan teks otomatis. Platform & username sudah terisi dari URL — silakan tempel isi postingan secara singkat.';
        }

        $localAvatar = '';
        if ($ogImage !== '' && preg_match('/^https?:\/\//i', $ogImage)) {
            try {
                $imgResp = \Illuminate\Support\Facades\Http::timeout(8)->withHeaders([
                    'User-Agent' => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
                ])->get($ogImage);
                if ($imgResp->successful() && strlen($imgResp->body()) > 500 && strlen($imgResp->body()) <= 3 * 1024 * 1024) {
                    $ct = strtolower((string) $imgResp->header('Content-Type'));
                    $ext = str_contains($ct, 'png') ? 'png' : (str_contains($ct, 'webp') ? 'webp' : 'jpg');
                    $dir = public_path('uploads/prospects');
                    if (!is_dir($dir)) @mkdir($dir, 0755, true);
                    $fname = 'ava_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    file_put_contents($dir . '/' . $fname, $imgResp->body());
                    $localAvatar = '/uploads/prospects/' . $fname;
                }
            } catch (\Throwable) {}
        }

        return response()->json([
            'ok'           => true,
            'platform'     => $platform,
            'username'     => $username,
            'company_name' => mb_substr($companyName, 0, 120),
            'snippet'      => mb_substr(trim($snippet), 0, 1200),
            'avatar'       => $localAvatar,
            'message'      => $note,
        ]);
    }

    public function index(Request $request): View
    {
        self::ensureSocialColumns();
        $methodFilter = trim((string) $request->query('method', ''));
        $search     = trim((string) $request->query('q', ''));
        $status     = trim((string) $request->query('status', ''));
        $tier       = trim((string) $request->query('tier', ''));
        $teamFilter = trim((string) $request->query('team', ''));

        $isSuper         = $request->session()->get('role') === 'super_admin';
        $actorName       = (string) $request->session()->get('admin', '');
        $actorTeamId     = (string) $request->session()->get('team_id', '');
        $hiddenCompanies = Team::hiddenClientCompaniesForSession($request);

        Team::ensureVisibilityScopeColumn();
        $applyVis = function ($query) use ($isSuper, $actorName, $actorTeamId, $hiddenCompanies) {
            if ($isSuper) return $query;
            if (!empty($hiddenCompanies)) {
                $query->whereNotIn('company_name', $hiddenCompanies);
            }
            $query->where(function ($sub) use ($actorName, $actorTeamId) {
                $sub->where('visibility_scope', 'shared');
                if ($actorName !== '') {
                    $sub->orWhere('pic_team', $actorName);
                }
                if ($actorTeamId !== '') {
                    $sub->orWhere('visible_to_teams', 'like', '%"' . $actorTeamId . '"%');
                }
            });
            return $query;
        };

        $q = $applyVis(Prospect::query());
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('company_name', 'like', "%$search%")
                    ->orWhere('pic', 'like', "%$search%")
                    ->orWhere('domain', 'like', "%$search%")
                    ->orWhere('pic_team', 'like', "%$search%");
            });
        }
        if ($status !== '')     $q->where('status', $status);
        if ($tier !== '')       $q->where('tier', $tier);
        if ($teamFilter !== '') $q->where('pic_team', $teamFilter);
        if (in_array($methodFilter, ['sosmed', 'non_sosmed'], true)) {
            $q->where('source_method', $methodFilter);
        }

        $prospects = $q->orderByDesc('updated_at')->get();

        $baseStats = $applyVis(Prospect::query());
        $totalProspects = (clone $baseStats)->count();
        $negotiating    = (clone $baseStats)->whereIn('status', ['Follow Up', 'Negotiation'])->count();
        $deals          = (clone $baseStats)->where('status', 'Deal')->count();
        $synced         = (clone $baseStats)->where('is_synced', true)->count();

        $teams = Team::when(!$isSuper, fn ($q) => $q->where('team_id', '!=', '0001'))
            ->orderBy('name')->get(['name', 'photo']);
        $teamPhotos = [];
        foreach ($teams as $tm) {
            if (!empty($tm->photo)) {
                $teamPhotos[$tm->name] = (str_starts_with($tm->photo, '/') || str_starts_with($tm->photo, 'http'))
                    ? $tm->photo
                    : '/uploads/teams/' . ltrim($tm->photo, '/');
            }
        }

        $restrictedTeams = $isSuper
            ? Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->orderBy('name')->get(['team_id', 'name'])
            : collect();

        return view('prospects.index', compact(
            'prospects', 'search', 'status', 'tier', 'teamFilter', 'methodFilter',
            'totalProspects', 'negotiating', 'deals', 'synced',
            'teams', 'teamPhotos', 'isSuper', 'restrictedTeams'
        ));
    }

    public function detailPage(Request $request, int $id): View
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403, 'Anda tidak memiliki akses ke prospek ini.');
        }
        $isSuper = $request->session()->get('role') === 'super_admin';
        $teams = Team::when(!$isSuper, fn ($q) => $q->where('team_id', '!=', '0001'))
            ->orderBy('name')->pluck('name')->all();
        $restrictedTeams = $isSuper
            ? Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->orderBy('name')->get(['team_id', 'name'])
            : collect();
        $picName = trim((string) ($prospect->pic_team ?? ''));
        $photo = $picName !== '' ? Team::where('name', $picName)->value('photo') : null;
        $picTeamPhoto = $photo
            ? (str_starts_with($photo, '/') || str_starts_with($photo, 'http') ? $photo : '/uploads/teams/' . ltrim($photo, '/'))
            : null;

        $meetings = collect();
        if (Schema::hasTable('events')) {
            $meetings = DB::table('events')
                ->where(function ($q) use ($prospect) {
                    $q->where('target_name', $prospect->company_name)
                      ->orWhere('title', 'like', '%' . $prospect->company_name . '%');
                })
                ->orderByDesc('event_date')
                ->orderByDesc('id')
                ->get();
        }

        self::ensureInvoiceRequestsTable();
        $prospectRequests = Schema::hasTable('invoice_requests')
            ? DB::table('invoice_requests')->where('prospect_id', $prospect->id)->orderByDesc('id')->get()
            : collect();
        $prospectInvoices = Schema::hasTable('invoices')
            ? \App\Models\Invoice::where(function ($q) use ($prospect) {
                $q->where('client_name', $prospect->company_name)
                  ->orWhere(function ($q2) use ($prospect) {
                      $q2->where('client_ref_type', 'prospect')->where('client_ref_id', (string) $prospect->id);
                  });
            })->orderByDesc('inv_date')->get()
            : collect();
        $prospectPayments = Schema::hasTable('payments')
            ? \App\Models\Payment::where('company_name', $prospect->company_name)->orderByDesc('payment_date')->get()
            : collect();

        return view('prospects.detail', compact('prospect', 'teams', 'picTeamPhoto', 'meetings', 'isSuper', 'restrictedTeams', 'prospectRequests', 'prospectInvoices', 'prospectPayments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isSuper = $request->session()->get('role') === 'super_admin';
        $picTeam = trim((string) $request->input('pic_team', '')) ?: null;
        if (!$isSuper && $picTeam === null) {
            $picTeam = (string) $request->session()->get('admin', '') ?: null;
        }
        $visibleTeams = $isSuper
            ? array_values(array_unique(array_filter(array_map('strval', (array) $request->input('visible_to_teams', [])))))
            : [];

        self::ensureSocialColumns();
        Team::ensureVisibilityScopeColumn();
        Prospect::create(array_merge([
            'company_name'     => trim((string) $request->input('company_name')),
            'pic'              => trim((string) $request->input('pic', '')),
            'jabatan'          => trim((string) $request->input('jabatan', '')),
            'pic_team'         => $picTeam,
            'is_private'       => $isSuper ? true : false,
            'visibility_scope' => $isSuper ? 'core' : 'shared',
            'visible_to_teams' => $visibleTeams,
            'wa'           => trim((string) $request->input('wa', '')),
            'alamat'       => trim((string) $request->input('alamat', '')),
            'domain'       => trim((string) $request->input('domain', '')),
            'link_deck'    => trim((string) $request->input('link_deck', '')),
            'catatan'      => trim((string) $request->input('catatan', '')),
            'tier'         => $request->input('tier', 'UMKM'),
            'status'       => $request->input('status', 'Prospecting'),
            'deal_status'  => $request->input('deal_status') ?: null,
        ], $this->socialPayloadFromRequest($request)));

        try {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'type'    => 'info',
                'title'   => 'Prospek Baru',
                'message' => trim((string) $request->input('company_name')) . ' masuk daftar prospek.',
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }

        return redirect()->route('prospects.index')->with('popup', 'Prospek baru berhasil ditambahkan!');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403, 'Anda tidak memiliki akses ke prospek ini.');
        }
        self::ensureSocialColumns();
        $updData = array_merge([
            'company_name' => trim((string) $request->input('company_name')),
            'pic'          => trim((string) $request->input('pic', '')),
            'jabatan'      => trim((string) $request->input('jabatan', '')),
            'pic_team'     => trim((string) $request->input('pic_team', '')) ?: null,
            'wa'           => trim((string) $request->input('wa', '')),
            'alamat'       => trim((string) $request->input('alamat', '')),
            'domain'       => trim((string) $request->input('domain', '')),
            'link_deck'    => trim((string) $request->input('link_deck', '')),
            'catatan'      => trim((string) $request->input('catatan', '')),
            'tier'         => $request->input('tier', 'UMKM'),
            'status'       => $request->input('status', 'Prospecting'),
            'deal_status'  => $request->input('deal_status') ?: null,
        ], $this->socialPayloadFromRequest($request));
        if ($request->session()->get('role') === 'super_admin' && $request->boolean('visible_teams_submitted')) {
            $grantIds = array_values(array_unique(array_filter(array_map('strval', (array) $request->input('visible_to_teams', [])))));
            $updData['visible_to_teams'] = $grantIds;
            $updData['is_private'] = true;
            $linkedClient = Client::where('company_name', $updData['company_name'])->first();
            if ($linkedClient) {
                $this->syncTeamsAllowedClient((string) $linkedClient->client_id, $grantIds);
            }
        }
        $prospect->update($updData);

        if ($request->input('redirect_to') === 'detail') {
            return redirect()->route('prospects.detail', $id)->with('popup', 'Data prospek berhasil diperbarui!');
        }

        return redirect()->route('prospects.index')->with('popup', 'Data prospek berhasil diperbarui!');
    }

    public function syncToClient(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403);
        }

        if (!$prospect->is_synced) {
            $maxId = Client::selectRaw('MAX(CAST(client_id AS UNSIGNED)) AS m')->value('m');
            $newId = str_pad(((int) $maxId) + 1, 4, '0', STR_PAD_LEFT);

            Client::create([
                'client_id'    => $newId,
                'company_name' => $prospect->company_name,
                'pic_name'     => $prospect->pic,
                'pic_position' => $prospect->jabatan,
                'pic_team'     => $prospect->pic_team,
                'whatsapp'     => $prospect->wa,
                'address'      => $prospect->alamat,
                'link_website' => $prospect->domain,
                'notes'        => $prospect->catatan,
                'status'       => 'Active',
                'contract_start' => date('Y-m-d'),
            ]);

            $prospect->update(['status' => 'Deal', 'deal_status' => 'Deal', 'is_synced' => true]);

            // Sync visibility from Prospect to newly created Client
            $grantIds = is_array($prospect->visible_to_teams) ? array_map('strval', $prospect->visible_to_teams) : [];
            if ($prospect->is_private === false) {
                $grantIds = Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->pluck('team_id')->map('strval')->all();
            }
            if (!empty($grantIds)) {
                $this->syncTeamsAllowedClient($newId, $grantIds);
            }
        }

        return redirect()->route('prospects.index')->with('popup', "Prospek '{$prospect->company_name}' disinkronkan ke Clients!");
    }

    public function storeMeeting(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403);
        }
        if (!Schema::hasTable('events')) {
            return redirect()->route('prospects.detail', $id)->with('popup', 'Tabel kalender events belum tersedia.');
        }

        $meetType = trim((string) $request->input('meeting_type', 'Prospecting'));
        $meetMode = trim((string) $request->input('meeting_mode', 'Online'));
        $date     = trim((string) ($request->input('event_date') ?: date('Y-m-d')));
        $time     = trim((string) ($request->input('time_start') ?: '10:00'));
        $location = trim((string) $request->input('location', ''));
        $logHasil = trim((string) $request->input('log_hasil', ''));
        $teamsIn  = trim((string) ($request->input('teams_involved') ?: ($prospect->pic_team ?: $request->session()->get('admin', 'Tim HVM'))));
        $title    = 'Meeting ' . ($meetType !== '' ? ($meetType . ' ') : '') . $prospect->company_name;

        $photosArr = [];
        if ($request->hasFile('meeting_photos')) {
            $dir = public_path('uploads/meetings');
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            foreach ((array) $request->file('meeting_photos') as $file) {
                if (!$file || !$file->isValid()) continue;
                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
                $fn = 'meet_p' . $id . '_' . uniqid() . '.' . $ext;
                $file->move($dir, $fn);
                $photosArr[] = '/uploads/meetings/' . $fn;
            }
        }

        $eventPayload = [
            'title'          => $title,
            'target_name'    => $prospect->company_name,
            'event_date'     => $date,
            'time_start'     => $time,
            'meeting_type'   => $meetType ?: 'Prospecting',
            'meeting_mode'   => $meetMode ?: 'Online',
            'location'       => $location,
            'log_hasil'      => $logHasil,
            'teams_involved' => $teamsIn,
            'photos'         => count($photosArr) ? json_encode($photosArr) : null,
            'created_at'     => now(),
        ];

        DB::table('events')->insert($eventPayload);

        try {
            app(\App\Services\InvoiceMailService::class)->notifyMeetingPic($eventPayload);
        } catch (\Throwable $e) {
        }

        return redirect()->route('prospects.detail', $id)->with('popup', 'Meeting prospek berhasil dijadwalkan & tersinkron ke Kalender Dashboard!');
    }

    public function destroyMeeting(int $id, int $eventId): RedirectResponse
    {
        if (Schema::hasTable('events')) {
            DB::table('events')->where('id', $eventId)->delete();
        }
        return redirect()->route('prospects.detail', $id)->with('popup', 'Jadwal/dokumentasi meeting dihapus.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $prospect = Prospect::findOrFail($id);
        if (!$this->canAccessProspect($request, $prospect)) {
            abort(403);
        }
        $prospect->delete();
        return redirect()->route('prospects.index')->with('popup', 'Prospek berhasil dihapus.');
    }

    private function canAccessProspect(Request $request, Prospect $prospect): bool
    {
        if ($request->session()->get('role') === 'super_admin') {
            return true;
        }
        $hiddenCompanies = Team::hiddenClientCompaniesForSession($request);
        if (!empty($hiddenCompanies) && in_array((string) $prospect->company_name, $hiddenCompanies, true)) {
            return false;
        }
        if ($prospect->is_private === false) {
            return true;
        }
        $actorName = (string) $request->session()->get('admin', '');
        if ($actorName !== '' && $prospect->pic_team === $actorName) {
            return true;
        }
        $actorTeamId = (string) $request->session()->get('team_id', '');
        $vis = is_array($prospect->visible_to_teams) ? array_map('strval', $prospect->visible_to_teams) : [];
        return $actorTeamId !== '' && in_array($actorTeamId, $vis, true);
    }

    private function syncTeamsAllowedClient(string $clientId, array $grantTeamIds): void
    {
        $restricted = Team::where('client_access_scope', 'selected')->where('role', '!=', 'super_admin')->get();
        foreach ($restricted as $rt) {
            $cur = is_array($rt->allowed_clients) ? array_map('strval', $rt->allowed_clients) : [];
            if (in_array((string) $rt->team_id, $grantTeamIds, true)) {
                if (!in_array($clientId, $cur, true)) $cur[] = $clientId;
            } else {
                $cur = array_values(array_filter($cur, fn($cid) => $cid !== $clientId));
            }
            $rt->update(['allowed_clients' => array_values(array_unique($cur))]);
        }
    }
}
