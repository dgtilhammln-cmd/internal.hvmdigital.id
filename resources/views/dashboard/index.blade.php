@extends('layouts.app')

@section('title', 'Dashboard Overview — HVM Digital')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
.ov-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.ov-title h1 {
    font-size: 1.55rem;
    font-weight: 900;
    line-height: 1.2;
    color: var(--text);
}
.ov-title p {
    font-size: 0.8rem;
    color: var(--text-muted);
    margin-top: 3px;
}

.ov-controls {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.ov-select {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    color: var(--text);
    border-radius: 999px;
    padding: 8px 30px 8px 14px;
    font-size: 0.78rem;
    font-weight: 700;
    font-family: inherit;
    outline: none;
    cursor: pointer;
    -webkit-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23888'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    box-shadow: var(--card-shadow);
}
.ov-select option { background: var(--card-solid); color: var(--text); }

.ov-sensor-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    color: var(--text-muted);
    border-radius: 999px;
    padding: 8px 14px;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    box-shadow: var(--card-shadow);
}
.ov-sensor-btn.active {
    background: rgba(255, 90, 90, 0.12);
    border-color: rgba(255, 90, 90, 0.35);
    color: var(--neon-red);
}
body.sensor-on .sensor-val {
    filter: blur(7px);
    user-select: none;
}

/* Bento Grids */
.bento-top {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 16px;
}
.bento-mid {
    display: grid;
    grid-template-columns: 1.45fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.bento-bot {
    display: grid;
    grid-template-columns: 1fr 1.25fr;
    gap: 16px;
}

.b-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 22px;
    padding: 20px;
    box-shadow: var(--card-shadow);
    display: flex;
    flex-direction: column;
    min-width: 0;
}

/* Highlight Lime Card (like Image 2 "Keep it up!") */
.b-card-lime {
    background: #b8f83b !important;
    border-color: transparent !important;
    color: #111318 !important;
    box-shadow: 0 12px 32px rgba(184, 248, 59, 0.25) !important;
}
.b-card-lime .b-muted { color: #364912 !important; }
.b-card-lime .b-pill-dark {
    background: #17181e;
    color: #ffffff;
    border-radius: 999px;
    padding: 5px 12px;
    font-size: 0.68rem;
    font-weight: 800;
}

.b-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
}
.b-head-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.b-ico {
    width: 38px;
    height: 38px;
    border-radius: 13px;
    background: var(--lime-solid);
    color: var(--lime-ink);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.92rem;
    flex-shrink: 0;
}
.b-label {
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--text-muted);
}
.b-badge {
    font-size: 0.65rem;
    font-weight: 800;
    padding: 5px 11px;
    border-radius: 999px;
    white-space: nowrap;
}
.b-badge.warn { background: rgba(255, 159, 67, 0.14); color: var(--neon-orange); }
.b-badge.info { background: rgba(59, 130, 246, 0.14); color: #3b82f6; }
.b-badge.good { background: var(--lime-solid); color: var(--lime-ink); }

.b-big {
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--text);
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}
.b-sub {
    font-size: 0.76rem;
    color: var(--text-muted);
    margin-top: 4px;
    font-weight: 600;
}

.prog-track {
    width: 100%;
    height: 7px;
    border-radius: 999px;
    background: var(--pill-bg);
    overflow: hidden;
    margin: 14px 0 8px;
}
.prog-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #a1ff5a, #4efdc4);
    transition: width 0.5s ease;
}
html[data-theme="light"] .prog-fill {
    background: #17181e;
}

.prog-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--text-muted);
}

.mini-stats-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: auto;
    padding-top: 12px;
}
.mini-box {
    background: var(--pill-bg);
    border: 1px solid var(--card-border);
    border-radius: 14px;
    padding: 11px 12px;
}
.mini-box .mb-v {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--text);
    font-variant-numeric: tabular-nums;
}
.mini-box .mb-l {
    font-size: 0.65rem;
    font-weight: 700;
    color: var(--text-muted);
    margin-top: 2px;
}

.ov-chart-wrap {
    height: 210px;
    position: relative;
    width: 100%;
}

.quick-actions-row {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 14px;
}
.qa-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #17181e;
    color: #fff;
    padding: 9px 14px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    text-decoration: none;
}
.qa-btn.outline {
    background: rgba(17, 24, 39, 0.08);
    color: #111318;
}

.list-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 14px;
    background: var(--pill-bg);
    margin-bottom: 8px;
}
.list-row:last-child { margin-bottom: 0; }
.lr-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    flex: 1;
}
.lr-ico {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    color: var(--neon-main);
    flex-shrink: 0;
}
html[data-theme="light"] .lr-ico { color: #111318; }
.lr-title {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.lr-sub {
    font-size: 0.68rem;
    color: var(--text-muted);
}
.lr-pill {
    background: var(--lime-solid);
    color: var(--lime-ink);
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 800;
    white-space: nowrap;
    flex-shrink: 0;
}

@media (max-width: 1180px) {
    .bento-top { grid-template-columns: 1fr 1fr; }
    .bento-mid, .bento-bot { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
    .ov-title h1 { font-size: 1.3rem; }
    .ov-controls { width: 100%; }
    .ov-select { flex: 1; }
    .bento-top { grid-template-columns: 1fr; gap: 12px; }
    .bento-mid, .bento-bot { gap: 12px; }
    .b-card { padding: 16px; border-radius: 20px; }
    .b-big { font-size: 1.32rem; }
    .ov-chart-wrap { height: 185px; }
}
</style>
@endpush

@section('content')
<div class="ov-header">
    <div class="ov-title">
        <h1>Halo, {{ $userName }}</h1>
        <p>Ringkasan performa &amp; aktivitas HVM Digital &mdash; {{ $monthLabel }} {{ $selectedYear }}</p>
    </div>

    <form method="GET" action="{{ route('dashboard') }}" class="ov-controls">
        <select name="m" class="ov-select" onchange="this.form.submit()">
            @foreach($monthNames as $mk => $ml)
                <option value="{{ $mk }}" @selected($mk === $selectedMonth)>{{ $ml }}</option>
            @endforeach
        </select>
        <select name="y" class="ov-select" onchange="this.form.submit()">
            @for($y = (int) date('Y') + 1; $y >= 2024; $y--)
                <option value="{{ $y }}" @selected($y === $selectedYear)>{{ $y }}</option>
            @endfor
        </select>
        @if($isSuper)
            <button type="button" class="ov-sensor-btn" id="sensorBtn" onclick="toggleSensor()">
                <i class="fa-solid fa-eye-slash"></i>
                <span id="sensorLbl">Sensor</span>
            </button>
        @endif
    </form>
</div>

<!-- ROW 1: 3 PROPORTIONAL BENTO KPI CARDS -->
<div class="bento-top">
    <!-- 1. Monthly Target -->
    <div class="b-card">
        <div class="b-head">
            <div class="b-head-left">
                <div class="b-ico"><i class="fa-solid fa-bullseye"></i></div>
                <div class="b-label">Monthly Target</div>
            </div>
            <span class="b-badge {{ $levelTone }}">{{ $levelLabel }}</span>
        </div>
        <div class="b-big sensor-val">
            {{ $isSuper ? 'Rp ' . number_format($achieved / 1000000, 1, ',', '.') . ' jt' : 'Restricted' }}
        </div>
        <div class="b-sub">Target: Rp {{ number_format($monthlyTarget / 1000000, 0) }} jt &bull; {{ $targetPct }}%</div>
        <div class="prog-track">
            <div class="prog-fill" style="width:{{ $targetPct }}%"></div>
        </div>
        <div class="prog-meta">
            <span>Gap: <span class="sensor-val">{{ $isSuper ? 'Rp ' . number_format($targetGap / 1000000, 1, ',', '.') . ' jt' : '•••' }}</span></span>
            <span>{{ $monthLabel }}</span>
        </div>
    </div>

    <!-- 2. Client Deal & Conversion -->
    <div class="b-card">
        <div class="b-head">
            <div class="b-head-left">
                <div class="b-ico"><i class="fa-solid fa-handshake"></i></div>
                <div class="b-label">Client Deal</div>
            </div>
            <span class="b-badge good">+{{ $dealsCount }} Deal</span>
        </div>
        <div class="b-big">{{ $dealsCount }} <span style="font-size:0.85rem;font-weight:700;color:var(--text-muted)">Client Baru</span></div>
        <div class="b-sub">Rate konversi meeting ke deal</div>
        <div class="mini-stats-2">
            <div class="mini-box">
                <div class="mb-v">{{ $conversionRate }}%</div>
                <div class="mb-l">Konversi</div>
            </div>
            <div class="mini-box">
                <div class="mb-v sensor-val">{{ $isSuper ? 'Rp ' . number_format($expenseMonth / 1000000, 1, ',', '.') . 'jt' : '•••' }}</div>
                <div class="mb-l">Expense Bln Ini</div>
            </div>
        </div>
    </div>

    <!-- 3. Meeting & Active Clients -->
    <div class="b-card">
        <div class="b-head">
            <div class="b-head-left">
                <div class="b-ico"><i class="fa-solid fa-calendar-check"></i></div>
                <div class="b-label">Meeting Target</div>
            </div>
            <span class="b-badge info">{{ $meetingsDone }} / {{ $meetingTarget }}</span>
        </div>
        <div class="b-big">{{ $meetingPct }}% <span style="font-size:0.85rem;font-weight:700;color:var(--text-muted)">Tercapai</span></div>
        <div class="b-sub">Total {{ $activeClientsTotal }} klien aktif berjalan</div>
        <div class="prog-track">
            <div class="prog-fill" style="width:{{ $meetingPct }}%"></div>
        </div>
        <div class="prog-meta">
            <span>{{ $meetingsDone }} Meeting</span>
            <span>Target {{ $meetingTarget }}</span>
        </div>
    </div>
</div>

<!-- ROW 2: PROGRESS CHART + LIME HIGHLIGHT CARD -->
<div class="bento-mid">
    <div class="b-card">
        <div class="b-head">
            <div class="b-head-left">
                <div class="b-ico"><i class="fa-solid fa-chart-line"></i></div>
                <div>
                    <div class="b-label">Progress Cashflow 7 Hari</div>
                    <div class="b-sub" style="margin-top:1px;">Pergerakan pemasukan vs pengeluaran</div>
                </div>
            </div>
            @if($isSuper)
                <a href="{{ route('performance.index') }}" class="b-badge good" style="text-decoration:none;">Detail <i class="fa-solid fa-arrow-right"></i></a>
            @endif
        </div>
        <div class="ov-chart-wrap"><canvas id="ovChart"></canvas></div>
    </div>

    <div class="b-card b-card-lime">
        <div class="b-head">
            <div>
                <div style="font-size:1.15rem;font-weight:900;">Status Operasional</div>
                <div class="b-muted" style="font-size:0.76rem;font-weight:600;margin-top:2px;">{{ $levelMsg }}</div>
            </div>
            <span class="b-pill-dark">{{ $monthLabel }}</span>
        </div>

        <div style="font-size:0.72rem;font-weight:800;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:8px;" class="b-muted">
            Meeting Terdekat (14 Hari)
        </div>

        @forelse($upcomingMeetings as $mt)
            <div style="background:rgba(255,255,255,0.65);border-radius:12px;padding:9px 12px;margin-bottom:7px;display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <div style="min-width:0;">
                    <div style="font-size:0.78rem;font-weight:800;color:#111318;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $mt->title ?: ($mt->target_name ?? 'Meeting') }}</div>
                    <div style="font-size:0.66rem;color:#364912;font-weight:600;">{{ date('d M', strtotime($mt->event_date)) }} &bull; {{ substr((string) ($mt->time_start ?? '00:00'), 0, 5) }} &bull; {{ $mt->meeting_mode ?? 'Online' }}</div>
                </div>
            </div>
        @empty
            <div style="background:rgba(255,255,255,0.5);border-radius:12px;padding:12px;font-size:0.76rem;font-weight:600;color:#364912;">
                Tidak ada jadwal meeting dalam 14 hari ke depan.
            </div>
        @endforelse

        @if($isSuper)
            <div class="quick-actions-row">
                <a href="{{ route('payment.index') }}" class="qa-btn"><i class="fa-solid fa-plus"></i> Input Payment</a>
                <a href="{{ route('performance.neraca') }}" class="qa-btn outline"><i class="fa-solid fa-scale-balanced"></i> Cek Neraca</a>
            </div>
        @endif
    </div>
</div>

<!-- ROW 3: LAYANAN AKTIF + TRANSAKSI TERBARU -->
<div class="bento-bot">
    <div class="b-card">
        <div class="b-head">
            <div class="b-head-left">
                <div class="b-ico"><i class="fa-solid fa-layer-group"></i></div>
                <div>
                    <div class="b-label">Layanan Klien Aktif</div>
                    <div class="b-sub" style="margin-top:1px;">Distribusi kontrak berjalan</div>
                </div>
            </div>
        </div>
        @foreach($services as $svc)
            <div class="list-row">
                <div class="lr-left">
                    <div class="lr-ico"><i class="fa-solid {{ $svc['icon'] }}"></i></div>
                    <div>
                        <div class="lr-title">{{ $svc['label'] }}</div>
                        <div class="lr-sub">Kontrak aktif</div>
                    </div>
                </div>
                <span class="lr-pill">{{ $svc['count'] }} Klien</span>
            </div>
        @endforeach
    </div>

    <div class="b-card">
        <div class="b-head">
            <div class="b-head-left">
                <div class="b-ico"><i class="fa-solid fa-wallet"></i></div>
                <div>
                    <div class="b-label">Pemasukan Terbaru</div>
                    <div class="b-sub" style="margin-top:1px;">5 transaksi terakhir tercatat</div>
                </div>
            </div>
            @if($isSuper)
                <a href="{{ route('payment.index') }}" class="b-badge good" style="text-decoration:none;">Semua</a>
            @endif
        </div>
        @forelse($recentPayments as $rp)
            <div class="list-row">
                <div class="lr-left">
                    <div class="lr-ico"><i class="fa-solid fa-arrow-down-left" style="transform:rotate(180deg)"></i></div>
                    <div style="min-width:0;">
                        <div class="lr-title">{{ $rp->company_name ?: '-' }}</div>
                        <div class="lr-sub">{{ $rp->payment_date ? date('d M Y', strtotime($rp->payment_date)) : '-' }} &bull; {{ $rp->payment_type ?: 'Payment' }}</div>
                    </div>
                </div>
                <span class="lr-pill sensor-val">{{ $isSuper ? '+ Rp ' . number_format((float) $rp->amount, 0, ',', '.') : '•••••' }}</span>
            </div>
        @empty
            <div style="font-size:0.8rem;color:var(--text-muted);padding:16px;text-align:center;">Belum ada transaksi tercatat.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleSensor() {
    document.body.classList.toggle('sensor-on');
    const on = document.body.classList.contains('sensor-on');
    const btn = document.getElementById('sensorBtn');
    const lbl = document.getElementById('sensorLbl');
    if (btn) btn.classList.toggle('active', on);
    if (lbl) lbl.textContent = on ? 'Sensor: ON' : 'Sensor';
}

let ovChartInst = null;
function renderOvChart() {
    const cv = document.getElementById('ovChart');
    if (!cv) return;
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    const gridCol = isLight ? 'rgba(17,24,39,0.06)' : 'rgba(255,255,255,0.04)';
    const tickCol = isLight ? '#6b7280' : '#777';
    if (ovChartInst) ovChartInst.destroy();
    ovChartInst = new Chart(cv.getContext('2d'), {
        type: 'line',
        data: {
            labels: @json($trendLabels),
            datasets: [
                {
                    label: 'Income',
                    data: @json($trendIn),
                    borderColor: isLight ? '#65a30d' : '#a1ff5a',
                    backgroundColor: isLight ? 'rgba(184,248,59,0.22)' : 'rgba(161,255,90,0.12)',
                    borderWidth: 2.5,
                    tension: 0.42,
                    fill: true,
                    pointRadius: 3,
                    pointBackgroundColor: isLight ? '#17181e' : '#a1ff5a'
                },
                {
                    label: 'Expense',
                    data: @json($trendOut),
                    borderColor: isLight ? '#dc2626' : '#ff5a5a',
                    borderWidth: 2,
                    tension: 0.42,
                    fill: false,
                    pointRadius: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#17181e',
                    titleColor: '#fff',
                    bodyColor: '#d4d4d8',
                    padding: 10,
                    cornerRadius: 10
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: tickCol, font: { size: 10 } } },
                y: {
                    grid: { color: gridCol },
                    ticks: {
                        color: tickCol,
                        font: { size: 10 },
                        callback: v => v >= 1e6 ? (v / 1e6).toFixed(1) + 'jt' : v
                    }
                }
            }
        }
    });
}
renderOvChart();
window.addEventListener('hvm:themechange', renderOvChart);
</script>
@endpush
