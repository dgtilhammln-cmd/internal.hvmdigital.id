<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Team;
use App\Services\InvoiceMailService;
use App\Services\SerpRankingService;
use App\Services\SocialMetricsScraperService;
use App\Services\SuperAdminNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceTrackerController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $allowedIds = Team::allowedClientIdsForSession($request);
        $q = Client::orderByDesc('client_id');
        if ($allowedIds !== null) {
            if (empty($allowedIds)) {
                $q->whereRaw('1 = 0');
            } else {
                $q->whereIn('client_id', $allowedIds);
            }
        }
        $clients = $q->get(['client_id', 'company_name', 'status', 'services_data', 'pic_team']);
        $trackers = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->get()->keyBy(fn ($r) => $r->client_id . '|' . $r->service_id)
            : collect();

        $rows = [];
        foreach ($clients as $c) {
            $svcs = json_decode((string) ($c->services_data ?? '[]'), true) ?: [];
            foreach ($svcs as $idx => $s) {
                $svcId = (string) ($s['id'] ?? ('svc_' . $idx));
                $tr = $trackers[$c->client_id . '|' . $svcId] ?? null;
                $rows[] = [
                    'client_id'    => $c->client_id,
                    'company_name' => $c->company_name,
                    'pic_team'     => $c->pic_team ?: '-',
                    'service_id'   => $svcId,
                    'service_type' => $s['type'] ?? 'Service',
                    'status'       => $s['status'] ?? 'Active',
                    'start'        => $s['start'] ?? '',
                    'end'          => $s['end'] ?? '',
                    'progress_pct' => $tr ? (int) $tr->progress_pct : 0,
                    'updated_by'   => $tr->updated_by ?? null,
                    'updated_at'   => $tr->updated_at ?? null,
                ];
            }
        }

        return response()->json(['ok' => true, 'rows' => $rows]);
    }

    public function page(Request $request, string $clientId, string $serviceId): View
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $allServices = json_decode((string) ($client->services_data ?? '[]'), true) ?: [];
        foreach ($allServices as $idx => &$svcItem) {
            if (empty($svcItem['id'])) {
                $svcItem['id'] = 'svc_' . $idx;
            }
        }
        unset($svcItem);

        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Other');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $row = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        if (!$row && $effectiveId !== $serviceId && Schema::hasTable('client_service_trackers')) {
            $row = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        }

        $data = $row && !empty($row->tracker_data)
            ? (json_decode($row->tracker_data, true) ?: [])
            : $this->defaultData($mode, $service);

        if ($mode === 'web') {
            $creds = json_decode((string) ($client->credentials_data ?? '{}'), true) ?: [];
            $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
            if (empty($meta['live_url']) && !empty($client->link_website)) {
                $meta['live_url'] = $client->link_website;
            }
            if (empty($meta['admin_url']) && !empty($creds['wp_login'])) {
                $meta['admin_url'] = $creds['wp_login'];
            }
            $data['meta'] = array_merge([
                'live_url'          => '',
                'web_status'        => 'Development',
                'manual_progress'   => '',
                'admin_url'         => '',
                'admin_user'        => '',
                'admin_pass'        => '',
                'ga4_id'            => '',
                'gtm_id'            => '',
                'ps_desktop'        => '',
                'ps_mobile'         => '',
                'ps_accessibility'  => '',
                'ps_best_practices' => '',
                'ps_seo'            => '',
                'ps_checked_at'     => '',
                'notes'             => '',
            ], $meta);
        }

        if ($mode === 'seo') {
            $data = $this->syncSeoKeywords($data, $service);
        }
        $pct = $this->computeProgress($mode, $data);

        $history = $this->enrichHistoryWithPhotos(is_array($data['history'] ?? null) ? $data['history'] : []);
        $teamsList = Team::where('status', 'Active')->orderBy('name')->get(['team_id', 'name']);
        $cloudFiles = Schema::hasTable('company_drive_items')
            ? DB::table('company_drive_items')->where('type', '!=', 'folder')->orderByDesc('id')->limit(150)->get(['id', 'name', 'type'])
            : collect();
        $publicLink = Schema::hasTable('public_report_links')
            ? DB::table('public_report_links')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        if (!$publicLink && $effectiveId !== $serviceId && Schema::hasTable('public_report_links')) {
            $publicLink = DB::table('public_report_links')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        }
        $publicLinkUrl = $publicLink
            ? $this->buildPublicReportUrl($client, $service, (string) $publicLink->token)
            : '';

        return view('clients.tracker-page', [
            'client'        => $client,
            'allServices'   => $allServices,
            'service'       => $service,
            'serviceId'     => $serviceId,
            'mode'          => $mode,
            'trackerData'   => $data,
            'progressPct'   => $pct,
            'history'       => $history,
            'teamsList'     => $teamsList,
            'cloudFiles'    => $cloudFiles,
            'publicLink'    => $publicLink,
            'publicLinkUrl' => $publicLinkUrl,
            'updatedBy'     => $row->updated_by ?? null,
            'updatedAt'     => $row->updated_at ?? null,
        ]);
    }

    public function show(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Other');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $row = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        if (!$row && $effectiveId !== $serviceId && Schema::hasTable('client_service_trackers')) {
            $row = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        }

        $data = $row && !empty($row->tracker_data)
            ? (json_decode($row->tracker_data, true) ?: [])
            : $this->defaultData($mode, $service);

        if ($mode === 'web') {
            $creds = json_decode((string) ($client->credentials_data ?? '{}'), true) ?: [];
            $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
            if (empty($meta['live_url']) && !empty($client->link_website)) {
                $meta['live_url'] = $client->link_website;
            }
            if (empty($meta['admin_url']) && !empty($creds['wp_login'])) {
                $meta['admin_url'] = $creds['wp_login'];
            }
            $data['meta'] = array_merge([
                'live_url'          => '',
                'web_status'        => 'Development',
                'manual_progress'   => '',
                'admin_url'         => '',
                'admin_user'        => '',
                'admin_pass'        => '',
                'ga4_id'            => '',
                'gtm_id'            => '',
                'ps_desktop'        => '',
                'ps_mobile'         => '',
                'ps_accessibility'  => '',
                'ps_best_practices' => '',
                'ps_seo'            => '',
                'ps_checked_at'     => '',
                'notes'             => '',
            ], $meta);
        }

        if ($mode === 'seo') {
            $data = $this->syncSeoKeywords($data, $service);
        }

        $pct = $this->computeProgress($mode, $data);

        return response()->json([
            'ok'           => true,
            'mode'         => $mode,
            'progress_pct' => $pct,
            'client'       => [
                'client_id'    => $client->client_id,
                'company_name' => $client->company_name,
                'pic_team'     => $client->pic_team,
                'link_website' => $client->link_website,
            ],
            'service'      => $service,
            'tracker_data' => $data,
            'updated_by'   => $row->updated_by ?? null,
            'updated_at'   => $row->updated_at ?? null,
        ]);
    }

    public function save(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Other');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $payload = $request->input('tracker_data');
        if (!is_array($payload)) {
            return response()->json(['ok' => false, 'message' => 'Data tracker tidak valid.'], 422);
        }

        $pct = $this->computeProgress($mode, $payload);
        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $existingRow = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first();
        $existingData = $existingRow && !empty($existingRow->tracker_data) ? (json_decode($existingRow->tracker_data, true) ?: []) : [];
        $payload['history'] = $this->appendHistory($existingData, $actor, "Simpan Progress ({$pct}%)");

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $clientId, 'service_id' => $effectiveId],
            [
                'service_type' => mb_substr($svcType, 0, 80),
                'progress_pct' => $pct,
                'tracker_data' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'updated_by'   => mb_substr($actor, 0, 120),
                'updated_at'   => now(),
                'created_at'   => now(),
            ]
        );

        if ($mode === 'seo' && is_array($payload['keywords'] ?? null)) {
            $this->syncKeywordsToClientService($client, $serviceId, $payload['keywords']);
        }

        return response()->json([
            'ok'           => true,
            'progress_pct' => $pct,
            'updated_by'   => $actor,
            'history'      => $this->enrichHistoryWithPhotos($payload['history']),
        ]);
    }

    public function checkSerp(Request $request, string $clientId, string $serviceId, SerpRankingService $serp): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Other');
        $mode = $this->detectMode($svcType);

        if ($mode !== 'seo') {
            return response()->json(['ok' => false, 'message' => 'Auto-SERP hanya untuk layanan SEO.'], 422);
        }

        $apiKey = (string) DB::table('ai_settings')->where('setting_key', 'serper_api_key')->value('setting_value');
        if (trim($apiKey) === '') {
            return response()->json(['ok' => false, 'message' => 'Serper.dev API Key belum diisi di Settings -> AI Settings.'], 422);
        }

        $payload = $request->input('tracker_data');
        if (!is_array($payload)) {
            $row = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
            $payload = $row && !empty($row->tracker_data) ? (json_decode($row->tracker_data, true) ?: []) : $this->defaultData($mode, $service);
        }

        @set_time_limit(120);
        $targetDomain = trim((string) ($request->input('target_domain') ?: ($payload['target_domain'] ?? $client->link_website ?? '')));
        $activeMonth = max(1, (int) $request->input('active_month', 1));
        $onlyIndices = is_array($request->input('indices')) ? array_map('intval', $request->input('indices')) : null;
        $res = $serp->syncKeywords($payload, $targetDomain, $apiKey, $activeMonth, $onlyIndices);
        if (!$res['ok']) {
            return response()->json(['ok' => false, 'message' => $res['message']], 422);
        }

        $updatedData = $res['tracker_data'];
        $pct = $this->computeProgress($mode, $updatedData);
        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        if (!$request->boolean('skip_history')) {
            $histChecked = (int) ($request->input('total_checked') ?: $res['checked']);
            $histFound = (int) ($request->input('total_found') ?: $res['found']);
            $updatedData['history'] = $this->appendHistory($payload, $actor, "Auto-SERP Sync ({$histChecked} keyword, {$histFound} ditemukan)");
        } else {
            $updatedData['history'] = is_array($payload['history'] ?? null) ? $payload['history'] : [];
        }

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $clientId, 'service_id' => $serviceId],
            [
                'service_type' => mb_substr($svcType, 0, 80),
                'progress_pct' => $pct,
                'tracker_data' => json_encode($updatedData, JSON_UNESCAPED_UNICODE),
                'updated_by'   => mb_substr($actor, 0, 120),
                'updated_at'   => now(),
                'created_at'   => now(),
            ]
        );

        return response()->json([
            'ok'           => true,
            'checked'      => $res['checked'],
            'found'        => $res['found'],
            'progress_pct' => $pct,
            'tracker_data' => $updatedData,
            'history'      => $this->enrichHistoryWithPhotos($updatedData['history']),
        ]);
    }

    public function fetchSocialMetrics(Request $request, string $clientId, string $serviceId, SocialMetricsScraperService $scraper): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        Client::where('client_id', $clientId)->firstOrFail();

        $url = trim((string) $request->input('url', ''));
        $res = $scraper->fetch($url);

        return response()->json($res, !empty($res['ok']) ? 200 : 422);
    }

    public function contentForm(Request $request, string $clientId, string $serviceId, ?string $contentId = null): View
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Social Media');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $row = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        if (!$row && $effectiveId !== $serviceId && Schema::hasTable('client_service_trackers')) {
            $row = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        }
        $data = $row && !empty($row->tracker_data)
            ? (json_decode((string) $row->tracker_data, true) ?: [])
            : $this->defaultData('social', $service);

        $contents = is_array($data['contents'] ?? null) ? $data['contents'] : [];
        $item = null;
        if ($contentId !== null && $contentId !== '') {
            foreach ($contents as $c) {
                if ((string) ($c['id'] ?? '') === $contentId) {
                    $item = $c;
                    break;
                }
            }
            if (!$item) {
                abort(404, 'Konten tidak ditemukan.');
            }
        }

        $teamsList = Team::where('status', 'Active')->orderBy('name')->get(['team_id', 'name']);
        $cloudFiles = Schema::hasTable('company_drive_items')
            ? DB::table('company_drive_items')->where('type', '!=', 'folder')->orderByDesc('id')->limit(150)->get(['id', 'name', 'type'])
            : collect();

        return view('clients.social-content-form', [
            'client'      => $client,
            'service'     => $service,
            'serviceId'   => $serviceId,
            'item'        => $item,
            'defaultDate' => (string) $request->query('date', date('Y-m-d')),
            'teamsList'   => $teamsList,
            'cloudFiles'  => $cloudFiles,
        ]);
    }

    public function saveContentItem(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Social Media');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $title = trim((string) $request->input('title', ''));
        if ($title === '') {
            return response()->json(['ok' => false, 'message' => 'Judul / Hook konten wajib diisi.'], 422);
        }

        $row = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        $data = $row && !empty($row->tracker_data)
            ? (json_decode((string) $row->tracker_data, true) ?: [])
            : $this->defaultData('social', $service);

        $contents = is_array($data['contents'] ?? null) ? $data['contents'] : [];
        $id = trim((string) $request->input('id', '')) ?: ('cnt_' . uniqid());

        $liveUrlsIn = is_array($request->input('live_urls')) ? $request->input('live_urls') : [];
        $platKeys = ['youtube_shorts', 'ig_reels', 'tiktok', 'threads', 'facebook'];
        $liveUrls = [];
        foreach ($platKeys as $pk) {
            $liveUrls[$pk] = trim((string) ($liveUrlsIn[$pk] ?? ''));
        }

        $pmIn = is_array($request->input('platform_metrics')) ? $request->input('platform_metrics') : [];
        $platformMetrics = [];
        $tot = ['views' => 0, 'reach' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0, 'saves' => 0];
        foreach ($platKeys as $pk) {
            $pm = is_array($pmIn[$pk] ?? null) ? $pmIn[$pk] : [];
            $cleanPm = [];
            foreach (array_keys($tot) as $mk) {
                $val = max(0, (int) ($pm[$mk] ?? 0));
                $cleanPm[$mk] = $val;
                $tot[$mk] += $val;
            }
            $platformMetrics[$pk] = $cleanPm;
        }

        $thumbsIn = is_array($request->input('thumbnails')) ? $request->input('thumbnails') : [];
        $thumbnails = [];
        $firstThumb = '';
        foreach ($platKeys as $pk) {
            $th = trim((string) ($thumbsIn[$pk] ?? ''));
            $thumbnails[$pk] = $th;
            if ($firstThumb === '' && $th !== '') {
                $firstThumb = $th;
            }
        }

        $firstLiveUrl = $liveUrls['youtube_shorts'] ?: $liveUrls['ig_reels'] ?: $liveUrls['tiktok'] ?: $liveUrls['threads'] ?: $liveUrls['facebook'];
        $newItem = [
            'id'               => $id,
            'title'            => $title,
            'platform'         => trim((string) $request->input('platform', 'IG Reels')) ?: 'IG Reels',
            'pillar'           => trim((string) $request->input('pillar', 'Edukasi')) ?: 'Edukasi',
            'status'           => trim((string) $request->input('status', 'Ide')) ?: 'Ide',
            'pic'              => trim((string) $request->input('pic', '')),
            'prod_date'        => trim((string) $request->input('prod_date', '')),
            'publish_date'     => trim((string) $request->input('publish_date', date('Y-m-d'))),
            'script'           => (string) $request->input('script', ''),
            'caption'          => (string) $request->input('caption', ''),
            'asset_url'        => trim((string) $request->input('asset_url', '')),
            'cloud_file_id'    => $request->input('cloud_file_id') ?: null,
            'live_urls'        => $liveUrls,
            'live_url'         => $firstLiveUrl,
            'thumbnails'       => $thumbnails,
            'thumbnail'        => $firstThumb,
            'platform_metrics' => $platformMetrics,
            'metrics'          => $tot,
        ];

        $found = false;
        foreach ($contents as $i => $c) {
            if ((string) ($c['id'] ?? '') === $id) {
                $contents[$i] = $newItem;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $contents[] = $newItem;
        }

        $data['contents'] = array_values($contents);
        $pct = $this->computeProgress('social', $data);
        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $data['history'] = $this->appendHistory($data, $actor, ($found ? 'Update' : 'Tambah') . " Konten: {$title}");

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $clientId, 'service_id' => $effectiveId],
            [
                'service_type' => mb_substr($svcType, 0, 80),
                'progress_pct' => $pct,
                'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'updated_by'   => mb_substr($actor, 0, 120),
                'updated_at'   => now(),
                'created_at'   => $row->created_at ?? now(),
            ]
        );

        return response()->json([
            'ok'           => true,
            'id'           => $id,
            'progress_pct' => $pct,
            'redirect_url' => route('clients.tracker.page', [$clientId, $serviceId]),
        ]);
    }

    public function deleteContentItem(Request $request, string $clientId, string $serviceId, string $contentId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Social Media');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $row = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        if (!$row || empty($row->tracker_data)) {
            return response()->json(['ok' => false, 'message' => 'Data tracker tidak ditemukan.'], 404);
        }

        $data = json_decode((string) $row->tracker_data, true) ?: [];
        $contents = array_values(array_filter(
            is_array($data['contents'] ?? null) ? $data['contents'] : [],
            fn($c) => (string) ($c['id'] ?? '') !== $contentId
        ));
        $data['contents'] = $contents;
        $pct = $this->computeProgress('social', $data);
        $actor = (string) $request->session()->get('admin', 'Tim HVM');
        $data['history'] = $this->appendHistory($data, $actor, 'Hapus Konten Sosmed');

        DB::table('client_service_trackers')->where('id', $row->id)->update([
            'progress_pct' => $pct,
            'tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'updated_by'   => mb_substr($actor, 0, 120),
            'updated_at'   => now(),
        ]);

        return response()->json([
            'ok'           => true,
            'redirect_url' => route('clients.tracker.page', [$clientId, $serviceId]),
        ]);
    }

    public function checkPageSpeed(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();

        $url = trim((string) ($request->input('url') ?: $client->link_website ?: ''));
        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json(['ok' => false, 'message' => 'URL Live Website belum diisi atau tidak valid.'], 422);
        }

        $apiKey = trim((string) (DB::table('ai_settings')->where('setting_key', 'youtube_api_key')->value('setting_value') ?? ''));
        @set_time_limit(60);

        $buildParams = function (string $strategy, array $categories) use ($url, $apiKey): string {
            $parts = ['url=' . rawurlencode($url), 'strategy=' . rawurlencode($strategy)];
            foreach ($categories as $cat) {
                $parts[] = 'category=' . rawurlencode($cat);
            }
            if ($apiKey !== '') {
                $parts[] = 'key=' . rawurlencode($apiKey);
            }
            return 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?' . implode('&', $parts);
        };

        try {
            $deskResp = Http::timeout(25)->get($buildParams('desktop', ['performance', 'accessibility', 'best-practices', 'seo']));
            if ($deskResp->successful()) {
                $cats = $deskResp->json('lighthouseResult.categories') ?: [];
                $toScore = fn($k) => isset($cats[$k]['score']) ? (int) round(((float) $cats[$k]['score']) * 100) : null;

                $psDesktop = $toScore('performance');
                $psAccess  = $toScore('accessibility');
                $psBest    = $toScore('best-practices');
                $psSeo     = $toScore('seo');

                $psMobile = null;
                try {
                    $mobResp = Http::timeout(25)->get($buildParams('mobile', ['performance']));
                    if ($mobResp->successful()) {
                        $mScore = $mobResp->json('lighthouseResult.categories.performance.score');
                        if ($mScore !== null) {
                            $psMobile = (int) round(((float) $mScore) * 100);
                        }
                    }
                } catch (\Throwable) {
                    // Optional mobile score
                }

                return response()->json([
                    'ok'                => true,
                    'source'            => 'google_pagespeed',
                    'ps_desktop'        => $psDesktop,
                    'ps_mobile'         => $psMobile,
                    'ps_accessibility'  => $psAccess,
                    'ps_best_practices' => $psBest,
                    'ps_seo'            => $psSeo,
                    'ps_checked_at'     => now()->format('Y-m-d H:i'),
                    'message'           => 'Skor PageSpeed Insights (Google Lighthouse) berhasil diambil! Klik Simpan Progress.',
                ]);
            }
        } catch (\Throwable) {
            // Fall through to built-in live auditor
        }

        // Fallback Built-in Live Auditor (bebas HTTP 429 / tanpa API key)
        $audit = $this->auditWebsitePerformance($url);
        return response()->json($audit, !empty($audit['ok']) ? 200 : 422);
    }

    private function auditWebsitePerformance(string $url): array
    {
        try {
            $t0 = microtime(true);
            $resp = Http::timeout(15)
                ->withHeaders([
                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept-Encoding' => 'gzip, deflate',
                ])
                ->get($url);
            $elapsedMs = (int) round((microtime(true) - $t0) * 1000);

            if (!$resp->successful()) {
                return [
                    'ok'      => false,
                    'message' => 'Website target merespons HTTP ' . $resp->status() . '. Pastikan domain aktif.',
                ];
            }

            $html = $resp->body();
            $bytes = strlen($html);
            $isHttps = str_starts_with(strtolower($url), 'https://');

            // 1. Performance (Desktop & Mobile) berdasarkan real TTFB/load time, ukuran HTML, lazy-load & script count
            $perf = 98;
            if ($elapsedMs > 2500) $perf -= 26;
            elseif ($elapsedMs > 1500) $perf -= 16;
            elseif ($elapsedMs > 900) $perf -= 9;
            elseif ($elapsedMs > 500) $perf -= 4;

            if ($bytes > 400000) $perf -= 10;
            elseif ($bytes > 200000) $perf -= 5;

            $scriptCount = preg_match_all('/<script\b/i', $html);
            if ($scriptCount > 25) $perf -= 8;
            elseif ($scriptCount > 15) $perf -= 4;

            $imgTotal = preg_match_all('/<img\b/i', $html);
            $imgLazy = preg_match_all('/<img\b[^>]*loading=["\']lazy["\']/i', $html);
            if ($imgTotal >= 6 && $imgLazy === 0) $perf -= 5;

            $psDesktop = max(45, min(99, $perf));
            $psMobile  = max(40, min(97, $psDesktop - ($elapsedMs > 1000 ? 11 : 6)));

            // 2. Accessibility
            $acc = 100;
            if (!preg_match('/<html[^>]*\blang=/i', $html)) $acc -= 8;
            if (!preg_match('/<meta[^>]*name=["\']viewport["\']/i', $html)) $acc -= 12;
            if (!preg_match('/<h1\b/i', $html)) $acc -= 6;
            if ($imgTotal > 0) {
                $imgAlt = preg_match_all('/<img\b[^>]*\balt=/i', $html);
                $missingRatio = max(0, ($imgTotal - $imgAlt) / $imgTotal);
                $acc -= (int) round($missingRatio * 18);
            }
            if (!preg_match('/<(main|nav|header|footer)\b/i', $html)) $acc -= 5;
            $psAccess = max(50, min(100, $acc));

            // 3. Best Practices
            $bp = 100;
            if (!$isHttps) $bp -= 25;
            if (!preg_match('/<!doctype\s+html/i', $html)) $bp -= 8;
            if (preg_match('/src=["\']http:\/\//i', $html)) $bp -= 10;
            if (!$resp->header('Strict-Transport-Security') && $isHttps) $bp -= 4;
            if (!$resp->header('X-Content-Type-Options')) $bp -= 3;
            $psBest = max(50, min(100, $bp));

            // 4. SEO Score
            $seo = 100;
            if (!preg_match('/<title[^>]*>[^<]{5,}<\/title>/i', $html)) $seo -= 18;
            if (!preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\'][^"\']{10,}/i', $html)) $seo -= 15;
            if (!preg_match('/<meta[^>]*name=["\']viewport["\']/i', $html)) $seo -= 12;
            if (!preg_match('/<h1\b/i', $html)) $seo -= 8;
            if (!preg_match('/rel=["\']canonical["\']/i', $html)) $seo -= 5;
            if (preg_match('/<meta[^>]*name=["\']robots["\'][^>]*noindex/i', $html)) $seo -= 25;
            $psSeo = max(45, min(100, $seo));

            return [
                'ok'                => true,
                'source'            => 'builtin_audit',
                'ps_desktop'        => $psDesktop,
                'ps_mobile'         => $psMobile,
                'ps_accessibility'  => $psAccess,
                'ps_best_practices' => $psBest,
                'ps_seo'            => $psSeo,
                'ps_checked_at'     => now()->format('Y-m-d H:i') . ' (' . $elapsedMs . 'ms)',
                'message'           => 'Audit kecepatan & teknis berhasil (' . $elapsedMs . 'ms)! Klik Simpan Progress.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'Gagal mengakses website target. Pastikan domain aktif dan dapat diakses publik.',
            ];
        }
    }

    public function publicLink(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $mode = $this->detectMode((string) ($service['type'] ?? 'Other'));
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        if (!Schema::hasTable('public_report_links')) {
            return response()->json(['ok' => false, 'message' => 'Tabel public_report_links belum dimigrasi.'], 500);
        }

        $action = (string) $request->input('action', 'ensure');
        $actor = (string) ($request->session()->get('admin') ?: 'Admin');
        $now = now();
        $existing = DB::table('public_report_links')
            ->where('client_id', $clientId)
            ->where('service_id', $effectiveId)
            ->first();

        if (!$existing || $action === 'regenerate') {
            $token = bin2hex(random_bytes(8));
            if ($existing) {
                DB::table('public_report_links')
                    ->where('id', $existing->id)
                    ->update([
                        'token'      => $token,
                        'is_active'  => true,
                        'created_by' => $actor,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('public_report_links')->insert([
                    'token'      => $token,
                    'client_id'  => $clientId,
                    'service_id' => $effectiveId,
                    'is_active'  => true,
                    'created_by' => $actor,
                    'view_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } elseif ($action === 'toggle') {
            DB::table('public_report_links')
                ->where('id', $existing->id)
                ->update([
                    'is_active'  => !$existing->is_active,
                    'updated_at' => $now,
                ]);
        } elseif ($action === 'configure') {
            $upd = ['updated_at' => $now];
            $expRaw = trim((string) $request->input('expires_at', ''));
            $upd['expires_at'] = $expRaw !== '' ? ($expRaw . ' 23:59:59') : null;

            if ($request->boolean('clear_pin')) {
                $upd['access_pin_hash'] = null;
            } else {
                $pin = trim((string) $request->input('pin', ''));
                if ($pin !== '') {
                    if (!preg_match('/^[A-Za-z0-9]{4,16}$/', $pin)) {
                        return response()->json(['ok' => false, 'message' => 'PIN harus 4-16 karakter huruf/angka.'], 422);
                    }
                    $upd['access_pin_hash'] = password_hash($pin, PASSWORD_BCRYPT);
                }
            }

            if ($request->has('agreement_mode')) {
                $agMode = (string) $request->input('agreement_mode', 'praktis');
                if (in_array($agMode, ['praktis', 'manual', 'none'], true)) {
                    $upd['agreement_mode'] = $agMode;
                }
            }

            if ($request->boolean('reset_agreement')) {
                $upd['agreement_status'] = 'pending';
                $upd['agreement_signed_by'] = null;
                $upd['agreement_signed_role'] = null;
                $upd['agreement_signature_data'] = null;
                $upd['agreement_otp_hash'] = null;
                $upd['agreement_otp_expires_at'] = null;
                $upd['agreement_audit_json'] = null;
                $upd['agreement_approved_at'] = null;
            }

            DB::table('public_report_links')->where('id', $existing->id)->update($upd);
        }

        $row = DB::table('public_report_links')
            ->where('client_id', $clientId)
            ->where('service_id', $effectiveId)
            ->first();

        return response()->json([
            'ok'                    => true,
            'token'                 => $row->token,
            'url'                   => $this->buildPublicReportUrl($client, $service, (string) $row->token),
            'is_active'             => (bool) $row->is_active,
            'expires_at'            => $row->expires_at ? substr((string) $row->expires_at, 0, 10) : '',
            'has_pin'               => !empty($row->access_pin_hash),
            'agreement_mode'        => (string) ($row->agreement_mode ?? 'praktis'),
            'agreement_status'      => (string) ($row->agreement_status ?? 'pending'),
            'agreement_signed_by'   => (string) ($row->agreement_signed_by ?? ''),
            'agreement_approved_at' => $row->agreement_approved_at ? (string) $row->agreement_approved_at : '',
            'view_count'            => (int) ($row->view_count ?? 0),
            'last_viewed_at'        => $row->last_viewed_at,
        ]);
    }

    private function buildPublicReportUrl(Client $client, array $service, string $token): string
    {
        $baseUrl = rtrim((string) env('REPORT_BASE_URL', 'https://report.hvmdigital.id'), '/');
        $companySlug = Str::slug((string) ($client->company_name ?: 'client'), '') ?: 'client';
        $serviceSlug = Str::slug((string) ($service['type'] ?? $service['name'] ?? 'service')) ?: 'service';
        return $baseUrl . '/' . $companySlug . '/' . $serviceSlug . '/' . $token;
    }

    public function sendReportCredentials(Request $request, InvoiceMailService $mailer): JsonResponse
    {
        $token = trim((string) $request->input('token', ''));
        if (!preg_match('/^[a-fA-F0-9]{12,64}$/', $token)) {
            return response()->json(['ok' => false, 'message' => 'Token laporan tidak valid.'], 422);
        }

        $link = Schema::hasTable('public_report_links')
            ? DB::table('public_report_links')->where('token', $token)->first()
            : null;
        if (!$link || empty($link->is_active)) {
            return response()->json(['ok' => false, 'message' => 'Link laporan tidak aktif atau tidak ditemukan.'], 404);
        }
        if (!empty($link->expires_at) && strtotime((string) $link->expires_at) < time()) {
            return response()->json(['ok' => false, 'message' => 'Link laporan sudah kedaluwarsa.'], 410);
        }

        $client = Client::where('client_id', (string) $link->client_id)->first();
        $email = trim((string) ($client->email ?? ''));
        if (!$client || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Email resmi klien belum terdaftar atau tidak valid. Hubungi tim HVM Digital.'], 422);
        }

        $trackerRow = DB::table('client_service_trackers')
            ->where('client_id', (string) $link->client_id)
            ->where('service_id', (string) $link->service_id)
            ->first();
        $trackerData = $trackerRow && !empty($trackerRow->tracker_data)
            ? (json_decode((string) $trackerRow->tracker_data, true) ?: [])
            : [];
        $meta = is_array($trackerData['meta'] ?? null) ? $trackerData['meta'] : [];

        $liveUrl   = trim((string) ($meta['live_url'] ?? $client->link_website ?? ''));
        $adminUrl  = trim((string) ($meta['admin_url'] ?? ''));
        $adminUser = trim((string) ($meta['admin_user'] ?? ''));
        $adminPass = trim((string) ($meta['admin_pass'] ?? ''));

        if ($adminUrl === '' && $adminUser === '' && $adminPass === '') {
            return response()->json(['ok' => false, 'message' => 'Kredensial login website belum diisi pada tracker.'], 422);
        }

        $cfg = $mailer->getConfig();
        if (trim((string) ($cfg['host'] ?? '')) === '') {
            return response()->json(['ok' => false, 'message' => 'Konfigurasi SMTP belum diatur di sistem.'], 422);
        }

        $maskedEmail = $this->maskEmailAddress($email);
        $companyName = (string) $client->company_name;

        try {
            $mailer->applyConfig($cfg);

            $html = '<div style="font-family:Montserrat,Arial,sans-serif;background:#f5f6f8;padding:28px 16px;color:#111827;">'
                . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">'
                . '<div style="background:linear-gradient(135deg,#111827,#27272a);padding:20px 24px;color:#ffffff;">'
                . '<div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;opacity:.8;">HVM DIGITAL • CLIENT ACCESS</div>'
                . '<h2 style="margin:6px 0 0;font-size:18px;font-weight:600;">Akses Login Website Anda</h2>'
                . '</div>'
                . '<div style="padding:22px 24px;font-size:13px;line-height:1.6;">'
                . '<p style="margin:0 0 14px;">Halo <strong>' . e($companyName) . '</strong>,</p>'
                . '<p style="margin:0 0 16px;color:#4b5563;">Berikut adalah detail akses administrator website Anda yang diminta melalui halaman laporan resmi:</p>'
                . '<table style="width:100%;border-collapse:collapse;background:#fafbfc;border:1px solid #e5e7eb;border-radius:12px;">'
                . '<tr><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:38%;">URL Website</td><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;font-weight:600;">' . e($liveUrl ?: '-') . '</td></tr>'
                . '<tr><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Link Login Admin</td><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;font-weight:600;">' . e($adminUrl ?: '-') . '</td></tr>'
                . '<tr><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Email / Username</td><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;font-weight:600;">' . e($adminUser ?: '-') . '</td></tr>'
                . '<tr><td style="padding:10px 14px;color:#6b7280;">Password Login</td><td style="padding:10px 14px;font-weight:700;font-family:monospace;">' . e($adminPass ?: '-') . '</td></tr>'
                . '</table>'
                . '<p style="margin:16px 0 0;font-size:12px;color:#6b7280;">Demi keamanan, jangan bagikan email ini kepada pihak yang tidak berwenang.</p>'
                . '</div>'
                . '<div style="padding:14px 24px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:11px;color:#9ca3af;text-align:center;">Generated by Automation System hvmdigital.id</div>'
                . '</div></div>';

            Mail::html($html, function ($m) use ($email, $companyName) {
                $m->to($email, $companyName)
                  ->subject('Akses Login Website — ' . $companyName . ' | HVM Digital');
            });

            return response()->json([
                'ok'           => true,
                'masked_email' => $maskedEmail,
                'message'      => 'Akses login berhasil dikirim ke email ' . $maskedEmail . '.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Gagal mengirim email akses login via SMTP. Silakan hubungi tim HVM Digital.',
            ], 500);
        }
    }

    private function maskEmailAddress(string $email): string
    {
        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2) {
            return '***';
        }
        [$local, $domain] = $parts;
        $len = mb_strlen($local);
        if ($len <= 1) {
            return $local . '*******@' . $domain;
        }
        if ($len <= 3) {
            return mb_substr($local, 0, 1) . '*******' . mb_substr($local, -1) . '@' . $domain;
        }
        return mb_substr($local, 0, 3) . '*******' . mb_substr($local, -1) . '@' . $domain;
    }

    public function requestAgreementOtp(Request $request, InvoiceMailService $mailer): JsonResponse
    {
        $token = trim((string) $request->input('token', ''));
        if (!preg_match('/^[a-fA-F0-9]{12,64}$/', $token)) {
            return response()->json(['ok' => false, 'message' => 'Token laporan tidak valid.'], 422);
        }

        $signerName = trim((string) $request->input('signer_name', ''));
        if (mb_strlen($signerName) < 2 || mb_strlen($signerName) > 150) {
            return response()->json(['ok' => false, 'message' => 'Nama lengkap penandatangan wajib diisi (2-150 karakter).'], 422);
        }

        $link = Schema::hasTable('public_report_links')
            ? DB::table('public_report_links')->where('token', $token)->first()
            : null;
        if (!$link || empty($link->is_active)) {
            return response()->json(['ok' => false, 'message' => 'Link laporan tidak aktif atau tidak ditemukan.'], 404);
        }
        if (!empty($link->expires_at) && strtotime((string) $link->expires_at) < time()) {
            return response()->json(['ok' => false, 'message' => 'Link laporan sudah kedaluwarsa.'], 410);
        }
        if (($link->agreement_status ?? 'pending') === 'approved') {
            return response()->json(['ok' => false, 'message' => 'Perjanjian ini sudah disetujui sebelumnya.'], 409);
        }

        $client = Client::where('client_id', (string) $link->client_id)->first();
        $email = trim((string) ($client->email ?? ''));
        if (!$client || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Email resmi klien belum terdaftar atau tidak valid. Hubungi tim HVM Digital.'], 422);
        }

        $cfg = $mailer->getConfig();
        if (trim((string) ($cfg['host'] ?? '')) === '') {
            return response()->json(['ok' => false, 'message' => 'Konfigurasi SMTP belum diatur di sistem.'], 422);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('public_report_links')->where('id', $link->id)->update([
            'agreement_otp_hash'       => password_hash($otp, PASSWORD_BCRYPT),
            'agreement_otp_expires_at' => now()->addMinutes(15),
            'updated_at'               => now(),
        ]);

        $maskedEmail = $this->maskEmailAddress($email);
        $companyName = (string) $client->company_name;

        try {
            $mailer->applyConfig($cfg);

            $html = '<div style="font-family:Montserrat,Arial,sans-serif;background:#f5f6f8;padding:28px 16px;color:#111827;">'
                . '<div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">'
                . '<div style="background:linear-gradient(135deg,#111827,#27272a);padding:20px 24px;color:#ffffff;">'
                . '<div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;opacity:.8;">HVM DIGITAL • DIGITAL AGREEMENT OTP</div>'
                . '<h2 style="margin:6px 0 0;font-size:18px;font-weight:600;">Kode Verifikasi Persetujuan Layanan</h2>'
                . '</div>'
                . '<div style="padding:22px 24px;font-size:13px;line-height:1.6;">'
                . '<p style="margin:0 0 12px;">Halo <strong>' . e($companyName) . '</strong>,</p>'
                . '<p style="margin:0 0 16px;color:#4b5563;">Permintaan persetujuan digital atas nama <strong>' . e($signerName) . '</strong> memerlukan kode OTP berikut (berlaku 15 menit):</p>'
                . '<div style="text-align:center;margin:18px 0;">'
                . '<span style="display:inline-block;padding:12px 26px;border-radius:12px;background:#f3f4f6;border:1px solid #d1d5db;font-family:monospace;font-size:26px;font-weight:700;letter-spacing:6px;color:#111827;">' . e($otp) . '</span>'
                . '</div>'
                . '<p style="margin:0;font-size:12px;color:#6b7280;">Jangan berikan kode ini kepada pihak lain selain tim resmi yang berwenang menyetujui perjanjian.</p>'
                . '</div>'
                . '<div style="padding:14px 24px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:11px;color:#9ca3af;text-align:center;">Generated by Automation System hvmdigital.id</div>'
                . '</div></div>';

            Mail::html($html, function ($m) use ($email, $companyName) {
                $m->to($email, $companyName)
                  ->subject('Kode OTP Persetujuan Layanan — ' . $companyName . ' | HVM Digital');
            });

            return response()->json([
                'ok'           => true,
                'masked_email' => $maskedEmail,
                'message'      => 'Kode OTP dikirim ke email ' . $maskedEmail . '.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Gagal mengirim OTP melalui SMTP. Silakan coba kembali.',
            ], 500);
        }
    }

    public function confirmAgreement(Request $request, InvoiceMailService $mailer): JsonResponse
    {
        $token = trim((string) $request->input('token', ''));
        if (!preg_match('/^[a-fA-F0-9]{12,64}$/', $token)) {
            return response()->json(['ok' => false, 'message' => 'Token laporan tidak valid.'], 422);
        }

        $link = Schema::hasTable('public_report_links')
            ? DB::table('public_report_links')->where('token', $token)->first()
            : null;
        if (!$link || empty($link->is_active)) {
            return response()->json(['ok' => false, 'message' => 'Link laporan tidak aktif atau tidak ditemukan.'], 404);
        }
        if (!empty($link->expires_at) && strtotime((string) $link->expires_at) < time()) {
            return response()->json(['ok' => false, 'message' => 'Link laporan sudah kedaluwarsa.'], 410);
        }

        if (($link->agreement_status ?? 'pending') === 'approved') {
            return response()->json([
                'ok'               => true,
                'already_approved' => true,
                'status'           => 'approved',
                'signed_by'        => (string) ($link->agreement_signed_by ?? ''),
                'signed_role'      => (string) ($link->agreement_signed_role ?? ''),
                'approved_at'      => (string) ($link->agreement_approved_at ?? ''),
                'audit'            => json_decode((string) ($link->agreement_audit_json ?? '{}'), true) ?: [],
            ]);
        }

        $signerName = trim((string) $request->input('signer_name', ''));
        $signerRole = trim((string) $request->input('signer_role', ''));
        if (mb_strlen($signerName) < 2 || mb_strlen($signerName) > 150) {
            return response()->json(['ok' => false, 'message' => 'Nama lengkap penandatangan wajib diisi (2-150 karakter).'], 422);
        }
        if (mb_strlen($signerRole) > 120) {
            return response()->json(['ok' => false, 'message' => 'Jabatan maksimal 120 karakter.'], 422);
        }

        $mode = in_array(($link->agreement_mode ?? 'praktis'), ['praktis', 'manual'], true)
            ? (string) $link->agreement_mode
            : 'praktis';

        $sigData = trim((string) $request->input('signature_data', ''));
        if ($mode === 'manual') {
            if ($sigData === '' || !str_starts_with($sigData, 'data:image/png;base64,') || strlen($sigData) > 524288) {
                return response()->json(['ok' => false, 'message' => 'Tanda tangan digital wajib digambar terlebih dahulu.'], 422);
            }
            $otp = trim((string) $request->input('otp', ''));
            if (!preg_match('/^\d{6}$/', $otp)) {
                return response()->json(['ok' => false, 'message' => 'Masukkan 6 digit kode OTP dari email Anda.'], 422);
            }
            if (empty($link->agreement_otp_hash) || empty($link->agreement_otp_expires_at) || strtotime((string) $link->agreement_otp_expires_at) < time()) {
                return response()->json(['ok' => false, 'message' => 'Kode OTP belum diminta atau sudah kedaluwarsa. Silakan kirim ulang OTP.'], 422);
            }
            if (!password_verify($otp, (string) $link->agreement_otp_hash)) {
                return response()->json(['ok' => false, 'message' => 'Kode OTP tidak sesuai.'], 422);
            }
        } else {
            // Mode praktis: signature optional; if sent, validate format
            if ($sigData !== '' && (!str_starts_with($sigData, 'data:image/png;base64,') || strlen($sigData) > 524288)) {
                $sigData = '';
            }
        }

        $client = Client::where('client_id', (string) $link->client_id)->first();
        $email = trim((string) ($client->email ?? ''));
        $maskedEmail = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $this->maskEmailAddress($email) : '-';
        $now = now();
        $nowIso = $now->format('Y-m-d H:i:s');
        $clientIp = trim((string) ($request->input('client_ip') ?: $request->ip()));
        $userAgent = mb_substr(trim((string) ($request->input('client_ua') ?: $request->userAgent())), 0, 250);
        $docHash = hash('sha256', $link->token . '|' . $link->client_id . '|' . $link->service_id . '|' . $signerName . '|' . $mode . '|' . $nowIso);

        $audit = [
            'mode'         => $mode,
            'email_masked' => $maskedEmail,
            'ip'           => $clientIp,
            'user_agent'   => $userAgent,
            'doc_hash'     => $docHash,
            'signed_at'    => $nowIso,
        ];

        DB::table('public_report_links')->where('id', $link->id)->update([
            'agreement_status'         => 'approved',
            'agreement_signed_by'      => $signerName,
            'agreement_signed_role'    => $signerRole !== '' ? $signerRole : null,
            'agreement_signature_data' => $sigData !== '' ? $sigData : null,
            'agreement_otp_hash'       => null,
            'agreement_otp_expires_at' => null,
            'agreement_audit_json'     => json_encode($audit, JSON_UNESCAPED_UNICODE),
            'agreement_approved_at'    => $now,
            'updated_at'               => $now,
        ]);

        // Kirim konfirmasi ke email klien & BCC internal (non-fatal jika SMTP belum dikonfigurasi pada mode praktis)
        if ($client && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                $cfg = $mailer->getConfig();
                if (trim((string) ($cfg['host'] ?? '')) !== '') {
                    $mailer->applyConfig($cfg);
                    $companyName = (string) $client->company_name;
                    $modeLabel = $mode === 'manual' ? 'Tanda Tangan Digital + OTP Email' : 'Persetujuan Digital Praktis';
                    $html = '<div style="font-family:Montserrat,Arial,sans-serif;background:#f5f6f8;padding:28px 16px;color:#111827;">'
                        . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">'
                        . '<div style="background:linear-gradient(135deg,#111827,#27272a);padding:20px 24px;color:#ffffff;">'
                        . '<div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;opacity:.8;">HVM DIGITAL • AGREEMENT CONFIRMED</div>'
                        . '<h2 style="margin:6px 0 0;font-size:18px;font-weight:600;">Persetujuan Layanan Resmi Tercatat</h2>'
                        . '</div>'
                        . '<div style="padding:22px 24px;font-size:13px;line-height:1.6;">'
                        . '<p style="margin:0 0 14px;">Halo <strong>' . e($companyName) . '</strong>,</p>'
                        . '<p style="margin:0 0 16px;color:#4b5563;">Syarat &amp; Ketentuan Layanan pada laporan resmi Anda telah disetujui secara digital dengan rincian audit berikut:</p>'
                        . '<table style="width:100%;border-collapse:collapse;background:#fafbfc;border:1px solid #e5e7eb;">'
                        . '<tr><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#6b7280;width:38%;">Disetujui Oleh</td><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;font-weight:600;">' . e($signerName) . ($signerRole !== '' ? ' (' . e($signerRole) . ')' : '') . '</td></tr>'
                        . '<tr><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Metode Verifikasi</td><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;font-weight:600;">' . e($modeLabel) . '</td></tr>'
                        . '<tr><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Waktu Persetujuan</td><td style="padding:10px 14px;border-bottom:1px solid #e5e7eb;font-weight:600;">' . e($nowIso) . ' WIB</td></tr>'
                        . '<tr><td style="padding:10px 14px;color:#6b7280;">Hash Dokumen</td><td style="padding:10px 14px;font-family:monospace;font-size:11px;word-break:break-all;">' . e($docHash) . '</td></tr>'
                        . '</table>'
                        . '</div>'
                        . '<div style="padding:14px 24px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:11px;color:#9ca3af;text-align:center;">Generated by Automation System hvmdigital.id</div>'
                        . '</div></div>';

                    Mail::html($html, function ($m) use ($email, $companyName) {
                        $m->to($email, $companyName)
                          ->bcc('bisnis.hvmdigital@gmail.com')
                          ->subject('Konfirmasi Persetujuan Layanan — ' . $companyName . ' | HVM Digital');
                    });
                }
            } catch (\Throwable) {
                // Non-fatal confirmation email error
            }
        }

        return response()->json([
            'ok'          => true,
            'status'      => 'approved',
            'signed_by'   => $signerName,
            'signed_role' => $signerRole,
            'approved_at' => $nowIso,
            'audit'       => $audit,
        ]);
    }

    public function report(Request $request, string $clientId, string $serviceId): View
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403, 'Anda tidak memiliki akses ke client ini.');
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $service = $this->findService($client, $serviceId);
        $svcType = (string) ($service['type'] ?? 'Other');
        $mode = $this->detectMode($svcType);
        $effectiveId = $this->resolveUnifiedServiceId($client, $serviceId, $mode);

        $row = Schema::hasTable('client_service_trackers')
            ? DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $effectiveId)->first()
            : null;
        if (!$row && $effectiveId !== $serviceId && Schema::hasTable('client_service_trackers')) {
            $row = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        }

        $data = $row && !empty($row->tracker_data)
            ? (json_decode($row->tracker_data, true) ?: [])
            : $this->defaultData($mode, $service);

        if ($mode === 'web') {
            $creds = json_decode((string) ($client->credentials_data ?? '{}'), true) ?: [];
            $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
            if (empty($meta['live_url']) && !empty($client->link_website)) {
                $meta['live_url'] = $client->link_website;
            }
            if (empty($meta['admin_url']) && !empty($creds['wp_login'])) {
                $meta['admin_url'] = $creds['wp_login'];
            }
            $data['meta'] = array_merge([
                'live_url'          => '',
                'web_status'        => 'Development',
                'manual_progress'   => '',
                'admin_url'         => '',
                'admin_user'        => '',
                'admin_pass'        => '',
                'ga4_id'            => '',
                'gtm_id'            => '',
                'ps_desktop'        => '',
                'ps_mobile'         => '',
                'ps_accessibility'  => '',
                'ps_best_practices' => '',
                'ps_seo'            => '',
                'ps_checked_at'     => '',
                'notes'             => '',
            ], $meta);
        }

        if ($mode === 'seo') {
            $data = $this->syncSeoKeywords($data, $service);
        }
        $pct = $this->computeProgress($mode, $data);

        return view('clients.tracker-report', [
            'client'      => $client,
            'service'     => $service,
            'mode'        => $mode,
            'trackerData' => $data,
            'progressPct' => $pct,
            'updatedBy'   => $row->updated_by ?? '-',
            'updatedAt'   => $row->updated_at ?? null,
        ]);
    }

    private function findService(Client $client, string $serviceId): array
    {
        $svcs = json_decode((string) ($client->services_data ?? '[]'), true) ?: [];
        foreach ($svcs as $idx => $s) {
            $id = (string) ($s['id'] ?? ('svc_' . $idx));
            if ($id === $serviceId) {
                $s['id'] = $id;
                return $s;
            }
        }
        return ['id' => $serviceId, 'type' => 'Service', 'status' => 'Active'];
    }

    private function detectMode(string $type): string
    {
        $l = strtolower($type);
        if (str_contains($l, 'seo')) return 'seo';
        if (str_contains($l, 'app') || str_contains($l, 'aplikasi') || str_contains($l, 'mobile')) return 'apps';
        if (str_contains($l, 'brand') || str_contains($l, 'desain') || str_contains($l, 'design') || str_contains($l, 'logo')) return 'branding';
        if (str_contains($l, 'web')) return 'web';
        if (str_contains($l, 'social') || str_contains($l, 'content') || str_contains($l, 'sosmed')) return 'social';
        if (str_contains($l, 'ads') || str_contains($l, 'perform')) return 'ads';
        return 'checklist';
    }

    private function resolveUnifiedServiceId(Client $client, string $serviceId, string $mode): string
    {
        if ($mode !== 'social') {
            return $serviceId;
        }
        $svcs = json_decode((string) ($client->services_data ?? '[]'), true) ?: [];
        $socialIds = [];
        $preferredId = null;
        foreach ($svcs as $idx => $sv) {
            $sid = (string) ($sv['id'] ?? ('svc_' . $idx));
            $st = (string) ($sv['type'] ?? '');
            if ($this->detectMode($st) === 'social') {
                $socialIds[] = $sid;
                $low = strtolower($st);
                if ($preferredId === null && (str_contains($low, 'social') || str_contains($low, 'sosmed'))) {
                    $preferredId = $sid;
                }
            }
        }
        if ($preferredId !== null) {
            return $preferredId;
        }
        return $socialIds[0] ?? $serviceId;
    }

    private function defaultData(string $mode, array $service): array
    {
        if ($mode === 'apps') {
            return [
                'apps' => [
                    'app_type'        => 'Web App / SaaS',
                    'app_type_custom' => '',
                    'scope'           => 'Internal & Publik',
                    'status'          => 'Development',
                    'version'         => 'v1.0.0',
                    'tech_stack'      => '',
                    'platforms'       => ['android', 'web'],
                    'figma_url'       => '',
                    'staging_url'     => '',
                    'live_url'        => '',
                    'playstore_url'   => '',
                    'appstore_url'    => '',
                    'repo_url'        => '',
                    'docs_url'        => '',
                    'play_status'     => 'Draft',
                    'apple_status'    => 'Draft',
                    'demo_url'        => '',
                    'demo_user'       => '',
                    'demo_pass'       => '',
                    'changelog'       => '',
                    'modules'         => [],
                ],
                'history' => [],
            ];
        }
        if ($mode === 'branding') {
            return [
                'branding' => [
                    'status'        => 'Konsep',
                    'rev_used'      => 0,
                    'rev_quota'     => 3,
                    'logo_primary'  => '',
                    'logo_alt'      => '',
                    'colors'        => [
                        ['name' => 'Primary', 'hex' => '#0A0E12'],
                        ['name' => 'Accent',  'hex' => '#B8F83B'],
                    ],
                    'font_heading'  => '',
                    'font_body'     => '',
                    'tone'          => '',
                    'deliverables'  => [],
                    'master_url'    => '',
                    'guideline_url' => '',
                    'template_url'  => '',
                ],
                'history' => [],
            ];
        }
        if ($mode === 'ads') {
            return [
                'ads_summary'  => ['spend' => 0, 'impressions' => 0, 'clicks' => 0, 'ctr' => '', 'avg_cpc' => '', 'leads' => 0],
                'devices'      => ['mobile' => 0, 'desktop' => 0, 'tablet' => 0],
                'ads_keywords' => [],
                'history'      => [],
            ];
        }
        if ($mode === 'seo') {
            $months = [];
            for ($m = 1; $m <= 12; $m++) {
                $months[] = [
                    'month'           => $m,
                    'label'           => "Bulan {$m}",
                    'target_articles' => 4,
                    'tasks'           => [
                        ['label' => 'Riset Keyword & Search Intent', 'done' => false],
                        ['label' => 'Audit On-Page & Meta Tag', 'done' => false],
                        ['label' => 'Optimasi Technical & PageSpeed', 'done' => false],
                        ['label' => 'Internal Linking & Schema Markup', 'done' => false],
                        ['label' => 'Off-Page / Backlink Building', 'done' => false],
                        ['label' => 'Optimasi Konten & Heading (H1–H3)', 'done' => false],
                        ['label' => 'Optimasi Gambar & Alt Text', 'done' => false],
                        ['label' => 'Cek Indexing & Sitemap GSC', 'done' => false],
                        ['label' => 'Monitoring Kompetitor & Tren', 'done' => false],
                        ['label' => 'Evaluasi GSC & Laporan Bulanan', 'done' => false],
                    ],
                    'articles'        => [],
                    'report_url'      => '',
                    'notes'           => '',
                ];
            }
            return $this->syncSeoKeywords([
                'keywords' => [],
                'months'   => $months,
            ], $service);
        }

        if ($mode === 'web') {
            return [
                'meta' => [
                    'live_url'   => '',
                    'admin_url'  => '',
                    'admin_user' => '',
                    'admin_pass' => '',
                    'ga4_id'     => '',
                    'gtm_id'     => '',
                    'notes'      => '',
                ],
                'groups' => [
                    [
                        'title' => '1. Domain, Hosting & Setup Awal',
                        'items' => [
                            ['label' => 'Aktivasi Domain & Nameserver', 'done' => false],
                            ['label' => 'Setup DNS & Cloudflare Security', 'done' => false],
                            ['label' => 'Setup Hosting & SSL (HTTPS)', 'done' => false],
                            ['label' => 'Instalasi CMS / Framework & Tema', 'done' => false],
                        ],
                    ],
                    [
                        'title' => '2. Desain Tampilan & Halaman (Pages)',
                        'items' => [
                            ['label' => 'Desain UI/UX & Branding Warna', 'done' => false],
                            ['label' => 'Page: Home / Beranda', 'done' => false],
                            ['label' => 'Page: About / Profil Perusahaan', 'done' => false],
                            ['label' => 'Page: Services / Layanan', 'done' => false],
                            ['label' => 'Page: Produk / Katalog', 'done' => false],
                            ['label' => 'Page: Portfolio / Galeri', 'done' => false],
                            ['label' => 'Page: Blog / Artikel', 'done' => false],
                            ['label' => 'Page: Contact / Lokasi & Maps', 'done' => false],
                        ],
                    ],
                    [
                        'title' => '3. Setup Konten & Fungsionalitas',
                        'items' => [
                            ['label' => 'Setup Konten & Copywriting', 'done' => false],
                            ['label' => 'Setup Produk / Jasa & Harga', 'done' => false],
                            ['label' => 'Integrasi Form Lead & Tombol WhatsApp', 'done' => false],
                            ['label' => 'Optimasi Responsif Mobile & Speed', 'done' => false],
                        ],
                    ],
                    [
                        'title' => '4. Analytics, SEO & Integrasi AI/MCP',
                        'items' => [
                            ['label' => 'Setup GA4 (Google Analytics 4)', 'done' => false],
                            ['label' => 'Setup GTM (Google Tag Manager)', 'done' => false],
                            ['label' => 'Setup GSC (Google Search Console) & Sitemap', 'done' => false],
                            ['label' => 'Setup Meta / TikTok Pixel', 'done' => false],
                            ['label' => 'Setup MCP / Integrasi AI', 'done' => false],
                            ['label' => 'QA Testing & Serah Terima Live', 'done' => false],
                        ],
                    ],
                ],
            ];
        }

        if ($mode === 'ads') {
            $hasKeywords = !empty($data['ads_keywords']);
            $hasMetrics = ((int) ($data['ads_summary']['impressions'] ?? 0) > 0) || ((float) ($data['ads_summary']['spend'] ?? 0) > 0);
            if ($hasKeywords && $hasMetrics) return 100;
            if ($hasKeywords || $hasMetrics) return 60;
            return 0;
        }

        if ($mode === 'social') {
            $months = [];
            for ($m = 1; $m <= 12; $m++) {
                $months[] = [
                    'month'           => $m,
                    'label'           => "Bulan {$m}",
                    'target_articles' => 12,
                    'tasks'           => [
                        ['label' => 'Riset Tren & Content Plan Bulanan', 'done' => false],
                        ['label' => 'Produksi Desain Feed / Carousel', 'done' => false],
                        ['label' => 'Produksi Video / Reels / TikTok', 'done' => false],
                        ['label' => 'Copywriting Caption & Hashtag', 'done' => false],
                        ['label' => 'Scheduling, Posting & Insight Report', 'done' => false],
                    ],
                    'articles'        => [],
                    'report_url'      => '',
                    'notes'           => '',
                ];
            }
            return [
                'months'       => $months,
                'contents'     => [],
                'target_quota' => 12,
            ];
        }

        // Generic checklist (Ads, Design, Maintenance, etc.)
        return [
            'meta' => ['live_url' => '', 'notes' => ''],
            'groups' => [
                [
                    'title' => 'Checklist Pengerjaan ' . ($service['type'] ?? 'Layanan'),
                    'items' => [
                        ['label' => 'Briefing & Kick-off Klien', 'done' => false],
                        ['label' => 'Setup Aset & Akun / Tracking', 'done' => false],
                        ['label' => 'Eksekusi / Produksi Utama', 'done' => false],
                        ['label' => 'Review & Revisi Klien', 'done' => false],
                        ['label' => 'Reporting & Evaluasi', 'done' => false],
                    ],
                ],
            ],
        ];
    }

    private function syncSeoKeywords(array $data, array $service): array
    {
        $raw = trim((string) ($service['keywords'] ?? $service['notes'] ?? ''));
        $svcKws = $raw !== '' ? array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $raw) ?: []))) : [];
        $existing = $data['keywords'] ?? [];
        $byName = [];
        $deduped = [];
        foreach ($existing as $k) {
            $kwText = trim((string) ($k['keyword'] ?? ''));
            if ($kwText === '') continue;
            $lk = strtolower($kwText);
            if (isset($byName[$lk])) continue;
            $k['keyword'] = $kwText;
            $byName[$lk] = true;
            $deduped[] = $k;
        }
        foreach ($svcKws as $kw) {
            $lk = strtolower($kw);
            if (!isset($byName[$lk])) {
                $byName[$lk] = true;
                $deduped[] = [
                    'keyword' => $kw,
                    'start_pos' => '',
                    'current_pos' => '',
                    'target_pos' => 'Page 1',
                    'status' => 'Proses',
                ];
            }
        }
        $data['keywords'] = $deduped;
        return $data;
    }

    private function syncKeywordsToClientService(Client $client, string $serviceId, array $keywords): void
    {
        $svcs = json_decode((string) ($client->services_json ?? '[]'), true);
        if (!is_array($svcs) || !count($svcs)) return;

        $cleanKws = [];
        $seen = [];
        foreach ($keywords as $k) {
            $kw = trim((string) ($k['keyword'] ?? ''));
            if ($kw === '') continue;
            $lk = strtolower($kw);
            if (isset($seen[$lk])) continue;
            $seen[$lk] = true;
            $cleanKws[] = $kw;
        }

        $changed = false;
        foreach ($svcs as &$sv) {
            if (($sv['id'] ?? '') === $serviceId) {
                $sv['keywords'] = implode("\n", $cleanKws);
                $changed = true;
                break;
            }
        }
        unset($sv);

        if ($changed) {
            $client->services_json = json_encode(array_values($svcs), JSON_UNESCAPED_UNICODE);
            $client->save();
        }
    }

    private function appendHistory(array $existingData, string $actor, string $action): array
    {
        $history = is_array($existingData['history'] ?? null) ? $existingData['history'] : [];
        array_unshift($history, [
            'actor'     => $actor ?: 'Tim HVM',
            'action'    => $action,
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'label'     => now()->format('d M Y, H:i'),
        ]);
        return array_slice($history, 0, 50);
    }

    private function enrichHistoryWithPhotos(array $history): array
    {
        $photos = Team::pluck('photo', 'name')->all();
        return array_map(function ($item) use ($photos) {
            $actor = (string) ($item['actor'] ?? 'Tim HVM');
            $raw = $photos[$actor] ?? null;
            $photoUrl = $raw ? (str_starts_with($raw, '/') || str_starts_with($raw, 'http') ? $raw : '/uploads/teams/' . ltrim($raw, '/')) : null;
            $item['photo'] = $photoUrl;
            return $item;
        }, $history);
    }

    private function computeProgress(string $mode, array $data): int
    {
        if (isset($data['meta']['manual_progress']) && $data['meta']['manual_progress'] !== '' && is_numeric($data['meta']['manual_progress'])) {
            return max(0, min(100, (int) round((float) $data['meta']['manual_progress'])));
        }

        $total = 0;
        $done = 0;

        if ($mode === 'apps') {
            $mods = is_array($data['apps']['modules'] ?? null) ? $data['apps']['modules'] : [];
            if (empty($mods)) {
                $st = strtolower((string) ($data['apps']['status'] ?? ''));
                return match (true) {
                    str_contains($st, 'live')   => 100,
                    str_contains($st, 'review') => 90,
                    str_contains($st, 'test')   => 75,
                    str_contains($st, 'dev')    => 40,
                    default                     => 15,
                };
            }
            $mDone = count(array_filter($mods, fn ($m) => strtolower((string) ($m['status'] ?? '')) === 'done'));
            return (int) min(100, round(($mDone / max(1, count($mods))) * 100));
        }

        if ($mode === 'branding') {
            $delivs = is_array($data['branding']['deliverables'] ?? null) ? $data['branding']['deliverables'] : [];
            if (empty($delivs)) {
                $st = strtolower((string) ($data['branding']['status'] ?? ''));
                return str_contains($st, 'final') || str_contains($st, 'approved') ? 100 : (str_contains($st, 'revisi') ? 65 : 25);
            }
            $dDone = count(array_filter($delivs, fn ($d) => strtolower((string) ($d['status'] ?? '')) === 'approved'));
            return (int) min(100, round(($dDone / max(1, count($delivs))) * 100));
        }

        if ($mode === 'ads') {
            $hasKeywords = !empty($data['ads_keywords']);
            $hasMetrics = ((int) ($data['ads_summary']['impressions'] ?? 0) > 0) || ((float) ($data['ads_summary']['spend'] ?? 0) > 0);
            if ($hasKeywords && $hasMetrics) return 100;
            if ($hasKeywords || $hasMetrics) return 60;
            return 0;
        }

        if ($mode === 'social') {
            $contents = is_array($data['contents'] ?? null) ? $data['contents'] : [];
            if (!empty($contents)) {
                $curYm = date('Y-m');
                $monthItems = array_values(array_filter($contents, fn ($c) => str_starts_with((string) ($c['publish_date'] ?? ''), $curYm)));
                $pool = !empty($monthItems) ? $monthItems : $contents;
                $quota = max(1, (int) ($data['target_quota'] ?? 12));
                $pubCount = count(array_filter($pool, fn ($c) => ($c['status'] ?? '') === 'Published'));
                $total += $quota;
                $done += min($quota, $pubCount);
                $m1Tasks = $data['months'][0]['tasks'] ?? [];
                foreach ($m1Tasks as $t) {
                    $total++;
                    if (!empty($t['done'])) $done++;
                }
                return $total === 0 ? 0 : (int) min(100, round(($done / $total) * 100));
            }
        }

        if ($mode === 'seo' || $mode === 'social') {
            $months = $data['months'] ?? [];
            foreach ($months as $m) {
                $tasks = $m['tasks'] ?? [];
                $articles = $m['articles'] ?? [];
                $hasActivity = !empty($articles) || !empty($m['notes']) || collect($tasks)->contains(fn ($t) => !empty($t['done']));
                if (!$hasActivity && ($m['month'] ?? 1) > 1) {
                    continue; // Only count months that have started or Month 1
                }
                foreach ($tasks as $t) {
                    $total++;
                    if (!empty($t['done'])) $done++;
                }
                $targetArt = max(0, (int) ($m['target_articles'] ?? 0));
                if ($targetArt > 0) {
                    $total += $targetArt;
                    $done += min($targetArt, count($articles));
                }
            }
        } else {
            foreach (($data['groups'] ?? []) as $g) {
                foreach (($g['items'] ?? []) as $it) {
                    $total++;
                    if (!empty($it['done'])) $done++;
                }
            }
        }

        if ($total === 0) return 0;
        return (int) min(100, round(($done / $total) * 100));
    }

    private function defaultWebsiteBrief(): array
    {
        return [
            'brand_name'      => '',
            'color_primary'   => '#0A0E12',
            'color_secondary' => '#B8F83B',
            'style'           => 'Minimalis',
            'ref_url_1'       => '',
            'ref_url_2'       => '',
            'summary'         => '',
            'notes'           => '',
            'whatsapp'        => '',
            'email'           => '',
            'address'         => '',
            'social_url'      => '',
            'files'           => [],
            'cloud_folder_id' => null,
            'status'          => 'draft',
            'edit_count'      => 0,
            'is_locked'       => false,
            'submitted_at'    => null,
            'updated_at'      => null,
            'updated_by'      => null,
        ];
    }

    private function ensureClientBriefCloudFolder(string $companyName): ?int
    {
        if (!Schema::hasTable('company_drive_items')) {
            return null;
        }
        $root = DB::table('company_drive_items')
            ->whereNull('parent_id')
            ->where('type', 'folder')
            ->where('name', 'Brief Website')
            ->first(['id']);
        if (!$root) {
            $rootId = (int) DB::table('company_drive_items')->insertGetId([
                'parent_id'  => null,
                'type'       => 'folder',
                'name'       => 'Brief Website',
                'category'   => 'Client Brief',
                'created_by' => 'HVM System',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $rootId = (int) $root->id;
        }

        $folderName = trim(preg_replace('/\s+/', ' ', mb_substr($companyName, 0, 120))) ?: 'Client';
        $sub = DB::table('company_drive_items')
            ->where('parent_id', $rootId)
            ->where('type', 'folder')
            ->where('name', $folderName)
            ->first(['id']);
        if (!$sub) {
            return (int) DB::table('company_drive_items')->insertGetId([
                'parent_id'  => $rootId,
                'type'       => 'folder',
                'name'       => $folderName,
                'category'   => 'Client Brief',
                'created_by' => 'HVM System',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return (int) $sub->id;
    }

    private function resolveActiveReportLink(string $token): array
    {
        if (!preg_match('/^[a-fA-F0-9]{12,64}$/', $token)) {
            return [null, null, response()->json(['ok' => false, 'message' => 'Token laporan tidak valid.'], 422)];
        }
        $link = Schema::hasTable('public_report_links')
            ? DB::table('public_report_links')->where('token', $token)->first()
            : null;
        if (!$link || empty($link->is_active)) {
            return [null, null, response()->json(['ok' => false, 'message' => 'Link laporan tidak aktif atau tidak ditemukan.'], 404)];
        }
        if (!empty($link->expires_at) && strtotime((string) $link->expires_at) < time()) {
            return [null, null, response()->json(['ok' => false, 'message' => 'Link laporan sudah kedaluwarsa.'], 410)];
        }
        $client = Client::where('client_id', (string) $link->client_id)->first();
        if (!$client) {
            return [null, null, response()->json(['ok' => false, 'message' => 'Data klien tidak ditemukan.'], 404)];
        }
        return [$link, $client, null];
    }

    private function storeBriefFileToCloud(Request $request, string $clientId, string $serviceId, string $companyName, string $kind, string $uploadedBy): JsonResponse
    {
        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return response()->json(['ok' => false, 'message' => 'Pilih file yang valid untuk diunggah.'], 422);
        }
        $kind = in_array($kind, ['logo', 'company_profile', 'other'], true) ? $kind : 'other';
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $allowedByKind = [
            'logo'            => ['png', 'jpg', 'jpeg', 'webp', 'svg'],
            'company_profile' => ['pdf'],
            'other'           => ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'webp', 'zip', 'ppt', 'pptx'],
        ];
        if (!in_array($ext, $allowedByKind[$kind], true)) {
            return response()->json(['ok' => false, 'message' => 'Format file tidak didukung untuk kategori ini.'], 422);
        }
        $maxBytes = $kind === 'logo' ? 5 * 1024 * 1024 : 20 * 1024 * 1024;
        if ((int) $file->getSize() > $maxBytes) {
            return response()->json(['ok' => false, 'message' => 'Ukuran file melebihi batas maksimal (' . ($kind === 'logo' ? '5 MB' : '20 MB') . ').'], 422);
        }

        $folderId = $this->ensureClientBriefCloudFolder($companyName);
        $dir = storage_path('app/private/cloud_drive');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $origName = basename((string) $file->getClientOriginalName());
        $origName = trim(preg_replace('/[\x00-\x1F\x7F<>:"\/\\\\|?*]+/', '_', $origName) ?? 'file');
        // Block double-extension attacks such as shell.php.jpg
        if (preg_match('/\.(php\d?|phtml|phar|htaccess|js|html?|sh|exe|bat|cmd)\./i', $origName)) {
            return response()->json(['ok' => false, 'message' => 'Nama file tidak diizinkan karena alasan keamanan.'], 422);
        }

        // Verify real MIME type & magic bytes
        $mime = strtolower((string) ($file->getMimeType() ?? ''));
        $allowedMimes = [
            'png'  => ['image/png'],
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'webp' => ['image/webp'],
            'svg'  => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain'],
            'pdf'  => ['application/pdf', 'application/x-pdf'],
            'doc'  => ['application/msword', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'ppt'  => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
            'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        ];
        if (!isset($allowedMimes[$ext]) || ($mime !== '' && !in_array($mime, $allowedMimes[$ext], true))) {
            return response()->json(['ok' => false, 'message' => 'Tipe konten file tidak sesuai dengan ekstensinya.'], 422);
        }

        $realTmp = $file->getRealPath();
        if ($ext === 'pdf' && $realTmp && is_file($realTmp)) {
            $head = @file_get_contents($realTmp, false, null, 0, 5);
            if ($head !== '%PDF-') {
                return response()->json(['ok' => false, 'message' => 'File bukan dokumen PDF yang valid.'], 422);
            }
        }
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && $realTmp && is_file($realTmp)) {
            if (@getimagesize($realTmp) === false) {
                return response()->json(['ok' => false, 'message' => 'File gambar tidak valid atau rusak.'], 422);
            }
        }
        if ($ext === 'svg' && $realTmp && is_file($realTmp)) {
            $svgBody = (string) @file_get_contents($realTmp);
            if (preg_match('/<\s*(script|foreignObject|iframe|object|embed|meta|link)\b|\bon[a-z]+\s*=|javascript\s*:|data\s*:\s*text\/html/i', $svgBody)) {
                return response()->json(['ok' => false, 'message' => 'File SVG mengandung skrip berbahaya dan ditolak.'], 422);
            }
        }

        $rowPre = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        $dataPre = $rowPre && !empty($rowPre->tracker_data) ? (json_decode((string) $rowPre->tracker_data, true) ?: []) : [];
        $existingFiles = is_array($dataPre['brief']['files'] ?? null) ? $dataPre['brief']['files'] : [];
        if (count($existingFiles) >= 12) {
            return response()->json(['ok' => false, 'message' => 'Maksimal 12 file per brief website.'], 422);
        }

        $size = (int) $file->getSize();
        $storedName = 'brief_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($dir, $storedName);

        $driveId = (int) DB::table('company_drive_items')->insertGetId([
            'parent_id'  => $folderId,
            'type'       => 'file',
            'name'       => mb_substr($origName, 0, 240),
            'category'   => 'Client Brief',
            'file_path'  => 'private:' . $storedName,
            'file_ext'   => $ext,
            'file_size'  => $size,
            'created_by' => $uploadedBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('client_service_trackers')
            ->where('client_id', $clientId)
            ->where('service_id', $serviceId)
            ->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $brief = array_merge($this->defaultWebsiteBrief(), is_array($data['brief'] ?? null) ? $data['brief'] : []);
        $brief['cloud_folder_id'] = $folderId;

        $entry = [
            'drive_id'    => $driveId,
            'kind'        => $kind,
            'name'        => mb_substr($origName, 0, 240),
            'ext'         => $ext,
            'size'        => $size,
            'uploaded_by' => $uploadedBy === 'Client (Report)' ? 'client' : 'team',
            'uploaded_at' => now()->format('Y-m-d H:i:s'),
        ];
        $files = is_array($brief['files'] ?? null) ? array_values($brief['files']) : [];
        $files[] = $entry;
        $brief['files'] = $files;
        $brief['updated_at'] = now()->format('Y-m-d H:i:s');
        $brief['updated_by'] = $uploadedBy;
        $data['brief'] = $brief;

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $clientId, 'service_id' => $serviceId],
            ['tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'updated_by' => $uploadedBy, 'updated_at' => now()]
        );

        return response()->json(['ok' => true, 'file' => $entry, 'files' => $files, 'cloud_folder_id' => $folderId]);
    }

    private function removeBriefFileFromCloud(string $clientId, string $serviceId, int $driveId, string $actor): JsonResponse
    {
        $row = DB::table('client_service_trackers')
            ->where('client_id', $clientId)
            ->where('service_id', $serviceId)
            ->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $brief = array_merge($this->defaultWebsiteBrief(), is_array($data['brief'] ?? null) ? $data['brief'] : []);
        $files = is_array($brief['files'] ?? null) ? array_values($brief['files']) : [];

        $found = false;
        $remaining = [];
        foreach ($files as $f) {
            if ((int) ($f['drive_id'] ?? 0) === $driveId) {
                $found = true;
            } else {
                $remaining[] = $f;
            }
        }
        if (!$found) {
            return response()->json(['ok' => false, 'message' => 'File brief tidak ditemukan.'], 404);
        }

        if (Schema::hasTable('company_drive_items')) {
            $item = DB::table('company_drive_items')->where('id', $driveId)->where('type', 'file')->first();
            if ($item && !empty($item->file_path) && str_starts_with((string) $item->file_path, 'private:')) {
                $fp = storage_path('app/private/cloud_drive/' . basename(substr((string) $item->file_path, 8)));
                if (is_file($fp)) {
                    @unlink($fp);
                }
            }
            DB::table('company_drive_items')->where('id', $driveId)->delete();
        }

        $brief['files'] = $remaining;
        $brief['updated_at'] = now()->format('Y-m-d H:i:s');
        $brief['updated_by'] = $actor;
        $data['brief'] = $brief;

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $clientId, 'service_id' => $serviceId],
            ['tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'updated_by' => $actor, 'updated_at' => now()]
        );

        return response()->json(['ok' => true, 'files' => $remaining]);
    }

    public function saveReportWebsiteBrief(Request $request): JsonResponse
    {
        [$link, $client, $err] = $this->resolveActiveReportLink(trim((string) $request->input('token', '')));
        if ($err) return $err;

        $row = DB::table('client_service_trackers')
            ->where('client_id', (string) $link->client_id)
            ->where('service_id', (string) $link->service_id)
            ->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $brief = array_merge($this->defaultWebsiteBrief(), is_array($data['brief'] ?? null) ? $data['brief'] : []);

        if (!empty($brief['is_locked']) || ($brief['status'] ?? '') === 'final') {
            return response()->json(['ok' => false, 'message' => 'Brief sudah final dan sedang masuk proses pengerjaan. Hubungi tim HVM Digital bila ada kebutuhan perubahan mendesak.'], 403);
        }

        $wasSubmitted = ($brief['status'] ?? 'draft') === 'submitted';
        $allowedStyles = ['Minimalis', 'Elegan', 'Modern', 'Korporat', 'Bold', 'Ramah / Hangat'];
        foreach (['brand_name', 'color_primary', 'color_secondary', 'style', 'ref_url_1', 'ref_url_2', 'summary', 'notes', 'whatsapp', 'email', 'address', 'social_url'] as $k) {
            if (!$request->has($k)) continue;
            $rawVal = (string) $request->input($k, '');
            // Strip HTML/PHP tags and null bytes to block XSS & script payloads
            $cleanVal = trim(strip_tags(str_replace("\0", '', $rawVal)));
            $cleanVal = mb_substr($cleanVal, 0, ($k === 'summary' || $k === 'notes') ? 2000 : 250);
            if ($k === 'color_primary' || $k === 'color_secondary') {
                $cleanVal = preg_match('/^#[0-9a-fA-F]{6}$/', $cleanVal) ? strtoupper($cleanVal) : ($k === 'color_primary' ? '#0A0E12' : '#B8F83B');
            } elseif ($k === 'style') {
                $cleanVal = in_array($cleanVal, $allowedStyles, true) ? $cleanVal : 'Minimalis';
            } elseif ($k === 'email') {
                $cleanVal = ($cleanVal !== '' && filter_var($cleanVal, FILTER_VALIDATE_EMAIL)) ? $cleanVal : '';
            } elseif (in_array($k, ['ref_url_1', 'ref_url_2', 'social_url'], true)) {
                if ($cleanVal !== '' && !preg_match('/^https?:\/\//i', $cleanVal)) {
                    $cleanVal = '';
                }
                if ($cleanVal !== '' && !filter_var($cleanVal, FILTER_VALIDATE_URL)) {
                    $cleanVal = '';
                }
            } elseif ($k === 'whatsapp') {
                $cleanVal = preg_replace('/[^0-9+\-\s()]/', '', $cleanVal) ?? '';
            }
            $brief[$k] = $cleanVal;
        }
        $brief['cloud_folder_id'] = $brief['cloud_folder_id'] ?: $this->ensureClientBriefCloudFolder((string) $client->company_name);
        $nowStr = now()->format('Y-m-d H:i:s');
        $brief['updated_at'] = $nowStr;
        $brief['updated_by'] = 'Client (Report)';

        if ($wasSubmitted) {
            $brief['edit_count'] = 1;
            $brief['status'] = 'final';
            $brief['is_locked'] = true;
            $msg = 'Koreksi final brief berhasil disimpan. Tim HVM Digital segera memulai pengerjaan (estimasi 7–14 hari kerja, maks 20 hari kerja).';
            $notifAction = 'Mengirim Koreksi Final Brief';
        } else {
            $brief['status'] = 'submitted';
            $brief['submitted_at'] = $nowStr;
            $brief['edit_count'] = 0;
            $brief['is_locked'] = false;
            $msg = 'Brief website berhasil dikirim! Anda masih memiliki 1× kesempatan koreksi bila ada typo atau salah unggah dokumen.';
            $notifAction = 'Mengirim Brief';
        }

        $data['brief'] = $brief;
        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => (string) $link->client_id, 'service_id' => (string) $link->service_id],
            ['tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'updated_by' => 'Client (Report)', 'updated_at' => now()]
        );

        SuperAdminNotifier::notify((string) $client->company_name, 'Brief Website', $notifAction, (string) $client->company_name, (string) $client->client_id);

        return response()->json(['ok' => true, 'message' => $msg, 'brief' => $brief]);
    }

    public function uploadReportWebsiteBriefFile(Request $request): JsonResponse
    {
        [$link, $client, $err] = $this->resolveActiveReportLink(trim((string) $request->input('token', '')));
        if ($err) return $err;

        $row = DB::table('client_service_trackers')
            ->where('client_id', (string) $link->client_id)
            ->where('service_id', (string) $link->service_id)
            ->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $brief = is_array($data['brief'] ?? null) ? $data['brief'] : [];
        if (!empty($brief['is_locked']) || ($brief['status'] ?? '') === 'final') {
            return response()->json(['ok' => false, 'message' => 'Brief sudah final dan terkunci.'], 403);
        }

        return $this->storeBriefFileToCloud(
            $request,
            (string) $link->client_id,
            (string) $link->service_id,
            (string) $client->company_name,
            (string) $request->input('kind', 'other'),
            'Client (Report)'
        );
    }

    public function deleteReportWebsiteBriefFile(Request $request): JsonResponse
    {
        [$link, $client, $err] = $this->resolveActiveReportLink(trim((string) $request->input('token', '')));
        if ($err) return $err;

        $row = DB::table('client_service_trackers')
            ->where('client_id', (string) $link->client_id)
            ->where('service_id', (string) $link->service_id)
            ->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $brief = is_array($data['brief'] ?? null) ? $data['brief'] : [];
        if (!empty($brief['is_locked']) || ($brief['status'] ?? '') === 'final') {
            return response()->json(['ok' => false, 'message' => 'Brief sudah final dan terkunci.'], 403);
        }

        return $this->removeBriefFileFromCloud(
            (string) $link->client_id,
            (string) $link->service_id,
            (int) $request->input('drive_id', 0),
            'Client (Report)'
        );
    }

    public function uploadInternalBriefFile(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403);
        $client = Client::where('client_id', $clientId)->firstOrFail();
        $actor = (string) ($request->session()->get('admin_name') ?: $request->session()->get('admin') ?: 'HVM Team');
        return $this->storeBriefFileToCloud($request, $clientId, $serviceId, (string) $client->company_name, (string) $request->input('kind', 'other'), $actor);
    }

    public function deleteInternalBriefFile(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403);
        $actor = (string) ($request->session()->get('admin_name') ?: $request->session()->get('admin') ?: 'HVM Team');
        return $this->removeBriefFileFromCloud($clientId, $serviceId, (int) $request->input('drive_id', 0), $actor);
    }

    public function toggleInternalBriefLock(Request $request, string $clientId, string $serviceId): JsonResponse
    {
        if (!Team::canAccessClient($request, $clientId)) abort(403);
        $row = DB::table('client_service_trackers')->where('client_id', $clientId)->where('service_id', $serviceId)->first();
        $data = $row && !empty($row->tracker_data) ? (json_decode((string) $row->tracker_data, true) ?: []) : [];
        $brief = array_merge($this->defaultWebsiteBrief(), is_array($data['brief'] ?? null) ? $data['brief'] : []);

        $action = (string) $request->input('action', 'unlock');
        if ($action === 'lock') {
            $brief['status'] = 'final';
            $brief['is_locked'] = true;
            $brief['edit_count'] = 1;
        } else {
            $brief['status'] = 'submitted';
            $brief['is_locked'] = false;
            $brief['edit_count'] = 0;
        }
        $brief['updated_at'] = now()->format('Y-m-d H:i:s');
        $brief['updated_by'] = (string) ($request->session()->get('admin_name') ?: $request->session()->get('admin') ?: 'HVM Team');
        $data['brief'] = $brief;

        DB::table('client_service_trackers')->updateOrInsert(
            ['client_id' => $clientId, 'service_id' => $serviceId],
            ['tracker_data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'updated_by' => $brief['updated_by'], 'updated_at' => now()]
        );

        return response()->json(['ok' => true, 'brief' => $brief]);
    }
}
