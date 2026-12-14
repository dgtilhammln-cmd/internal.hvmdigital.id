@extends('layouts.app')

@section('title', ($data->company_name ?? 'Client Detail') . ' | HVM Digital')

@push('styles')
<style>
.cd-crumb { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:14px; font-size:0.76rem; color:var(--text-muted); }
.cd-crumb a { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); text-decoration:none; font-weight:700; transition:0.15s; }
.cd-crumb a:hover { border-color:var(--lime-solid); }

.cd-hero { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:var(--card-shadow); display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px; }
.cd-hero-left { display:flex; align-items:center; gap:14px; min-width:0; flex:1; }
.cd-logo { width:56px; height:56px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:1.15rem; font-weight:800; color:var(--text); overflow:hidden; flex-shrink:0; }
.cd-logo img { width:100%; height:100%; object-fit:cover; }
.cd-title { font-size:1.3rem; font-weight:800; color:var(--text); line-height:1.2; word-break:break-word; }
.cd-sub { font-size:0.78rem; color:var(--text-muted); margin-top:4px; display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.cd-acts { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }

.cd-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 15px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.76rem; font-weight:700; text-decoration:none; cursor:pointer; font-family:inherit; transition:0.16s; }
.cd-btn:hover { border-color:var(--lime-solid); }
.cd-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

.cd-tabs { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding:4px; background:var(--card-bg); border:1px solid var(--card-border); border-radius:16px; margin-bottom:16px; }
.cd-tabs::-webkit-scrollbar { display:none; }
.cd-tab { padding:8px 14px; border-radius:12px; border:none; background:transparent; color:var(--text-muted); font-size:0.76rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; display:inline-flex; align-items:center; gap:6px; transition:0.15s; }
.cd-tab.active { background:var(--lime-solid); color:var(--lime-ink); font-weight:800; }

.cd-pane { display:none; }
.cd-pane.active { display:block; }

.cd-svc-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; }
.cd-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:18px; box-shadow:var(--card-shadow); }
.cd-svc-card { display:flex; flex-direction:column; gap:10px; padding:16px 18px; transition:border-color 0.18s; }
.cd-svc-card:hover { border-color:var(--card-border-h); }
.svc-head { display:flex; align-items:center; justify-content:space-between; gap:10px; }
.svc-head-l { display:flex; align-items:center; gap:9px; min-width:0; }
.svc-ico { width:32px; height:32px; border-radius:10px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:0.8rem; color:var(--text-muted); flex-shrink:0; }
.svc-name { font-size:0.95rem; font-weight:700; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.svc-head-r { display:flex; align-items:center; gap:8px; flex-shrink:0; }
.svc-pct { font-size:0.78rem; font-weight:800; color:var(--text); font-variant-numeric:tabular-nums; }
.svc-dot { width:7px; height:7px; border-radius:50%; display:inline-block; }
.svc-dot.on { background:#22c55e; }
.svc-dot.off { background:var(--text-dim); }
.svc-prog { height:3px; background:var(--divider); border-radius:999px; overflow:hidden; }
.svc-prog-fill { height:100%; background:var(--lime-solid); border-radius:999px; }
.svc-meta-line { display:flex; align-items:center; flex-wrap:wrap; gap:6px 12px; font-size:0.74rem; color:var(--text-muted); }
.svc-meta-line span { display:inline-flex; align-items:center; gap:5px; }
.svc-kw-row { display:flex; flex-wrap:wrap; gap:4px; }
.svc-kw-chip { padding:2px 8px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); font-size:0.68rem; color:var(--text-soft); }
.svc-foot { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:auto; padding-top:8px; border-top:1px solid var(--divider); }
.svc-acts { display:flex; align-items:center; gap:6px; }
.svc-link-btn { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.73rem; font-weight:700; text-decoration:none; transition:0.15s; }
.svc-link-btn:hover { border-color:var(--lime-solid); }
.svc-link-btn.main { background:var(--text); color:var(--bg); border-color:transparent; }

.cd-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:0.68rem; font-weight:800; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); }
.cd-pill.lime { background:rgba(161,255,90,0.16); border-color:rgba(161,255,90,0.35); color:#a1ff5a; }
html[data-theme="light"] .cd-pill.lime { background:#ecfccb; border-color:#bef264; color:#365314; }
.cd-pill.red { background:rgba(248,113,113,0.15); border-color:rgba(248,113,113,0.35); color:#f87171; }
html[data-theme="light"] .cd-pill.red { background:#fee2e2; border-color:#fecaca; color:#991b1b; }

.cd-kv-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:10px; }
.cd-kv { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:11px 13px; min-width:0; }
.cd-kv-lbl { font-size:0.64rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.cd-kv-val { font-size:0.84rem; font-weight:700; color:var(--text); margin-top:4px; word-break:break-word; }

.cd-table-wrap { overflow-x:auto; border:1px solid var(--card-border); border-radius:16px; }
.cd-table { width:100%; border-collapse:collapse; font-size:0.8rem; }
.cd-table th, .cd-table td { padding:10px 12px; text-align:left; border-bottom:1px solid var(--divider); }
.cd-table th { font-size:0.66rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); background:var(--pill-bg); }

@media (max-width:768px) {
    .cd-hero { padding:14px; border-radius:18px; }
    .cd-logo { width:46px; height:46px; }
    .cd-title { font-size:1.08rem; }
    .cd-svc-grid { grid-template-columns:1fr; gap:12px; }
    .cd-card { padding:14px; border-radius:18px; }
    .cd-acts { width:100%; }
    .cd-acts .cd-btn { flex:1; justify-content:center; padding:8px 10px; font-size:0.73rem; }
}
</style>
@endpush

@section('content')
@php
    $init = strtoupper(substr($data->company_name ?: 'CL', 0, 2));
    $waClean = preg_replace('/[^0-9]/', '', (string) ($data->whatsapp ?? ''));
    if (str_starts_with($waClean, '0')) $waClean = '62' . substr($waClean, 1);
@endphp

<div class="cd-crumb">
    <a href="{{ route('clients.index') }}"><i class="fa-solid fa-arrow-left"></i> Clients</a>
    <span>/</span>
    <span>#{{ $data->client_id }} &bull; {{ $data->company_name }}</span>
</div>

<div class="cd-hero">
    <div class="cd-hero-left">
        <div class="cd-logo">
            @if(!empty($data->logo_path))
                <img src="{{ $data->logo_path }}" alt="{{ $init }}">
            @else
                {{ $init }}
            @endif
        </div>
        <div style="min-width:0;">
            <div class="cd-title">{{ $data->company_name }}</div>
            <div class="cd-sub">
                <span>#{{ $data->client_id }}</span>
                @if(!empty($data->sector))<span>&bull; {{ $data->sector }}</span>@endif
                @if(!empty($data->pic_team))<span class="cd-pill"><i class="fa-solid fa-user-tie"></i> PIC: {{ $data->pic_team }}</span>@endif
                <span class="cd-pill {{ ($data->status ?? 'Active') === 'Active' ? 'lime' : '' }}">{{ $data->status ?? 'Active' }}</span>
            </div>
        </div>
    </div>
    <div class="cd-acts">
        @if($waClean)
            <a href="https://wa.me/{{ $waClean }}" target="_blank" class="cd-btn"><i class="fa-brands fa-whatsapp" style="color:#22c55e;"></i> WhatsApp</a>
        @endif
        <a href="{{ route('clients.index', ['q' => $data->company_name]) }}" class="cd-btn prim"><i class="fa-solid fa-pen"></i> Edit di Clients</a>
    </div>
</div>

<div class="cd-tabs" id="cdTabsBar">
    <button type="button" class="cd-tab active" onclick="switchCdTab('services', this)"><i class="fa-solid fa-layer-group"></i> Services &amp; Tracker ({{ count($services_data) }})</button>
    <button type="button" class="cd-tab" onclick="switchCdTab('info', this)"><i class="fa-solid fa-building"></i> Profile &amp; PIC</button>
    <button type="button" class="cd-tab" onclick="switchCdTab('vault', this)"><i class="fa-solid fa-shield-halved"></i> Vault</button>
    <button type="button" class="cd-tab" onclick="switchCdTab('resources', this)"><i class="fa-solid fa-link"></i> Resources</button>
    <button type="button" class="cd-tab" onclick="switchCdTab('legal', this)"><i class="fa-solid fa-file-contract"></i> Dokumen ({{ count($legal_docs) }})</button>
    <button type="button" class="cd-tab" onclick="switchCdTab('meetings', this)"><i class="fa-solid fa-calendar-check"></i> Meetings ({{ count($meetings) }})</button>
    @if($isSuper)
        <button type="button" class="cd-tab" onclick="switchCdTab('invoices', this)"><i class="fa-solid fa-file-invoice"></i> Invoices ({{ count($invoices) }})</button>
        <button type="button" class="cd-tab" onclick="switchCdTab('history', this)"><i class="fa-solid fa-clock-rotate-left"></i> Payment</button>
    @endif
</div>

<!-- TAB: SERVICES & TRACKER -->
<div id="cd_services" class="cd-pane active">
    @if(count($services_data))
        <div class="cd-svc-grid">
            @foreach($services_data as $sIdx => $s)
                @php
                    $svcId = $s['id'] ?? ('svc_' . $sIdx);
                    $svcType = $s['type'] ?? 'Service';
                    $svcLow = strtolower($svcType);
                    $svcIco = str_contains($svcLow, 'seo') ? 'fa-magnifying-glass-chart' : (str_contains($svcLow, 'web') ? 'fa-code' : (str_contains($svcLow, 'social') ? 'fa-hashtag' : (str_contains($svcLow, 'content') ? 'fa-clapperboard' : 'fa-layer-group')));
                    $trPct = (int) ($trackers_map[$svcId] ?? 0);
                    $kwRaw = trim((string) ($s['keywords'] ?? ''));
                    $notesRaw = trim((string) ($s['notes'] ?? ''));
                    $isSeo = str_contains($svcLow, 'seo');
                    $kwList = ($isSeo && ($kwRaw ?: $notesRaw)) ? array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $kwRaw ?: $notesRaw) ?: []))) : [];
                    $remDays = !empty($s['end']) ? (int) ceil((strtotime($s['end']) - time()) / 86400) : null;
                    $isActiveSvc = ($s['status'] ?? 'Active') === 'Active';
                    $startFmt = !empty($s['start']) ? date('d M Y', strtotime($s['start'])) : '-';
                    $endFmt = !empty($s['end']) ? date('d M Y', strtotime($s['end'])) : '-';
                @endphp
                <div class="cd-card cd-svc-card">
                    <div class="svc-head">
                        <div class="svc-head-l">
                            <div class="svc-ico"><i class="fa-solid {{ $svcIco }}"></i></div>
                            <div class="svc-name">{{ $svcType }}</div>
                        </div>
                        <div class="svc-head-r">
                            <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.7rem;font-weight:700;color:var(--text-muted);">
                                <span class="svc-dot {{ $isActiveSvc ? 'on' : 'off' }}"></span> {{ $s['status'] ?? 'Active' }}
                            </span>
                            <span class="svc-pct">{{ $trPct }}%</span>
                        </div>
                    </div>

                    <div class="svc-prog"><div class="svc-prog-fill" style="width:{{ $trPct }}%;"></div></div>

                    <div class="svc-meta-line">
                        <span><i class="fa-regular fa-calendar"></i> {{ $startFmt }} &ndash; {{ $endFmt }}</span>
                        @if($remDays !== null)
                            <span style="color:{{ $remDays < 0 ? '#f87171' : 'var(--text-muted)' }};font-weight:600;">
                                &bull; {{ $remDays < 0 ? 'Expired' : "Sisa {$remDays}h" }}
                            </span>
                        @endif
                        @if(!empty($s['price']))
                            <span>&bull; <strong style="color:var(--text);">Rp {{ $s['price'] }}</strong></span>
                        @endif
                    </div>

                    @if(count($kwList))
                        <div class="svc-kw-row">
                            @foreach(array_slice($kwList, 0, 4) as $kw)
                                <span class="svc-kw-chip">{{ $kw }}</span>
                            @endforeach
                            @if(count($kwList) > 4)
                                <span class="svc-kw-chip">+{{ count($kwList) - 4 }} lainnya</span>
                            @endif
                        </div>
                    @elseif($kwRaw !== '')
                        <div style="font-size:0.74rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $kwRaw }}</div>
                    @endif

                    <div class="svc-foot">
                        <span style="font-size:0.7rem;color:var(--text-muted);">
                            {{ count($kwList) ? count($kwList) . ' Keyword' : ($notesRaw ? 'Ada catatan' : 'Siap dikelola') }}
                        </span>
                        <div class="svc-acts">
                            <a href="{{ route('clients.tracker.report', [$data->client_id, $svcId]) }}" target="_blank" class="svc-link-btn" title="Download Report">
                                <i class="fa-solid fa-file-arrow-down"></i> Report
                            </a>
                            <a href="{{ route('clients.tracker.page', [$data->client_id, $svcId]) }}" class="svc-link-btn main">
                                Tracker <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="cd-card" style="text-align:center;color:var(--text-muted);padding:32px;">Belum ada rincian layanan.</div>
    @endif
</div>

<!-- TAB: PROFILE -->
<div id="cd_info" class="cd-pane">
    <div class="cd-card">
        <div class="cd-kv-grid">
            <div class="cd-kv"><div class="cd-kv-lbl">Nama PIC Klien</div><div class="cd-kv-val">{{ $data->pic_name ?: '-' }} ({{ $data->pic_position ?: '-' }})</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">PIC Tim HVM</div><div class="cd-kv-val">{{ $data->pic_team ?: '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">WhatsApp / Telepon</div><div class="cd-kv-val">{{ $data->whatsapp ?: '-' }} / {{ $data->phone ?: '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Email</div><div class="cd-kv-val">{{ $data->email ?: '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Kota</div><div class="cd-kv-val">{{ $data->city ?: '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Periode Kontrak Global</div><div class="cd-kv-val">{{ $data->contract_start ?: '-' }} s/d {{ $data->contract_end ?: '-' }}</div></div>
        </div>
        @if(!empty($data->address))
            <div class="cd-kv" style="margin-top:10px;"><div class="cd-kv-lbl">Alamat Lengkap</div><div class="cd-kv-val">{{ $data->address }}</div></div>
        @endif
        @if(!empty($data->notes))
            <div class="cd-kv" style="margin-top:10px;"><div class="cd-kv-lbl">Catatan Umum</div><div class="cd-kv-val" style="font-weight:500;">{{ $data->notes }}</div></div>
        @endif
    </div>
</div>

<!-- TAB: VAULT -->
<div id="cd_vault" class="cd-pane">
    <div class="cd-card">
        <div class="cd-kv-grid">
            <div class="cd-kv"><div class="cd-kv-lbl">Domain Registrar</div><div class="cd-kv-val">{{ $credentials_data['domain_registrar'] ?? '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Domain Expiry</div><div class="cd-kv-val">{{ $credentials_data['domain_expiry'] ?? '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Server IP</div><div class="cd-kv-val">{{ $credentials_data['server_ip'] ?? '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">cPanel Login</div><div class="cd-kv-val">{{ $credentials_data['cpanel_login'] ?? '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">WP-Admin Login</div><div class="cd-kv-val">{{ $credentials_data['wp_login'] ?? '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Instagram</div><div class="cd-kv-val">{{ $data->cred_instagram ?: '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">TikTok</div><div class="cd-kv-val">{{ $data->cred_tiktok ?: '-' }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">YouTube</div><div class="cd-kv-val">{{ $data->cred_youtube ?: '-' }}</div></div>
        </div>
    </div>
</div>

<!-- TAB: RESOURCES -->
<div id="cd_resources" class="cd-pane">
    <div class="cd-card">
        <div class="cd-kv-grid">
            @foreach([
                'Website' => $data->link_website,
                'Content Planner' => $data->link_planner,
                'Desain / Figma' => $data->link_design,
                'Social Media' => $data->link_social,
                'Google Drive' => $data->link_drive,
                'Artikel / Blog' => $data->link_artikel,
                'Thumbnail' => $data->link_thumbnail,
                'Link Lainnya' => $data->link_other,
            ] as $lbl => $url)
                <div class="cd-kv">
                    <div class="cd-kv-lbl">{{ $lbl }}</div>
                    <div class="cd-kv-val">
                        @if(!empty($url))
                            <a href="{{ $url }}" target="_blank" style="color:var(--text);text-decoration:underline;">{{ $url }}</a>
                        @else
                            <span style="color:var(--text-muted);">-</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- TAB: DOKUMEN -->
<div id="cd_legal" class="cd-pane">
    <div class="cd-card">
        @if(count($legal_docs))
            <div class="cd-kv-grid">
                @foreach($legal_docs as $doc)
                    <div class="cd-kv" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <div style="min-width:0;">
                            <div class="cd-kv-lbl">{{ $doc['type'] ?? 'Dokumen' }}</div>
                            <div class="cd-kv-val">{{ $doc['name'] ?? '-' }}</div>
                        </div>
                        @if(!empty($doc['url']))
                            <a href="{{ $doc['url'] }}" target="_blank" class="cd-btn" style="padding:6px 11px;font-size:0.72rem;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada dokumen legalitas.</div>
        @endif
    </div>
</div>

<!-- TAB: MEETINGS -->
<div id="cd_meetings" class="cd-pane">
    <div class="cd-card">
        @if(count($meetings))
            <div class="cd-table-wrap">
                <table class="cd-table">
                    <thead><tr><th>Tanggal</th><th>Judul</th><th>Mode / Lokasi</th></tr></thead>
                    <tbody>
                        @foreach($meetings as $m)
                            <tr>
                                <td>{{ $m->event_date ?? '-' }} {{ $m->time_start ?? '' }}</td>
                                <td><strong>{{ $m->title ?? 'Meeting' }}</strong></td>
                                <td>{{ $m->meeting_mode ?? '' }} {{ $m->location ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada riwayat meeting.</div>
        @endif
    </div>
</div>

@if($isSuper)
<!-- TAB: INVOICES -->
<div id="cd_invoices" class="cd-pane">
    <div class="cd-card">
        @if(count($invoices))
            <div class="cd-table-wrap">
                <table class="cd-table">
                    <thead><tr><th>No. Invoice</th><th>Layanan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($invoices as $inv)
                            <tr>
                                <td><strong>{{ $inv['inv_no'] ?? '-' }}</strong></td>
                                <td>{{ $inv['service_label'] ?? '-' }}</td>
                                <td>{{ $inv['inv_date'] ?? '-' }}</td>
                                <td><strong>Rp {{ number_format((float)($inv['total'] ?? 0), 0, ',', '.') }}</strong></td>
                                <td><span class="cd-pill">{{ $inv['status'] ?? '-' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada invoice.</div>
        @endif
    </div>
</div>

<!-- TAB: HISTORY -->
<div id="cd_history" class="cd-pane">
    <div class="cd-card">
        <div class="cd-kv-grid" style="margin-bottom:14px;">
            <div class="cd-kv"><div class="cd-kv-lbl">Total Semua Pembayaran</div><div class="cd-kv-val" style="font-size:1.1rem;">Rp {{ number_format($total_all, 0, ',', '.') }}</div></div>
            <div class="cd-kv"><div class="cd-kv-lbl">Dalam Periode Kontrak</div><div class="cd-kv-val" style="font-size:1.1rem;">Rp {{ number_format($period_total, 0, ',', '.') }}</div></div>
        </div>
        @if(count($history))
            <div class="cd-table-wrap">
                <table class="cd-table">
                    <thead><tr><th>Tanggal</th><th>Layanan</th><th>Tipe</th><th>Nominal</th></tr></thead>
                    <tbody>
                        @foreach($history as $h)
                            <tr>
                                <td>{{ $h['date'] }}</td>
                                <td>{{ $h['service'] }}</td>
                                <td>{{ $h['type'] }} ({{ $h['desc'] }})</td>
                                <td><strong>Rp {{ $h['amount'] }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada riwayat pembayaran.</div>
        @endif
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
function switchCdTab(name, btn) {
    document.querySelectorAll('.cd-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.cd-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('cd_' + name)?.classList.add('active');
    if (btn) btn.classList.add('active');
}
</script>
@endpush
