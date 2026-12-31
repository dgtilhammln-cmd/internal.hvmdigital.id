@extends('layouts.app')

@section('title', 'Prospects | HVM Digital')

@push('styles')
<style>
.mod-head { display:flex; justify-content:space-between; align-items:center; gap:14px; margin-bottom:18px; flex-wrap:wrap; }
.mod-head h1 { font-size:1.6rem; font-weight:700; color:var(--text); letter-spacing:-0.3px; }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.btn-prim { display:inline-flex; align-items:center; gap:7px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:9px 16px; font-size:0.78rem; font-weight:800; cursor:pointer; font-family:inherit; white-space:nowrap; }
.kpi-4 { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin-bottom:14px; }
.kpi-box { background:var(--card-bg); border:1px solid var(--card-border); border-radius:16px; padding:12px 14px; box-shadow:var(--card-shadow); display:flex; align-items:center; gap:10px; }
.kpi-ico { width:34px; height:34px; border-radius:10px; background:var(--lime-solid); color:var(--lime-ink); display:flex; align-items:center; justify-content:center; font-size:0.85rem; flex-shrink:0; }
.kpi-val { font-size:1.15rem; font-weight:800; color:var(--text); line-height:1.1; }
.kpi-lbl { font-size:0.62rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.4px; }

.lead-toolbar { display:flex; align-items:center; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.lead-search { flex:1; min-width:180px; position:relative; }
.lead-search i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:0.78rem; pointer-events:none; }
.lead-search input { width:100%; background:var(--card-bg); border:1px solid var(--card-border); border-radius:999px; padding:9px 14px 9px 33px; color:var(--text); font-size:0.8rem; font-family:inherit; outline:none; }
.stage-pills { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
.stage-pills::-webkit-scrollbar { display:none; }
.stage-pill { padding:7px 13px; border-radius:999px; border:1px solid var(--card-border); background:var(--card-bg); color:var(--text-muted); font-size:0.74rem; font-weight:700; text-decoration:none; white-space:nowrap; transition:0.15s; }
.stage-pill.active { background:#ffffff; color:#111318; border-color:transparent; font-weight:800; }
html[data-theme="light"] .stage-pill.active { background:#111318; color:#ffffff; }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 14px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; width:100%; }

.p-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
.lead-wrap { position:relative; min-width:0; transition:transform 0.2s; display:flex; flex-direction:column; }
.lead-wrap:hover { transform:translateY(-2px); }
.lead-notch-btn { position:absolute; top:2px; right:2px; width:42px; height:42px; border-radius:50%; border:1px solid var(--card-border); background:var(--card-solid); color:var(--text); display:inline-flex; align-items:center; justify-content:center; font-size:0.84rem; cursor:pointer; z-index:4; box-shadow:0 4px 12px rgba(0,0,0,0.22); transition:transform 0.15s, border-color 0.15s; }
.lead-notch-btn:hover { transform:scale(1.07); border-color:var(--lime-solid); }
.lead-shell { display:flex; flex-direction:column; flex:1; height:100%; cursor:pointer; filter:drop-shadow(0 8px 22px rgba(0,0,0,0.16)); }
.lead-tab-head {
    position:relative; width:calc(100% - 56px); background:var(--card-bg); border-radius:24px 24px 0 0;
    padding:16px 16px 6px; display:flex; align-items:center; gap:10px; min-height:60px;
}
.lead-tab-head::after {
    content:''; position:absolute; right:-24px; bottom:0; width:24px; height:24px;
    background:radial-gradient(circle at 100% 0, transparent 24px, var(--card-bg) 24.5px);
    pointer-events:none;
}
.lead-body {
    background:var(--card-bg); border-radius:0 24px 24px 24px; padding:10px 18px 18px;
    display:flex; flex-direction:column; gap:14px; min-width:0; flex:1; margin-top:-1px;
}
.lead-ava { width:46px; height:46px; border-radius:50%; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:0.92rem; color:var(--text); flex-shrink:0; }
.lead-title { font-size:1.12rem; font-weight:700; color:var(--text); line-height:1.22; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.lead-sub { font-size:0.75rem; color:var(--text-muted); margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.lead-bottom { display:flex; justify-content:space-between; align-items:flex-end; gap:10px; margin-top:auto; }
.lead-lbl { font-size:0.62rem; font-weight:700; color:var(--text-muted); margin-bottom:5px; }
.lead-pills { display:flex; gap:5px; flex-wrap:wrap; align-items:center; }
.lead-pill { background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); padding:4px 9px; border-radius:999px; font-size:0.66rem; font-weight:700; white-space:nowrap; text-decoration:none; display:inline-flex; align-items:center; gap:4px; }
.lead-pill-btn { width:26px; height:26px; border-radius:50%; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text-muted); display:inline-flex; align-items:center; justify-content:center; font-size:0.68rem; cursor:pointer; text-decoration:none; }
.lead-pill-btn.sync { width:auto; padding:0 9px; border-radius:999px; background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; font-size:0.64rem; gap:4px; }
.lead-pill-btn.del:hover { color:var(--neon-red); border-color:var(--neon-red); }
.lead-meter { text-align:right; flex-shrink:0; }
.lead-meter-lbl { font-size:0.66rem; font-weight:700; color:var(--text); margin-bottom:5px; white-space:nowrap; }
.dot-meter { display:inline-flex; gap:4px; justify-content:flex-end; background:var(--pill-bg); border:1px solid var(--card-border); border-radius:999px; padding:5px 8px; }
.dot-m { width:9px; height:9px; border-radius:50%; background:rgba(255,255,255,0.12); }
html[data-theme="light"] .dot-m { background:rgba(17,24,39,0.12); }

/* Neon Green Deal Card */
.lead-wrap.is-deal .lead-tab-head { background:var(--lime-solid); }
.lead-wrap.is-deal .lead-tab-head::after { background:radial-gradient(circle at 100% 0, transparent 24px, var(--lime-solid) 24.5px); }
.lead-wrap.is-deal .lead-body { background:var(--lime-solid); }
.lead-wrap.is-deal .lead-title,
.lead-wrap.is-deal .lead-meter-lbl { color:#0b1305; }
.lead-wrap.is-deal .lead-sub,
.lead-wrap.is-deal .lead-lbl { color:rgba(11,19,5,0.72); }
.lead-wrap.is-deal .lead-ava { background:rgba(11,19,5,0.14); border-color:rgba(11,19,5,0.18); color:#0b1305; }
.lead-wrap.is-deal .lead-pill { background:rgba(11,19,5,0.12); border-color:rgba(11,19,5,0.16); color:#0b1305; }
.lead-wrap.is-deal .lead-pill-btn { background:rgba(11,19,5,0.12); border-color:rgba(11,19,5,0.16); color:#0b1305; }
.lead-wrap.is-deal .lead-pill-btn.sync { background:#0b1305; color:var(--lime-solid); }
.lead-wrap.is-deal .dot-meter { background:rgba(11,19,5,0.14); border-color:rgba(11,19,5,0.18); }
.lead-wrap.is-deal .lead-notch-btn { background:#0b1305; color:var(--lime-solid); border-color:transparent; }

.lead-team-chip { display:inline-flex; align-items:center; gap:5px; padding:3px 9px 3px 4px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); font-size:0.65rem; font-weight:700; color:var(--text); max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.lead-team-chip img { width:18px; height:18px; border-radius:50%; object-fit:cover; flex-shrink:0; }
.lead-wrap.is-deal .lead-team-chip { background:rgba(11,19,5,0.14); border-color:rgba(11,19,5,0.18); color:#0b1305; }

/* Apple-style Team Filter Popover */
.team-dd-wrap { position:relative; flex-shrink:0; }
.team-dd-btn { display:inline-flex; align-items:center; gap:7px; padding:8px 13px; border-radius:999px; border:1px solid var(--card-border); background:var(--card-bg); color:var(--text); font-size:0.76rem; font-weight:700; font-family:inherit; cursor:pointer; white-space:nowrap; transition:border-color 0.15s; }
.team-dd-btn:hover, .team-dd-btn.active { border-color:var(--lime-solid); }
.team-dd-btn img { width:18px; height:18px; border-radius:50%; object-fit:cover; }
.team-dd-menu { position:absolute; top:calc(100% + 8px); left:0; min-width:210px; max-height:280px; overflow-y:auto; background:var(--card-solid); border:1px solid var(--card-border); border-radius:16px; padding:6px; box-shadow:0 16px 40px rgba(0,0,0,0.35); z-index:99; display:none; backdrop-filter:blur(12px); }
.team-dd-menu.open { display:block; }
.team-dd-opt { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:8px 10px; border-radius:11px; color:var(--text); font-size:0.76rem; font-weight:600; text-decoration:none; transition:background 0.12s; }
.team-dd-opt:hover { background:var(--pill-bg); }
.team-dd-opt.active { background:rgba(184,248,59,0.14); color:var(--lime-solid); font-weight:700; }
html[data-theme="light"] .team-dd-opt.active { background:#ecfccb; color:#365314; }
.team-dd-opt-l { display:flex; align-items:center; gap:8px; min-width:0; }
.team-dd-opt-l img { width:20px; height:20px; border-radius:50%; object-fit:cover; flex-shrink:0; }
@media (max-width:768px) {
    .lead-search { flex:1 1 100%; }
    .team-dd-menu { right:auto; left:0; }
}

.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:18px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:540px; max-height:90vh; overflow-y:auto; padding:24px; }
.m-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:10px; border-bottom:1px solid var(--divider); }
.f-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.f-grp { display:flex; flex-direction:column; gap:5px; }
.f-grp.full { grid-column:span 2; }
.f-grp label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }
@media(max-width:1180px) { .p-grid { grid-template-columns:repeat(2,1fr); } .kpi-4 { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) {
    .mod-head { display:none; }
    .p-grid { grid-template-columns:1fr; gap:12px; }
    .f-grid { grid-template-columns:1fr; }
    .f-grp.full { grid-column:span 1; }
    .kpi-4 { grid-template-columns:repeat(2,1fr); gap:8px; }
}
</style>
@endpush

@section('content')
<div class="mod-head">
    <div>
        <h1>Prospects Pipeline</h1>
        <p>Pantau prospek dari Prospecting hingga Deal &amp; sinkronisasi ke Client.</p>
    </div>
    <button type="button" class="btn-prim" onclick="openProspectModal()"><i class="fa-solid fa-plus"></i> Tambah Prospek</button>
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="kpi-4">
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-binoculars"></i></div><div><div class="kpi-val">{{ $totalProspects }}</div><div class="kpi-lbl">Total Prospek</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-comments"></i></div><div><div class="kpi-val">{{ $negotiating }}</div><div class="kpi-lbl">Follow Up / Nego</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-handshake"></i></div><div><div class="kpi-val">{{ $deals }}</div><div class="kpi-lbl">Deal</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-rotate"></i></div><div><div class="kpi-val">{{ $synced }}</div><div class="kpi-lbl">Synced</div></div></div>
</div>

<div class="lead-toolbar" style="flex-wrap:wrap;gap:8px;">
    <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
        <a href="{{ route('prospects.index', ['q' => $search, 'status' => $status, 'tier' => $tier, 'team' => $teamFilter]) }}" class="team-dd-btn {{ ($methodFilter ?? '') === '' ? 'active' : '' }}" style="text-decoration:none;padding:7px 13px;font-size:0.74rem;">Semua</a>
        <a href="{{ route('prospects.index', ['q' => $search, 'status' => $status, 'tier' => $tier, 'team' => $teamFilter, 'method' => 'sosmed']) }}" class="team-dd-btn {{ ($methodFilter ?? '') === 'sosmed' ? 'active' : '' }}" style="text-decoration:none;padding:7px 13px;font-size:0.74rem;"><i class="fa-solid fa-hashtag" style="font-size:0.68rem;"></i> Sosmed</a>
        <a href="{{ route('prospects.index', ['q' => $search, 'status' => $status, 'tier' => $tier, 'team' => $teamFilter, 'method' => 'non_sosmed']) }}" class="team-dd-btn {{ ($methodFilter ?? '') === 'non_sosmed' ? 'active' : '' }}" style="text-decoration:none;padding:7px 13px;font-size:0.74rem;"><i class="fa-solid fa-building" style="font-size:0.68rem;"></i> Non-Sosmed</a>
    </div>
    <form method="GET" action="{{ route('prospects.index') }}" class="lead-search">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="hidden" name="tier" value="{{ $tier }}">
        <input type="hidden" name="team" value="{{ $teamFilter }}">
        <input type="hidden" name="method" value="{{ $methodFilter ?? '' }}">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Cari perusahaan, PIC, domain..." value="{{ $search }}">
    </form>

    <div class="team-dd-wrap" id="teamDdWrap">
        @php $activeTeamPhoto = $teamFilter !== '' ? ($teamPhotos[$teamFilter] ?? null) : null; @endphp
        <button type="button" class="team-dd-btn {{ $teamFilter !== '' ? 'active' : '' }}" onclick="toggleTeamMenu(event)">
            @if($activeTeamPhoto)
                <img src="{{ $activeTeamPhoto }}" alt="{{ $teamFilter }}">
            @else
                <i class="fa-solid fa-users" style="font-size:0.72rem;color:var(--lime-solid);"></i>
            @endif
            <span>{{ $teamFilter !== '' ? $teamFilter : 'Semua Tim' }}</span>
            <i class="fa-solid fa-chevron-down" style="font-size:0.62rem;opacity:0.7;"></i>
        </button>
        <div class="team-dd-menu" id="teamDdMenu">
            <a href="{{ route('prospects.index', ['q' => $search, 'status' => $status, 'tier' => $tier]) }}" class="team-dd-opt {{ $teamFilter === '' ? 'active' : '' }}">
                <span class="team-dd-opt-l"><i class="fa-solid fa-layer-group" style="width:20px;text-align:center;"></i> Semua Tim</span>
                @if($teamFilter === '')<i class="fa-solid fa-check" style="font-size:0.7rem;"></i>@endif
            </a>
            @foreach($teams as $tm)
                @php
                    $tPh = !empty($tm->photo) ? ((str_starts_with($tm->photo, '/') || str_starts_with($tm->photo, 'http')) ? $tm->photo : '/uploads/teams/' . ltrim($tm->photo, '/')) : null;
                @endphp
                <a href="{{ route('prospects.index', ['q' => $search, 'status' => $status, 'tier' => $tier, 'team' => $tm->name]) }}" class="team-dd-opt {{ $teamFilter === $tm->name ? 'active' : '' }}">
                    <span class="team-dd-opt-l">
                        @if($tPh)
                            <img src="{{ $tPh }}" alt="{{ $tm->name }}">
                        @else
                            <span style="width:20px;height:20px;border-radius:50%;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.62rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">{{ strtoupper(substr($tm->name, 0, 1)) }}</span>
                        @endif
                        <span>{{ $tm->name }}</span>
                    </span>
                    @if($teamFilter === $tm->name)<i class="fa-solid fa-check" style="font-size:0.7rem;"></i>@endif
                </a>
            @endforeach
        </div>
    </div>

    <div class="stage-pills">
        <a href="{{ route('prospects.index', ['q' => $search, 'team' => $teamFilter]) }}" class="stage-pill {{ $status === '' ? 'active' : '' }}">All</a>
        @foreach(['Deal' => '🔥 Deal', 'Negotiation' => 'Negotiation', 'Follow Up' => 'Follow Up', 'Prospecting' => 'Prospecting', 'Lost' => 'Lost'] as $stVal => $stLbl)
            <a href="{{ route('prospects.index', ['status' => $stVal, 'q' => $search, 'team' => $teamFilter]) }}" class="stage-pill {{ $status === $stVal ? 'active' : '' }}">{{ $stLbl }}</a>
        @endforeach
    </div>
</div>

<div class="p-grid">
    @php $dotColors = ['#f87171','#fb923c','#facc15','#a3e635','#4ade80']; @endphp
    @forelse($prospects as $p)
        @php
            $waClean = preg_replace('/[^0-9]/', '', (string) $p->wa);
            if (str_starts_with($waClean, '0')) $waClean = '62' . substr($waClean, 1);
            $dots = match($p->status) {
                'Deal' => 5,
                'Negotiation' => 4,
                'Follow Up' => 3,
                'Prospecting' => 2,
                default => 1,
            };
            $stLabel = $p->status === 'Deal' ? '🔥 Deal' : $p->status;
            $isDeal = $p->status === 'Deal';
            $tmPhoto = $p->pic_team ? ($teamPhotos[$p->pic_team] ?? null) : null;
        @endphp
        <div class="lead-wrap {{ $isDeal ? 'is-deal' : '' }}">
            <a href="{{ route('prospects.detail', $p->id) }}" class="lead-notch-btn" title="Buka Detail Prospek" style="text-decoration:none;">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
            <div class="lead-shell" onclick="window.location.href='{{ route('prospects.detail', $p->id) }}'">
                <div class="lead-tab-head" style="justify-content:space-between;">
                    <div class="lead-ava" style="overflow:hidden;">
                        @if(!empty($p->social_avatar))
                            <img src="{{ $p->social_avatar }}" alt="{{ $p->company_name }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                        @else
                            {{ strtoupper(substr((string) ($p->pic ?: $p->company_name), 0, 2)) }}
                        @endif
                    </div>
                    @if(!empty($p->pic_team))
                        <span class="lead-team-chip" title="PIC Tim: {{ $p->pic_team }}">
                            @if($tmPhoto)
                                <img src="{{ $tmPhoto }}" alt="{{ $p->pic_team }}">
                            @else
                                <span style="width:18px;height:18px;border-radius:50%;background:{{ $isDeal ? '#0b1305' : 'var(--lime-solid)' }};color:{{ $isDeal ? 'var(--lime-solid)' : '#09130a' }};font-size:0.58rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">{{ strtoupper(substr($p->pic_team, 0, 1)) }}</span>
                            @endif
                            <span>{{ $p->pic_team }}</span>
                        </span>
                    @endif
                </div>
                <div class="lead-body">
                    <div style="min-width:0;">
                        <div class="lead-title">{{ $p->company_name }}</div>
                    @if(($p->source_method ?? 'non_sosmed') === 'sosmed')
                        <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;margin-top:4px;">
                            <span style="padding:2px 8px;border-radius:999px;font-size:0.62rem;font-weight:600;background:rgba(184,248,59,.18);color:var(--text);border:1px solid rgba(184,248,59,.35);">{{ ucfirst($p->social_platform ?: 'Sosmed') }}</span>
                            @if(!empty($p->social_stage))
                                <span style="padding:2px 8px;border-radius:999px;font-size:0.62rem;font-weight:500;background:var(--pill-bg);color:var(--text-muted);border:1px solid var(--card-border);">{{ $p->social_stage }}</span>
                            @endif
                            @if(!empty($p->social_post_url))
                                <a href="{{ $p->social_post_url }}" target="_blank" rel="noopener" onclick="event.stopPropagation()" style="font-size:0.64rem;font-weight:600;color:var(--lime-solid);text-decoration:none;">Post ↗</a>
                            @endif
                            @if((int)($p->social_likes ?? 0) > 0 || (int)($p->social_comments ?? 0) > 0)
                                <span style="font-size:0.62rem;color:var(--text-muted);font-weight:500;">♥ {{ number_format((int)($p->social_likes ?? 0), 0, ',', '.') }} · 💬 {{ number_format((int)($p->social_comments ?? 0), 0, ',', '.') }}</span>
                            @endif
                        </div>
                    @endif
                        <div class="lead-sub">{{ $p->pic ?: 'Tanpa PIC' }}{{ $p->jabatan ? ' (' . $p->jabatan . ')' : '' }}</div>
                    </div>

                    <div class="lead-bottom" onclick="event.stopPropagation()">
                        <div style="min-width:0;">
                            <div class="lead-lbl">Tier &amp; Aksi</div>
                            <div class="lead-pills">
                                <span class="lead-pill">{{ $p->tier ?: 'UMKM' }}</span>
                                @if($waClean)<a href="https://wa.me/{{ $waClean }}" target="_blank" class="lead-pill-btn" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>@endif
                                @if(!$p->is_synced)
                                    <form method="POST" action="{{ route('prospects.sync', $p->id) }}" style="display:contents;">
                                        @csrf
                                        <button type="submit" class="lead-pill-btn sync" title="Jadikan Client"><i class="fa-solid fa-user-check"></i> Sync</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('prospects.destroy', $p->id) }}" onsubmit="return confirm('Hapus prospek ini?')" style="display:contents;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="lead-pill-btn del" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="lead-meter">
                            <div class="lead-meter-lbl">{{ $stLabel }}</div>
                            <div class="dot-meter">
                                @for($di = 0; $di < 5; $di++)
                                    <span class="dot-m" style="{{ $di < $dots ? 'background:' . $dotColors[$di] : '' }}"></span>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted);">Belum ada prospek.</div>
    @endforelse
</div>

<div class="modal-overlay" id="prospectModal" onclick="if(event.target===this) document.getElementById('prospectModal').classList.remove('active')">
    <div class="modal-box">
        <div class="m-head">
            <h3 id="pmTitle">Tambah Prospek</h3>
            <button type="button" onclick="document.getElementById('prospectModal').classList.remove('active')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" id="prospectForm" action="{{ route('prospects.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="pmMethod" value="POST">
            <input type="hidden" name="source_method" id="pm_source_method" value="non_sosmed">
            <input type="hidden" name="social_avatar" id="pm_social_avatar" value="">
            <div style="display:flex;gap:6px;margin-bottom:14px;background:var(--pill-bg);padding:4px;border-radius:999px;border:1px solid var(--card-border);">
                <button type="button" id="pmBtnNonSosmed" onclick="setProspectSource('non_sosmed')" style="flex:1;padding:7px 12px;border-radius:999px;border:none;background:var(--lime-solid);color:var(--lime-ink);font-size:0.75rem;font-weight:600;cursor:pointer;font-family:inherit;"><i class="fa-solid fa-building"></i> Non-Sosmed</button>
                <button type="button" id="pmBtnSosmed" onclick="setProspectSource('sosmed')" style="flex:1;padding:7px 12px;border-radius:999px;border:none;background:transparent;color:var(--text-muted);font-size:0.75rem;font-weight:600;cursor:pointer;font-family:inherit;"><i class="fa-solid fa-hashtag"></i> Sosmed (Threads / FB / dll)</button>
            </div>
            <div id="pmSosmedBox" style="display:none;margin-bottom:14px;padding:12px;border-radius:14px;border:1px solid var(--card-border);background:var(--pill-bg);">
                <div class="f-grid">
                    <div class="f-grp full">
                        <label>Link Postingan Sumber (Auto-Tarik Data)</label>
                        <div style="display:flex;gap:6px;">
                            <input type="url" name="social_post_url" id="pm_social_url" class="f-inp" placeholder="https://www.threads.net/@user/post/...">
                            <button type="button" id="pmFetchBtn" onclick="fetchSocialProspect()" style="padding:0 13px;border-radius:10px;border:none;background:var(--lime-solid);color:var(--lime-ink);font-size:0.72rem;font-weight:600;cursor:pointer;white-space:nowrap;font-family:inherit;">Tarik Data</button>
                        </div>
                        <div id="pmFetchMsg" style="font-size:0.68rem;color:var(--text-muted);margin-top:4px;"></div>
                    </div>
                    <div class="f-grp">
                        <label>Platform</label>
                        <select name="social_platform" id="pm_social_platform" class="f-inp">
                            <option value="threads">Threads</option>
                            <option value="facebook">Facebook</option>
                            <option value="instagram">Instagram</option>
                            <option value="tiktok">TikTok</option>
                            <option value="linkedin">LinkedIn</option>
                            <option value="x">X / Twitter</option>
                        </select>
                    </div>
                    <div class="f-grp">
                        <label>Tahap Sosmed</label>
                        <select name="social_stage" id="pm_social_stage" class="f-inp">
                            <option value="Ditemukan">Ditemukan</option>
                            <option value="Sudah Komen">Sudah Komen</option>
                            <option value="Lanjut DM / WA">Lanjut DM / WA</option>
                        </select>
                    </div>
                    <div class="f-grp"><label>Username Akun</label><input type="text" name="social_username" id="pm_social_username" class="f-inp" placeholder="@username"></div>
                    <div class="f-grp"><label>Follow-up Berikutnya</label><input type="date" name="next_followup_date" id="pm_followup_date" class="f-inp"></div>
                    <div class="f-grp full"><label>Cuplikan Isi Postingan / Kebutuhan</label><textarea name="social_snippet" id="pm_social_snippet" class="f-inp" rows="2" placeholder="Otomatis terisi saat klik Tarik Data atau tempel manual..."></textarea></div>
                    <div class="f-grp full"><label>Screenshot Postingan (Opsional)</label><input type="file" name="social_screenshot" class="f-inp" accept="image/png,image/jpeg,image/webp"></div>
                </div>
            </div>
            <div class="f-grid">
                <div class="f-grp full"><label>Nama Perusahaan / Akun *</label><input type="text" name="company_name" id="pm_company" class="f-inp" required></div>
                <div class="f-grp"><label>PIC</label><input type="text" name="pic" id="pm_pic" class="f-inp"></div>
                <div class="f-grp"><label>Jabatan</label><input type="text" name="jabatan" id="pm_jabatan" class="f-inp"></div>
                <div class="f-grp"><label>WhatsApp</label><input type="text" name="wa" id="pm_wa" class="f-inp"></div>
                <div class="f-grp"><label>Domain / Website</label><input type="text" name="domain" id="pm_domain" class="f-inp"></div>
                <div class="f-grp"><label>Tier</label><select name="tier" id="pm_tier" class="f-inp"><option value="UMKM">UMKM</option><option value="Perusahaan Menengah">Perusahaan Menengah</option><option value="Korporasi">Korporasi</option><option value="Instansi / Pemerintah">Instansi / Pemerintah</option></select></div>
                <div class="f-grp"><label>Stage</label><select name="status" id="pm_status" class="f-inp"><option value="Prospecting">Prospecting</option><option value="Follow Up">Follow Up</option><option value="Negotiation">Negotiation</option><option value="Deal">Deal</option><option value="Lost">Lost</option></select></div>
                <div class="f-grp full"><label>PIC Tim HVM (Pemilik Data)</label>
                    <select name="pic_team" id="pm_pic_team" class="f-inp">
                        <option value="">-- Pilih PIC Tim --</option>
                        @foreach($teams as $tm)
                            <option value="{{ $tm->name }}">{{ $tm->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if(!empty($isSuper) && isset($restrictedTeams) && $restrictedTeams->count())
                    <div class="f-grp full">
                        <label>Tampilkan ke Akun Terbatas (BD) &mdash; Kosong = Privat Super Admin</label>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            @foreach($restrictedTeams as $rt)
                                <label style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);font-size:0.72rem;font-weight:600;cursor:pointer;text-transform:none;">
                                    <input type="checkbox" name="visible_to_teams[]" value="{{ $rt->team_id }}" style="accent-color:#b8f83b;">
                                    <span>{{ $rt->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="f-grp full"><label>Link Pitch Deck</label><input type="text" name="link_deck" id="pm_deck" class="f-inp"></div>
                <div class="f-grp full"><label>Alamat</label><input type="text" name="alamat" id="pm_alamat" class="f-inp"></div>
                <div class="f-grp full"><label>Catatan</label><textarea name="catatan" id="pm_catatan" class="f-inp" rows="2"></textarea></div>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Prospek</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setProspectSource(mode) {
    document.getElementById('pm_source_method').value = mode;
    const isSos = mode === 'sosmed';
    document.getElementById('pmSosmedBox').style.display = isSos ? 'block' : 'none';
    const bNon = document.getElementById('pmBtnNonSosmed');
    const bSos = document.getElementById('pmBtnSosmed');
    bNon.style.background = isSos ? 'transparent' : 'var(--lime-solid)';
    bNon.style.color = isSos ? 'var(--text-muted)' : 'var(--lime-ink)';
    bSos.style.background = isSos ? 'var(--lime-solid)' : 'transparent';
    bSos.style.color = isSos ? 'var(--lime-ink)' : 'var(--text-muted)';
}
async function fetchSocialProspect() {
    const url = (document.getElementById('pm_social_url').value || '').trim();
    const msg = document.getElementById('pmFetchMsg');
    const btn = document.getElementById('pmFetchBtn');
    if (!url) { msg.textContent = 'Tempel URL postingan dulu.'; return; }
    btn.disabled = true; btn.textContent = 'Menarik...'; msg.textContent = '';
    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || '';
        const r = await fetch('{{ route('prospects.fetch_social') }}', {
            method: 'POST',
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
            body: JSON.stringify({ url })
        });
        const js = await r.json();
        if (!r.ok || !js.ok) { msg.textContent = js.message || 'Gagal menarik data.'; return; }
        if (js.platform) document.getElementById('pm_social_platform').value = js.platform;
        if (js.username) {
            document.getElementById('pm_social_username').value = js.username;
            if (!document.getElementById('pm_pic').value) document.getElementById('pm_pic').value = js.username;
        }
        if (js.company_name && !document.getElementById('pm_company').value) {
            document.getElementById('pm_company').value = js.company_name;
        }
        if (js.snippet) document.getElementById('pm_social_snippet').value = js.snippet;
        if (js.avatar) document.getElementById('pm_social_avatar').value = js.avatar;
        msg.textContent = js.message || 'Berhasil ditarik!';
    } catch (_) {
        msg.textContent = 'Gagal menghubungi server.';
    } finally {
        btn.disabled = false; btn.textContent = 'Tarik Data';
    }
}
function openProspectModal(){
    document.getElementById('pmTitle').textContent = 'Tambah Prospek Baru';
    document.getElementById('prospectForm').action = "{{ route('prospects.store') }}";
    document.getElementById('pmMethod').value = 'POST';
    document.getElementById('prospectForm').reset();
    document.getElementById('pmFetchMsg').textContent = '';
    setProspectSource('non_sosmed');
    document.getElementById('prospectModal').classList.add('active');
}
function editProspect(p){
    document.getElementById('pmTitle').textContent = 'Edit: ' + p.company_name;
    document.getElementById('prospectForm').action = '/dashboard/prospects/' + p.id;
    document.getElementById('pmMethod').value = 'PUT';
    setProspectSource(p.source_method === 'sosmed' ? 'sosmed' : 'non_sosmed');
    document.getElementById('pm_social_url').value = p.social_post_url || '';
    document.getElementById('pm_social_platform').value = p.social_platform || 'threads';
    document.getElementById('pm_social_stage').value = p.social_stage || 'Ditemukan';
    document.getElementById('pm_social_username').value = p.social_username || '';
    document.getElementById('pm_followup_date').value = p.next_followup_date || '';
    document.getElementById('pm_social_snippet').value = p.social_snippet || '';
    document.getElementById('pm_social_avatar').value = p.social_avatar || '';
    document.getElementById('pmFetchMsg').textContent = '';
    document.getElementById('pm_company').value = p.company_name || '';
    document.getElementById('pm_pic').value = p.pic || '';
    document.getElementById('pm_jabatan').value = p.jabatan || '';
    document.getElementById('pm_wa').value = p.wa || '';
    document.getElementById('pm_domain').value = p.domain || '';
    document.getElementById('pm_tier').value = p.tier || 'UMKM';
    document.getElementById('pm_status').value = p.status || 'Prospecting';
    document.getElementById('pm_pic_team').value = p.pic_team || '';
    document.getElementById('pm_deck').value = p.link_deck || '';
    document.getElementById('pm_alamat').value = p.alamat || '';
    document.getElementById('pm_catatan').value = p.catatan || '';
    document.getElementById('prospectModal').classList.add('active');
}
function toggleTeamMenu(e) {
    e.stopPropagation();
    document.getElementById('teamDdMenu')?.classList.toggle('open');
}
document.addEventListener('click', function(e) {
    const wrap = document.getElementById('teamDdWrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('teamDdMenu')?.classList.remove('open');
    }
});
setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);
</script>
@endpush
