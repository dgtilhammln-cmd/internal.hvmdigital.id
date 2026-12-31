@extends('layouts.app')

@section('title', ($item ? 'Edit Konten' : 'Tambah Konten') . ' — ' . $client->company_name)

@push('styles')
<style>
    .sc-page-wrap { max-width: 1120px; margin: 0 auto; }
    .sc-crumb { display:flex; align-items:center; gap:8px; flex-wrap:wrap; font-size:0.78rem; color:var(--text-muted); margin-bottom:14px; }
    .sc-crumb a { color:var(--text-muted); text-decoration:none; font-weight:600; }
    .sc-crumb a:hover { color:var(--text); }
    .sc-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:18px 20px; margin-bottom:16px; }
    .sc-head-bar { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .sc-title { margin:0; font-size:1.15rem; font-weight:800; color:var(--text); }
    .sc-sub { font-size:0.76rem; color:var(--text-muted); margin-top:3px; }
    .sc-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .sc-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:11px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-family:inherit; font-size:0.78rem; font-weight:700; cursor:pointer; text-decoration:none; }
    .sc-btn:hover { border-color:var(--card-border-h); }
    .sc-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:var(--lime-solid); }
    .sc-btn.danger { color:#f87171; border-color:rgba(248,113,113,0.35); }
    .sc-grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .sc-lbl { display:block; font-size:0.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--text-muted); margin-bottom:5px; }
    .sc-inp { width:100%; box-sizing:border-box; padding:9px 12px; border-radius:11px; border:1px solid var(--input-border); background:var(--input-bg); color:var(--text); font-family:inherit; font-size:0.82rem; outline:none; }
    .sc-inp:focus { border-color:var(--lime-solid); }
    .sc-tot-strip { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:8px; margin-bottom:14px; }
    .sc-tot-box { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:12px; padding:9px 11px; }
    .sc-tot-k { font-size:0.64rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; }
    .sc-tot-v { font-size:1.05rem; font-weight:800; color:var(--text); margin-top:2px; }
    .sc-plat-grid { display:grid; grid-template-columns:1fr; gap:14px; }
    .sc-plat-card { display:flex; gap:16px; align-items:stretch; background:var(--pill-bg); border:1px solid var(--card-border); border-radius:16px; padding:14px; }
    .sc-plat-media { width:156px; min-height:245px; border-radius:13px; background:#0b0c0f; border:1px solid var(--card-border); overflow:hidden; flex-shrink:0; position:relative; display:flex; align-items:center; justify-content:center; }
    .sc-plat-media img { width:100%; height:100%; object-fit:cover; display:block; }
    .sc-plat-media iframe { width:100%; height:100%; min-height:245px; border:0; display:block; background:#000; }
    .sc-plat-play-ov { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px; background:rgba(0,0,0,0.34); color:#fff; cursor:pointer; border:0; width:100%; height:100%; font-family:inherit; font-size:0.72rem; font-weight:700; }
    .sc-plat-play-ov:hover { background:rgba(0,0,0,0.48); }
    .sc-plat-play-circle { width:40px; height:40px; border-radius:50%; background:rgba(17,24,39,0.82); border:1px solid rgba(255,255,255,0.25); display:flex; align-items:center; justify-content:center; font-size:14px; }
    .sc-plat-main { flex:1; min-width:0; display:flex; flex-direction:column; justify-content:center; }
    .sc-plat-head { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px; flex-wrap:wrap; }
    .sc-plat-title { display:flex; align-items:center; gap:8px; font-size:0.9rem; font-weight:800; color:var(--text); }
    .sc-met-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:8px; margin-top:10px; }
    .sc-plat-status { font-size:0.7rem; font-weight:700; margin-top:6px; display:none; }
    @media (max-width: 768px) {
        .sc-card { padding:14px; border-radius:16px; }
        .sc-grid-2 { grid-template-columns:1fr; }
        .sc-tot-strip { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .sc-plat-card { flex-direction:column; }
        .sc-plat-media { width:170px; height:270px; margin:0 auto; }
        .sc-met-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .sc-head-bar { align-items:stretch; }
        .sc-actions { width:100%; justify-content:flex-end; }
    }
</style>
@endpush

@section('content')
@php
    $isEdit = is_array($item);
    $itemId = $isEdit ? (string) ($item['id'] ?? '') : '';
    $lu = $isEdit && is_array($item['live_urls'] ?? null) ? $item['live_urls'] : [];
    $legacyUrl = $isEdit ? (string) ($item['live_url'] ?? '') : '';
    $thumbsAll = $isEdit && is_array($item['thumbnails'] ?? null) ? $item['thumbnails'] : [];
    $pmAll = $isEdit && is_array($item['platform_metrics'] ?? null) ? $item['platform_metrics'] : [];
    $legacyMet = $isEdit && is_array($item['metrics'] ?? null) ? $item['metrics'] : [];

    $platConfigs = [
        'youtube_shorts' => ['name' => 'YouTube Shorts', 'icon' => 'fa-brands fa-youtube', 'color' => '#ef4444', 'ph' => 'https://youtube.com/shorts/...', 'rx' => '/youtu\.?be/i'],
        'ig_reels'       => ['name' => 'IG Reels', 'icon' => 'fa-brands fa-instagram', 'color' => '#f97316', 'ph' => 'https://www.instagram.com/reel/...', 'rx' => '/instagram\.com/i'],
        'tiktok'         => ['name' => 'TikTok', 'icon' => 'fa-brands fa-tiktok', 'color' => '#ec4899', 'ph' => 'https://www.tiktok.com/@.../video/...', 'rx' => '/tiktok\.com/i'],
        'threads'        => ['name' => 'Threads', 'icon' => 'fa-brands fa-threads', 'color' => 'var(--text)', 'ph' => 'https://www.threads.net/@.../post/...', 'rx' => '/threads\.(net|com)/i'],
        'facebook'       => ['name' => 'Facebook', 'icon' => 'fa-brands fa-facebook', 'color' => '#3b82f6', 'ph' => 'https://www.facebook.com/...', 'rx' => '/facebook\.com|fb\.watch/i'],
    ];

    $savedPic = $isEdit ? trim((string) ($item['pic'] ?? '')) : '';
    $teamNames = collect($teamsList ?? [])->pluck('name')->all();
    $isPicInTeams = $savedPic !== '' && in_array($savedPic, $teamNames, true);
    $isPicManual = $savedPic !== '' && !$isPicInTeams;

    $resolvedShortUrls = [];
    $resolvedThumbs = [];
    foreach ($lu as $rk => $ru) {
        $ru = trim((string) $ru);
        if ($ru === '' || !preg_match('/(vt\.tiktok\.com|vm\.tiktok\.com|instagram\.com\/share\/|facebook\.com\/|fb\.watch)/i', $ru)) {
            continue;
        }
        $isFb = stripos($ru, 'facebook.com/') !== false || stripos($ru, 'fb.watch') !== false;
        if ($isFb && !preg_match('/(facebook\.com\/share\/|fb\.watch|pfbid|story\.php)/i', $ru) && !empty($thumbsAll[$rk])) {
            continue;
        }
        $ck = sys_get_temp_dir() . '/hvm_rurl7_' . md5($ru) . '.json';
        if (is_file($ck) && (time() - filemtime($ck) < ($isFb ? 43200 : 86400 * 7))) {
            $cached = json_decode((string) @file_get_contents($ck), true);
            if (is_array($cached)) {
                if (!empty($cached['url'])) $resolvedShortUrls[$ru] = (string) $cached['url'];
                if (!empty($cached['thumb'])) $resolvedThumbs[$rk] = (string) $cached['thumb'];
                if (!empty($cached['url']) || !empty($cached['thumb'])) continue;
            }
        }
        if (function_exists('curl_init')) {
            $uas = $isFb
                ? ['facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)', 'WhatsApp/2.23.20.0', 'curl/8.0']
                : (stripos($ru, 'instagram.com/share/') !== false
                    ? ['curl/8.0']
                    : ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36']);
            $bestUrl = '';
            $bestThumb = '';
            foreach ($uas as $ua) {
                $ch = curl_init($ru);
                curl_setopt_array($ch, [
                    CURLOPT_HTTPGET        => true,
                    CURLOPT_RANGE          => ($isFb || stripos($ru, 'instagram.com/share/') !== false) ? '0-24576' : '0-1024',
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 6,
                    CURLOPT_TIMEOUT        => 4,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_USERAGENT      => $ua,
                ]);
                $body = (string) @curl_exec($ch);
                $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                curl_close($ch);

                if ($isFb) {
                    if ($body !== '') {
                        if (preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i', $body, $cm)
                            || preg_match('/<meta[^>]+property=["\']og:url["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $cm)) {
                            $canon = html_entity_decode(trim($cm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            if (stripos($canon, 'facebook.com/') !== false && !preg_match('~/(?:login(?:\.php)?|checkpoint|unsupportedbrowser|recover|share)(?:[/?#]|$)~i', $canon)) {
                                $bestUrl = $canon;
                            }
                        }
                        if ($bestThumb === '' && preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $im)) {
                            $bestThumb = html_entity_decode(trim($im[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        }
                    }
                    if ($bestUrl === '' && $final !== '' && !preg_match('~/(?:login(?:\.php)?|checkpoint|unsupportedbrowser|recover|share)(?:[/?#]|$)~i', $final)) {
                        $bestUrl = $final;
                    }
                    if ($bestUrl !== '') {
                        $bestUrl = preg_replace('~/(posts|videos|photos)/[^/?#]+/(\d{6,})(/?)~i', '/$1/$2$3', $bestUrl) ?? $bestUrl;
                        break;
                    }
                } else {
                    if ($final !== '' && $final !== $ru) {
                        $bestUrl = $final;
                        break;
                    }
                }
            }
            if ($bestUrl !== '' || $bestThumb !== '') {
                @file_put_contents($ck, json_encode(['url' => $bestUrl, 'thumb' => $bestThumb]));
                if ($bestUrl !== '') $resolvedShortUrls[$ru] = $bestUrl;
                if ($bestThumb !== '') $resolvedThumbs[$rk] = $bestThumb;
            }
        }
    }
@endphp

<div class="sc-page-wrap">
    <div class="sc-crumb">
        <a href="{{ route('clients.index') }}"><i class="fa-solid fa-users"></i> Clients</a>
        <span>/</span>
        <a href="{{ route('clients.detail', $client->client_id) }}">{{ $client->company_name }}</a>
        <span>/</span>
        <a href="{{ route('clients.tracker.page', [$client->client_id, $serviceId]) }}">Kalender Konten</a>
        <span>/</span>
        <span style="color:var(--text);font-weight:700;">{{ $isEdit ? 'Edit Konten' : 'Tambah Konten' }}</span>
    </div>

    <div class="sc-card">
        <div class="sc-head-bar">
            <div>
                <h1 class="sc-title">{{ $isEdit ? 'Edit Konten & Metrik Multi-Platform' : 'Tambah Konten Baru' }}</h1>
                <div class="sc-sub">{{ $client->company_name }} &bull; {{ $service['type'] ?? 'Social Media & Content Creator' }}</div>
            </div>
            <div class="sc-actions">
                <a href="{{ route('clients.tracker.page', [$client->client_id, $serviceId]) }}" class="sc-btn"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                @if($isEdit)
                    <button type="button" class="sc-btn danger" onclick="deleteContentPage()"><i class="fa-solid fa-trash"></i> Hapus</button>
                @endif
                <button type="button" id="scSavePageBtn" class="sc-btn prim" onclick="saveContentPage()"><i class="fa-solid fa-floppy-disk"></i> Simpan Konten</button>
            </div>
        </div>
    </div>

    <div class="sc-card">
        <div style="font-size:0.88rem;font-weight:800;margin-bottom:12px;"><i class="fa-regular fa-pen-to-square" style="color:var(--lime-solid);margin-right:6px;"></i> Detail &amp; Brief Konten</div>
        <div class="sc-grid-2">
            <div style="grid-column:1/-1;">
                <label class="sc-lbl" for="scTitle">Judul / Hook Utama *</label>
                <input type="text" id="scTitle" class="sc-inp" value="{{ $isEdit ? ($item['title'] ?? '') : '' }}" placeholder="Contoh: 5 Kesalahan Pilih Supplier Filter...">
            </div>
            <div>
                <label class="sc-lbl" for="scPlatform">Tipe Konten</label>
                @php
                    $curPlat = $isEdit ? ($item['platform'] ?? 'Video / Reels / Shorts') : 'Video / Reels / Shorts';
                    $typeOpts = ['Video / Reels / Shorts', 'Carousel', 'Single Post', 'Story', 'Infografis', 'Live / Podcast', 'Artikel / Thread'];
                    if (!in_array($curPlat, $typeOpts, true) && $curPlat !== '') {
                        array_unshift($typeOpts, $curPlat);
                    }
                @endphp
                <select id="scPlatform" class="sc-inp">
                    @foreach($typeOpts as $pOpt)
                        <option value="{{ $pOpt }}" {{ $curPlat === $pOpt ? 'selected' : '' }}>{{ $pOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sc-lbl" for="scPillar">Content Pillar</label>
                @php $curPil = $isEdit ? ($item['pillar'] ?? 'Edukasi') : 'Edukasi'; @endphp
                <select id="scPillar" class="sc-inp">
                    @foreach(['Edukasi', 'Soft Selling', 'Hard Selling', 'Behind the Scene', 'Testimoni', 'Trending / Hiburan'] as $pilOpt)
                        <option value="{{ $pilOpt }}" {{ $curPil === $pilOpt ? 'selected' : '' }}>{{ $pilOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sc-lbl" for="scStatus">Status Produksi</label>
                @php $curSt = $isEdit ? ($item['status'] ?? 'Ide') : 'Ide'; @endphp
                <select id="scStatus" class="sc-inp">
                    @foreach(['Ide' => 'Ide', 'Script' => 'Script / Brief', 'Produksi' => 'Produksi / Desain', 'Revisi' => 'Revisi', 'Siap Tayang' => 'Siap Tayang', 'Published' => 'Published'] as $stVal => $stLbl)
                        <option value="{{ $stVal }}" {{ $curSt === $stVal ? 'selected' : '' }}>{{ $stLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sc-lbl" for="scPicSelect">PIC Produksi</label>
                <select id="scPicSelect" class="sc-inp" onchange="togglePicManual(this)">
                    <option value="">-- Pilih PIC Tim --</option>
                    @foreach(($teamsList ?? []) as $tm)
                        <option value="{{ $tm->name }}" {{ $savedPic === $tm->name ? 'selected' : '' }}>{{ $tm->name }}</option>
                    @endforeach
                    <option value="__manual__" {{ $isPicManual ? 'selected' : '' }}>+ Input Manual...</option>
                </select>
                <input type="text" id="scPic" class="sc-inp" value="{{ $isPicManual ? $savedPic : '' }}" placeholder="Tulis nama PIC..." style="display:{{ $isPicManual ? 'block' : 'none' }};margin-top:6px;">
            </div>
            <div>
                <label class="sc-lbl" for="scProdDate">Tanggal Produksi</label>
                <input type="date" id="scProdDate" class="sc-inp" value="{{ $isEdit ? ($item['prod_date'] ?? '') : '' }}">
            </div>
            <div>
                <label class="sc-lbl" for="scPubDate">Tanggal Tayang (Publish)</label>
                <input type="date" id="scPubDate" class="sc-inp" value="{{ $isEdit ? ($item['publish_date'] ?? $defaultDate) : $defaultDate }}">
            </div>
            <div style="grid-column:1/-1;">
                <label class="sc-lbl" for="scScript">Script / Konsep Visual / Storyboard</label>
                <textarea id="scScript" class="sc-inp" rows="3" placeholder="Scene 1: Hook... Scene 2: Masalah... CTA...">{{ $isEdit ? ($item['script'] ?? '') : '' }}</textarea>
            </div>
            <div style="grid-column:1/-1;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                    <label class="sc-lbl" style="margin:0;" for="scCaption">Caption &amp; Hashtag</label>
                    <button type="button" class="sc-btn" style="padding:4px 10px;font-size:0.68rem;" onclick="copyCaption()"><i class="fa-regular fa-copy"></i> Copy Caption</button>
                </div>
                <textarea id="scCaption" class="sc-inp" rows="3" placeholder="Tulis caption dan hashtag...">{{ $isEdit ? ($item['caption'] ?? '') : '' }}</textarea>
            </div>
            <div>
                <label class="sc-lbl" for="scAssetUrl">Link Desain / Drive / Canva</label>
                <input type="text" id="scAssetUrl" class="sc-inp" value="{{ $isEdit ? ($item['asset_url'] ?? '') : '' }}" placeholder="https://drive.google.com/... / canva.com/...">
            </div>
            <div>
                <label class="sc-lbl" for="scCloudFile">Lampiran File HVM Cloud</label>
                @php $curCf = $isEdit ? (string) ($item['cloud_file_id'] ?? '') : ''; @endphp
                <select id="scCloudFile" class="sc-inp">
                    <option value="">-- Tanpa File Cloud --</option>
                    @foreach(($cloudFiles ?? []) as $cf)
                        <option value="{{ $cf->id }}" {{ $curCf === (string) $cf->id ? 'selected' : '' }}>{{ $cf->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="sc-card">
        <div class="sc-head-bar" style="margin-bottom:12px;">
            <div>
                <div style="font-size:0.88rem;font-weight:800;"><i class="fa-solid fa-chart-line" style="color:var(--lime-solid);margin-right:6px;"></i> Link Postingan &amp; Tarik Metrik per Sosmed</div>
                <div class="sc-sub">Setiap platform punya URL &amp; metrik terpisah; total keseluruhan dihitung otomatis.</div>
            </div>
            <button type="button" id="btnFetchAll" class="sc-btn" onclick="fetchAllPlatforms()"><i class="fa-solid fa-wand-magic-sparkles"></i> Tarik Semua Metrik</button>
        </div>

        <div class="sc-tot-strip">
            <div class="sc-tot-box"><div class="sc-tot-k">Total Views</div><div class="sc-tot-v" id="totViews">0</div></div>
            <div class="sc-tot-box"><div class="sc-tot-k">ER by Views</div><div class="sc-tot-v" id="totEr" style="color:#4ade80;">0%</div></div>
            <div class="sc-tot-box"><div class="sc-tot-k">Total Likes</div><div class="sc-tot-v" id="totLikes">0</div></div>
            <div class="sc-tot-box"><div class="sc-tot-k">Comments</div><div class="sc-tot-v" id="totComments">0</div></div>
            <div class="sc-tot-box"><div class="sc-tot-k">Shares</div><div class="sc-tot-v" id="totShares">0</div></div>
            <div class="sc-tot-box"><div class="sc-tot-k">Saves</div><div class="sc-tot-v" id="totSaves">0</div></div>
        </div>

        <div class="sc-plat-grid">
            @foreach($platConfigs as $pk => $pc)
                @php
                    $pUrl = (string) ($lu[$pk] ?? '');
                    if ($pUrl === '' && $legacyUrl !== '' && preg_match($pc['rx'], $legacyUrl)) {
                        $pUrl = $legacyUrl;
                    }
                    $pm = is_array($pmAll[$pk] ?? null) ? $pmAll[$pk] : [];
                    if (empty($pmAll) && $pUrl !== '' && !empty($legacyMet)) {
                        $pm = $legacyMet;
                    }
                    $pThumb = (string) ($thumbsAll[$pk] ?? '');
                    if ($pThumb === '' && !empty($resolvedThumbs[$pk])) {
                        $pThumb = (string) $resolvedThumbs[$pk];
                    }
                @endphp
                <div class="sc-plat-card" data-plat="{{ $pk }}">
                    <div class="sc-plat-media" id="media_{{ $pk }}">
                        <div id="preview_{{ $pk }}" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;position:relative;">
                            @if($pThumb)
                                <img src="{{ $pThumb }}" alt="Thumbnail {{ $pc['name'] }}">
                            @else
                                <i class="{{ $pc['icon'] }}" style="font-size:28px;color:{{ $pc['color'] }};opacity:0.45;"></i>
                            @endif
                            <a id="openlink_{{ $pk }}" href="{{ $pUrl ?: '#' }}" target="_blank" rel="noopener" style="display:{{ $pUrl ? 'inline-flex' : 'none' }};position:absolute;bottom:8px;right:8px;align-items:center;gap:4px;padding:4px 8px;border-radius:8px;background:rgba(15,23,42,0.78);color:#fff;font-size:0.65rem;font-weight:700;text-decoration:none;backdrop-filter:blur(4px);">
                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:0.6rem;"></i> Buka
                            </a>
                        </div>
                        <div id="embed_{{ $pk }}" style="display:none;width:100%;height:100%;"></div>
                    </div>
                    <div class="sc-plat-main">
                        <div class="sc-plat-head">
                            <div class="sc-plat-title"><i class="{{ $pc['icon'] }}" style="color:{{ $pc['color'] }};"></i> {{ $pc['name'] }}</div>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="sc-btn" style="padding:5px 10px;font-size:0.7rem;" onclick="fetchOnePlatform('{{ $pk }}', this)">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i> Tarik Metrik
                                </button>
                            </div>
                        </div>
                        <input type="url" id="url_{{ $pk }}" class="sc-inp" value="{{ $pUrl }}" placeholder="{{ $pc['ph'] }}" oninput="updateThumbFromUrl('{{ $pk }}')">
                        <input type="hidden" id="thumb_{{ $pk }}" value="{{ $pThumb }}">
                        <div class="sc-plat-status" id="st_{{ $pk }}"></div>
                        <div class="sc-met-grid">
                            <div><label class="sc-lbl">Views</label><input type="number" min="0" class="sc-inp pm-inp" id="m_{{ $pk }}_views" value="{{ (int) ($pm['views'] ?? 0) }}" oninput="recalcTotals()"></div>
                            <div><label class="sc-lbl">Likes</label><input type="number" min="0" class="sc-inp pm-inp" id="m_{{ $pk }}_likes" value="{{ (int) ($pm['likes'] ?? 0) }}" oninput="recalcTotals()"></div>
                            <div><label class="sc-lbl">Comments</label><input type="number" min="0" class="sc-inp pm-inp" id="m_{{ $pk }}_comments" value="{{ (int) ($pm['comments'] ?? 0) }}" oninput="recalcTotals()"></div>
                            <div><label class="sc-lbl">Shares</label><input type="number" min="0" class="sc-inp pm-inp" id="m_{{ $pk }}_shares" value="{{ (int) ($pm['shares'] ?? 0) }}" oninput="recalcTotals()"></div>
                            <div><label class="sc-lbl">Saves</label><input type="number" min="0" class="sc-inp pm-inp" id="m_{{ $pk }}_saves" value="{{ (int) ($pm['saves'] ?? 0) }}" oninput="recalcTotals()"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const scCsrf = '{{ csrf_token() }}';
    const scItemId = @json($itemId);
    const platKeys = ['youtube_shorts', 'ig_reels', 'tiktok', 'threads', 'facebook'];
    const metKeys = ['views', 'likes', 'comments', 'shares', 'saves'];

    function togglePicManual(sel) {
        const inp = document.getElementById('scPic');
        if (!inp) return;
        const isMan = sel && sel.value === '__manual__';
        inp.style.display = isMan ? 'block' : 'none';
        if (isMan) inp.focus();
    }

    function copyCaption() {
        const txt = document.getElementById('scCaption')?.value || '';
        if (!txt.trim()) return alert('Caption masih kosong.');
        navigator.clipboard?.writeText(txt);
    }

    function recalcTotals() {
        const sums = { views: 0, likes: 0, comments: 0, shares: 0, saves: 0 };
        platKeys.forEach(pk => {
            metKeys.forEach(mk => {
                sums[mk] += Number(document.getElementById(`m_${pk}_${mk}`)?.value || 0);
            });
        });
        const eng = sums.likes + sums.comments + sums.shares + sums.saves;
        const erPct = sums.views > 0 ? ((eng / sums.views) * 100).toFixed(2) : '0';
        document.getElementById('totViews').textContent = sums.views.toLocaleString('id-ID');
        document.getElementById('totEr').textContent = erPct + '%';
        document.getElementById('totLikes').textContent = sums.likes.toLocaleString('id-ID');
        document.getElementById('totComments').textContent = sums.comments.toLocaleString('id-ID');
        document.getElementById('totShares').textContent = sums.shares.toLocaleString('id-ID');
        document.getElementById('totSaves').textContent = sums.saves.toLocaleString('id-ID');
    }

    async function fetchOnePlatform(pk, btn) {
        const url = (document.getElementById(`url_${pk}`)?.value || '').trim();
        const stEl = document.getElementById(`st_${pk}`);
        if (!url) {
            if (stEl) { stEl.style.display = 'block'; stEl.style.color = '#f87171'; stEl.textContent = 'Isi URL postingan terlebih dahulu.'; }
            return false;
        }
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menarik...'; }
        if (stEl) { stEl.style.display = 'block'; stEl.style.color = 'var(--text-muted)'; stEl.textContent = 'Mengambil metrik...'; }
        try {
            const res = await fetch({!! json_encode(route('clients.tracker.fetch_social_metrics', [$client->client_id, $serviceId], false)) !!}, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': scCsrf },
                body: JSON.stringify({ url })
            });
            const json = await res.json().catch(() => ({}));
            if (json.resolved_url) {
                RESOLVED_SHORT_URLS[url] = json.resolved_url;
            }
            if (json.thumbnail) {
                setThumb(pk, json.thumbnail);
            }
            syncEmbed(pk);
            if (!res.ok || !json.ok) {
                if (stEl) { stEl.style.color = '#f59e0b'; stEl.textContent = json.message || 'Gagal menarik metrik.'; }
                return false;
            }
            metKeys.forEach(mk => {
                if (json[mk] !== null && json[mk] !== undefined) {
                    const inp = document.getElementById(`m_${pk}_${mk}`);
                    if (inp) inp.value = json[mk];
                }
            });
            recalcTotals();
            platKeys.forEach(k => syncEmbed(k));
            if (stEl) { stEl.style.color = '#4ade80'; stEl.textContent = json.message || 'Metrik berhasil diperbarui.'; }
            return true;
        } catch (e) {
            if (stEl) { stEl.style.color = '#f87171'; stEl.textContent = 'Gagal terhubung ke server.'; }
            return false;
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    }

    function setThumb(pk, src) {
        const hid = document.getElementById(`thumb_${pk}`);
        const box = document.getElementById(`preview_${pk}`);
        if (hid) hid.value = src || '';
        if (box && src) {
            let img = box.querySelector('img');
            if (!img) {
                const ico = box.querySelector('i');
                if (ico) ico.remove();
                img = document.createElement('img');
                img.alt = 'Thumbnail';
                box.prepend(img);
            }
            img.src = src;
        }
    }

    const RESOLVED_SHORT_URLS = @json($resolvedShortUrls);
    function resolveEmbedUrl(url) {
        const u = RESOLVED_SHORT_URLS[url] || url;
        const ytM = u.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([A-Za-z0-9_-]{6,})/);
        if (ytM && ytM[1]) return `https://www.youtube.com/embed/${ytM[1]}`;
        const ttM = u.match(/tiktok\.com\/.*\/(?:video|photo)\/(\d+)/);
        if (ttM && ttM[1]) return `https://www.tiktok.com/embed/v2/${ttM[1]}`;
        const igM = u.match(/instagram\.com\/(?:p|reel|reels|tv)\/([A-Za-z0-9_-]+)/);
        if (igM && igM[1]) return `https://www.instagram.com/${igM[0].includes('/p/') ? 'p' : 'reel'}/${igM[1]}/embed/`;
        if (/facebook\.com\//i.test(u)) {
            if (/\/(?:login(?:\.php)?|checkpoint|unsupportedbrowser|recover|share)(?:[/?#]|$)/i.test(u)) return '';
            let fbUrl = u.replace(/\/(posts|videos|photos)\/[^/?#]+\/(\d{6,})(\/?)/i, '/$1/$2$3');
            try {
                const parsed = new URL(fbUrl);
                ['mibextid', 'rdid', 'share_url', '__tn__', '__cft__[0]'].forEach(k => parsed.searchParams.delete(k));
                fbUrl = parsed.toString();
            } catch (_) {}
            const stM = fbUrl.match(/story\.php\?[^#]*story_fbid=([^&]+)&[^#]*id=([^&]+)/i);
            if (stM) fbUrl = `https://www.facebook.com/permalink.php?story_fbid=${stM[1]}&id=${stM[2]}`;
            const isVid = /(\/reel\/|\/reels\/|\/videos\/|\/watch)/i.test(fbUrl);
            return `https://www.facebook.com/plugins/${isVid ? 'video.php' : 'post.php'}?href=${encodeURIComponent(fbUrl)}&show_text=false&width=350`;
        }
        return '';
    }

    function syncEmbed(pk) {
        const url = (document.getElementById(`url_${pk}`)?.value || '').trim();
        const embBox = document.getElementById(`embed_${pk}`);
        const prevBox = document.getElementById(`preview_${pk}`);
        const openBtn = document.getElementById(`openlink_${pk}`);
        if (openBtn) {
            openBtn.href = url || '#';
            openBtn.style.display = url ? 'inline-flex' : 'none';
        }
        if (!embBox || !prevBox) return;
        const embedSrc = resolveEmbedUrl(url);
        if (embedSrc) {
            if (embBox.getAttribute('data-src') !== embedSrc) {
                embBox.setAttribute('data-src', embedSrc);
                embBox.innerHTML = `<iframe src="${embedSrc}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe>`;
            }
            prevBox.style.display = 'none';
            embBox.style.display = 'block';
        } else {
            embBox.removeAttribute('data-src');
            embBox.style.display = 'none';
            embBox.innerHTML = '';
            prevBox.style.display = 'flex';
        }
    }

    function updateThumbFromUrl(pk) {
        const url = (document.getElementById(`url_${pk}`)?.value || '').trim();
        const m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([A-Za-z0-9_-]{6,})/);
        if (m && m[1]) setThumb(pk, `https://i.ytimg.com/vi/${m[1]}/hqdefault.jpg`);
        syncEmbed(pk);
    }

    async function fetchAllPlatforms() {
        const btn = document.getElementById('btnFetchAll');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menarik...';
        for (const pk of platKeys) {
            if ((document.getElementById(`url_${pk}`)?.value || '').trim()) {
                await fetchOnePlatform(pk, null);
            }
        }
        btn.disabled = false;
        btn.innerHTML = orig;
    }

    async function saveContentPage() {
        const title = (document.getElementById('scTitle')?.value || '').trim();
        if (!title) return alert('Judul / Hook konten wajib diisi!');
        const btn = document.getElementById('scSavePageBtn');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

        const picSelVal = (document.getElementById('scPicSelect')?.value || '').trim();
        const picFinal = picSelVal === '__manual__' ? (document.getElementById('scPic')?.value || '').trim() : picSelVal;

        const live_urls = {};
        const thumbnails = {};
        const platform_metrics = {};
        platKeys.forEach(pk => {
            live_urls[pk] = (document.getElementById(`url_${pk}`)?.value || '').trim();
            thumbnails[pk] = (document.getElementById(`thumb_${pk}`)?.value || '').trim();
            platform_metrics[pk] = {};
            metKeys.forEach(mk => {
                platform_metrics[pk][mk] = Number(document.getElementById(`m_${pk}_${mk}`)?.value || 0);
            });
        });

        try {
            const res = await fetch({!! json_encode(route('clients.tracker.content.save', [$client->client_id, $serviceId], false)) !!}, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': scCsrf },
                body: JSON.stringify({
                    id: scItemId,
                    title,
                    platform: document.getElementById('scPlatform').value,
                    pillar: document.getElementById('scPillar').value,
                    status: document.getElementById('scStatus').value,
                    pic: picFinal,
                    prod_date: document.getElementById('scProdDate').value,
                    publish_date: document.getElementById('scPubDate').value,
                    script: document.getElementById('scScript').value,
                    caption: document.getElementById('scCaption').value,
                    asset_url: document.getElementById('scAssetUrl').value.trim(),
                    cloud_file_id: document.getElementById('scCloudFile').value || null,
                    live_urls,
                    thumbnails,
                    platform_metrics,
                })
            });
            const json = await res.json().catch(() => ({}));
            if (res.ok && json.ok) {
                window.location.href = json.redirect_url;
            } else {
                alert(json.message || 'Gagal menyimpan konten.');
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        } catch (e) {
            alert('Gagal terhubung ke server.');
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    }

    async function deleteContentPage() {
        if (!scItemId || !confirm('Hapus konten ini secara permanen?')) return;
        const url = {!! json_encode(route('clients.tracker.content.delete', [$client->client_id, $serviceId, '__CID__'], false)) !!}.replace('__CID__', encodeURIComponent(scItemId));
        const res = await fetch(url, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': scCsrf }
        });
        const json = await res.json().catch(() => ({}));
        if (res.ok && json.ok) window.location.href = json.redirect_url;
        else alert(json.message || 'Gagal menghapus konten.');
    }

    recalcTotals();
    platKeys.forEach(pk => syncEmbed(pk));
</script>
@endpush
