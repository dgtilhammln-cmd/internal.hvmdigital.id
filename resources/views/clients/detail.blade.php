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
.cd-kv { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:12px 14px; min-width:0; transition:border-color 0.16s, transform 0.16s, background 0.16s; position:relative; cursor:pointer; }
.cd-kv:hover { border-color:var(--lime-solid); transform:translateY(-1px); }
.cd-kv-head { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.cd-kv-lbl { display:inline-flex; align-items:center; gap:6px; font-size:0.64rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.cd-kv-ico { width:14px; height:14px; color:var(--lime-solid); flex-shrink:0; opacity:0.9; }
.cd-kv-copy { font-size:0.62rem; color:var(--text-muted); opacity:0; transition:opacity 0.15s; }
.cd-kv:hover .cd-kv-copy { opacity:1; }
.cd-kv-val { font-size:0.84rem; font-weight:700; color:var(--text); margin-top:5px; word-break:break-word; }

/* Inline Edit Modal */
.cd-modal-backdrop { position:fixed; inset:0; z-index:9990; background:rgba(0,0,0,0.68); backdrop-filter:blur(6px); display:none; align-items:center; justify-content:center; padding:14px; }
.cd-modal-backdrop.open { display:flex; }
.cd-modal { width:100%; max-width:740px; max-height:90vh; overflow-y:auto; background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px 22px; color:var(--text); box-shadow:0 24px 60px rgba(0,0,0,0.45); }
.cd-modal-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding-bottom:12px; margin-bottom:14px; border-bottom:1px solid var(--divider); }
.cd-modal-title { font-size:1rem; font-weight:800; display:flex; align-items:center; gap:8px; }
.cd-modal-close { width:32px; height:32px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); cursor:pointer; display:inline-flex; align-items:center; justify-content:center; }
.cd-form-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:10px; }
.cd-field { display:flex; flex-direction:column; gap:4px; }
.cd-field.full { grid-column:1 / -1; }
.cd-field label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.cd-inp { width:100%; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); border-radius:11px; padding:9px 11px; font-size:0.8rem; font-family:inherit; }
.cd-inp:focus { outline:none; border-color:var(--lime-solid); }
.cd-sec-sep { grid-column:1 / -1; font-size:0.68rem; font-weight:800; text-transform:uppercase; color:var(--lime-solid); letter-spacing:0.6px; margin-top:8px; padding-top:10px; border-top:1px solid var(--divider); }
.cd-modal-foot { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; padding-top:12px; border-top:1px solid var(--divider); }
@media (max-width:640px) { .cd-form-grid { grid-template-columns:1fr; } }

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
                @if(!empty($data->pic_team))
                    <span class="cd-pill" style="padding:3px 10px 3px 4px;cursor:pointer;" onclick="openEditClientModal()" title="PIC Tim HVM: {{ $data->pic_team }}">
                        @if(!empty($picTeamPhoto))
                            <img src="{{ $picTeamPhoto }}" alt="{{ $data->pic_team }}" style="width:20px;height:20px;border-radius:50%;object-fit:cover;border:1px solid var(--card-border);">
                        @else
                            <span style="width:20px;height:20px;border-radius:50%;background:var(--lime-solid);color:#09130a;font-size:0.62rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;">{{ strtoupper(substr($data->pic_team, 0, 1)) }}</span>
                        @endif
                        <span>{{ $data->pic_team }}</span>
                    </span>
                @endif
                <span class="cd-pill {{ ($data->status ?? 'Active') === 'Active' ? 'lime' : '' }}">{{ $data->status ?? 'Active' }}</span>
            </div>
        </div>
    </div>
    <div class="cd-acts">
        @if($waClean)
            <a href="https://wa.me/{{ $waClean }}" target="_blank" class="cd-btn"><i class="fa-brands fa-whatsapp" style="color:#22c55e;"></i> WhatsApp</a>
        @endif
        <button type="button" class="cd-btn prim" onclick="openEditClientModal()"><i class="fa-solid fa-pen"></i> Edit Client</button>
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
            <div class="cd-kv" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Nama PIC Klien</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->pic_name ?: '-' }} ({{ $data->pic_position ?: '-' }})</div>
            </div>
            <div class="cd-kv" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg> PIC Tim HVM</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->pic_team ?: '-' }}</div>
            </div>
            <div class="cd-kv" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg> WhatsApp / Telepon</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->whatsapp ?: '-' }} / {{ $data->phone ?: '-' }}</div>
            </div>
            <div class="cd-kv" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg> Email</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->email ?: '-' }}</div>
            </div>
            <div class="cd-kv" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg> Kota</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->city ?: '-' }}</div>
            </div>
            <div class="cd-kv" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg> Periode Kontrak Global</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->contract_start ?: '-' }} s/d {{ $data->contract_end ?: '-' }}</div>
            </div>
        </div>
        @if(!empty($data->address))
            <div class="cd-kv" style="margin-top:10px;" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg> Alamat Lengkap</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val">{{ $data->address }}</div>
            </div>
        @endif
        @if(!empty($data->notes))
            <div class="cd-kv" style="margin-top:10px;" onclick="copyKvVal(this)">
                <div class="cd-kv-head">
                    <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg> Catatan Umum</div>
                    <i class="fa-regular fa-copy cd-kv-copy"></i>
                </div>
                <div class="cd-kv-val" style="font-weight:500;">{{ $data->notes }}</div>
            </div>
        @endif
    </div>
</div>

<!-- TAB: VAULT -->
<div id="cd_vault" class="cd-pane">
    <div class="cd-card">
        <div class="cd-kv-grid">
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Domain Registrar</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $credentials_data['domain_registrar'] ?? '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="3" x2="21" y1="10" y2="10"/></svg> Domain Expiry</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $credentials_data['domain_expiry'] ?? '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/></svg> Server IP</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $credentials_data['server_ip'] ?? '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> cPanel Login</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $credentials_data['cpanel_login'] ?? '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21 2-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg> WP-Admin Login</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $credentials_data['wp_login'] ?? '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="20" x="2" y="2" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/></svg> Instagram</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $data->cred_instagram ?: '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg> TikTok</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $data->cred_tiktok ?: '-' }}</div></div>
            <div class="cd-kv" onclick="copyKvVal(this)"><div class="cd-kv-head"><div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/></svg> YouTube</div><i class="fa-regular fa-copy cd-kv-copy"></i></div><div class="cd-kv-val">{{ $data->cred_youtube ?: '-' }}</div></div>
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

<!-- INLINE EDIT CLIENT MODAL -->
<div id="cdEditModal" class="cd-modal-backdrop" onclick="if(event.target===this) closeEditClientModal()">
    <div class="cd-modal">
        <div class="cd-modal-head">
            <div class="cd-modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--lime-solid);"></i> Edit Client &bull; {{ $data->company_name }}</div>
            <button type="button" class="cd-modal-close" onclick="closeEditClientModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('clients.update', $data->client_id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_to" value="detail">
            @foreach($services_data as $sv)
                <input type="hidden" name="svc_id[]" value="{{ $sv['id'] ?? '' }}">
                <input type="hidden" name="svc_type[]" value="{{ $sv['type'] ?? '' }}">
                <input type="hidden" name="svc_start[]" value="{{ $sv['start'] ?? '' }}">
                <input type="hidden" name="svc_end[]" value="{{ $sv['end'] ?? '' }}">
                <input type="hidden" name="svc_status[]" value="{{ $sv['status'] ?? 'Active' }}">
                <input type="hidden" name="svc_price[]" value="{{ $sv['price'] ?? '' }}">
                <input type="hidden" name="svc_keywords[]" value="{{ $sv['keywords'] ?? '' }}">
                <input type="hidden" name="svc_notes[]" value="{{ $sv['notes'] ?? '' }}">
            @endforeach

            <div class="cd-form-grid">
                <div class="cd-field"><label>Nama Perusahaan</label><input class="cd-inp" name="company_name" value="{{ $data->company_name }}" required></div>
                <div class="cd-field"><label>Sektor / Industri</label><input class="cd-inp" name="sector" value="{{ $data->sector }}"></div>
                <div class="cd-field"><label>Status</label>
                    <select class="cd-inp" name="status">
                        @foreach(['Active','Paused','Completed','Inactive'] as $st)
                            <option value="{{ $st }}" {{ ($data->status ?? 'Active') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cd-field"><label>PIC Tim HVM</label>
                    <select class="cd-inp" name="pic_team">
                        <option value="">-- Pilih PIC Tim --</option>
                        @foreach(($teams ?? []) as $tm)
                            <option value="{{ $tm }}" {{ $data->pic_team === $tm ? 'selected' : '' }}>{{ $tm }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cd-field"><label>Nama PIC Klien</label><input class="cd-inp" name="pic_name" value="{{ $data->pic_name }}"></div>
                <div class="cd-field"><label>Jabatan PIC Klien</label><input class="cd-inp" name="pic_position" value="{{ $data->pic_position }}"></div>
                <div class="cd-field"><label>WhatsApp</label><input class="cd-inp" name="whatsapp" value="{{ $data->whatsapp }}"></div>
                <div class="cd-field"><label>Telepon</label><input class="cd-inp" name="phone" value="{{ $data->phone }}"></div>
                <div class="cd-field"><label>Email</label><input class="cd-inp" type="email" name="email" value="{{ $data->email }}"></div>
                <div class="cd-field"><label>Kota</label><input class="cd-inp" name="city" value="{{ $data->city }}"></div>
                <div class="cd-field full"><label>Alamat Lengkap</label><input class="cd-inp" name="address" value="{{ $data->address }}"></div>
                <div class="cd-field full"><label>Catatan Umum</label><textarea class="cd-inp" name="notes" rows="2">{{ $data->notes }}</textarea></div>
                <div class="cd-field full"><label>Update Logo Client (Opsional)</label><input class="cd-inp" type="file" name="logo" accept="image/*"></div>

                <div class="cd-sec-sep">Vault &amp; Credentials</div>
                <div class="cd-field"><label>Domain Registrar</label><input class="cd-inp" name="vault_domain" value="{{ $credentials_data['domain_registrar'] ?? '' }}"></div>
                <div class="cd-field"><label>Domain Expiry</label><input class="cd-inp" name="vault_expiry" value="{{ $credentials_data['domain_expiry'] ?? '' }}"></div>
                <div class="cd-field"><label>Server IP</label><input class="cd-inp" name="vault_server" value="{{ $credentials_data['server_ip'] ?? '' }}"></div>
                <div class="cd-field"><label>cPanel Login</label><input class="cd-inp" name="vault_cpanel" value="{{ $credentials_data['cpanel_login'] ?? '' }}"></div>
                <div class="cd-field"><label>WP-Admin Login</label><input class="cd-inp" name="vault_wp" value="{{ $credentials_data['wp_login'] ?? '' }}"></div>
                <div class="cd-field"><label>Instagram</label><input class="cd-inp" name="cred_instagram" value="{{ $data->cred_instagram }}"></div>
                <div class="cd-field"><label>TikTok</label><input class="cd-inp" name="cred_tiktok" value="{{ $data->cred_tiktok }}"></div>
                <div class="cd-field"><label>YouTube</label><input class="cd-inp" name="cred_youtube" value="{{ $data->cred_youtube }}"></div>

                <div class="cd-sec-sep">Resources &amp; Links</div>
                <div class="cd-field"><label>Website</label><input class="cd-inp" name="link_website" value="{{ $data->link_website }}"></div>
                <div class="cd-field"><label>Social Media</label><input class="cd-inp" name="link_social" value="{{ $data->link_social }}"></div>
                <div class="cd-field"><label>Google Drive</label><input class="cd-inp" name="link_drive" value="{{ $data->link_drive }}"></div>
                <div class="cd-field"><label>Content Planner</label><input class="cd-inp" name="link_planner" value="{{ $data->link_planner }}"></div>
                <div class="cd-field"><label>Design / Canva</label><input class="cd-inp" name="link_design" value="{{ $data->link_design }}"></div>
                <div class="cd-field"><label>Bank Artikel</label><input class="cd-inp" name="link_artikel" value="{{ $data->link_artikel }}"></div>
                <div class="cd-field"><label>Thumbnail</label><input class="cd-inp" name="link_thumbnail" value="{{ $data->link_thumbnail }}"></div>
                <div class="cd-field"><label>Link Lainnya</label><input class="cd-inp" name="link_other" value="{{ $data->link_other }}"></div>
            </div>

            <div class="cd-modal-foot">
                <button type="button" class="cd-btn" onclick="closeEditClientModal()">Batal</button>
                <button type="submit" class="cd-btn prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function switchCdTab(name, btn) {
    document.querySelectorAll('.cd-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.cd-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('cd_' + name)?.classList.add('active');
    if (btn) btn.classList.add('active');
}
function openEditClientModal() {
    document.getElementById('cdEditModal')?.classList.add('open');
}
function closeEditClientModal() {
    document.getElementById('cdEditModal')?.classList.remove('open');
}
function copyKvVal(el) {
    const valEl = el.querySelector('.cd-kv-val');
    const txt = (valEl?.textContent || '').trim();
    if (!txt || txt === '-') return;
    navigator.clipboard?.writeText(txt).then(() => {
        const ico = el.querySelector('.cd-kv-copy');
        if (!ico) return;
        ico.className = 'fa-solid fa-check cd-kv-copy';
        ico.style.opacity = '1';
        ico.style.color = 'var(--lime-solid)';
        setTimeout(() => {
            ico.className = 'fa-regular fa-copy cd-kv-copy';
            ico.style.opacity = '';
            ico.style.color = '';
        }, 1400);
    });
}
</script>
@endpush
