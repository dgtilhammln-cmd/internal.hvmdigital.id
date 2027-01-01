@extends('layouts.app')

@section('title', 'Performance Report | HVM')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
.perf-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
.perf-head h1 { font-size:1.55rem; font-weight:700; color:var(--text); letter-spacing:-0.3px; line-height:1.15; }
.perf-head p { color:var(--text-muted); font-size:0.8rem; margin-top:3px; }
.hl-actions { display:flex; align-items:center; gap:8px; flex-wrap:nowrap; overflow-x:auto; scrollbar-width:none; }
.hl-actions::-webkit-scrollbar { display:none; }

.btn-pill-sec { display:inline-flex; align-items:center; gap:6px; background:var(--card-bg); border:1px solid var(--card-border); color:var(--text); padding:8px 13px; border-radius:999px; font-size:0.75rem; font-weight:700; cursor:pointer; font-family:inherit; text-decoration:none; white-space:nowrap; box-shadow:var(--card-shadow); transition:border-color 0.2s; }
.btn-pill-sec:hover { border-color:var(--lime-solid); }
.btn-pill-prim { display:inline-flex; align-items:center; gap:6px; background:var(--lime-solid); color:var(--lime-ink); border:none; padding:8px 15px; border-radius:999px; font-size:0.75rem; font-weight:800; cursor:pointer; font-family:inherit; white-space:nowrap; }
.btn-pill-prim:hover { opacity:0.92; }

.stats-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:12px; margin-bottom:16px; }
.stat-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:14px 16px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:8px; min-width:0; transition:transform 0.2s, border-color 0.2s; }
.stat-card:hover { transform:translateY(-2px); border-color:var(--lime-solid); }
.sc-top { display:flex; justify-content:space-between; align-items:center; }
.sc-icon { width:34px; height:34px; border-radius:11px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; color:var(--text); font-size:0.85rem; }
.sc-icon.lime { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; }
.sc-badge { width:24px; height:24px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:0.65rem; background:var(--pill-bg); color:var(--text-muted); }
.sc-badge.up { background:rgba(161,255,90,0.14); color:var(--neon-main); }
.sc-label { font-size:0.62rem; font-weight:700; text-transform:uppercase; letter-spacing:0.7px; color:var(--text-muted); }
.sc-val { font-size:1.22rem; font-weight:800; color:var(--text); line-height:1.1; letter-spacing:-0.3px; }
.sc-foot { display:flex; align-items:center; gap:5px; font-size:0.68rem; color:var(--text-muted); padding-top:8px; border-top:1px solid var(--divider); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

.chart-grid { display:grid; grid-template-columns:1fr 330px; gap:14px; margin-bottom:16px; }
.ios-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:18px 20px; box-shadow:var(--card-shadow); min-width:0; }
.chart-main { display:flex; flex-direction:column; }
.chart-head { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px; gap:10px; }
.sec-label { display:inline-flex; align-items:center; gap:6px; font-size:0.68rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); margin-bottom:4px; }
.chart-legend { display:flex; gap:12px; flex-wrap:wrap; margin-top:4px; }
.chart-legend span { display:inline-flex; align-items:center; gap:5px; font-size:0.72rem; color:var(--text-muted); font-weight:600; }
.chart-canvas-wrap { flex:1; min-height:280px; position:relative; width:100%; }
.chart-toggle-group { display:flex; gap:4px; background:var(--pill-bg); padding:3px; border-radius:10px; border:1px solid var(--card-border); }
.ctoggle { width:30px; height:30px; border-radius:8px; background:transparent; border:none; color:var(--text-muted); cursor:pointer; font-size:0.78rem; display:flex; align-items:center; justify-content:center; }
.ctoggle.active { background:var(--lime-solid); color:var(--lime-ink); }

.donut-outer { position:relative; width:150px; height:150px; margin:8px auto 18px; }
.donut-center { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center; pointer-events:none; }
.donut-pct { font-size:1.5rem; font-weight:800; color:var(--text); line-height:1; }
.donut-sub { font-size:0.56rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); margin-top:3px; }
.ret-item { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid var(--divider); }
.ret-item:last-of-type { border-bottom:none; }
.ret-ic { width:30px; height:30px; border-radius:9px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:0.78rem; flex-shrink:0; }
.ret-info { display:flex; justify-content:space-between; align-items:center; width:100%; }
.ret-lbl { font-size:0.76rem; color:var(--text-muted); font-weight:600; }
.ret-val { font-size:0.86rem; font-weight:800; color:var(--text); }
.ret-health { margin-top:12px; padding-top:12px; border-top:1px solid var(--divider); }
.ret-health-top { display:flex; justify-content:space-between; align-items:center; font-size:0.72rem; color:var(--text-muted); margin-bottom:7px; font-weight:700; }
.ret-health-bar { height:5px; background:var(--pill-bg); border-radius:999px; overflow:hidden; }
.ret-health-bar div { height:100%; border-radius:999px; }

.table-card { padding:0; overflow:hidden; }
.table-head { display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid var(--divider); flex-wrap:wrap; gap:10px; }
.table-meta { font-size:0.72rem; color:var(--text-muted); margin-top:2px; display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
.tbl-search { display:flex; align-items:center; gap:8px; background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:7px 12px; }
.tbl-search i { color:var(--text-muted); font-size:0.78rem; }
.tbl-search input { background:none; border:none; outline:none; color:var(--text); font-family:inherit; font-size:0.8rem; width:170px; }
.table-responsive { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { text-align:left; font-size:0.62rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); padding:11px 16px; border-bottom:1px solid var(--divider); background:var(--pill-bg); white-space:nowrap; }
th.sortable { cursor:pointer; user-select:none; }
th.sortable:hover { color:var(--text); }
.trow td { padding:12px 16px; border-bottom:1px solid var(--divider); font-size:0.8rem; color:var(--text); vertical-align:middle; white-space:nowrap; }
.period-cell { display:flex; align-items:center; gap:7px; }
.desc-cell { color:var(--text-muted) !important; font-size:0.75rem !important; max-width:210px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.mbar-wrap { display:flex; align-items:center; gap:8px; min-width:86px; }
.mbar { height:4px; border-radius:4px; min-width:4px; }
.badge-new { display:inline-flex; align-items:center; gap:4px; background:var(--lime-solid); color:var(--lime-ink); font-size:0.65rem; padding:3px 8px; border-radius:999px; font-weight:800; }
.status-badge { display:inline-flex; align-items:center; gap:4px; font-size:0.65rem; padding:4px 9px; border-radius:999px; font-weight:800; }
.s-profit { background:rgba(161,255,90,0.14); color:var(--neon-main); }
.s-loss { background:rgba(255,90,90,0.14); color:var(--neon-red); }
tfoot .sum-row td { padding:13px 16px; border-top:1px solid var(--divider); background:var(--pill-bg); font-size:0.8rem; color:var(--text); white-space:nowrap; }

.filter-label { display:flex; align-items:center; gap:6px; font-size:0.64rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); margin-bottom:6px; }
.filter-select { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; color:var(--text); padding:9px 12px; font-family:inherit; font-size:0.82rem; font-weight:600; outline:none; width:100%; }
.btn-preset { flex:1; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); padding:7px 10px; border-radius:10px; font-size:0.72rem; font-weight:800; cursor:pointer; font-family:inherit; }
.btn-preset:hover { border-color:var(--lime-solid); }
.btn-filter { display:inline-flex; align-items:center; justify-content:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:10px 18px; font-family:inherit; font-size:0.8rem; font-weight:800; cursor:pointer; width:100%; }

.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.72); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:14px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:24px; width:100%; max-width:440px; padding:20px; }
.toast { position:fixed; top:20px; right:20px; z-index:99999; background:var(--card-solid); color:var(--text); border:1px solid var(--card-border); border-left:3px solid var(--lime-solid); padding:12px 18px; border-radius:14px; display:flex; align-items:center; gap:10px; transform:translateX(140%); transition:0.35s; font-size:0.82rem; font-weight:700; box-shadow:var(--card-shadow); }
.toast.show { transform:translateX(0); }

@media(max-width:1400px) { .stats-grid { grid-template-columns:repeat(3,1fr); } }
@media(max-width:1100px) { .chart-grid { grid-template-columns:1fr; } }
@media(max-width:768px) {
    .perf-head { margin-bottom:12px; }
    .perf-head > div:first-child { display:none !important; }
    .perf-head h1 { font-size:1.3rem; }
    .hl-actions { width:100%; display:flex !important; flex-wrap:nowrap !important; gap:6px !important; }
    .hl-actions .btn-pill-sec, .hl-actions .btn-pill-prim { flex:1; justify-content:center; padding:7px 8px; font-size:0.71rem; }
    .hide-mob { display:none !important; }
    .retention-card-mob-hide { display:none !important; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:8px; }
    .stat-card { padding:12px; border-radius:16px; }
    .sc-val { font-size:1.05rem; }
    .ios-card { padding:14px; border-radius:18px; }
    .chart-canvas-wrap { min-height:230px; }
    .tbl-search { width:100%; }
    .tbl-search input { width:100%; }
}
@media print { .sidebar,.hl-actions,.chart-toggle-group,.tbl-search,.toast,.ambient-glow,.bottom-nav-wrap{display:none!important;} .main-content{margin-left:0!important;width:100%!important;} }
</style>
@endpush

@section('content')
<div class="perf-head">
    <div>
        <h1>Performance Report</h1>
        <p>Analisis keuangan &amp; metrik pertumbuhan periode {{ $monthNames[$startM] }} {{ $startY }} &ndash; {{ $monthNames[$endM] }} {{ $endY }}.</p>
    </div>
    <div class="hl-actions">
        <button type="button" class="btn-pill-sec" onclick="document.getElementById('perfFilterModal').classList.add('active')"><i class="fa-solid fa-sliders"></i> Filter<span class="hide-mob"> ({{ $monthNames[$startM] }} '{{ substr((string)$startY, -2) }} - {{ $monthNames[$endM] }} '{{ substr((string)$endY, -2) }})</span></button>
        <a href="{{ route('performance.neraca') }}" class="btn-pill-sec"><i class="fa-solid fa-scale-balanced"></i> Neraca</a>
        <button type="button" class="btn-pill-sec" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
        <button type="button" class="btn-pill-prim" onclick="exportCSV()"><i class="fa-solid fa-file-csv"></i> Export</button>
    </div>
</div>

<!-- MODAL FILTER PERIODE PERFORMANCE -->
<div class="modal-overlay" id="perfFilterModal" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3 style="font-size:1rem;font-weight:700;color:var(--text);">Filter Periode</h3>
            <button type="button" onclick="document.getElementById('perfFilterModal').classList.remove('active')" style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="GET" action="{{ route('performance.index') }}" id="filterForm">
            <div style="margin-bottom:12px;">
                <label class="filter-label"><i class="fa-solid fa-hourglass-start"></i> DARI</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <select name="start_m" class="filter-select">
                        @for($i=1;$i<=12;$i++) @php $v = sprintf('%02d', $i); @endphp
                            <option value="{{ $v }}" @selected($v === $startM)>{{ $monthNames[$v] }}</option>
                        @endfor
                    </select>
                    <select name="start_y" class="filter-select">
                        @for($y=2024;$y<=2030;$y++)
                            <option value="{{ $y }}" @selected($y === $startY)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div style="margin-bottom:14px;">
                <label class="filter-label"><i class="fa-solid fa-hourglass-end"></i> SAMPAI</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <select name="end_m" class="filter-select">
                        @for($i=1;$i<=12;$i++) @php $v = sprintf('%02d', $i); @endphp
                            <option value="{{ $v }}" @selected($v === $endM)>{{ $monthNames[$v] }}</option>
                        @endfor
                    </select>
                    <select name="end_y" class="filter-select">
                        @for($y=2024;$y<=2030;$y++)
                            <option value="{{ $y }}" @selected($y === $endY)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:6px;margin-bottom:14px;">
                <button type="button" class="btn-preset" onclick="setPreset(3)">3M</button>
                <button type="button" class="btn-preset" onclick="setPreset(6)">6M</button>
                <button type="button" class="btn-preset" onclick="setPreset(12)">1Y</button>
                <button type="button" class="btn-preset" onclick="setPreset(0)">ALL</button>
            </div>
            <button type="submit" class="btn-filter"><i class="fa-solid fa-rotate"></i> Terapkan Filter</button>
        </form>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="sc-top"><div class="sc-icon lime"><i class="fa-solid fa-sack-dollar"></i></div><div class="sc-badge up"><i class="fa-solid fa-arrow-trend-up"></i></div></div>
        <div class="sc-label">Total Omzet</div>
        <div class="sc-val">Rp {{ number_format($totalOmzet / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-user-plus" style="color:var(--neon-sec)"></i><span>+{{ $newClients }} klien baru</span></div>
    </div>
    <div class="stat-card">
        <div class="sc-top"><div class="sc-icon lime"><i class="fa-solid fa-circle-dollar-to-slot"></i></div><div class="sc-badge up"><i class="fa-solid fa-{{ $totalProfit >= 0 ? 'arrow-trend-up' : 'arrow-trend-down' }}"></i></div></div>
        <div class="sc-label">Total Profit</div>
        <div class="sc-val" style="color:{{ $totalProfit >= 0 ? 'var(--neon-main)' : 'var(--neon-red)' }}">Rp {{ number_format($totalProfit / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-percent" style="color:var(--neon-main)"></i><span>{{ $avgMargin }}% margin</span></div>
    </div>
    <div class="stat-card">
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="sc-badge"><i class="fa-solid fa-arrow-trend-down"></i></div></div>
        <div class="sc-label">Total Pengeluaran</div>
        <div class="sc-val">Rp {{ number_format($totalExpense / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-gears"></i><span>Operational cost</span></div>
    </div>
    <div class="stat-card">
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-people-group"></i></div><div class="sc-badge up"><i class="fa-solid fa-circle-check"></i></div></div>
        <div class="sc-label">Active Clients</div>
        <div class="sc-val">{{ $rtActive }}</div>
        <div class="sc-foot"><i class="fa-solid fa-user-check" style="color:var(--neon-sec)"></i><span>{{ $rtSuspend }} Suspended</span></div>
    </div>
    <div class="stat-card">
        <div class="sc-top"><div class="sc-icon lime"><i class="fa-solid fa-trophy"></i></div><div class="sc-badge up"><i class="fa-solid fa-crown"></i></div></div>
        <div class="sc-label">Best Month</div>
        <div class="sc-val" style="font-size:1.05rem;">{{ $bestMonth['label'] }}</div>
        <div class="sc-foot"><i class="fa-solid fa-bolt" style="color:var(--neon-main)"></i><span>Rp {{ $bestMonth['profit'] !== null ? number_format($bestMonth['profit'] / 1e6, 1) : 0 }}jt</span></div>
    </div>
    <div class="stat-card">
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-chart-simple"></i></div><div class="sc-badge"><i class="fa-solid fa-wave-square"></i></div></div>
        <div class="sc-label">Avg Monthly Profit</div>
        <div class="sc-val" style="font-size:1.05rem;">Rp {{ number_format($avgMonthly / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-calendar-days"></i><span>per bulan</span></div>
    </div>
</div>

<div class="chart-grid">
    <div class="ios-card chart-main">
        <div class="chart-head">
            <div>
                <div class="sec-label"><i class="fa-solid fa-chart-area"></i> GROWTH WAVE</div>
                <div class="chart-legend">
                    <span><svg width="8" height="8"><circle cx="4" cy="4" r="4" fill="#4efdc4"/></svg> Cash In</span>
                    <span><svg width="8" height="8"><circle cx="4" cy="4" r="4" fill="#a1ff5a"/></svg> Profit</span>
                    <span><svg width="8" height="8"><circle cx="4" cy="4" r="4" fill="#ff5a5a"/></svg> Cash Out</span>
                </div>
            </div>
            <div class="chart-toggle-group">
                <button type="button" class="ctoggle active" onclick="switchChart('line',this)" title="Line"><i class="fa-solid fa-chart-line"></i></button>
                <button type="button" class="ctoggle" onclick="switchChart('bar',this)" title="Bar"><i class="fa-solid fa-chart-bar"></i></button>
            </div>
        </div>
        <div class="chart-canvas-wrap"><canvas id="perfChart"></canvas></div>
    </div>

    <div class="ios-card retention-card-mob-hide">
        <div class="sec-label"><i class="fa-solid fa-heart-pulse"></i> CLIENT RETENTION</div>
        <div class="donut-outer">
            <canvas id="donutChart" width="150" height="150"></canvas>
            <div class="donut-center">
                <div class="donut-pct">{{ $retentionPct }}%</div>
                <div class="donut-sub">RETAINED</div>
            </div>
        </div>
        <div>
            <div class="ret-item"><div class="ret-ic" style="color:var(--neon-sec);"><i class="fa-solid fa-circle-check"></i></div><div class="ret-info"><span class="ret-lbl">Active</span><span class="ret-val" style="color:var(--neon-sec)">{{ $rtActive }}</span></div></div>
            <div class="ret-item"><div class="ret-ic" style="color:var(--neon-red);"><i class="fa-solid fa-circle-xmark"></i></div><div class="ret-info"><span class="ret-lbl">Suspended</span><span class="ret-val" style="color:var(--neon-red)">{{ $rtSuspend }}</span></div></div>
            <div class="ret-item"><div class="ret-ic" style="color:var(--text-muted);"><i class="fa-solid fa-users"></i></div><div class="ret-info"><span class="ret-lbl">Total</span><span class="ret-val">{{ $totalClients }}</span></div></div>
            <div class="ret-health">
                <div class="ret-health-top">
                    <span><i class="fa-solid fa-signal"></i> Health Score</span>
                    <span style="color:{{ $retentionPct >= 80 ? 'var(--neon-main)' : ($retentionPct >= 50 ? 'var(--neon-orange)' : 'var(--neon-red)') }}">
                        {{ $retentionPct >= 80 ? 'Excellent' : ($retentionPct >= 50 ? 'Good' : 'Critical') }}
                    </span>
                </div>
                <div class="ret-health-bar"><div style="width:{{ $retentionPct }}%;background:{{ $retentionPct >= 80 ? 'var(--neon-main)' : ($retentionPct >= 50 ? 'var(--neon-orange)' : 'var(--neon-red)') }}"></div></div>
            </div>
        </div>
    </div>
</div>

<div class="ios-card table-card">
    <div class="table-head">
        <div>
            <div class="sec-label"><i class="fa-solid fa-table-list"></i> MONTHLY BREAKDOWN</div>
            <div class="table-meta">
                <i class="fa-solid fa-calendar-range"></i>
                {{ $monthNames[$startM] . ' ' . $startY }} &mdash; {{ $monthNames[$endM] . ' ' . $endY }}
                &middot; <i class="fa-solid fa-layer-group"></i> {{ count($tableData) }} periode
            </div>
        </div>
        <div class="tbl-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="tableSearch" placeholder="Cari periode…" oninput="filterTable(this.value)">
        </div>
    </div>
    <div class="table-responsive">
        <table id="mainTable">
            <thead>
                <tr>
                    <th><i class="fa-solid fa-calendar-days"></i> Periode</th>
                    <th><i class="fa-solid fa-receipt"></i> Detail Transaksi</th>
                    <th class="sortable" onclick="sortTable(2)"><i class="fa-solid fa-arrow-up-right-dots"></i> Cash In <i class="fa-solid fa-sort sort-ic"></i></th>
                    <th class="sortable" onclick="sortTable(3)"><i class="fa-solid fa-arrow-down-right-dots"></i> Cash Out <i class="fa-solid fa-sort sort-ic"></i></th>
                    <th class="sortable" onclick="sortTable(4)"><i class="fa-solid fa-scale-balanced"></i> Profit <i class="fa-solid fa-sort sort-ic"></i></th>
                    <th><i class="fa-solid fa-percent"></i> Margin</th>
                    <th><i class="fa-solid fa-user-plus"></i> New</th>
                    <th><i class="fa-solid fa-tag"></i> Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse($tableData as $row)
                @php
                    $ip = $row['profit'] >= 0;
                    $mc = $row['margin'] >= 30 ? 'var(--neon-main)' : ($row['margin'] >= 0 ? 'var(--neon-orange)' : 'var(--neon-red)');
                @endphp
                <tr class="trow">
                    <td><div class="period-cell"><i class="fa-solid fa-calendar-check" style="color:var(--neon-sec);font-size:.65rem;opacity:.8"></i><strong>{{ $row['period'] }}</strong></div></td>
                    <td class="desc-cell" title="{{ $row['desc'] }}">{{ $row['desc'] }}</td>
                    <td style="color:var(--neon-sec);font-weight:700;">+ Rp {{ number_format($row['income']) }}</td>
                    <td style="color:var(--neon-red);font-weight:700;">&minus; Rp {{ number_format($row['expense']) }}</td>
                    <td style="color:{{ $ip ? 'var(--neon-main)' : 'var(--neon-red)' }};font-weight:800">{{ $ip ? '' : '−' }}Rp {{ number_format(abs($row['profit'])) }}</td>
                    <td><div class="mbar-wrap"><div class="mbar" style="width:{{ min(abs($row['margin']), 100) }}%;background:{{ $mc }}"></div><span style="color:{{ $mc }};font-size:.73rem;font-weight:700">{{ $row['margin'] }}%</span></div></td>
                    <td>@if($row['nc'] > 0)<span class="badge-new"><i class="fa-solid fa-user-plus"></i> +{{ $row['nc'] }}</span>@else<span style="color:var(--text-dim)">&mdash;</span>@endif</td>
                    <td><span class="status-badge {{ $ip ? 's-profit' : 's-loss' }}"><i class="fa-solid fa-{{ $ip ? 'circle-check' : 'circle-xmark' }}"></i> {{ $ip ? 'Profit' : 'Loss' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:42px;color:var(--text-muted);font-size:.85rem;">Tidak ada data untuk periode ini</td></tr>
            @endforelse
            </tbody>
            <tfoot>
                <tr class="sum-row">
                    <td colspan="2"><strong>&Sigma; TOTAL PERIODE</strong></td>
                    <td style="color:var(--neon-sec);font-weight:700">Rp {{ number_format($totalOmzet) }}</td>
                    <td style="color:var(--neon-red);font-weight:700">Rp {{ number_format($totalExpense) }}</td>
                    <td style="color:{{ $totalProfit >= 0 ? 'var(--neon-main)' : 'var(--neon-red)' }};font-weight:800">Rp {{ number_format($totalProfit) }}</td>
                    <td style="color:{{ $avgMargin >= 30 ? 'var(--neon-main)' : 'var(--neon-orange)' }};font-weight:700">{{ $avgMargin }}%</td>
                    <td><span class="badge-new"><i class="fa-solid fa-users"></i> +{{ $newClients }}</span></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="toast" id="toast"><i class="toast-ic fa-solid fa-circle-check" style="color:var(--lime-solid)"></i><span id="toastMsg">Berhasil</span></div>
@endsection

@push('scripts')
<script>
const chartLabels  = @json($labels);
const chartIncome  = @json($chartIncome);
const chartProfit  = @json($chartProfit);
const chartExpense = @json($chartExpense);
const tableDataRaw = @json($tableData);
const rtActive     = {{ (int) $rtActive }};
const rtSuspend    = {{ (int) $rtSuspend }};

let perfChart;
function initChart(type = 'line') {
    const cv = document.getElementById('perfChart');
    if (!cv) return;
    const ctx = cv.getContext('2d');
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    const gridCol = isLight ? 'rgba(17,24,39,0.06)' : 'rgba(255,255,255,.04)';
    const tickCol = isLight ? '#6b7280' : '#888';
    if (perfChart) perfChart.destroy();
    const il = type === 'line';
    const gI = ctx.createLinearGradient(0,0,0,280);
    gI.addColorStop(0,isLight?'rgba(13,148,136,.18)':'rgba(78,253,196,.2)'); gI.addColorStop(1,'rgba(78,253,196,0)');
    const gP = ctx.createLinearGradient(0,0,0,280);
    gP.addColorStop(0,isLight?'rgba(184,248,59,.35)':'rgba(161,255,90,.2)'); gP.addColorStop(1,'rgba(161,255,90,0)');
    perfChart = new Chart(ctx, {
        type,
        data: {
            labels: chartLabels,
            datasets: [
                { label:'Income', data:chartIncome, borderColor:isLight?'#0d9488':'#4efdc4', backgroundColor:il?gI:'rgba(78,253,196,.22)', borderWidth:2.5, fill:il, tension:.42, pointRadius:il?4:0, pointBackgroundColor:isLight?'#fff':'#050505', pointBorderColor:isLight?'#0d9488':'#4efdc4', pointHoverRadius:7 },
                { label:'Net Profit', data:chartProfit, borderColor:isLight?'#65a30d':'#a1ff5a', backgroundColor:il?gP:'rgba(161,255,90,.22)', borderWidth:2.5, fill:il, tension:.42, pointRadius:il?4:0, pointBackgroundColor:isLight?'#fff':'#050505', pointBorderColor:isLight?'#65a30d':'#a1ff5a', pointHoverRadius:7 },
                { label:'Expense', data:chartExpense, borderColor:isLight?'#dc2626':'#ff5a5a', backgroundColor:il?'transparent':'rgba(255,90,90,.22)', borderWidth:2, fill:false, tension:.42, borderDash:il?[6,4]:[], pointRadius:0, pointHoverRadius:5 }
            ]
        },
        options: {
            responsive:true, maintainAspectRatio:false,
            plugins:{
                legend:{display:false},
                tooltip:{
                    mode:'index', intersect:false, backgroundColor:isLight?'#111827':'#17181e', borderColor:'rgba(255,255,255,.08)', borderWidth:1,
                    callbacks:{ label: c => `  ${c.dataset.label}: Rp ${c.raw>=1e6?(c.raw/1e6).toFixed(1)+'jt':new Intl.NumberFormat('id').format(c.raw)}` }
                }
            },
            scales:{
                y:{ grid:{color:gridCol}, ticks:{color:tickCol,callback:v=>v>=1e6?(v/1e6).toFixed(0)+'jt':v} },
                x:{ grid:{display:false}, ticks:{color:tickCol} }
            }
        }
    });
}
window.addEventListener('hvm:themechange', () => initChart(perfChart ? perfChart.config.type : 'line'));
function switchChart(type,btn) { document.querySelectorAll('.ctoggle').forEach(b=>b.classList.remove('active')); btn.classList.add('active'); initChart(type); }
function initDonut() {
    const c = document.getElementById('donutChart');
    if (!c) return;
    new Chart(c.getContext('2d'),{
        type:'doughnut',
        data:{datasets:[{data:[rtActive,rtSuspend>0?rtSuspend:0.01],backgroundColor:['#4efdc4','#ff5a5a'],borderColor:'transparent',borderWidth:0}]},
        options:{cutout:'74%',responsive:false,plugins:{legend:{display:false},tooltip:{enabled:false}}}
    });
}
initChart('line'); initDonut();

function setPreset(m) {
    const now=new Date(), f=document.getElementById('filterForm');
    let sm,sy;
    if(m===0){sm='01';sy=2024;}
    else{const d=new Date(now.getFullYear(),now.getMonth()-m+1,1);sm=String(d.getMonth()+1).padStart(2,'0');sy=d.getFullYear();}
    f.start_m.value=sm; f.start_y.value=sy;
    f.end_m.value=String(now.getMonth()+1).padStart(2,'0'); f.end_y.value=now.getFullYear();
    f.submit();
}
function filterTable(q) {
    const kw=q.toLowerCase();
    document.querySelectorAll('#mainTable tbody tr').forEach(r=>{r.style.display=r.textContent.toLowerCase().includes(kw)?'':'none';});
}
const sd={};
function sortTable(col) {
    const tb=document.querySelector('#mainTable tbody');
    if(!tb) return;
    const rows=[...tb.querySelectorAll('tr')];
    sd[col]=!sd[col];
    rows.sort((a,b)=>{
        const va=parseFloat((a.cells[col]?.textContent||'').replace(/[^0-9.-]/g,''))||0;
        const vb=parseFloat((b.cells[col]?.textContent||'').replace(/[^0-9.-]/g,''))||0;
        return sd[col]?vb-va:va-vb;
    });
    rows.forEach(r=>tb.appendChild(r));
}
function exportCSV() {
    const h=['Periode','Detail','Income','Expense','Profit','Margin%','New Clients'];
    const rows=tableDataRaw.map(r=>[r.period,r.desc,r.income,r.expense,r.profit,r.margin,r.nc]);
    let csv='\uFEFF'+h.join(',')+'\n';
    rows.forEach(r=>{csv+=r.map(c=>`"${String(c).replace(/"/g,'""')}"`).join(',')+'\n';});
    const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
    const url=URL.createObjectURL(blob);
    const a=document.createElement('a'); a.href=url; a.download='performance_report.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    showToast('CSV berhasil diexport!');
}
function showToast(msg) {
    const t=document.getElementById('toast'); document.getElementById('toastMsg').textContent=msg;
    t.className='toast show'; setTimeout(()=>t.classList.remove('show'),3000);
}
</script>
@endpush
