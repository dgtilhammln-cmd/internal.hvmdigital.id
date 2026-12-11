@extends('layouts.app')

@section('title', 'Performance Report — HVM')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
.page-headline { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:22px; gap:16px; flex-wrap:wrap; }
.page-headline h1 { font-size:2rem; font-weight:900; line-height:1.1; margin-bottom:6px; background:linear-gradient(180deg,#fff 40%,#444); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.grad-text { background:linear-gradient(135deg,var(--neon-main),var(--neon-sec)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.page-headline p { color:var(--text-muted); font-size:.84rem; }
.hl-actions { display:flex; gap:10px; flex-shrink:0; }
.btn-act { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,.04); border:1px solid var(--card-border); color:#aaa; padding:9px 18px; border-radius:50px; font-size:.78rem; font-weight:700; cursor:pointer; transition:.3s; font-family:inherit; }
.btn-act:hover { color:#fff; border-color:rgba(255,255,255,.2); }
.btn-act-primary { background:rgba(161,255,90,.1); border-color:rgba(161,255,90,.3); color:var(--neon-main); }
.btn-act-primary:hover { background:rgba(161,255,90,.18); border-color:var(--neon-main); box-shadow:0 0 20px rgba(161,255,90,.2); }
.submenu-tabs { display:inline-flex; flex-wrap:wrap; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:4px; gap:6px; margin-bottom:24px; }
.submenu-tab { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border-radius:10px; background:transparent; color:#888; font-weight:700; font-size:0.85rem; text-decoration:none; transition:.2s; border:1px solid transparent; }
.submenu-tab:hover { color:#fff; }
.submenu-tab.active { background:linear-gradient(135deg, rgba(161,255,90,0.15), rgba(78,253,196,0.08)); border-color:rgba(161,255,90,0.3); color:#a1ff5a; }
.top-bar { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:24px; flex-wrap:wrap; }
.filter-glass { display:flex; align-items:center; gap:14px; background:rgba(14,14,14,.8); backdrop-filter:blur(20px); border:1px solid var(--card-border); border-radius:14px; padding:14px 20px; flex-wrap:wrap; }
.filter-label { display:flex; align-items:center; gap:6px; font-size:.58rem; font-weight:800; text-transform:uppercase; letter-spacing:2px; color:#666; margin-bottom:7px; }
.filter-selects { display:flex; gap:8px; }
.filter-select { background:rgba(0,0,0,.5); border:1px solid rgba(255,255,255,.07); border-radius:9px; color:#ddd; padding:8px 28px 8px 12px; font-family:inherit; font-size:.82rem; font-weight:600; outline:none; cursor:pointer; -webkit-appearance:none; appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23555'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 9px center; }
.filter-select option { background:#111; }
.filter-arrow-icon { color:#444; font-size:.85rem; flex-shrink:0; }
.btn-filter { display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg,var(--neon-main),var(--neon-sec)); color:#000; border:none; border-radius:9px; padding:9px 20px; font-family:inherit; font-size:.78rem; font-weight:800; cursor:pointer; white-space:nowrap; }
.preset-wrap { display:flex; align-items:center; gap:6px; background:rgba(14,14,14,.8); border:1px solid var(--card-border); border-radius:14px; padding:10px 14px; }
.preset-label { color:#555; font-size:.75rem; margin-right:2px; }
.btn-preset { background:rgba(255,255,255,.04); border:1px solid var(--card-border); color:#888; padding:6px 13px; border-radius:7px; font-size:.72rem; font-weight:800; cursor:pointer; font-family:inherit; }
.btn-preset:hover { background:rgba(161,255,90,.1); color:var(--neon-main); border-color:rgba(161,255,90,.3); }
.stats-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:14px; margin-bottom:20px; }
.stat-card { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); padding:18px 20px; position:relative; overflow:hidden; transition:transform .25s,box-shadow .25s,border-color .25s; }
.stat-card::before { content:''; position:absolute; inset:0; background:radial-gradient(ellipse at top left,rgba(var(--gc),.09) 0%,transparent 65%); pointer-events:none; }
.stat-card:hover { transform:translateY(-4px); box-shadow:0 12px 36px rgba(0,0,0,.5); border-color:rgba(var(--gc),.22); }
.sc-glow { position:absolute; top:-30px; right:-30px; width:120px; height:120px; border-radius:50%; background:rgba(var(--gc),.1); filter:blur(30px); pointer-events:none; }
.sc-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px; }
.sc-icon { width:40px; height:40px; border-radius:10px; background:rgba(var(--ic),.1); border:1px solid rgba(var(--ic),.2); display:flex; align-items:center; justify-content:center; color:rgb(var(--ic)); font-size:1rem; }
.sc-badge { width:24px; height:24px; border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:.58rem; }
.sc-up { background:rgba(161,255,90,.12); color:var(--neon-main); }
.sc-neutral { background:rgba(78,253,196,.12); color:var(--neon-sec); }
.sc-label { font-size:.58rem; font-weight:800; text-transform:uppercase; letter-spacing:1.5px; color:#777; margin-bottom:6px; }
.sc-val { font-size:1.3rem; font-weight:900; margin-bottom:10px; line-height:1; }
.sc-foot { display:flex; align-items:center; gap:6px; font-size:.68rem; color:#777; border-top:1px solid rgba(255,255,255,.04); padding-top:10px; }
.trend-up { color:var(--neon-main) !important; }
.chart-grid { display:grid; grid-template-columns:1fr 340px; gap:16px; margin-bottom:20px; }
.chart-main { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); padding:22px; display:flex; flex-direction:column; }
.chart-head { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:18px; }
.sec-label { display:inline-flex; align-items:center; gap:7px; font-size:.6rem; font-weight:800; text-transform:uppercase; letter-spacing:2px; color:#777; margin-bottom:4px; }
.chart-legend { display:flex; gap:14px; flex-wrap:wrap; margin-top:4px; }
.chart-legend span { display:flex; align-items:center; gap:6px; font-size:.72rem; color:#777; font-weight:600; }
.chart-canvas-wrap { flex:1; min-height:300px; position:relative; width:100%; }
.chart-toggle-group { display:flex; gap:4px; }
.ctoggle { width:32px; height:32px; border-radius:8px; background:rgba(255,255,255,.04); border:1px solid var(--card-border); color:#666; cursor:pointer; font-size:.8rem; display:flex; align-items:center; justify-content:center; }
.ctoggle.active { background:rgba(161,255,90,.12); border-color:rgba(161,255,90,.3); color:var(--neon-main); }
.retention-card { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); overflow:hidden; }
.ret-wrap { padding:18px 22px 22px; }
.donut-outer { position:relative; width:160px; height:160px; margin:0 auto 22px; }
.donut-center { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center; pointer-events:none; }
.donut-pct { font-size:1.6rem; font-weight:900; color:#fff; line-height:1; }
.donut-sub { font-size:.58rem; text-transform:uppercase; letter-spacing:2px; color:#666; margin-top:3px; }
.ret-item { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid rgba(255,255,255,.04); }
.ret-item:last-of-type { border-bottom:none; }
.ret-ic { width:32px; height:32px; border-radius:8px; background:rgba(var(--rc),.1); border:1px solid rgba(var(--rc),.2); display:flex; align-items:center; justify-content:center; color:rgb(var(--rc)); font-size:.8rem; flex-shrink:0; }
.ret-info { display:flex; justify-content:space-between; width:100%; }
.ret-lbl { font-size:.75rem; color:#888; }
.ret-val { font-size:.85rem; font-weight:800; }
.ret-health { margin-top:14px; padding-top:14px; border-top:1px solid rgba(255,255,255,.04); }
.ret-health-top { display:flex; justify-content:space-between; align-items:center; font-size:.72rem; color:#777; margin-bottom:8px; font-weight:700; }
.ret-health-bar { height:4px; background:rgba(255,255,255,.05); border-radius:4px; overflow:hidden; }
.ret-health-bar div { height:100%; border-radius:4px; }
.table-card { background:var(--card-bg); backdrop-filter:blur(24px); border:1px solid var(--card-border); border-radius:var(--radius); overflow:hidden; }
.table-head { display:flex; justify-content:space-between; align-items:center; padding:20px 24px 18px; border-bottom:1px solid rgba(255,255,255,.04); flex-wrap:wrap; gap:12px; }
.table-meta { font-size:.68rem; color:#666; margin-top:4px; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.tbl-search { display:flex; align-items:center; gap:9px; background:rgba(0,0,0,.4); border:1px solid var(--card-border); border-radius:9px; padding:8px 14px; }
.tbl-search input { background:none; border:none; outline:none; color:#ddd; font-family:inherit; font-size:.82rem; width:180px; }
.table-responsive { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { text-align:left; font-size:.6rem; font-weight:800; text-transform:uppercase; letter-spacing:1.5px; color:#666; padding:12px 18px; border-bottom:1px solid rgba(255,255,255,.04); background:rgba(0,0,0,.25); white-space:nowrap; }
th.sortable { cursor:pointer; user-select:none; }
th.sortable:hover { color:var(--neon-sec); }
.trow td { padding:13px 18px; border-bottom:1px solid rgba(255,255,255,.025); font-size:.82rem; vertical-align:middle; }
.period-cell { display:flex; align-items:center; gap:8px; }
.desc-cell { color:var(--text-muted); font-size:.76rem; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.mbar-wrap { display:flex; align-items:center; gap:8px; min-width:90px; }
.mbar { height:4px; border-radius:4px; min-width:4px; }
.badge-new { display:inline-flex; align-items:center; gap:5px; background:rgba(161,255,90,.1); color:var(--neon-main); border:1px solid rgba(161,255,90,.2); font-size:.65rem; padding:3px 9px; border-radius:5px; font-weight:800; }
.status-badge { display:inline-flex; align-items:center; gap:5px; font-size:.65rem; padding:4px 10px; border-radius:6px; font-weight:800; }
.s-profit { background:rgba(161,255,90,.08); color:var(--neon-main); border:1px solid rgba(161,255,90,.18); }
.s-loss { background:rgba(255,90,90,.08); color:var(--neon-red); border:1px solid rgba(255,90,90,.18); }
tfoot .sum-row td { padding:14px 18px; border-top:1px solid rgba(255,255,255,.07); background:rgba(0,0,0,.2); font-size:.82rem; }
.toast { position:fixed; top:24px; right:24px; z-index:99999; background:#0e0e0e; border:1px solid rgba(255,255,255,.07); border-left:3px solid var(--neon-main); padding:14px 20px; border-radius:12px; display:flex; align-items:center; gap:12px; transform:translateX(130%); transition:.4s; font-size:.85rem; font-weight:600; }
.toast.show { transform:translateX(0); }
@media(max-width:1400px) { .stats-grid { grid-template-columns:repeat(3,1fr); } }
@media(max-width:1100px) { .chart-grid { grid-template-columns:1fr; } }
@media(max-width:768px) {
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
    .submenu-tabs { width:100%; }
    .submenu-tab { flex:1; justify-content:center; font-size:.78rem; padding:9px 10px; }
    .filter-glass { width:100%; }
    .filter-group { flex:1 1 100%; }
    .filter-select { flex:1; }
    .filter-arrow-icon { display:none; }
    .btn-filter { width:100%; justify-content:center; }
    .preset-wrap { width:100%; justify-content:space-between; }
    .btn-preset { flex:1; text-align:center; }
}
@media(max-width:480px) { .stats-grid { grid-template-columns:repeat(2,1fr); gap:8px; } }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:16px; }
.modal-overlay.active { display:flex; }
@media print { .sidebar,.top-bar,.hl-actions,.submenu-tabs,.chart-toggle-group,.tbl-search,.toast,.ambient-glow{display:none!important;} .main-content{margin-left:0!important;width:100%!important;} }
</style>
@endpush

@section('content')
<div class="page-headline">
    <div class="hl-left">
        <h1>Performance <span class="grad-text">Report</span></h1>
        <p>Analisis keuangan &amp; metrik pertumbuhan untuk periode yang dipilih.</p>
    </div>
    <div class="hl-actions" style="flex-wrap:nowrap;overflow-x:auto;">
        <button type="button" class="btn-act" onclick="document.getElementById('perfFilterModal').classList.add('active')"><i class="fa-solid fa-sliders"></i> Filter ({{ $monthNames[$startM] }} '{{ substr((string)$startY, -2) }} - {{ $monthNames[$endM] }} '{{ substr((string)$endY, -2) }})</button>
        <button class="btn-act" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
        <button class="btn-act btn-act-primary" onclick="exportCSV()"><i class="fa-solid fa-file-csv"></i> Export</button>
    </div>
</div>

<!-- MODAL FILTER PERIODE PERFORMANCE -->
<div class="modal-overlay" id="perfFilterModal" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-box" style="background:var(--card-solid);border:1px solid var(--card-border);border-radius:22px;width:100%;max-width:460px;padding:22px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3 style="font-size:1rem;color:var(--text);">Filter Periode</h3>
            <button type="button" onclick="document.getElementById('perfFilterModal').classList.remove('active')" style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="GET" action="{{ route('performance.index') }}" id="filterForm">
            <div style="margin-bottom:12px;">
                <label class="filter-label" style="display:block;margin-bottom:5px;"><i class="fa-solid fa-hourglass-start"></i> DARI</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <select name="start_m" class="filter-select" style="width:100%;">
                        @for($i=1;$i<=12;$i++) @php $v = sprintf('%02d', $i); @endphp
                            <option value="{{ $v }}" @selected($v === $startM)>{{ $monthNames[$v] }}</option>
                        @endfor
                    </select>
                    <select name="start_y" class="filter-select" style="width:100%;">
                        @for($y=2024;$y<=2030;$y++)
                            <option value="{{ $y }}" @selected($y === $startY)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div style="margin-bottom:14px;">
                <label class="filter-label" style="display:block;margin-bottom:5px;"><i class="fa-solid fa-hourglass-end"></i> SAMPAI</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <select name="end_m" class="filter-select" style="width:100%;">
                        @for($i=1;$i<=12;$i++) @php $v = sprintf('%02d', $i); @endphp
                            <option value="{{ $v }}" @selected($v === $endM)>{{ $monthNames[$v] }}</option>
                        @endfor
                    </select>
                    <select name="end_y" class="filter-select" style="width:100%;">
                        @for($y=2024;$y<=2030;$y++)
                            <option value="{{ $y }}" @selected($y === $endY)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap;">
                <button type="button" class="btn-preset" onclick="setPreset(3)">3M</button>
                <button type="button" class="btn-preset" onclick="setPreset(6)">6M</button>
                <button type="button" class="btn-preset" onclick="setPreset(12)">1Y</button>
                <button type="button" class="btn-preset" onclick="setPreset(0)">ALL</button>
            </div>
            <button type="submit" class="btn-filter" style="width:100%;justify-content:center;"><i class="fa-solid fa-rotate"></i> Terapkan Filter</button>
        </form>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card" style="--gc:78,253,196;--ic:78,253,196">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-sack-dollar"></i></div><div class="sc-badge sc-up"><i class="fa-solid fa-arrow-trend-up"></i></div></div>
        <div class="sc-label">Total Omzet</div>
        <div class="sc-val" style="color:var(--neon-sec)">Rp {{ number_format($totalOmzet / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-user-plus" style="color:var(--neon-sec)"></i><span class="trend-up">+{{ $newClients }} klien baru</span></div>
    </div>
    <div class="stat-card" style="--gc:161,255,90;--ic:161,255,90">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-circle-dollar-to-slot"></i></div><div class="sc-badge sc-up"><i class="fa-solid fa-{{ $totalProfit >= 0 ? 'arrow-trend-up' : 'arrow-trend-down' }}"></i></div></div>
        <div class="sc-label">Total Profit</div>
        <div class="sc-val" style="color:var(--neon-main)">Rp {{ number_format($totalProfit / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-percent" style="color:var(--neon-main)"></i><span class="trend-up">{{ $avgMargin }}% margin</span></div>
    </div>
    <div class="stat-card" style="--gc:161,255,90;--ic:161,255,90">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="sc-badge sc-up"><i class="fa-solid fa-arrow-trend-down"></i></div></div>
        <div class="sc-label">Total Pengeluaran</div>
        <div class="sc-val" style="color:var(--neon-main)">Rp {{ number_format($totalExpense / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-gears" style="color:var(--neon-main)"></i><span>Operational cost</span></div>
    </div>
    <div class="stat-card" style="--gc:78,253,196;--ic:78,253,196">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-people-group"></i></div><div class="sc-badge sc-up"><i class="fa-solid fa-circle-check"></i></div></div>
        <div class="sc-label">Active Clients</div>
        <div class="sc-val" style="color:var(--neon-sec)">{{ $rtActive }}</div>
        <div class="sc-foot"><i class="fa-solid fa-user-check" style="color:var(--neon-sec)"></i><span>{{ $rtSuspend }} Suspended</span></div>
    </div>
    <div class="stat-card" style="--gc:161,255,90;--ic:161,255,90">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-trophy"></i></div><div class="sc-badge sc-up"><i class="fa-solid fa-crown"></i></div></div>
        <div class="sc-label">Best Month</div>
        <div class="sc-val" style="color:var(--neon-main);font-size:1.1rem">{{ $bestMonth['label'] }}</div>
        <div class="sc-foot"><i class="fa-solid fa-bolt" style="color:var(--neon-main)"></i><span class="trend-up">Rp {{ $bestMonth['profit'] !== null ? number_format($bestMonth['profit'] / 1e6, 1) : 0 }}jt</span></div>
    </div>
    <div class="stat-card" style="--gc:78,253,196;--ic:78,253,196">
        <div class="sc-glow"></div>
        <div class="sc-top"><div class="sc-icon"><i class="fa-solid fa-chart-simple"></i></div><div class="sc-badge sc-neutral"><i class="fa-solid fa-wave-square"></i></div></div>
        <div class="sc-label">Avg Monthly Profit</div>
        <div class="sc-val" style="color:var(--neon-sec);font-size:1.1rem">Rp {{ number_format($avgMonthly / 1e6, 1) }}jt</div>
        <div class="sc-foot"><i class="fa-solid fa-calendar-days" style="color:var(--neon-sec)"></i><span>per bulan</span></div>
    </div>
</div>

<div class="chart-grid">
    <div class="chart-main">
        <div class="chart-head">
            <div>
                <div class="sec-label"><i class="fa-solid fa-chart-area"></i> GROWTH WAVE</div>
                <div class="chart-legend">
                    <span><svg width="8" height="8"><circle cx="4" cy="4" r="4" fill="#4efdc4"/></svg> Income</span>
                    <span><svg width="8" height="8"><circle cx="4" cy="4" r="4" fill="#a1ff5a"/></svg> Profit</span>
                    <span><svg width="8" height="8"><circle cx="4" cy="4" r="4" fill="#ff5a5a"/></svg> Expense</span>
                </div>
            </div>
            <div class="chart-toggle-group">
                <button type="button" class="ctoggle active" onclick="switchChart('line',this)" title="Line"><i class="fa-solid fa-chart-line"></i></button>
                <button type="button" class="ctoggle" onclick="switchChart('bar',this)" title="Bar"><i class="fa-solid fa-chart-bar"></i></button>
            </div>
        </div>
        <div class="chart-canvas-wrap"><canvas id="perfChart"></canvas></div>
    </div>

    <div class="retention-card">
        <div class="sec-label" style="padding:22px 22px 0"><i class="fa-solid fa-heart-pulse"></i> CLIENT RETENTION</div>
        <div class="ret-wrap">
            <div class="donut-outer">
                <canvas id="donutChart" width="160" height="160"></canvas>
                <div class="donut-center">
                    <div class="donut-pct">{{ $retentionPct }}%</div>
                    <div class="donut-sub">RETAINED</div>
                </div>
            </div>
            <div class="ret-stats">
                <div class="ret-item"><div class="ret-ic" style="--rc:78,253,196"><i class="fa-solid fa-circle-check"></i></div><div class="ret-info"><span class="ret-lbl">Active</span><span class="ret-val" style="color:var(--neon-sec)">{{ $rtActive }}</span></div></div>
                <div class="ret-item"><div class="ret-ic" style="--rc:255,90,90"><i class="fa-solid fa-circle-xmark"></i></div><div class="ret-info"><span class="ret-lbl">Suspended</span><span class="ret-val" style="color:var(--neon-red)">{{ $rtSuspend }}</span></div></div>
                <div class="ret-item"><div class="ret-ic" style="--rc:160,160,160"><i class="fa-solid fa-users"></i></div><div class="ret-info"><span class="ret-lbl">Total</span><span class="ret-val">{{ $totalClients }}</span></div></div>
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
</div>

<div class="table-card">
    <div class="table-head">
        <div>
            <div class="sec-label"><i class="fa-solid fa-table-list"></i> MONTHLY BREAKDOWN</div>
            <div class="table-meta">
                <i class="fa-solid fa-calendar-range"></i>
                {{ $monthNames[$startM] . ' ' . $startY }} &mdash; {{ $monthNames[$endM] . ' ' . $endY }}
                &nbsp;&middot;&nbsp; <i class="fa-solid fa-layer-group"></i> {{ count($tableData) }} periode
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
                    <th class="sortable" onclick="sortTable(2)"><i class="fa-solid fa-arrow-up-right-dots"></i> Income <i class="fa-solid fa-sort sort-ic"></i></th>
                    <th class="sortable" onclick="sortTable(3)"><i class="fa-solid fa-arrow-down-right-dots"></i> Expense <i class="fa-solid fa-sort sort-ic"></i></th>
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
                    <td><div class="period-cell"><i class="fa-solid fa-calendar-check" style="color:var(--neon-sec);font-size:.65rem;opacity:.7"></i><strong>{{ $row['period'] }}</strong></div></td>
                    <td class="desc-cell" title="{{ $row['desc'] }}">{{ $row['desc'] }}</td>
                    <td style="color:var(--neon-sec)">+ Rp {{ number_format($row['income']) }}</td>
                    <td style="color:var(--neon-red)">&minus; Rp {{ number_format($row['expense']) }}</td>
                    <td style="color:{{ $ip ? 'var(--neon-main)' : 'var(--neon-red)' }};font-weight:800">{{ $ip ? '' : '−' }}Rp {{ number_format(abs($row['profit'])) }}</td>
                    <td><div class="mbar-wrap"><div class="mbar" style="width:{{ min(abs($row['margin']), 100) }}%;background:{{ $mc }}"></div><span style="color:{{ $mc }};font-size:.73rem;font-weight:700">{{ $row['margin'] }}%</span></div></td>
                    <td>@if($row['nc'] > 0)<span class="badge-new"><i class="fa-solid fa-user-plus"></i> +{{ $row['nc'] }}</span>@else<span style="color:#444">&mdash;</span>@endif</td>
                    <td><span class="status-badge {{ $ip ? 's-profit' : 's-loss' }}"><i class="fa-solid fa-{{ $ip ? 'circle-check' : 'circle-xmark' }}"></i> {{ $ip ? 'Profit' : 'Loss' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:50px;color:#555;font-size:.85rem;">Tidak ada data untuk periode ini</td></tr>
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

<div class="toast" id="toast"><i class="toast-ic fa-solid fa-circle-check"></i><span id="toastMsg">Berhasil</span></div>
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
    const gridCol = isLight ? 'rgba(17,24,39,0.06)' : 'rgba(255,255,255,.03)';
    const tickCol = isLight ? '#6b7280' : '#777';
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
                    mode:'index', intersect:false, backgroundColor:'#17181e', borderColor:'rgba(255,255,255,.07)', borderWidth:1,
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
