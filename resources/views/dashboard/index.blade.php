@extends('layouts.app')

@section('title', 'HVM Dashboard')

@push('styles')
<style>
.dash-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    padding-bottom: 16px;
    margin-bottom: 20px;
    border-bottom: 1px solid var(--divider);
    flex-wrap: wrap;
}
.dash-header h1 {
    font-size: 1.55rem;
    font-weight: 800;
    color: var(--text);
}
.dash-header p {
    font-size: 0.8rem;
    color: var(--text-muted);
    margin-top: 3px;
}
.dash-controls {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.dash-select {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    color: var(--text);
    border-radius: 12px;
    padding: 8px 28px 8px 12px;
    font-size: 0.8rem;
    font-weight: 700;
    font-family: inherit;
    outline: none;
    cursor: pointer;
    -webkit-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23888'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
}
.dash-select option { background: var(--card-solid); color: var(--text); }
.sensor-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    color: var(--text-muted);
    border-radius: 12px;
    padding: 8px 13px;
    font-size: 0.76rem;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
}
.sensor-btn.active {
    background: rgba(255, 90, 90, 0.14);
    border-color: rgba(255, 90, 90, 0.35);
    color: var(--neon-red);
}
body.sensor-on .sensor-val { filter: blur(7px); user-select: none; }

/* 3-Card Top Deck (Restored Previous Layout, Proportional) */
.targets-deck {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 18px;
}
.target-premium-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 20px;
    padding: 20px;
    box-shadow: var(--card-shadow);
    display: flex;
    flex-direction: column;
    min-width: 0;
    position: relative;
}
.tp-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
}
.tp-label {
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--text-muted);
}
.tp-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 0.66rem;
    font-weight: 800;
    background: var(--pill-bg);
    border: 1px solid var(--card-border);
    color: var(--text);
    white-space: nowrap;
}
.tp-badge.warn { color: var(--neon-orange); border-color: rgba(255, 159, 67, 0.3); }
.tp-badge.info { color: #60a5fa; border-color: rgba(96, 165, 250, 0.3); }
.tp-badge.good { background: var(--lime-solid); color: var(--lime-ink); border-color: transparent; }

.tp-amount-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.tp-achieved {
    font-size: 1.75rem;
    font-weight: 900;
    color: var(--text);
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.tp-separator {
    font-size: 1.1rem;
    color: var(--text-dim);
}
.tp-goal {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--text-muted);
}
.tp-unit {
    font-size: 0.78rem;
    font-weight: 700;
    margin-left: 2px;
    color: var(--text-muted);
}

/* 3-Level Track (Restored) */
.tp-track-wrap {
    margin: 4px 0 18px;
}
.tp-track {
    position: relative;
    height: 8px;
    border-radius: 999px;
    background: var(--pill-bg);
    overflow: visible;
}
.tp-zone {
    position: absolute;
    top: 0;
    height: 100%;
    opacity: 0.16;
}
.zone-red    { background: #ff5a5a; border-radius: 999px 0 0 999px; }
.zone-yellow { background: #ff9f43; }
.zone-green  { background: #a1ff5a; border-radius: 0 999px 999px 0; }
.tp-fill {
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #a1ff5a, #4efdc4);
    transition: width 0.6s ease;
}
.tp-thumb {
    position: absolute;
    top: 50%;
    transform: translate(-50%, -50%);
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #ffffff;
    border: 3px solid #a1ff5a;
    box-shadow: 0 0 10px rgba(161, 255, 90, 0.5);
    transition: left 0.6s ease;
}
.tp-milestones {
    position: relative;
    height: 30px;
    margin-top: 8px;
}
.tp-milestone {
    position: absolute;
    top: 0;
    transform: translateX(-50%);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}
.tp-milestone[style*="left:0%"] { transform: translateX(0); align-items: flex-start; }
.tp-milestone[style*="left:100%"] { transform: translateX(-100%); align-items: flex-end; }
.ms-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--text-dim);
    margin-bottom: 3px;
}
.ms-dot.ms-done { background: #a1ff5a; box-shadow: 0 0 6px #a1ff5a; }
.ms-label {
    font-size: 0.64rem;
    font-weight: 800;
    color: var(--text-muted);
    display: block;
    line-height: 1.1;
}
.ms-tag {
    font-size: 0.55rem;
    color: var(--text-dim);
    display: block;
    white-space: nowrap;
}

.tp-footer {
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid var(--divider);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.tp-stat-label {
    display: block;
    font-size: 0.6rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--text-muted);
    letter-spacing: 0.5px;
}
.tp-stat-val {
    display: block;
    font-size: 0.92rem;
    font-weight: 800;
    color: var(--text);
    margin-top: 2px;
}
.tp-msg {
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--text-muted);
    background: var(--pill-bg);
    padding: 4px 10px;
    border-radius: 999px;
    white-space: nowrap;
}

/* Middle Deal Split */
.deal-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 12px;
    margin: 10px 0 18px;
}
.deal-big {
    font-size: 1.75rem;
    font-weight: 900;
    color: var(--text);
    line-height: 1.1;
}
.deal-sub {
    font-size: 0.65rem;
    font-weight: 700;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-top: 5px;
}

/* Bottom Grid: Meeting Terdekat + Layanan + Transaksi */
.dash-bottom-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
.panel-box {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 20px;
    padding: 18px;
    box-shadow: var(--card-shadow);
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
}
.panel-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--divider);
}
.panel-title {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 7px;
}
.panel-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 9px 11px;
    border-radius: 12px;
    background: var(--pill-bg);
}
.pr-main {
    min-width: 0;
    flex: 1;
}
.pr-title {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.pr-sub {
    font-size: 0.67rem;
    color: var(--text-muted);
}
.pr-pill {
    background: var(--lime-solid);
    color: var(--lime-ink);
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 800;
    white-space: nowrap;
    flex-shrink: 0;
}

@media (max-width: 1200px) {
    .targets-deck, .dash-bottom-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 768px) {
    .dash-header h1 { font-size: 1.32rem; }
    .dash-controls { width: 100%; }
    .dash-select { flex: 1; }
    .targets-deck, .dash-bottom-grid { grid-template-columns: 1fr; gap: 12px; }
    .target-premium-card, .panel-box { padding: 16px; }
    .tp-achieved, .deal-big { font-size: 1.5rem; }
}
</style>
@endpush

@section('content')
<div class="dash-header">
    <div>
        <h1>Dashboard Overview</h1>
        <p>Periode: {{ $monthLabel }} {{ $selectedYear }} &bull; Halo, {{ $userName }}</p>
    </div>

    <form method="GET" action="{{ route('dashboard') }}" class="dash-controls">
        <select name="m" class="dash-select" onchange="this.form.submit()">
            @foreach($monthNames as $mk => $ml)
                <option value="{{ $mk }}" @selected($mk === $selectedMonth)>{{ $ml }}</option>
            @endforeach
        </select>
        <select name="y" class="dash-select" onchange="this.form.submit()">
            @for($y = (int) date('Y') + 1; $y >= 2024; $y--)
                <option value="{{ $y }}" @selected($y === $selectedYear)>{{ $y }}</option>
            @endfor
        </select>
        @if($isSuper)
            <button type="button" class="sensor-btn" id="sensorBtn" onclick="toggleSensor()">
                <i class="fa-solid fa-eye-slash"></i>
                <span id="sensorLbl">Sensor</span>
            </button>
        @endif
    </form>
</div>

<!-- TOP DECK: 3 RESTORED TARGET CARDS -->
<div class="targets-deck">
    <!-- CARD 1: MONTHLY TARGET -->
    <div class="target-premium-card">
        <div class="tp-header">
            <div class="tp-label">MONTHLY TARGET</div>
            <div class="tp-badge {{ $levelTone }}">
                <i class="fa-solid fa-{{ $levelTone === 'good' ? 'circle-check' : ($levelTone === 'info' ? 'chart-line' : 'arrow-down') }}"></i>
                <span>{{ $levelLabel }}</span>
            </div>
        </div>

        <div class="tp-amount-row">
            <div class="tp-achieved sensor-val">
                {{ $isSuper ? 'Rp ' . number_format($achieved / 1000000, 1) : '•••' }}<span class="tp-unit">jt</span>
            </div>
            <div class="tp-separator">/</div>
            <div class="tp-goal">Rp {{ number_format($monthlyTarget / 1000000, 0) }}<span class="tp-unit">jt</span></div>
        </div>

        <div class="tp-track-wrap">
            <div class="tp-track">
                <div class="tp-zone zone-red" style="width:25%;left:0"></div>
                <div class="tp-zone zone-yellow" style="width:25%;left:25%"></div>
                <div class="tp-zone zone-green" style="width:50%;left:50%"></div>
                <div class="tp-fill" style="width:{{ $targetPct }}%"></div>
                <div class="tp-thumb" style="left:{{ $targetPct }}%"></div>
            </div>
            <div class="tp-milestones">
                <div class="tp-milestone" style="left:0%"><div class="ms-dot"></div><span class="ms-label">0</span></div>
                <div class="tp-milestone" style="left:25%"><div class="ms-dot {{ $achieved >= 10000000 ? 'ms-done' : '' }}"></div><span class="ms-label">10jt</span><span class="ms-tag">Target 1</span></div>
                <div class="tp-milestone" style="left:50%"><div class="ms-dot {{ $achieved >= 20000000 ? 'ms-done' : '' }}"></div><span class="ms-label">20jt</span><span class="ms-tag">Target 2</span></div>
                <div class="tp-milestone" style="left:100%"><div class="ms-dot {{ $achieved >= 40000000 ? 'ms-done' : '' }}"></div><span class="ms-label">40jt</span><span class="ms-tag">Reached</span></div>
            </div>
        </div>

        <div class="tp-footer">
            <div><span class="tp-stat-label">Progress</span><span class="tp-stat-val">{{ number_format($targetPct, 1) }}%</span></div>
            <span class="tp-msg">{{ $achieved >= 40000000 ? 'Target Reached!' : ($achieved >= 10000000 ? 'On Track' : 'Butuh Usaha Lebih') }}</span>
            <div style="text-align:right;"><span class="tp-stat-label">Gap Target</span><span class="tp-stat-val sensor-val">{{ $isSuper ? ($targetGap > 0 ? 'Rp ' . number_format($targetGap / 1000000, 1) . 'jt' : 'DONE!') : '•••' }}</span></div>
        </div>
    </div>

    <!-- CARD 2: CLIENT DEAL -->
    <div class="target-premium-card">
        <div class="tp-header">
            <div class="tp-label">CLIENT DEAL</div>
            <div class="tp-badge"><i class="fa-solid fa-user-check"></i><span>{{ $dealsCount }} CLIENT +</span></div>
        </div>

        <div class="deal-row">
            <div>
                <div class="deal-big">{{ $dealsCount }} <span class="tp-unit">Client +</span></div>
                <div class="deal-sub">Total Client Deal</div>
            </div>
            <div style="text-align:right;">
                <div class="deal-big sensor-val" style="font-size:1.45rem;">{{ $isSuper ? 'Rp ' . number_format($achieved / 1000000, 1) : '•••' }}<span class="tp-unit">jt</span></div>
                <div class="deal-sub">Nominal Deal</div>
            </div>
        </div>

        <div class="tp-footer">
            <div><span class="tp-stat-label">Rate Konversi</span><span class="tp-stat-val">{{ number_format($conversionRate, 1) }}%</span></div>
            <span class="tp-msg"><i class="fa-solid fa-handshake"></i> {{ $dealsCount }} Deal / {{ $meetingsDone }} Meet</span>
            <div style="text-align:right;"><span class="tp-stat-label">Periode</span><span class="tp-stat-val">{{ strtoupper($monthLabel) }}</span></div>
        </div>
    </div>

    <!-- CARD 3: MEETING TARGET -->
    <div class="target-premium-card">
        <div class="tp-header">
            <div class="tp-label">MEETING TARGET</div>
            <div class="tp-badge good"><i class="fa-solid fa-calendar-check"></i><span>SINKRON</span></div>
        </div>

        <div class="tp-amount-row">
            <div class="tp-achieved">{{ $meetingsDone }}<span class="tp-unit">meet</span></div>
            <div class="tp-separator">/</div>
            <div class="tp-goal">{{ $meetingTarget }}<span class="tp-unit">meet</span></div>
        </div>

        <div class="tp-track-wrap">
            <div class="tp-track">
                <div class="tp-zone zone-red" style="width:33.3%;left:0"></div>
                <div class="tp-zone zone-yellow" style="width:33.3%;left:33.3%"></div>
                <div class="tp-zone zone-green" style="width:33.4%;left:66.6%"></div>
                <div class="tp-fill" style="width:{{ $meetingPct }}%"></div>
                <div class="tp-thumb" style="left:{{ $meetingPct }}%"></div>
            </div>
            <div class="tp-milestones">
                <div class="tp-milestone" style="left:0%"><div class="ms-dot"></div><span class="ms-label">0</span></div>
                <div class="tp-milestone" style="left:33.3%"><div class="ms-dot {{ $meetingsDone >= 4 ? 'ms-done' : '' }}"></div><span class="ms-label">4</span><span class="ms-tag">Target 1</span></div>
                <div class="tp-milestone" style="left:66.6%"><div class="ms-dot {{ $meetingsDone >= 8 ? 'ms-done' : '' }}"></div><span class="ms-label">8</span><span class="ms-tag">Target 2</span></div>
                <div class="tp-milestone" style="left:100%"><div class="ms-dot {{ $meetingsDone >= 12 ? 'ms-done' : '' }}"></div><span class="ms-label">12</span><span class="ms-tag">Reached</span></div>
            </div>
        </div>

        <div class="tp-footer">
            <div><span class="tp-stat-label">Progress</span><span class="tp-stat-val">{{ number_format($meetingPct, 1) }}%</span></div>
            <span class="tp-msg">{{ $activeClientsTotal }} Active Clients</span>
            <div style="text-align:right;"><span class="tp-stat-label">Target</span><span class="tp-stat-val">{{ $meetingTarget }} Meet</span></div>
        </div>
    </div>
</div>

<!-- BOTTOM PANELS -->
<div class="dash-bottom-grid">
    <!-- 1. Meeting Terdekat -->
    <div class="panel-box">
        <div class="panel-head">
            <div class="panel-title"><i class="fa-solid fa-calendar-day"></i> Meeting Terdekat</div>
            <span class="pr-pill">14 Hari</span>
        </div>
        @forelse($upcomingMeetings as $mt)
            <div class="panel-row">
                <div class="pr-main">
                    <div class="pr-title">{{ $mt->title ?: ($mt->target_name ?? 'Meeting') }}</div>
                    <div class="pr-sub">{{ date('d M Y', strtotime($mt->event_date)) }} &bull; {{ substr((string) ($mt->time_start ?? '00:00'), 0, 5) }} &bull; {{ $mt->meeting_mode ?? 'Online' }}</div>
                </div>
            </div>
        @empty
            <div style="font-size:0.8rem;color:var(--text-muted);padding:16px 6px;text-align:center;">Tidak ada meeting dalam 14 hari ke depan.</div>
        @endforelse
    </div>

    <!-- 2. Layanan Aktif -->
    <div class="panel-box">
        <div class="panel-head">
            <div class="panel-title"><i class="fa-solid fa-layer-group"></i> Layanan Klien Aktif</div>
            <a href="{{ route('clients.index') }}" class="pr-pill" style="text-decoration:none;">Clients</a>
        </div>
        @foreach($services as $svc)
            <div class="panel-row">
                <div class="pr-main">
                    <div class="pr-title"><i class="fa-solid {{ $svc['icon'] }}" style="margin-right:6px;color:var(--neon-main);"></i>{{ $svc['label'] }}</div>
                </div>
                <span class="pr-pill">{{ $svc['count'] }} Klien</span>
            </div>
        @endforeach
    </div>

    <!-- 3. Pemasukan Terbaru -->
    <div class="panel-box">
        <div class="panel-head">
            <div class="panel-title"><i class="fa-solid fa-wallet"></i> Pemasukan Terbaru</div>
            @if($isSuper)
                <a href="{{ route('payment.index') }}" class="pr-pill" style="text-decoration:none;">Semua</a>
            @endif
        </div>
        @forelse($recentPayments as $rp)
            <div class="panel-row">
                <div class="pr-main">
                    <div class="pr-title">{{ $rp->company_name ?: '-' }}</div>
                    <div class="pr-sub">{{ $rp->payment_date ? date('d M Y', strtotime($rp->payment_date)) : '-' }} &bull; {{ $rp->payment_type ?: 'Payment' }}</div>
                </div>
                <span class="pr-pill sensor-val">{{ $isSuper ? '+ Rp ' . number_format((float) $rp->amount, 0, ',', '.') : '•••••' }}</span>
            </div>
        @empty
            <div style="font-size:0.8rem;color:var(--text-muted);padding:16px 6px;text-align:center;">Belum ada transaksi.</div>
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
</script>
@endpush
