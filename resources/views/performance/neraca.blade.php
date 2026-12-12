@extends('layouts.app')

@section('title', 'Performance Neraca | HVM')

@push('styles')
<style>
.page-headline { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:22px; gap:16px; flex-wrap:wrap; }
.hl-left { min-width:0; }
.hl-tag { display:inline-flex; align-items:center; gap:7px; font-size:.62rem; font-weight:800; letter-spacing:2.5px; color:var(--neon-main); text-transform:uppercase; background:rgba(161,255,90,.07); border:1px solid rgba(161,255,90,.18); padding:5px 13px; border-radius:50px; margin-bottom:10px; }
.page-headline h1 { font-size:2rem; font-weight:900; line-height:1.15; margin-bottom:6px; background:linear-gradient(180deg,#fff 45%,#666); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.grad-text { background:linear-gradient(135deg,var(--neon-main),var(--neon-sec)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.page-headline p { color:var(--text-muted); font-size:.84rem; line-height:1.5; }

.hl-actions { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.btn-act { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,.04); border:1px solid var(--card-border); color:#bbb; padding:9px 18px; border-radius:50px; font-size:.78rem; font-weight:700; cursor:pointer; transition:.25s; font-family:inherit; text-decoration:none; white-space:nowrap; }
.btn-act:hover { color:#fff; border-color:rgba(255,255,255,.22); background:rgba(255,255,255,.07); }
.btn-act-primary { background:rgba(161,255,90,.1); border-color:rgba(161,255,90,.3); color:var(--neon-main); }
.btn-act-primary:hover { background:rgba(161,255,90,.18); border-color:var(--neon-main); box-shadow:0 0 20px rgba(161,255,90,.2); color:#fff; }
.btn-act-accent { background:rgba(78,253,196,.09); border-color:rgba(78,253,196,.28); color:var(--neon-sec); }
.btn-act-accent:hover { background:rgba(78,253,196,.18); border-color:var(--neon-sec); color:#fff; }

.submenu-tabs { display:inline-flex; flex-wrap:wrap; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:4px; gap:6px; margin-bottom:22px; max-width:100%; }
.submenu-tab { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:10px; background:transparent; color:#888; font-weight:700; font-size:0.84rem; text-decoration:none; transition:.2s; border:1px solid transparent; }
.submenu-tab:hover { color:#fff; background:rgba(255,255,255,0.04); }
.submenu-tab.active { background:linear-gradient(135deg, rgba(161,255,90,0.15), rgba(78,253,196,0.08)); border-color:rgba(161,255,90,0.3); color:var(--neon-main); }

.alert-banner { padding:12px 18px; border-radius:12px; margin-bottom:20px; font-size:.82rem; font-weight:600; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.alert-success { background:rgba(161,255,90,.08); border:1px solid rgba(161,255,90,.25); color:var(--neon-main); }
.alert-warn    { background:rgba(255,159,67,.08); border:1px solid rgba(255,159,67,.28); color:var(--neon-orange); }
.alert-danger  { background:rgba(255,90,90,.08); border:1px solid rgba(255,90,90,.28); color:var(--neon-red); }
.alert-banner .alert-left { display:flex; align-items:center; gap:10px; line-height:1.45; }

.top-bar { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:22px; flex-wrap:wrap; background:rgba(14,14,14,.8); backdrop-filter:blur(20px); border:1px solid var(--card-border); border-radius:var(--radius); padding:14px 20px; }
.filter-glass { display:flex; align-items:center; gap:18px; flex-wrap:wrap; }
.filter-group { display:flex; flex-direction:column; gap:6px; }
.filter-label { display:flex; align-items:center; gap:6px; font-size:.58rem; font-weight:800; text-transform:uppercase; letter-spacing:2px; color:#777; }
.filter-label i { color:var(--neon-sec); }
.filter-select { background:rgba(0,0,0,.6); border:1px solid rgba(255,255,255,.1); border-radius:9px; color:#eee; padding:8px 32px 8px 12px; font-family:inherit; font-size:.82rem; font-weight:600; outline:none; cursor:pointer; transition:.25s; -webkit-appearance:none; appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23777'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 11px center; min-width:120px; }
.filter-select:hover, .filter-select:focus { border-color:var(--neon-main); }
.filter-select option { background:#111; color:#fff; }
.top-bar-meta { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.status-pill { display:inline-flex; align-items:center; gap:7px; padding:7px 14px; border-radius:50px; font-size:.72rem; font-weight:800; letter-spacing:.5px; }
.status-pill.ok   { background:rgba(161,255,90,.1); border:1px solid rgba(161,255,90,.28); color:var(--neon-main); }
.status-pill.diff { background:rgba(255,90,90,.1);  border:1px solid rgba(255,90,90,.28);  color:var(--neon-red); }
.role-pill { font-size:.72rem; color:#777; display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06); padding:7px 12px; border-radius:50px; font-weight:600; }

.stats-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:14px; margin-bottom:22px; }
.stat-card { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); padding:18px 18px 16px; position:relative; overflow:hidden; transition:transform .25s,box-shadow .25s,border-color .25s; display:flex; flex-direction:column; min-width:0; }
.stat-card::before { content:''; position:absolute; inset:0; background:radial-gradient(ellipse at top left,rgba(var(--gc),.09) 0%,transparent 65%); pointer-events:none; }
.stat-card:hover { transform:translateY(-3px); border-color:rgba(var(--gc),.28); box-shadow:0 12px 34px rgba(0,0,0,.45); }
.sc-glow { position:absolute; top:-30px; right:-30px; width:110px; height:110px; border-radius:50%; background:rgba(var(--gc),.12); filter:blur(28px); pointer-events:none; }
.sc-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px; }
.sc-icon { width:38px; height:38px; border-radius:10px; background:rgba(var(--ic),.12); border:1px solid rgba(var(--ic),.22); display:flex; align-items:center; justify-content:center; color:rgb(var(--ic)); font-size:.95rem; flex-shrink:0; }
.sc-badge { width:24px; height:24px; border-radius:7px; display:flex; align-items:center; justify-content:center; font-size:.62rem; }
.sc-up      { background:rgba(161,255,90,.12); color:var(--neon-main); }
.sc-down    { background:rgba(255,90,90,.12);  color:var(--neon-red); }
.sc-warn    { background:rgba(255,159,67,.12); color:var(--neon-orange); }
.sc-neutral { background:rgba(78,253,196,.12); color:var(--neon-sec); }
.sc-label { font-size:.6rem; font-weight:800; text-transform:uppercase; letter-spacing:1.4px; color:#7a7a7a; margin-bottom:6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.sc-val { font-size:1.3rem; font-weight:900; margin-bottom:10px; line-height:1.15; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-variant-numeric:tabular-nums; }
.sc-foot { margin-top:auto; display:flex; align-items:center; gap:6px; font-size:.68rem; color:#888; border-top:1px solid rgba(255,255,255,.05); padding-top:9px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-variant-numeric:tabular-nums; }
.trend-up   { color:var(--neon-main); font-weight:700; }
.trend-warn { color:var(--neon-orange); font-weight:700; }
.trend-down { color:var(--neon-red); font-weight:700; }

.balance-sheet-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:22px; align-items:stretch; }
.chart-main { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); padding:22px; display:flex; flex-direction:column; min-width:0; }
.chart-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid rgba(255,255,255,.07); flex-wrap:wrap; }
.sec-label { display:inline-flex; align-items:center; gap:8px; font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:1.8px; color:#ccc; }
.sec-label i { color:var(--neon-main); font-size:.9rem; }
.chart-head-total { font-size:.95rem; font-weight:800; color:#fff; font-variant-numeric:tabular-nums; background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); padding:5px 12px; border-radius:8px; }

.category-subgroup { margin-bottom:20px; }
.category-sub-head { display:flex; justify-content:space-between; align-items:center; gap:10px; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:#888; padding-bottom:8px; border-bottom:1px dashed rgba(255,255,255,.08); margin-bottom:8px; }
.category-sub-head span:last-child { color:#bbb; font-variant-numeric:tabular-nums; white-space:nowrap; }

.account-line { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:9px 10px; border-radius:10px; transition:.2s; border:1px solid transparent; }
.account-line:hover { background:rgba(255,255,255,.035); border-color:rgba(255,255,255,.05); }
.acc-left { flex:1; min-width:0; }
.acc-title-text { color:#e2e2e2; font-size:.82rem; font-weight:600; display:flex; align-items:center; gap:8px; flex-wrap:wrap; line-height:1.35; }
.acc-note-sub { font-size:.7rem; color:#666; margin-top:2px; line-height:1.35; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.acc-tag-pill { font-size:.56rem; padding:2px 7px; border-radius:50px; background:rgba(161,255,90,.1); color:var(--neon-main); border:1px solid rgba(161,255,90,.25); font-weight:800; text-transform:uppercase; letter-spacing:.5px; flex-shrink:0; }

.acc-right { display:flex; align-items:center; gap:8px; flex-shrink:0; }
.acc-nominal-val { font-weight:700; color:#fff; font-size:.84rem; font-variant-numeric:tabular-nums; white-space:nowrap; text-align:right; margin-right:4px; }
.acc-nominal-val.neg { color:var(--neon-orange); }
.acc-nominal-val.zero { color:#666; }

.btn-icon-sm { width:28px; height:28px; border-radius:8px; background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.09); color:#888; font-size:.72rem; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; transition:.2s; flex-shrink:0; font-family:inherit; }
.btn-icon-sm:hover { background:rgba(78,253,196,.12); border-color:rgba(78,253,196,.35); color:var(--neon-sec); }
.btn-icon-sm.btn-del:hover { background:rgba(255,90,90,.12); border-color:rgba(255,90,90,.35); color:var(--neon-red); }
.empty-sub-note { font-size:.74rem; color:#666; padding:8px 10px; font-style:italic; }

.sub-total-bar { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 10px 0; margin-top:6px; border-top:1px solid rgba(255,255,255,.06); font-size:.72rem; font-weight:700; color:#888; text-transform:uppercase; letter-spacing:.5px; }
.sub-total-val { color:#e5e5e5; font-size:.83rem; font-weight:800; font-variant-numeric:tabular-nums; white-space:nowrap; }

.grand-total-box { margin-top:auto; padding-top:10px; }
.grand-total-inner { background:rgba(0,0,0,.48); border:1px solid rgba(255,255,255,.1); border-radius:12px; padding:15px 18px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
.grand-total-inner.balanced { border-color:rgba(161,255,90,.25); background:rgba(161,255,90,.04); }
.grand-total-inner.unbalanced { border-color:rgba(255,90,90,.3); background:rgba(255,90,90,.05); }
.gt-text { font-size:.78rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:#bbb; display:flex; align-items:center; gap:8px; }
.gt-text i { color:var(--neon-sec); }
.gt-figure { font-size:1.18rem; font-weight:900; font-variant-numeric:tabular-nums; color:var(--neon-main); white-space:nowrap; }
.grand-total-inner.unbalanced .gt-figure { color:var(--neon-red); }

.ratio-analysis-bar { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); padding:22px; margin-bottom:22px; }
.ratio-row { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-top:14px; }
.ratio-item { background:rgba(0,0,0,.42); border:1px solid rgba(255,255,255,.06); border-radius:12px; padding:16px; display:flex; flex-direction:column; }
.ri-label { font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:1.2px; color:#888; margin-bottom:8px; }
.ri-val { font-size:1.28rem; font-weight:900; color:#fff; font-variant-numeric:tabular-nums; margin-bottom:10px; line-height:1.15; }
.ri-bar { height:5px; background:rgba(255,255,255,.07); border-radius:6px; overflow:hidden; margin-bottom:10px; }
.ri-fill { height:100%; border-radius:6px; transition:width .6s ease; }
.ri-desc { font-size:.72rem; color:#888; line-height:1.45; margin-top:auto; }

.guide-card { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); padding:22px; margin-bottom:30px; }
.acc-guide-item { border:1px solid rgba(255,255,255,.06); border-radius:12px; margin-bottom:8px; background:rgba(0,0,0,.3); overflow:hidden; }
.acc-guide-item:last-child { margin-bottom:0; }
.acc-guide-head { padding:14px 18px; display:flex; align-items:center; justify-content:space-between; gap:12px; cursor:pointer; font-size:.82rem; font-weight:700; color:#ccc; transition:.2s; }
.acc-guide-head:hover { color:#fff; background:rgba(255,255,255,.02); }
.acc-guide-head i.arrow { font-size:.72rem; color:#666; transition:transform .2s; flex-shrink:0; }
.acc-guide-item.active .acc-guide-head { color:var(--neon-main); }
.acc-guide-item.active .acc-guide-head i.arrow { transform:rotate(180deg); color:var(--neon-main); }
.acc-guide-body { display:none; padding:12px 18px 16px; font-size:.79rem; color:#999; line-height:1.65; border-top:1px solid rgba(255,255,255,.05); }
.acc-guide-item.active .acc-guide-body { display:block; }

.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.85); backdrop-filter:blur(8px); z-index:10000; display:none; align-items:center; justify-content:center; padding:20px; }
.modal-overlay.active { display:flex; }
.modal-box { background:#0e0e0e; border:1px solid rgba(161,255,90,.18); border-radius:18px; width:100%; max-width:500px; max-height:90vh; overflow-y:auto; padding:26px; box-shadow:0 24px 64px rgba(0,0,0,.8); }
.modal-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:1px solid rgba(255,255,255,.06); }
.modal-title { font-size:.98rem; font-weight:800; color:#fff; display:flex; align-items:center; gap:8px; }
.modal-close { background:transparent; border:none; color:#666; font-size:1.4rem; cursor:pointer; line-height:1; }
.modal-close:hover { color:var(--neon-red); }
.form-group { margin-bottom:14px; }
.form-group label { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.8px; color:#888; margin-bottom:6px; }
.form-input { width:100%; background:#050505; border:1px solid rgba(255,255,255,.1); border-radius:9px; padding:10px 14px; color:#fff; font-size:.84rem; font-family:inherit; outline:none; }
.form-input:focus { border-color:var(--neon-main); }
.form-hint { font-size:.68rem; color:#666; margin-top:5px; }
.btn-submit-modal { width:100%; padding:12px; border-radius:10px; border:none; background:linear-gradient(135deg,var(--neon-main),var(--neon-sec)); color:#000; font-size:.84rem; font-weight:800; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; margin-top:10px; font-family:inherit; }

@media(max-width:1450px) { .stats-grid { grid-template-columns:repeat(3,1fr); } }
@media(max-width:1100px) { .balance-sheet-grid { grid-template-columns:1fr; } .ratio-row { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) {
    .hl-actions { width:100%; }
    .hl-actions .btn-act { flex:1 1 calc(50% - 6px); justify-content:center; padding:10px 12px; font-size:.76rem; }
    .hl-actions form { flex:1 1 calc(50% - 6px); }
    .hl-actions form .btn-act { width:100%; }
    .submenu-tabs { width:100%; }
    .submenu-tab { flex:1; justify-content:center; padding:9px 10px; font-size:.78rem; }
    .filter-glass { width:100%; gap:10px; }
    .filter-group { flex:1 1 calc(50% - 6px); }
    .filter-select { width:100%; min-width:0; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
    .account-line { flex-direction:column; align-items:flex-start; gap:8px; }
    .acc-right { width:100%; justify-content:space-between; }
    .ratio-row { grid-template-columns:1fr; }
}
@media(max-width:440px) { .stats-grid { grid-template-columns:1fr; } }
@media print {
    .sidebar, .top-bar, .hl-actions, .submenu-tabs, .btn-icon-sm, .guide-card, .ambient-glow, .modal-overlay { display:none !important; }
    .main-content { margin-left:0 !important; width:100% !important; padding:0 !important; }
    body { background:#fff !important; color:#000 !important; }
    .page-headline h1, .grad-text { background:none !important; -webkit-text-fill-color:#000 !important; color:#000 !important; }
    .chart-main, .stat-card, .ratio-analysis-bar, .ratio-item, .grand-total-inner { background:#fff !important; border:1px solid #ccc !important; color:#000 !important; }
    .gt-figure, .sc-val, .acc-nominal-val, .sub-total-val, .ri-val, .chart-head-total { color:#000 !important; }
    .balance-sheet-grid { grid-template-columns:1fr 1fr !important; }
}
</style>
@endpush

@php
    $fmtCompact = function ($val) {
        $v = (float) $val;
        $abs = abs($v);
        $prefix = $v < 0 ? '-Rp ' : 'Rp ';
        if ($abs >= 1000000000) return $prefix . number_format($abs / 1000000000, 2, ',', '.') . 'M';
        if ($abs >= 1000000) return $prefix . number_format($abs / 1000000, 1, ',', '.') . 'jt';
        if ($abs >= 1000) return $prefix . number_format($abs / 1000, 0, ',', '.') . 'rb';
        return $prefix . number_format($abs, 0, ',', '.');
    };
    $fmtFull = function ($val, $acct = false) {
        $v = (float) $val;
        if ($v < 0) {
            $s = 'Rp ' . number_format(abs($v), 0, ',', '.');
            return $acct ? '(' . $s . ')' : '-' . $s;
        }
        return 'Rp ' . number_format($v, 0, ',', '.');
    };
@endphp

@section('content')
<div class="page-headline">
    <div class="hl-left">
        <div class="hl-tag"><i class="fa-solid fa-vault"></i> HVM FINANCIAL VAULT</div>
        <h1>Performance <span class="grad-text">Neraca</span></h1>
        <p>Laporan posisi Aset (Aktiva), Kewajiban, dan Ekuitas HVM Digital &mdash; Periode {{ $periodTitles[$selectedType] }} {{ $selectedYear }}.</p>
    </div>

    <div class="hl-actions">
        <a href="{{ route('performance.neraca.panduan') }}" class="btn-act" target="_blank">
            <i class="fa-solid fa-file-pdf"></i> Panduan PDF
        </a>
        <form method="POST" action="{{ route('performance.neraca.sync') }}" style="display:inline-flex;">
            @csrf
            <input type="hidden" name="period_year" value="{{ $selectedYear }}">
            <input type="hidden" name="period_type" value="{{ $selectedType }}">
            <button type="submit" class="btn-act btn-act-primary" title="Sinkronkan Piutang Unpaid & Laba Berjalan">
                <i class="fa-solid fa-rotate"></i> Sinkronisasi Data
            </button>
        </form>
        <button type="button" class="btn-act" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print
        </button>
        <button type="button" class="btn-act btn-act-accent" onclick="openAddModal()">
            <i class="fa-solid fa-plus"></i> Tambah Akun
        </button>
    </div>
</div>

<div class="submenu-tabs">
    <a href="{{ route('performance.index') }}" class="submenu-tab">
        <i class="fa-solid fa-chart-pie"></i> Laba Rugi &amp; Growth
    </a>
    <a href="{{ route('performance.neraca') }}" class="submenu-tab active">
        <i class="fa-solid fa-scale-balanced"></i> Neraca Keuangan
    </a>
</div>

@if(session('msg_success'))
    <div class="alert-banner alert-success"><div class="alert-left"><i class="fa-solid fa-circle-check"></i><span>{{ session('msg_success') }}</span></div></div>
@endif
@if(session('msg_error'))
    <div class="alert-banner alert-danger"><div class="alert-left"><i class="fa-solid fa-circle-exclamation"></i><span>{{ session('msg_error') }}</span></div></div>
@endif
@if(!$isBalanced)
    <div class="alert-banner alert-warn">
        <div class="alert-left">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><strong>Neraca Belum Seimbang:</strong> Total Aktiva ({{ $fmtFull($totalAssets) }}) &ne; Total Pasiva ({{ $fmtFull($totalPasiva) }}). Selisih <strong>{{ $fmtFull($diffBalance) }}</strong>.</span>
        </div>
    </div>
@endif

<div class="top-bar">
    <div class="filter-glass">
        <div class="filter-group">
            <div class="filter-label"><i class="fa-solid fa-calendar-days"></i> TAHUN</div>
            <select class="filter-select" onchange="location.href='{{ route('performance.neraca') }}?year='+this.value+'&type={{ $selectedType }}'">
                @for($y = (int) date('Y') + 1; $y >= 2024; $y--)
                    <option value="{{ $y }}" @selected($y === $selectedYear)>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div class="filter-group">
            <div class="filter-label"><i class="fa-solid fa-clock"></i> FORMAT PERIODE</div>
            <select class="filter-select" onchange="location.href='{{ route('performance.neraca') }}?year={{ $selectedYear }}&type='+this.value">
                @foreach($periodTitles as $pkey => $plabel)
                    <option value="{{ $pkey }}" @selected($selectedType === $pkey)>{{ $plabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="top-bar-meta">
        <span class="status-pill {{ $isBalanced ? 'ok' : 'diff' }}">
            <i class="fa-solid fa-{{ $isBalanced ? 'circle-check' : 'scale-unbalanced' }}"></i>
            {{ $isBalanced ? 'BALANCE (SEIMBANG)' : 'SELISIH ' . $fmtFull($diffBalance) }}
        </span>
        <span class="role-pill"><i class="fa-solid fa-lock"></i> Super Admin Only</span>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card" style="--gc:161,255,90;--ic:161,255,90" title="{{ $fmtFull($totalAssets) }}">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-vault"></i></div><div class="sc-badge sc-up"><i class="fa-solid fa-layer-group"></i></div></div>
        <div class="sc-label">Total Aset (Aktiva)</div>
        <div class="sc-val" style="color:var(--neon-main)">{{ $fmtCompact($totalAssets) }}</div>
        <div class="sc-foot">{{ $fmtFull($totalAssets) }}</div>
    </div>
    <div class="stat-card" style="--gc:255,159,67;--ic:255,159,67" title="{{ $fmtFull($totalLiabilities) }}">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="sc-badge sc-warn"><i class="fa-solid fa-clock"></i></div></div>
        <div class="sc-label">Total Kewajiban</div>
        <div class="sc-val" style="color:var(--neon-orange)">{{ $fmtCompact($totalLiabilities) }}</div>
        <div class="sc-foot">{{ $fmtFull($totalLiabilities) }}</div>
    </div>
    <div class="stat-card" style="--gc:78,253,196;--ic:78,253,196" title="{{ $fmtFull($totalEquity) }}">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-landmark"></i></div><div class="sc-badge sc-neutral"><i class="fa-solid fa-shield"></i></div></div>
        <div class="sc-label">Ekuitas Bersih</div>
        <div class="sc-val" style="color:var(--neon-sec)">{{ $fmtCompact($totalEquity) }}</div>
        <div class="sc-foot">Laba: {{ $fmtCompact($currentNetProfit) }}</div>
    </div>
    <div class="stat-card" style="--gc:78,253,196;--ic:78,253,196">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-gauge-simple-high"></i></div><div class="sc-badge {{ ($currentRatio === null || $currentRatio >= 1.5) ? 'sc-up' : ($currentRatio >= 1.0 ? 'sc-warn' : 'sc-down') }}"><i class="fa-solid fa-droplet"></i></div></div>
        <div class="sc-label">Current Ratio</div>
        <div class="sc-val" style="color:{{ $crColor }}">{{ $crDisplay }}</div>
        <div class="sc-foot"><span class="{{ ($currentRatio === null || $currentRatio >= 1.5) ? 'trend-up' : ($currentRatio >= 1.0 ? 'trend-warn' : 'trend-down') }}">{{ $crStatus }}</span></div>
    </div>
    <div class="stat-card" style="--gc:78,253,196;--ic:78,253,196" title="{{ $fmtFull($netWorkingCapital) }}">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-briefcase"></i></div><div class="sc-badge {{ $netWorkingCapital >= 0 ? 'sc-up' : 'sc-down' }}"><i class="fa-solid fa-coins"></i></div></div>
        <div class="sc-label">Working Capital</div>
        <div class="sc-val" style="color:{{ $nwcColor }}">{{ $fmtCompact($netWorkingCapital) }}</div>
        <div class="sc-foot">{{ $fmtFull($netWorkingCapital) }}</div>
    </div>
    @php $stRgb = $isBalanced ? '161,255,90' : '255,90,90'; @endphp
    <div class="stat-card" style="--gc:{{ $stRgb }};--ic:{{ $stRgb }}">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-scale-balanced"></i></div><div class="sc-badge {{ $isBalanced ? 'sc-up' : 'sc-down' }}"><i class="fa-solid fa-{{ $isBalanced ? 'check' : 'xmark' }}"></i></div></div>
        <div class="sc-label">Status Neraca</div>
        <div class="sc-val" style="font-size:1.05rem;color:{{ $isBalanced ? 'var(--neon-main)' : 'var(--neon-red)' }};">{{ $isBalanced ? 'SEIMBANG' : 'SELISIH' }}</div>
        <div class="sc-foot">{{ $isBalanced ? 'Aktiva = Pasiva' : 'Selisih ' . $fmtCompact($diffBalance) }}</div>
    </div>
</div>

<div class="balance-sheet-grid">
    <!-- AKTIVA -->
    <div class="chart-main">
        <div class="chart-head">
            <div class="sec-label"><i class="fa-solid fa-wallet"></i> AKTIVA (ASET HVM)</div>
            <div class="chart-head-total">{{ $fmtFull($totalAssets) }}</div>
        </div>

        @foreach([
            ['key' => 'asset_current', 'title' => '1. Aset Lancar (Current Assets)', 'subtotal_lbl' => 'Subtotal Aset Lancar', 'subtotal' => $totalAssetCurrent, 'empty' => 'Belum ada akun aset lancar.'],
            ['key' => 'asset_fixed', 'title' => '2. Aset Tetap & Digital (Fixed Assets)', 'subtotal_lbl' => 'Subtotal Aset Tetap', 'subtotal' => $totalAssetFixed, 'empty' => 'Belum ada akun aset tetap.'],
        ] as $grp)
            <div class="category-subgroup">
                <div class="category-sub-head">
                    <span>{{ $grp['title'] }}</span>
                    <span>{{ $fmtFull($grp['subtotal']) }}</span>
                </div>
                @forelse($records->get($grp['key'], collect()) as $acc)
                    @php $amt = (float) $acc->amount; @endphp
                    <div class="account-line">
                        <div class="acc-left">
                            <div class="acc-title-text">
                                <span>{{ $acc->account_name }}</span>
                                @if($acc->is_auto)<span class="acc-tag-pill">Auto</span>@endif
                            </div>
                            @if(!empty($acc->notes))
                                <div class="acc-note-sub" title="{{ $acc->notes }}">{{ $acc->notes }}</div>
                            @endif
                        </div>
                        <div class="acc-right">
                            <div class="acc-nominal-val {{ $amt < 0 ? 'neg' : ($amt == 0 ? 'zero' : '') }}">{{ $fmtFull($amt, true) }}</div>
                            <button type="button" class="btn-icon-sm" onclick='editAccount(@json($acc))' title="Edit Akun"><i class="fa-solid fa-pen"></i></button>
                            <a href="{{ route('performance.neraca.destroy', ['id' => $acc->id, 'year' => $selectedYear, 'type' => $selectedType]) }}" class="btn-icon-sm btn-del" onclick="return confirm('Hapus akun ini?')" title="Hapus Akun"><i class="fa-solid fa-trash-can"></i></a>
                        </div>
                    </div>
                @empty
                    <div class="empty-sub-note">{{ $grp['empty'] }}</div>
                @endforelse
                <div class="sub-total-bar"><span>{{ $grp['subtotal_lbl'] }}</span><span class="sub-total-val">{{ $fmtFull($grp['subtotal']) }}</span></div>
            </div>
        @endforeach

        <div class="grand-total-box">
            <div class="grand-total-inner balanced">
                <div class="gt-text"><i class="fa-solid fa-coins"></i> TOTAL AKTIVA (ASET)</div>
                <div class="gt-figure">{{ $fmtFull($totalAssets) }}</div>
            </div>
        </div>
    </div>

    <!-- PASIVA -->
    <div class="chart-main">
        <div class="chart-head">
            <div class="sec-label"><i class="fa-solid fa-building-columns"></i> PASIVA (KEWAJIBAN &amp; EKUITAS)</div>
            <div class="chart-head-total">{{ $fmtFull($totalPasiva) }}</div>
        </div>

        @foreach([
            ['key' => 'liability_current', 'title' => '1. Kewajiban Lancar (Current Liabilities)', 'subtotal_lbl' => 'Subtotal Kewajiban Lancar', 'subtotal' => $totalLiabilityCurrent, 'empty' => 'Tidak ada kewajiban lancar tercatat.'],
            ['key' => 'liability_long', 'title' => '2. Kewajiban Jangka Panjang', 'subtotal_lbl' => 'Subtotal Utang Panjang', 'subtotal' => $totalLiabilityLong, 'empty' => 'Bebas utang jangka panjang.'],
            ['key' => 'equity', 'title' => "3. Ekuitas Pemilik (Owner's Equity)", 'subtotal_lbl' => 'Subtotal Ekuitas Bersih', 'subtotal' => $totalEquity, 'empty' => 'Belum ada akun ekuitas.'],
        ] as $grp)
            <div class="category-subgroup">
                <div class="category-sub-head">
                    <span>{{ $grp['title'] }}</span>
                    <span>{{ $fmtFull($grp['subtotal']) }}</span>
                </div>
                @forelse($records->get($grp['key'], collect()) as $acc)
                    @php $amt = (float) $acc->amount; @endphp
                    <div class="account-line">
                        <div class="acc-left">
                            <div class="acc-title-text">
                                <span>{{ $acc->account_name }}</span>
                                @if($acc->is_auto)<span class="acc-tag-pill">Auto</span>@endif
                            </div>
                            @if(!empty($acc->notes))
                                <div class="acc-note-sub" title="{{ $acc->notes }}">{{ $acc->notes }}</div>
                            @endif
                        </div>
                        <div class="acc-right">
                            <div class="acc-nominal-val {{ $amt < 0 ? 'neg' : ($amt == 0 ? 'zero' : '') }}">{{ $fmtFull($amt, true) }}</div>
                            <button type="button" class="btn-icon-sm" onclick='editAccount(@json($acc))' title="Edit Akun"><i class="fa-solid fa-pen"></i></button>
                            <a href="{{ route('performance.neraca.destroy', ['id' => $acc->id, 'year' => $selectedYear, 'type' => $selectedType]) }}" class="btn-icon-sm btn-del" onclick="return confirm('Hapus akun ini?')" title="Hapus Akun"><i class="fa-solid fa-trash-can"></i></a>
                        </div>
                    </div>
                @empty
                    <div class="empty-sub-note">{{ $grp['empty'] }}</div>
                @endforelse
                <div class="sub-total-bar"><span>{{ $grp['subtotal_lbl'] }}</span><span class="sub-total-val">{{ $fmtFull($grp['subtotal']) }}</span></div>
            </div>
        @endforeach

        <div class="grand-total-box">
            <div class="grand-total-inner {{ $isBalanced ? 'balanced' : 'unbalanced' }}">
                <div class="gt-text"><i class="fa-solid fa-scale-balanced"></i> TOTAL PASIVA (UTANG + MODAL)</div>
                <div class="gt-figure">{{ $fmtFull($totalPasiva) }}</div>
            </div>
        </div>
    </div>
</div>

<div class="ratio-analysis-bar">
    <div class="sec-label"><i class="fa-solid fa-chart-simple"></i> RASIO &amp; KELAYAKAN FINANSIAL</div>
    <div class="ratio-row">
        <div class="ratio-item">
            <div class="ri-label">Current Ratio</div>
            <div class="ri-val" style="color:{{ $crColor }}">{{ $crDisplay }}</div>
            <div class="ri-bar"><div class="ri-fill" style="width:{{ $crBarW }}%;background:{{ $crColor }};"></div></div>
            <div class="ri-desc">Likuiditas pelunasan jangka pendek. Standar aman &ge; 1.5x.</div>
        </div>
        <div class="ratio-item">
            <div class="ri-label">Debt to Equity (DER)</div>
            <div class="ri-val" style="color:{{ $derColor }}">{{ $debtToEquity }}x</div>
            <div class="ri-bar"><div class="ri-fill" style="width:{{ $derBarW }}%;background:{{ $derColor }};"></div></div>
            <div class="ri-desc">Porsi utang dibanding modal. Standar &le; 0.5x sangat mandiri.</div>
        </div>
        <div class="ratio-item">
            <div class="ri-label">Working Capital</div>
            <div class="ri-val" style="font-size:1.15rem;color:{{ $nwcColor }};">{{ $fmtFull($netWorkingCapital) }}</div>
            <div class="ri-bar"><div class="ri-fill" style="width:{{ $nwcBarW }}%;background:{{ $nwcColor }};"></div></div>
            <div class="ri-desc">Cadangan modal kerja riil (Aset Lancar &minus; Utang Lancar).</div>
        </div>
        <div class="ratio-item">
            <div class="ri-label">Status Neraca</div>
            <div class="ri-val" style="font-size:1.05rem;color:{{ $isBalanced ? 'var(--neon-main)' : 'var(--neon-red)' }};">{{ $isBalanced ? 'SEIMBANG' : 'SELISIH ' . $fmtCompact($diffBalance) }}</div>
            <div class="ri-bar"><div class="ri-fill" style="width:100%;background:{{ $isBalanced ? 'var(--neon-main)' : 'var(--neon-red)' }};"></div></div>
            <div class="ri-desc">{{ $isBalanced ? 'Aktiva sama dengan Pasiva (Balance).' : 'Selisih ' . $fmtFull($diffBalance) . '. Periksa rekonsiliasi akun.' }}</div>
        </div>
    </div>
</div>

<div class="guide-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; gap:12px; flex-wrap:wrap;">
        <div class="sec-label"><i class="fa-solid fa-book-open"></i> PANDUAN EKSEKUTIF NERACA</div>
        <a href="{{ route('performance.neraca.panduan') }}" class="btn-act" target="_blank" style="padding:7px 14px;font-size:.72rem;">
            <i class="fa-solid fa-file-pdf"></i> Unduh PDF
        </a>
    </div>
    <div class="acc-guide-item active">
        <div class="acc-guide-head" onclick="toggleGuide(this)"><span>1. Mengapa Agensi Digital Wajib Punya Neraca?</span><i class="fa-solid fa-chevron-down arrow"></i></div>
        <div class="acc-guide-body">Laporan laba rugi bulanan hanya memperlihatkan omzet masuk dan biaya keluar. Namun pada agensi digital, klien sering membayar di awal (retainer 3-6 bulan). Tanpa neraca, uang tersebut terlihat seperti laba bebas, padahal sebagian adalah kewajiban jasa masa depan.</div>
    </div>
    <div class="acc-guide-item">
        <div class="acc-guide-head" onclick="toggleGuide(this)"><span>2. Memahami Rumus: Aset = Kewajiban + Ekuitas</span><i class="fa-solid fa-chevron-down arrow"></i></div>
        <div class="acc-guide-body">Semua kekayaan perusahaan (Aset) didanai oleh dua sumber: Utang pihak luar (Kewajiban) atau Modal pendiri (Ekuitas).</div>
    </div>
    <div class="acc-guide-item">
        <div class="acc-guide-head" onclick="toggleGuide(this)"><span>3. SOP Sinkronisasi &amp; Rekonsiliasi Rutin</span><i class="fa-solid fa-chevron-down arrow"></i></div>
        <div class="acc-guide-body">1. Tekan <strong>Sinkronisasi Data</strong> untuk mengagregasi piutang invoice &amp; laba berjalan.<br>2. Cocokkan saldo kas bank melalui tombol edit akun.<br>3. Pastikan indikator status neraca menunjukkan <strong>SEIMBANG</strong>.</div>
    </div>
</div>

<!-- MODAL FORM EDIT / TAMBAH AKUN -->
<div class="modal-overlay" id="accModal">
    <div class="modal-box">
        <div class="modal-head">
            <div class="modal-title"><i class="fa-solid fa-sliders" style="color:var(--neon-main)"></i><span id="modalHeaderTitle">Kelola Akun Neraca</span></div>
            <button type="button" class="modal-close" onclick="closeAccModal()">&times;</button>
        </div>
        <form method="POST" action="{{ route('performance.neraca.save') }}">
            @csrf
            <input type="hidden" name="period_year" value="{{ $selectedYear }}">
            <input type="hidden" name="period_type" value="{{ $selectedType }}">
            <input type="hidden" name="record_id" id="modal_id" value="0">

            <div class="form-group">
                <label>Nama Akun Neraca</label>
                <input type="text" name="account_name" id="modal_name" class="form-input" required placeholder="cth: Kas Rekening Operasional BCA" oninput="autoFillAccountCode()">
            </div>
            <div class="form-group">
                <label>Kode Akun</label>
                <input type="text" name="account_code" id="modal_code" class="form-input" required placeholder="cth: kas_bank, piutang_usaha">
                <div class="form-hint">Otomatis dibuat dari nama akun saat tambah baru.</div>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="account_category" id="modal_cat" class="form-input" required>
                    <option value="asset_current">Aset Lancar (Current Asset)</option>
                    <option value="asset_fixed">Aset Tetap (Fixed Asset)</option>
                    <option value="liability_current">Kewajiban Lancar (Current Liability)</option>
                    <option value="liability_long">Kewajiban Jangka Panjang (Long-Term)</option>
                    <option value="equity">Ekuitas Pemilik (Owner's Equity)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Nominal Saldo (Rp)</label>
                <input type="number" step="1" name="amount" id="modal_amount" class="form-input" required placeholder="75000000">
                <div class="form-hint">Gunakan tanda minus (-) untuk akun pengurang seperti Akumulasi Penyusutan atau Prive.</div>
            </div>
            <div class="form-group">
                <label>Catatan</label>
                <textarea name="notes" id="modal_notes" class="form-input" style="min-height:68px;resize:vertical;" placeholder="Keterangan tambahan..."></textarea>
            </div>
            <button type="submit" class="btn-submit-modal"><i class="fa-solid fa-floppy-disk"></i> Simpan Akun</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
let isEditMode = false;
function toggleGuide(head) { head.parentElement.classList.toggle('active'); }
function formatNumericForInput(val) {
    if (val === null || val === undefined || val === '') return '';
    const n = parseFloat(val);
    if (isNaN(n)) return '';
    return Number.isInteger(n) ? String(n) : String(Math.round(n));
}
function autoFillAccountCode() {
    if (isEditMode) return;
    const nameEl = document.getElementById('modal_name');
    const codeEl = document.getElementById('modal_code');
    if (!nameEl || !codeEl) return;
    codeEl.value = nameEl.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 45);
}
function editAccount(acc) {
    isEditMode = true;
    document.getElementById('modalHeaderTitle').textContent = 'Edit: ' + acc.account_name;
    document.getElementById('modal_id').value = acc.id || 0;
    document.getElementById('modal_code').value = acc.account_code || '';
    document.getElementById('modal_name').value = acc.account_name || '';
    document.getElementById('modal_cat').value = acc.account_category || 'asset_current';
    document.getElementById('modal_amount').value = formatNumericForInput(acc.amount);
    document.getElementById('modal_notes').value = acc.notes || '';
    document.getElementById('accModal').classList.add('active');
}
function openAddModal() {
    isEditMode = false;
    document.getElementById('modalHeaderTitle').textContent = 'Tambah Akun Neraca';
    document.getElementById('modal_id').value = 0;
    document.getElementById('modal_code').value = '';
    document.getElementById('modal_name').value = '';
    document.getElementById('modal_cat').value = 'asset_current';
    document.getElementById('modal_amount').value = '';
    document.getElementById('modal_notes').value = '';
    document.getElementById('accModal').classList.add('active');
}
function closeAccModal() { document.getElementById('accModal').classList.remove('active'); }
window.addEventListener('click', e => {
    const modal = document.getElementById('accModal');
    if (modal && e.target === modal) closeAccModal();
});
</script>
@endpush
