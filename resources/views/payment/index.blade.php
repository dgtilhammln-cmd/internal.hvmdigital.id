@extends('layouts.app')

@section('title', 'Finance | HVM Digital')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/payment.css') }}?v={{ filemtime(public_path('css/payment.css')) }}">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="page-headline">
    <div>
        <h1>Finance Overview</h1>
        <p>Track cashflow, allocations, mutations &amp; analytics.</p>
    </div>
</div>

@if(session('popup_err'))
    <div class="alert-error"><i class="fas fa-exclamation-circle"></i> {{ session('popup_err') }}</div>
@endif

<div class="stats-grid">
    <div class="glass-card">
        <i class="fas fa-arrow-up card-bg-icon icon-in"></i>
        <div class="stat-label">Total Income</div>
        <div class="stat-value val-in">Rp {{ number_format($totalIn / 1000000, 2) }} jt</div>
        <div class="stat-sub">{{ $countIn }} transaksi</div>
    </div>
    <div class="glass-card">
        <i class="fas fa-arrow-down card-bg-icon icon-out"></i>
        <div class="stat-label">Total Expense</div>
        <div class="stat-value val-out">Rp {{ number_format($totalOut / 1000000, 2) }} jt</div>
        <div class="stat-sub">{{ $countOut }} transaksi</div>
    </div>
    <div class="glass-card {{ $realProfit < 0 ? 'card-negative' : '' }}">
        <i class="fas fa-wallet card-bg-icon icon-net"></i>
        <div class="stat-label">Net Profit</div>
        <div class="stat-value {{ $realProfit < 0 ? 'val-out' : 'val-net' }}">Rp {{ number_format($realProfit / 1000000, 2) }} jt</div>
        <div class="stat-sub">
            <span class="profit-badge {{ $profitMargin >= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-{{ $profitMargin >= 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                {{ abs($profitMargin) }}% margin
            </span>
        </div>
    </div>
</div>

<div class="analytics-grid">
    <div class="glass-card chart-card">
        <div class="chart-header">
            <div><div class="chart-title">Cashflow 7 Hari Terakhir</div><div class="chart-sub">Income vs Expense harian</div></div>
            <div class="chart-legend">
                <span class="leg-dot" style="background:var(--neon-sec)"></span><span>Income</span>&nbsp;
                <span class="leg-dot" style="background:var(--neon-red)"></span><span>Expense</span>
            </div>
        </div>
        <div class="chart-wrap"><canvas id="cashflowChart"></canvas></div>
    </div>

    <div class="glass-card">
        <div class="chart-title" style="margin-bottom:15px">Top 5 Clients</div>
        @if($topClients->isEmpty())
            <div class="empty-state"><i class="fas fa-chart-bar"></i><p>Belum ada data</p></div>
        @else
            @php $mx = max(1, (float) $topClients->max('total')); @endphp
            @foreach($topClients as $ci => $cl)
                <div class="top-item">
                    <div class="top-rank">{{ $ci + 1 }}</div>
                    <div class="top-info">
                        <div class="top-name">{{ $cl->company_name }}</div>
                        <div class="progress-track"><div class="progress-fill" style="width:{{ round(((float)$cl->total / $mx) * 100) }}%"></div></div>
                    </div>
                    <div class="top-amount val-in">Rp {{ number_format((float)$cl->total / 1000000, 1) }}jt</div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="glass-card">
        <div class="chart-title" style="margin-bottom:15px">Revenue per Layanan</div>
        @if(empty($serviceBreakdown))
            <div class="empty-state"><i class="fas fa-tags"></i><p>Belum ada data</p></div>
        @else
            @php
                $sc  = ['var(--neon-sec)', 'var(--neon-main)', 'var(--neon-orange)', '#a29bfe', '#fd79a8'];
                $mxs = max(1, (float) max(array_values($serviceBreakdown)));
                $sci = 0;
            @endphp
            @foreach($serviceBreakdown as $sn => $sv)
                @php $col = $sc[$sci % count($sc)]; $sci++; @endphp
                <div class="top-item">
                    <div class="svc-dot" style="background:{{ $col }}"></div>
                    <div class="top-info">
                        <div class="top-name">{{ $sn }}</div>
                        <div class="progress-track"><div class="progress-fill" style="width:{{ round(((float)$sv / $mxs) * 100) }}%;background:{{ $col }}"></div></div>
                    </div>
                    <div class="top-amount" style="color:{{ $col }}">Rp {{ number_format((float)$sv / 1000000, 1) }}jt</div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="glass-card">
        <div class="chart-title" style="margin-bottom:15px">Pengeluaran per Kategori</div>
        @if(empty($expenseBreakdown))
            <div class="empty-state"><i class="fas fa-receipt"></i><p>Belum ada data</p></div>
        @else
            @php
                $ec  = ['var(--neon-red)', 'var(--neon-orange)', '#a29bfe', '#fd79a8', '#74b9ff'];
                $mxe = max(1, (float) max(array_values($expenseBreakdown)));
                $exi = 0;
            @endphp
            @foreach($expenseBreakdown as $en => $ev)
                @php
                    $col = $ec[$exi % count($ec)];
                    $exi++;
                    $catKey = strtolower(trim((string) $en));
                    $catLbl = $expenseCategories[$catKey]['label'] ?? ucfirst((string) $en);
                @endphp
                <div class="top-item">
                    <div class="svc-dot" style="background:{{ $col }}"></div>
                    <div class="top-info">
                        <div class="top-name">{{ $catLbl }}</div>
                        <div class="progress-track"><div class="progress-fill" style="width:{{ round(((float)$ev / $mxe) * 100) }}%;background:{{ $col }}"></div></div>
                    </div>
                    <div class="top-amount val-out">Rp {{ number_format((float)$ev / 1000000, 1) }}jt</div>
                </div>
            @endforeach
        @endif
    </div>
</div>

<style>
.inv-picker { position:relative; }
.inv-dd { position:absolute; left:0; right:0; top:calc(100% + 5px); max-height:210px; overflow-y:auto; background:var(--card-solid, #151821); border:1px solid var(--card-border, rgba(255,255,255,0.14)); border-radius:14px; padding:5px; z-index:999; display:none; box-shadow:0 14px 36px rgba(0,0,0,0.4); }
.inv-dd.open { display:block; }
.inv-opt { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:8px 10px; border-radius:10px; cursor:pointer; font-size:0.75rem; color:var(--text); transition:background 0.12s; }
.inv-opt:hover { background:var(--pill-bg, rgba(255,255,255,0.06)); }
.inv-opt-l { min-width:0; }
.inv-opt-no { font-weight:800; color:var(--text); }
.inv-opt-cl { font-size:0.68rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.inv-opt-r { text-align:right; flex-shrink:0; font-size:0.7rem; font-weight:700; color:var(--neon-main, #a1ff5a); }

/* Searchable Category Picker */
.cat-picker { position:relative; }
.cat-trigger {
    width:100%; display:flex; align-items:center; justify-content:space-between; gap:10px;
    padding:9px 12px; border-radius:12px; border:1px solid var(--card-border);
    background:var(--input-bg, rgba(255,255,255,0.04)); color:var(--text);
    font-size:0.82rem; font-weight:500; cursor:pointer; text-align:left;
    transition:border-color 0.15s, box-shadow 0.15s;
}
.cat-trigger:hover { border-color:rgba(148,163,184,0.45); }
.cat-trigger-l { display:flex; align-items:center; gap:9px; min-width:0; }
.cat-trigger-ico {
    width:24px; height:24px; border-radius:8px; flex-shrink:0;
    display:inline-flex; align-items:center; justify-content:center;
    font-size:0.72rem; background:color-mix(in srgb, var(--cat-col, #64748b) 16%, transparent);
    color:var(--cat-col, #64748b);
}
.cat-trigger-lbl { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.cat-trigger-chev { font-size:0.7rem; color:var(--text-muted); flex-shrink:0; transition:transform 0.15s; }
.cat-picker.open .cat-trigger-chev { transform:rotate(180deg); }
.cat-dd {
    position:absolute; left:0; right:0; top:calc(100% + 5px);
    background:var(--card-solid, #151821); border:1px solid var(--card-border, rgba(255,255,255,0.14));
    border-radius:14px; padding:6px; z-index:1005; display:none;
    box-shadow:0 16px 40px rgba(0,0,0,0.42);
}
html[data-theme="light"] .cat-dd { background:#ffffff; border-color:#e2e8f0; box-shadow:0 16px 36px rgba(15,23,42,0.12); }
.cat-picker.open .cat-dd { display:block; }
.cat-search-wrap { position:relative; margin-bottom:6px; }
.cat-search-wrap i { position:absolute; left:10px; top:50%; transform:translateY(-50%); font-size:0.72rem; color:var(--text-muted); pointer-events:none; }
.cat-search-inp {
    width:100%; padding:7px 10px 7px 29px; border-radius:10px;
    border:1px solid var(--card-border); background:var(--pill-bg, rgba(255,255,255,0.04));
    color:var(--text); font-size:0.76rem; outline:none;
}
html[data-theme="light"] .cat-search-inp { background:#f8fafc; border-color:#e2e8f0; }
.cat-search-inp:focus { border-color:var(--lime-solid, #a1ff5a); }
.cat-list { max-height:210px; overflow-y:auto; display:flex; flex-direction:column; gap:2px; }
.cat-opt {
    display:flex; align-items:center; gap:9px; padding:7px 9px; border-radius:10px;
    cursor:pointer; font-size:0.78rem; color:var(--text); transition:background 0.12s;
}
.cat-opt:hover { background:var(--pill-bg, rgba(255,255,255,0.06)); }
html[data-theme="light"] .cat-opt:hover { background:#f1f5f9; }
.cat-opt.active { background:rgba(184,248,59,0.14); font-weight:600; }
html[data-theme="light"] .cat-opt.active { background:#f1f5f9; font-weight:600; }
.cat-opt-ico {
    width:26px; height:26px; border-radius:8px; flex-shrink:0;
    display:inline-flex; align-items:center; justify-content:center;
    font-size:0.74rem; background:color-mix(in srgb, var(--cat-col, #64748b) 16%, transparent);
    color:var(--cat-col, #64748b);
}
.pay-avatar-cat {
    font-size:0.92rem !important;
    background:color-mix(in srgb, var(--cat-col, #64748b) 15%, transparent) !important;
    color:var(--cat-col, #64748b) !important;
    border-color:color-mix(in srgb, var(--cat-col, #64748b) 32%, transparent) !important;
}
html[data-theme="light"] .pay-avatar-cat {
    background:color-mix(in srgb, var(--cat-col, #64748b) 11%, #ffffff) !important;
    color:var(--cat-col, #475569) !important;
    border-color:color-mix(in srgb, var(--cat-col, #64748b) 26%, #e2e8f0) !important;
}
@media (max-width: 768px) {
    .analytics-grid { display: none !important; }
    .stats-grid {
        grid-template-columns: repeat(3, 1fr) !important;
        gap: 6px !important;
        margin-bottom: 12px !important;
    }
    .stats-grid .glass-card {
        padding: 10px 8px !important;
        border-radius: 14px !important;
        min-width: 0 !important;
    }
    .stats-grid .card-bg-icon { display: none !important; }
    .stats-grid .stat-label {
        font-size: 0.54rem !important;
        letter-spacing: 0.3px !important;
        margin-bottom: 3px !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .stats-grid .stat-value {
        font-size: 0.86rem !important;
        line-height: 1.15 !important;
        margin-bottom: 3px !important;
        white-space: nowrap;
    }
    .stats-grid .stat-sub {
        font-size: 0.56rem !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .stats-grid .profit-badge {
        font-size: 0.54rem !important;
        padding: 2px 5px !important;
    }
}

/* Pill-Row Riwayat Payment (Invoice-style, Mobile Friendly) */
.pay-pill-list { display:flex; flex-direction:column; gap:10px; }
.pay-pill-row {
    display:grid; grid-template-columns:minmax(220px, 1.5fr) minmax(130px, 0.8fr) auto auto;
    align-items:center; gap:16px;
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:999px;
    padding:12px 18px 12px 14px; box-shadow:var(--card-shadow);
    transition:background 0.18s ease, border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
}
.pay-pill-row:hover { background:linear-gradient(135deg, rgba(255,255,255,0.07) 0%, rgba(148,163,184,0.12) 100%); border-color:rgba(184,248,59,0.45); transform:translateY(-1px); box-shadow:0 12px 28px rgba(0,0,0,0.18); }
html[data-theme="light"] .pay-pill-row:hover { background:linear-gradient(135deg, #ffffff 0%, #f1f5f9 58%, #e2e8f0 100%); border-color:#cbd5e1; box-shadow:0 12px 28px rgba(15,23,42,0.08); }

.pay-left { display:flex; align-items:center; gap:12px; min-width:0; }
.pay-avatar { width:42px; height:42px; border-radius:50%; object-fit:cover; flex-shrink:0; border:1px solid var(--card-border); background:var(--pill-bg); }
.pay-avatar-init {
    width:42px; height:42px; border-radius:50%; flex-shrink:0;
    display:inline-flex; align-items:center; justify-content:center;
    font-size:0.78rem; font-weight:700;
    background:rgba(184,248,59,0.16); color:var(--lime-solid); border:1px solid rgba(184,248,59,0.32);
}
html[data-theme="light"] .pay-avatar-init { background:#f1f5f9; color:#0f172a; border-color:#cbd5e1; }
.pay-title { font-size:0.86rem; font-weight:600; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; line-height:1.25; }
.pay-sub { font-size:0.72rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px; }
.pay-meta-mobile { display:contents; }
.pay-amt-wrap { text-align:right; min-width:0; }
.pay-amt { font-size:0.88rem; font-weight:600; white-space:nowrap; }
.pay-amt.in { color:#4ade80; }
html[data-theme="light"] .pay-amt.in { color:#15803d; }
.pay-amt.out { color:#f87171; }
html[data-theme="light"] .pay-amt.out { color:#dc2626; }
.pay-tags { display:flex; align-items:center; gap:5px; flex-wrap:wrap; }
.pay-acts { display:flex; align-items:center; gap:5px; flex-wrap:wrap; justify-content:flex-end; }

@media (max-width: 980px) {
    .pay-pill-row {
        display:flex; flex-direction:column; align-items:stretch;
        border-radius:18px; padding:13px 14px; gap:10px;
    }
    .pay-meta-mobile { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
    .pay-amt-wrap { text-align:left; }
    .pay-acts { justify-content:flex-start; border-top:1px solid var(--divider); padding-top:9px; }
}
</style>
<div class="action-container" style="display:flex; flex-direction:column; gap:10px; background:var(--card-bg); padding:12px 14px; border-radius:18px; border:1px solid var(--card-border); margin-bottom:18px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:8px; width:100%;">
        <div class="tab-group" style="margin:0; flex:1; min-width:0; display:flex; background:var(--pill-bg); padding:3px; border-radius:12px; border:1px solid var(--card-border);">
            <button class="tab-btn {{ $view === 'income' ? 'active' : '' }}" onclick="window.location='{{ route('payment.index', ['view' => 'income', 'start' => $dateStart, 'end' => $dateEnd]) }}'" style="margin:0; flex:1; justify-content:center; border-radius:9px; padding:7px 10px; font-size:0.74rem; white-space:nowrap;"><i class="fas fa-arrow-up"></i> Income</button>
            <button class="tab-btn expense {{ $view === 'expense' ? 'active' : '' }}" onclick="window.location='{{ route('payment.index', ['view' => 'expense', 'start' => $dateStart, 'end' => $dateEnd]) }}'" style="margin:0; flex:1; justify-content:center; border-radius:9px; padding:7px 10px; font-size:0.74rem; white-space:nowrap;"><i class="fas fa-arrow-down"></i> Expense</button>
        </div>
        @if(session('role') === 'super_admin')
            <a href="{{ route('payment.create', ['type' => $view]) }}" class="btn-grad" style="padding:8px 13px; border-radius:12px; font-size:0.74rem; white-space:nowrap; flex-shrink:0; height:36px; display:inline-flex; align-items:center; gap:5px; text-decoration:none;">
                <i class="fas fa-plus"></i> Input
            </a>
        @else
            @php
                $financePics = \Illuminate\Support\Facades\Schema::hasTable('teams')
                    ? \App\Models\Team::where('role', 'super_admin')
                        ->where('team_id', '!=', '0001')
                        ->orderBy('name')
                        ->pluck('name')
                        ->filter()
                        ->values()
                        ->all()
                    : [];
                $financePicText = !empty($financePics) ? implode(', ', $financePics) : 'tim keuangan';
            @endphp
            <button type="button" disabled title="Input pemasukan & pengeluaran hanya dikelola oleh {{ $financePicText }}" style="padding:8px 13px; border-radius:12px; font-size:0.74rem; white-space:nowrap; flex-shrink:0; height:36px; display:inline-flex; align-items:center; gap:5px; background:rgba(148,163,184,0.18); color:var(--text-muted); border:1px solid var(--card-border); cursor:not-allowed; opacity:0.75; font-weight:600; font-family:inherit;">
                <i class="fas fa-lock"></i> Input
            </button>
        @endif
    </div>
    @if(session('role') !== 'super_admin')
        <div style="font-size:0.72rem; color:var(--text-muted); display:flex; align-items:center; gap:6px; padding:7px 11px; border-radius:10px; background:var(--pill-bg); border:1px solid var(--card-border);">
            <i class="fas fa-circle-info" style="opacity:.8;"></i>
            <span>Pencatatan pemasukan &amp; pengeluaran hanya dapat diinput oleh <strong style="color:var(--text);">{{ $financePicText }}</strong>.</span>
        </div>
    @endif

    <form method="GET" action="{{ route('payment.index') }}" style="display:flex; gap:6px; align-items:center; width:100%;">
        <input type="hidden" name="view" value="{{ $view }}">
        <input type="hidden" name="start" value="{{ $dateStart }}">
        <input type="hidden" name="end" value="{{ $dateEnd }}">
        <input type="hidden" name="ptype" value="{{ $filterPtype }}">
        <input type="hidden" name="cat" value="{{ $filterCat }}">
        <input type="hidden" name="amin" value="{{ $filterMin }}">
        <input type="hidden" name="amax" value="{{ $filterMax }}">
        <div class="search-wrap" style="flex:1; min-width:0; position:relative;">
            <i class="fas fa-search" style="position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:0.76rem;"></i>
            <input type="text" name="q" class="form-input" placeholder="Cari client, layanan, ID..." value="{{ $search }}" autocomplete="off" style="padding:7px 10px 7px 30px; height:36px; font-size:0.78rem; border-radius:11px;">
        </div>
        <button type="button" class="btn-icon-outline" onclick="openModal('payFilterModal')" style="height:36px; padding:0 11px; border-radius:11px; font-size:0.73rem; white-space:nowrap; flex-shrink:0; {{ ($filterPtype !== '' || $filterCat !== '' || $filterMin !== '' || $filterMax !== '') ? 'border-color:var(--lime-solid);color:var(--neon-main);' : '' }}">
            <i class="fas fa-sliders-h"></i> Filter
        </button>
        @if(session('role') === 'super_admin')
            <button type="button" class="btn-icon-outline" onclick="openModal('downloadModal')" style="height:36px; padding:0 11px; border-radius:11px; font-size:0.73rem; white-space:nowrap; flex-shrink:0;">
                <i class="fas fa-file-export"></i> Export
            </button>
        @else
            <button type="button" disabled title="Export laporan pembayaran dinonaktifkan untuk akun ini" style="height:36px; padding:0 11px; border-radius:11px; font-size:0.73rem; white-space:nowrap; flex-shrink:0; display:inline-flex; align-items:center; gap:5px; background:rgba(148,163,184,0.16); color:var(--text-muted); border:1px solid var(--card-border); cursor:not-allowed; opacity:0.65; font-family:inherit; font-weight:600;">
                <i class="fas fa-file-export"></i> Export
            </button>
        @endif
        @if(session('role') === 'super_admin')
            <button type="button" class="btn-icon-outline" onclick="openModal('auditModal')" title="Audit Trail" style="height:36px; width:36px; padding:0; justify-content:center; border-radius:11px; font-size:0.76rem; flex-shrink:0;">
                <i class="fas fa-history"></i>
            </button>
        @endif
    </form>
</div>

<!-- MODAL PILIH INPUT BARU (INCOME / EXPENSE) -->
<div class="modal-overlay" id="inputChoiceModal" onclick="if(event.target===this) closeModal('inputChoiceModal')">
    <div class="modal-content" style="max-width:360px;">
        <div class="modal-header">
            <h3 style="font-size:0.98rem;">Tambah Transaksi Baru</h3>
            <button type="button" class="close-modal" onclick="closeModal('inputChoiceModal')">&times;</button>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; padding-top:4px;">
            <button type="button" class="btn-grad" onclick="closeModal('inputChoiceModal'); openModal('incomeModal')" style="padding:14px 10px; border-radius:14px; font-size:0.8rem; justify-content:center; display:flex; flex-direction:column; align-items:center; gap:6px;">
                <i class="fas fa-arrow-up" style="font-size:1.05rem;"></i>
                <span>+ Income</span>
            </button>
            <button type="button" class="btn-grad red" onclick="closeModal('inputChoiceModal'); openModal('expenseModal')" style="padding:14px 10px; border-radius:14px; font-size:0.8rem; justify-content:center; display:flex; flex-direction:column; align-items:center; gap:6px;">
                <i class="fas fa-arrow-down" style="font-size:1.05rem;"></i>
                <span>+ Expense</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL FILTER PAYMENT -->
<div class="modal-overlay" id="payFilterModal" onclick="if(event.target===this) closeModal('payFilterModal')">
    <div class="modal-content" style="max-width:440px;">
        <div class="modal-header">
            <h3 style="font-size:1rem;">Filter {{ $view === 'income' ? 'Income' : 'Expense' }}</h3>
            <button type="button" class="close-modal" onclick="closeModal('payFilterModal')">&times;</button>
        </div>
        <form method="GET" action="{{ route('payment.index') }}" id="filterForm">
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="hidden" name="q" value="{{ $search }}">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                <div class="form-group" style="margin:0;">
                    <label>Dari</label>
                    <input type="date" name="start" class="form-input" value="{{ $dateStart }}">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Sampai</label>
                    <input type="date" name="end" class="form-input" value="{{ $dateEnd }}">
                </div>
            </div>
            <div class="form-group" style="margin-bottom:12px;">
                <label>{{ $view === 'income' ? 'Tipe Pembayaran' : 'Kategori' }}</label>
                @if($view === 'income')
                    <select name="ptype" class="form-input">
                        <option value="">Semua Tipe</option>
                        @foreach(['New Client' => 'New Client', 'Recurring' => 'Recurring', 'Down Payment' => 'DP', 'Pelunasan' => 'Pelunasan'] as $ptVal => $ptLbl)
                            <option value="{{ $ptVal }}" @selected($filterPtype === $ptVal)>{{ $ptLbl }}</option>
                        @endforeach
                    </select>
                @else
                    @php
                        $curFilterMeta = $filterCat !== '' ? ($expenseCategories[strtolower($filterCat)] ?? ['label' => ucfirst($filterCat), 'icon' => 'fas fa-tag', 'color' => '#64748b']) : ['label' => 'Semua Kategori', 'icon' => 'fas fa-layer-group', 'color' => '#64748b'];
                    @endphp
                    <div class="cat-picker" id="cat_picker_filter" data-mode="filter">
                        <input type="hidden" name="cat" id="cat_val_filter" value="{{ $filterCat }}">
                        <button type="button" class="cat-trigger" onclick="toggleCatDd('filter')">
                            <span class="cat-trigger-l">
                                <span class="cat-trigger-ico" id="cat_ico_filter" style="--cat-col:{{ $curFilterMeta['color'] }}"><i class="{{ $curFilterMeta['icon'] }}"></i></span>
                                <span class="cat-trigger-lbl" id="cat_lbl_filter">{{ $curFilterMeta['label'] }}</span>
                            </span>
                            <i class="fas fa-chevron-down cat-trigger-chev"></i>
                        </button>
                        <div class="cat-dd" id="cat_dd_filter">
                            <div class="cat-search-wrap">
                                <i class="fas fa-search"></i>
                                <input type="text" class="cat-search-inp" id="cat_search_filter" placeholder="Cari kategori..." autocomplete="off" oninput="filterCatDd('filter', this.value)">
                            </div>
                            <div class="cat-list" id="cat_list_filter"></div>
                        </div>
                    </div>
                @endif
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                <div class="form-group" style="margin:0;">
                    <label>Min Nominal (Rp)</label>
                    <input type="number" name="amin" class="form-input" placeholder="0" value="{{ $filterMin }}" min="0">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Max Nominal (Rp)</label>
                    <input type="number" name="amax" class="form-input" placeholder="0" value="{{ $filterMax }}" min="0">
                </div>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px;">
                @foreach(['today' => 'Hari Ini', 'week' => '7 Hari', 'month' => 'Bulan Ini', 'year' => 'Tahun Ini'] as $rng => $lbl)
                    <button type="button" class="btn-icon-outline" style="padding:5px 10px; font-size:0.72rem;" onclick="setDateRange('{{ $rng }}')">{{ $lbl }}</button>
                @endforeach
            </div>
            <div style="display:flex; gap:8px;">
                <a href="{{ route('payment.index', ['view' => $view]) }}" class="btn-icon-outline" style="flex:1; justify-content:center; text-decoration:none;">Reset</a>
                <button type="submit" class="btn-act btn-act-primary" style="flex:2; justify-content:center; padding:9px 14px;">Terapkan Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="pay-pill-list">
    @forelse($rows as $rn => $row)
        @if($view === 'income')
            @php
                $logoPath = $clientLogos['id:' . ($row->client_id ?? '')]
                    ?? ($clientLogos['name:' . mb_strtolower(trim((string) $row->company_name))] ?? '');
                $words = preg_split('/\s+/', trim((string) $row->company_name)) ?: ['H'];
                $initials = strtoupper(mb_substr($words[0] ?? 'H', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
                $pt = (string) ($row->payment_type ?? '');
                $ptc = $pt === 'Recurring' ? 'badge-recurring' : ($pt === 'New Client' ? 'badge-new' : 'badge-addon');
            @endphp
            <div class="pay-pill-row fade-row" style="animation-delay:{{ ($rn + 1) * 0.03 }}s">
                <div class="pay-left">
                    @if($logoPath !== '')
                        <img src="/{{ ltrim($logoPath, '/') }}" alt="{{ $row->company_name }}" class="pay-avatar">
                    @else
                        <span class="pay-avatar-init">{{ $initials ?: 'HV' }}</span>
                    @endif
                    <div style="min-width:0;">
                        <div class="pay-title">{{ $row->company_name }}</div>
                        <div class="pay-sub">
                            {{ $row->payment_id }}
                            @if(!empty($row->service_type)) &bull; {{ $row->service_type }} @endif
                            @if(!empty($row->invoice_no)) &bull; {{ $row->invoice_no }} @endif
                        </div>
                    </div>
                </div>

                <div class="pay-meta-mobile">
                    <div class="pay-amt-wrap">
                        <div class="pay-amt in">+ Rp {{ number_format((float) $row->amount) }}</div>
                        <div class="pay-sub">{{ $row->payment_date ? date('d M Y', strtotime($row->payment_date)) : '-' }}</div>
                    </div>
                    <div class="pay-tags">
                        @if($pt !== '')<span class="{{ $ptc }}">{{ $pt }}</span>@endif
                    </div>
                </div>

                <div class="pay-acts">
                    @if(!empty($row->proof))
                        <button class="btn-icon" onclick="viewProof('{{ asset('uploads/proofs/' . $row->proof) }}','{{ $row->payment_id }}')" title="Lihat Bukti"><i class="fas fa-{{ str_ends_with(strtolower($row->proof), '.pdf') ? 'file-pdf' : 'image' }}"></i></button>
                    @endif
                    <a class="btn-icon" href="{{ route('payment.income.show', ['id' => $row->payment_id]) }}" title="Detail" style="text-decoration:none;"><i class="fas fa-eye"></i></a>
                    <a class="btn-icon" href="{{ route('payment.income.show', ['id' => $row->payment_id, 'edit' => 1]) }}" title="Edit" style="text-decoration:none;"><i class="fas fa-edit"></i></a>
                    <button class="btn-icon btn-del" onclick="confirmDelete('{{ route('payment.income.destroy', ['id' => $row->payment_id]) }}','{{ addslashes((string)$row->company_name) }}','Rp {{ number_format((float)$row->amount) }}')" title="Hapus"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        @else
            @php
                $vendor = (string) ($row->vendor ?: $row->detail ?: 'Expense');
                $catKey = strtolower(trim((string) ($row->type ?: 'operasional')));
                $catMeta = $expenseCategories[$catKey] ?? ['label' => ucfirst($catKey), 'icon' => 'fas fa-receipt', 'color' => '#9ca3af'];
            @endphp
            <div class="pay-pill-row fade-row" style="animation-delay:{{ ($rn + 1) * 0.03 }}s">
                <div class="pay-left">
                    <span class="pay-avatar-init pay-avatar-cat" style="--cat-col:{{ $catMeta['color'] }}" title="{{ $catMeta['label'] }}">
                        <i class="{{ $catMeta['icon'] }}"></i>
                    </span>
                    <div style="min-width:0;">
                        <div class="pay-title">{{ $row->detail ?: $vendor }}</div>
                        <div class="pay-sub">
                            {{ $vendor }}
                            @if(!empty($row->notes)) &bull; {{ $row->notes }} @endif
                        </div>
                    </div>
                </div>

                <div class="pay-meta-mobile">
                    <div class="pay-amt-wrap">
                        <div class="pay-amt out">- Rp {{ number_format((float) $row->amount) }}</div>
                        <div class="pay-sub">{{ $row->spending_date ? date('d M Y', strtotime($row->spending_date)) : '-' }}</div>
                    </div>
                    <div class="pay-tags">
                        <span class="badge exp">{{ $catMeta['label'] }}</span>
                    </div>
                </div>

                <div class="pay-acts">
                    @if(!empty($row->proof))
                        <button class="btn-icon" onclick="viewProof('{{ asset('uploads/proofs/' . $row->proof) }}','#{{ $row->id }}')" title="Lihat Bukti"><i class="fas fa-{{ str_ends_with(strtolower($row->proof), '.pdf') ? 'file-pdf' : 'image' }}"></i></button>
                    @endif
                    <a class="btn-icon" href="{{ route('payment.expense.show', $row->id) }}" title="Detail" style="text-decoration:none;"><i class="fas fa-eye"></i></a>
                    <a class="btn-icon" href="{{ route('payment.expense.show', ['id' => $row->id, 'edit' => 1]) }}" title="Edit" style="text-decoration:none;"><i class="fas fa-edit"></i></a>
                    <button class="btn-icon btn-del" onclick="confirmDelete('{{ route('payment.expense.destroy', ['id' => $row->id]) }}','{{ addslashes((string)$row->detail) }}','Rp {{ number_format((float)$row->amount) }}')" title="Hapus"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        @endif
    @empty
        <div class="table-card" style="padding:30px;text-align:center;">
            <div class="empty-state-table"><i class="fas fa-inbox"></i><p>Tidak ada data untuk periode ini</p></div>
        </div>
    @endforelse
</div>

<!-- MODAL: ADD INCOME -->
<div class="modal-overlay" id="incomeModal">
    <div class="modal-content">
        <div class="modal-header"><h2 class="modal-title"><i class="fas fa-arrow-up" style="color:var(--neon-sec);margin-right:10px"></i>Input Payment</h2><button class="close-btn" onclick="closeModal('incomeModal')">&times;</button></div>
        <form method="POST" action="{{ route('payment.income.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <div class="form-group"><label>Trans ID Preview</label><input type="text" id="trans_id_field" class="form-input" readonly style="color:var(--neon-main);font-weight:bold;"></div>
                <div class="form-group">
                    <label>Invoice No. (Cari / Pilih)</label>
                    <div class="inv-picker">
                        <input type="text" name="invoice_no" id="add_inv_input" class="form-input" placeholder="Cari no invoice / client..." autocomplete="off"
                            onfocus="openInvDd('add')" oninput="filterInvDd('add', this.value)">
                        <div class="inv-dd" id="add_inv_dd"></div>
                    </div>
                </div>
                <div class="form-group full">
                    <label>Client (Auto Fill)</label>
                    <input list="clients_list" id="search_client" class="form-input" onchange="fillClientData()" oninput="onClientInput()" placeholder="Ketik nama perusahaan...">
                    <datalist id="clients_list">
                        @foreach($clientsData as $cd)
                            <option value="{{ $cd->company_name }}" data-email="{{ $cd->email }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <input type="hidden" name="email" id="field_email">
                <input type="hidden" name="company_name" id="field_company">
                <div class="form-group" id="wrap_mc" style="display:none;"><label>Nama Perusahaan (Manual)</label><input type="text" id="manual_company" class="form-input" placeholder="PT. Nama Baru" oninput="document.getElementById('field_company').value=this.value"></div>
                <div class="form-group" id="wrap_me" style="display:none;"><label>Email (Manual)</label><input type="email" id="manual_email" class="form-input" placeholder="email@client.com" oninput="document.getElementById('field_email').value=this.value"></div>
                <div class="form-group full">
                    <label>Service (bisa pilih lebih dari satu)</label>
                    <div class="service-options">
                        @foreach(['SEO','Branding','Social Media','Web Dev','Content Creator','Google Ads','Meta Ads','Email Marketing'] as $idx => $svc)
                            <input type="checkbox" name="service_type[]" value="{{ $svc }}" id="s{{ $idx+1 }}" class="service-check"><label for="s{{ $idx+1 }}" class="service-label">{{ $svc }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="form-group"><label>Payment Type</label><select name="payment_type" class="form-input"><option value="New Client">New Client</option><option value="Recurring">Recurring</option><option value="Add-on">Add-on</option><option value="Project">Project Based</option><option value="Retainer">Retainer</option></select></div>
                <div class="form-group"><label>Tanggal</label><input type="date" name="payment_date" class="form-input" id="input_date" value="{{ date('Y-m-d') }}" onchange="updateTransID()"></div>
                <div class="form-group"><label>Nominal</label><input type="text" name="amount" class="form-input rupiah" required placeholder="Rp 0" autocomplete="off"></div>
                <div class="form-group"><label>Bukti Transfer <span class="badge-webp">AUTO &rarr; WebP</span></label>
                    <div class="file-upload-box"><input type="file" name="proof_file" accept="image/*,application/pdf" onchange="previewFile(this,'prevI','innerI')">
                    <div class="upload-inner" id="innerI"><i class="fas fa-cloud-upload-alt"></i><span>Klik atau drag</span><small>JPG PNG WebP PDF</small></div>
                    <img id="prevI" class="proof-preview" src="" style="display:none;"></div>
                </div>
                <div class="form-group full"><label>Catatan (Opsional)</label><textarea name="notes" class="form-input" rows="2" placeholder="Catatan internal..."></textarea></div>
            </div>
            <button type="submit" class="btn-grad btn-submit"><i class="fas fa-save"></i> Simpan Pemasukan</button>
        </form>
    </div>
</div>

<!-- MODAL: ADD EXPENSE -->
<div class="modal-overlay" id="expenseModal">
    <div class="modal-content">
        <div class="modal-header"><h2 class="modal-title" style="color:var(--neon-red)"><i class="fas fa-arrow-down" style="margin-right:10px"></i>Tambah Pengeluaran</h2><button class="close-btn" onclick="closeModal('expenseModal')">&times;</button></div>
        <form method="POST" action="{{ route('payment.expense.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label>Kategori</label>
                    <div class="cat-picker" id="cat_picker_add" data-mode="add">
                        <input type="hidden" name="type" id="cat_val_add" value="operasional">
                        <button type="button" class="cat-trigger" onclick="toggleCatDd('add')">
                            <span class="cat-trigger-l">
                                <span class="cat-trigger-ico" id="cat_ico_add" style="--cat-col:#64748b"><i class="fas fa-cogs"></i></span>
                                <span class="cat-trigger-lbl" id="cat_lbl_add">Operasional</span>
                            </span>
                            <i class="fas fa-chevron-down cat-trigger-chev"></i>
                        </button>
                        <div class="cat-dd" id="cat_dd_add">
                            <div class="cat-search-wrap">
                                <i class="fas fa-search"></i>
                                <input type="text" class="cat-search-inp" id="cat_search_add" placeholder="Cari kategori..." autocomplete="off" oninput="filterCatDd('add', this.value)">
                            </div>
                            <div class="cat-list" id="cat_list_add"></div>
                        </div>
                    </div>
                </div>
                <div class="form-group"><label>Tanggal</label><input type="date" name="spending_date" class="form-input" value="{{ date('Y-m-d') }}" required></div>
                <div class="form-group"><label>Vendor (Opsional)</label><input type="text" name="vendor" class="form-input" placeholder="Nama vendor"></div>
                <div class="form-group"><label>Nominal</label><input type="text" name="amount" class="form-input rupiah" required placeholder="Rp 0" autocomplete="off"></div>
                <div class="form-group full"><label>Deskripsi</label><input type="text" name="detail" class="form-input" required placeholder="Contoh: Langganan Adobe CC..."></div>
                <div class="form-group"><label>Bukti <span class="badge-webp">AUTO &rarr; WebP</span></label>
                    <div class="file-upload-box"><input type="file" name="proof_file" accept="image/*,application/pdf" onchange="previewFile(this,'prevE','innerE')">
                    <div class="upload-inner" id="innerE"><i class="fas fa-cloud-upload-alt"></i><span>Klik atau drag</span><small>JPG PNG WebP PDF</small></div>
                    <img id="prevE" class="proof-preview" src="" style="display:none;"></div>
                </div>
                <div class="form-group"><label>Catatan</label><textarea name="notes" class="form-input" rows="3" placeholder="Catatan internal..."></textarea></div>
            </div>
            <button type="submit" class="btn-grad red btn-submit"><i class="fas fa-save"></i> Simpan Pengeluaran</button>
        </form>
    </div>
</div>

<!-- MODAL: VIEW DETAIL -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-content" style="background:#0c0c0e; border:1px solid rgba(255,255,255,0.07); width:500px; max-width:95%; padding:30px; border-radius:20px; position:relative;">
        <div class="modal-top-actions" style="position:absolute; top:20px; right:20px;">
            <button class="btn-close-x" onclick="closeModal('detailModal')" style="background:none; border:none; color:#555; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <h2 class="modal-title" style="color:#fff; margin-bottom:20px; font-size:1.3rem; font-weight:700;"><i class="fas fa-file-invoice-dollar" style="margin-right:8px; color:#888;"></i>Transaction Detail</h2>
        <div id="detailContent"></div>
    </div>
</div>

<!-- MODAL: EDIT INCOME -->
<div class="modal-overlay" id="editIncomeModal">
    <div class="modal-content">
        <div class="modal-header"><h2 class="modal-title" style="color:var(--neon-main)"><i class="fas fa-edit" style="margin-right:10px"></i>Edit Pemasukan</h2><button class="close-btn" onclick="closeModal('editIncomeModal')">&times;</button></div>
        <form method="POST" action="{{ route('payment.income.update') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="payment_id" id="edit_in_id">
            <div class="form-grid">
                <div class="form-group"><label>Trans ID</label><input type="text" id="edit_in_txid" class="form-input" readonly style="background:rgba(255,255,255,0.02);color:#888;"></div>
                <div class="form-group"><label>Tanggal Transaksi</label><input type="date" name="payment_date" id="edit_in_date" class="form-input" required></div>
                <div class="form-group"><label>Client / Perusahaan</label><input type="text" name="company_name" id="edit_in_company" class="form-input" required></div>
                <div class="form-group"><label>Email Client (Opsional)</label><input type="email" name="email" id="edit_in_email" class="form-input"></div>
                <div class="form-group full"><label>Layanan (Service)</label>
                    <div class="checkbox-group" style="display:flex;gap:10px;flex-wrap:wrap;">
                        @foreach(['Web Development'=>'Web Development','Social Media Management'=>'Socmed Mgt','Digital Ads (Meta/Google)'=>'Digital Ads','Branding & Design'=>'Branding','SEO'=>'SEO','Lainnya'=>'Lainnya'] as $i => $lbl)
                            <label class="check-label"><input type="checkbox" name="service_type[]" value="{{ $i }}" id="edit_svc_{{ $loop->iteration }}"> {{ $lbl }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="form-group"><label>Tipe Pembayaran</label><select name="payment_type" id="edit_in_ptype" class="form-input"><option value="New Client">New Client</option><option value="Recurring">Recurring (Perpanjangan)</option><option value="Down Payment">Down Payment (DP)</option><option value="Pelunasan">Pelunasan</option></select></div>
                <div class="form-group"><label>Nominal</label>
                    <input type="text" id="edit_in_amount_display" class="form-input rupiah-display" data-raw="edit_in_amount_raw" required placeholder="Rp 0" autocomplete="off">
                    <input type="hidden" name="amount" id="edit_in_amount_raw">
                </div>
                <div class="form-group">
                    <label>Nomor Invoice (Cari / Pilih)</label>
                    <div class="inv-picker">
                        <input type="text" name="invoice_no" id="edit_in_inv" class="form-input" placeholder="Cari no invoice / client..." autocomplete="off"
                            onfocus="openInvDd('edit')" oninput="filterInvDd('edit', this.value)">
                        <div class="inv-dd" id="edit_inv_dd"></div>
                    </div>
                </div>
                <div class="form-group"><label>Bukti Baru (Opsional)</label><input type="file" name="proof_file" class="form-input"></div>
                <div class="form-group full"><label>Catatan</label><textarea name="notes" id="edit_in_notes" class="form-input" rows="3"></textarea></div>
            </div>
            <button type="submit" class="btn-grad blue btn-submit"><i class="fas fa-save"></i> Simpan Perubahan</button>
        </form>
    </div>
</div>

<!-- MODAL: EDIT EXPENSE -->
<div class="modal-overlay" id="editExpenseModal">
    <div class="modal-content">
        <div class="modal-header"><h2 class="modal-title" style="color:var(--neon-red)"><i class="fas fa-edit" style="margin-right:10px"></i>Edit Pengeluaran</h2><button class="close-btn" onclick="closeModal('editExpenseModal')">&times;</button></div>
        <form method="POST" action="{{ route('payment.expense.update') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="spending_id" id="edit_ex_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Kategori</label>
                    <div class="cat-picker" id="cat_picker_edit" data-mode="edit">
                        <input type="hidden" name="type" id="cat_val_edit" value="operasional">
                        <button type="button" class="cat-trigger" onclick="toggleCatDd('edit')">
                            <span class="cat-trigger-l">
                                <span class="cat-trigger-ico" id="cat_ico_edit" style="--cat-col:#64748b"><i class="fas fa-cogs"></i></span>
                                <span class="cat-trigger-lbl" id="cat_lbl_edit">Operasional</span>
                            </span>
                            <i class="fas fa-chevron-down cat-trigger-chev"></i>
                        </button>
                        <div class="cat-dd" id="cat_dd_edit">
                            <div class="cat-search-wrap">
                                <i class="fas fa-search"></i>
                                <input type="text" class="cat-search-inp" id="cat_search_edit" placeholder="Cari kategori..." autocomplete="off" oninput="filterCatDd('edit', this.value)">
                            </div>
                            <div class="cat-list" id="cat_list_edit"></div>
                        </div>
                    </div>
                </div>
                <div class="form-group"><label>Tanggal</label><input type="date" name="spending_date" id="edit_ex_date" class="form-input" required></div>
                <div class="form-group"><label>Vendor (Opsional)</label><input type="text" name="vendor" id="edit_ex_vendor" class="form-input"></div>
                <div class="form-group"><label>Nominal</label>
                    <input type="text" id="edit_ex_amount_display" class="form-input rupiah-display" data-raw="edit_ex_amount_raw" required placeholder="Rp 0" autocomplete="off">
                    <input type="hidden" name="amount" id="edit_ex_amount_raw">
                </div>
                <div class="form-group full"><label>Deskripsi</label><input type="text" name="detail" id="edit_ex_detail" class="form-input" required></div>
                <div class="form-group"><label>Bukti Baru (Opsional)</label><input type="file" name="proof_file" class="form-input"></div>
                <div class="form-group full"><label>Catatan</label><textarea name="notes" id="edit_ex_notes" class="form-input" rows="3"></textarea></div>
            </div>
            <button type="submit" class="btn-grad red btn-submit"><i class="fas fa-save"></i> Simpan Perubahan</button>
        </form>
    </div>
</div>

<!-- MODAL: EXPORT -->
<div class="modal-overlay" id="downloadModal">
    <div class="modal-content" style="max-width:420px;">
        <div class="modal-header"><h2 class="modal-title"><i class="fas fa-file-download" style="color:var(--neon-sec);margin-right:8px"></i>Export Laporan</h2><button class="close-btn" onclick="closeModal('downloadModal')">&times;</button></div>
        <form method="GET" action="{{ route('payment.export') }}">
            <div class="form-group"><label>Tipe Laporan</label><select name="type" class="form-input"><option value="income">Income (Pemasukan)</option><option value="expense">Expense (Pengeluaran)</option><option value="mutasi">Mutasi (Semua)</option></select></div>
            <div class="form-group"><label>Tanggal Mulai</label><input type="date" name="d_start" class="form-input" value="{{ $dateStart }}"></div>
            <div class="form-group"><label>Tanggal Akhir</label><input type="date" name="d_end" class="form-input" value="{{ $dateEnd }}"></div>
            <div class="form-group"><label>Format Output</label>
                <div class="format-picker">
                    <label class="format-opt"><input type="radio" name="format" value="pdf" checked><div class="format-card"><i class="fas fa-file-pdf" style="color:var(--neon-red)"></i><span>PDF Premium</span><small>Siap cetak + tanda tangan</small></div></label>
                    <label class="format-opt"><input type="radio" name="format" value="excel"><div class="format-card"><i class="fas fa-file-excel" style="color:var(--neon-main)"></i><span>Excel (.xls)</span><small>Analisis lebih lanjut</small></div></label>
                </div>
            </div>
            <button type="submit" class="btn-grad blue btn-submit"><i class="fas fa-download"></i> Download</button>
        </form>
    </div>
</div>

<!-- MODAL: PROOF VIEWER -->
<div class="modal-overlay" id="proofModal" onclick="closeModal('proofModal')">
    <div class="proof-viewer" onclick="event.stopPropagation()">
        <div class="proof-header"><span id="proofTitle">Bukti Transaksi</span><button class="close-btn" onclick="closeModal('proofModal')">&times;</button></div>
        <div class="proof-body">
            <img id="imgPreview" src="" alt="Bukti" style="max-width:100%;border-radius:10px;display:none;">
            <iframe id="pdfPreview" src="" style="width:100%;height:65vh;border:none;border-radius:10px;display:none;"></iframe>
        </div>
        <div class="proof-footer"><a id="proofDl" href="#" download class="btn-grad blue" style="text-decoration:none;font-size:.8rem;"><i class="fas fa-download"></i> Download</a></div>
    </div>
</div>

<!-- MODAL: DELETE -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-content" style="max-width:370px;">
        <div class="delete-content">
            <div class="del-icon-box"><i class="fas fa-trash-alt"></i></div>
            <div class="del-title">Hapus Transaksi?</div>
            <div class="del-desc" id="delDesc">Data ini akan dihapus permanen.</div>
            <div class="del-actions"><button class="btn-del-cancel" onclick="closeModal('deleteModal')">Batal</button><a href="#" id="delBtn" class="btn-del-confirm">Ya, Hapus!</a></div>
        </div>
    </div>
</div>

@if(session('role') === 'super_admin')
<!-- MODAL: AUDIT -->
<div class="modal-overlay" id="auditModal">
    <div class="modal-content" style="max-width:640px;">
        <div class="modal-header"><h2 class="modal-title"><i class="fas fa-history" style="color:var(--neon-sec);margin-right:10px"></i>Audit Trail</h2><button class="close-btn" onclick="closeModal('auditModal')">&times;</button></div>
        @if($auditRows->isEmpty())
            <div class="empty-state" style="padding:40px;text-align:center;"><i class="fas fa-history" style="font-size:2.5rem;color:#222;display:block;margin-bottom:12px;"></i><p style="color:#555;">Belum ada aktivitas</p></div>
        @else
            <div class="audit-list">
                @foreach($auditRows as $al)
                    <div class="audit-item">
                        <div class="audit-icon {{ $al->action }}"><i class="fas fa-{{ $al->action === 'DELETE' ? 'trash' : 'plus' }}" style="font-size:7px;color:{{ $al->action === 'DELETE' ? 'var(--neon-red)' : 'var(--neon-main)' }}"></i></div>
                        <div class="audit-card">
                            <div class="audit-header">
                                <div><span class="audit-action-badge {{ strtolower($al->action) }}">{{ $al->action }}</span><span class="audit-table">{{ $al->table_name }}</span></div>
                                <div class="audit-time">{{ date('d M Y, H:i', strtotime($al->created_at)) }}</div>
                            </div>
                            <div class="audit-desc">{{ $al->description }}</div>
                            <div class="audit-meta">
                                <span><i class="fas fa-user"></i> {{ $al->user_name }}</span>
                                <span><i class="fas fa-network-wired"></i> {{ $al->ip }}</span>
                                <span><i class="fas fa-key"></i> {{ $al->record_id }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif

<div id="popup" class="popup"><i class="fas fa-check-circle"></i><span id="popupMsg"></span></div>
@endsection

@push('scripts')
<script>
function openModal(id){ document.getElementById(id).classList.add('active'); if(id==='incomeModal') updateTransID(); }
function closeModal(id){ document.getElementById(id).classList.remove('active'); }

function setDateRange(range) {
    var form = document.getElementById('filterForm');
    if (!form) return;
    var startEl = form.querySelector('[name="start"]');
    var endEl = form.querySelector('[name="end"]');
    var now = new Date();
    var s, e = now.toISOString().slice(0,10);
    if (range === 'today') { s = e; }
    else if (range === 'week') { var w = new Date(now); w.setDate(now.getDate()-6); s = w.toISOString().slice(0,10); }
    else if (range === 'month') {
        s = now.getFullYear()+'-'+(String(now.getMonth()+1).padStart(2,'0'))+'-01';
        e = new Date(now.getFullYear(), now.getMonth()+1, 0).toISOString().slice(0,10);
    } else if (range === 'year') { s = now.getFullYear()+'-01-01'; e = now.getFullYear()+'-12-31'; }
    startEl.value = s; endEl.value = e; form.submit();
}

function confirmDelete(url, name, amount){
    document.getElementById('delDesc').innerHTML = 'Hapus <strong style="color:var(--text)">'+name+'</strong> senilai <strong style="color:var(--neon-red)">'+amount+'</strong>?<br><small style="color:var(--text-muted)">Tidak bisa dibatalkan.</small>';
    document.getElementById('delBtn').href = url;
    openModal('deleteModal');
}

function viewProof(src, title){
    document.getElementById('proofTitle').textContent = title||'Bukti';
    var img=document.getElementById('imgPreview'), pdf=document.getElementById('pdfPreview'), dl=document.getElementById('proofDl');
    dl.href=src;
    if(src.indexOf('.pdf')!==-1){ img.style.display='none'; pdf.style.display='block'; pdf.src=src; }
    else { pdf.style.display='none'; img.style.display='block'; img.src=src; }
    openModal('proofModal');
}

function updateTransID(){
    var dv=document.getElementById('input_date').value;
    if(!dv){ document.getElementById('trans_id_field').value='HVM/-/-/-'; return; }
    var d=new Date(dv+'T00:00:00');
    var r=['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    document.getElementById('trans_id_field').value='HVM/'+r[d.getMonth()]+'/'+d.getFullYear()+'/00X';
}

function viewDetailIncome(data) {
    const container = document.getElementById('detailContent');
    const dateNice = new Date(data.payment_date).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    let proofHtml = data.proof ? `<button class="btn-icon" onclick="viewProof('/uploads/proofs/${data.proof}','${data.payment_id}')" style="margin-left:10px; background:#111; padding:5px 10px; border-radius:5px;"><i class="fas fa-file"></i> Lihat Bukti</button>` : '';
    container.innerHTML = `
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">TRANS ID</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;">${data.payment_id} ${proofHtml}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">WAKTU</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;">${dateNice}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">CLIENT / PT</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;">${data.company_name}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">SERVICE & TIPE</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;">${data.service_type} &bull; ${data.payment_type}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">NOMINAL</span><div class="detail-val" style="font-size:1rem; color:#4efdc4; font-weight:600;">+ Rp ${parseInt(data.amount).toLocaleString('id-ID')}</div></div>
        <div class="detail-row" style="border:none;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">CATATAN</span><div class="detail-desc" style="background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.05); padding:15px; border-radius:12px; color:#aaa; font-size:0.85rem; line-height:1.5;">${data.notes || '-'}</div></div>
    `;
    openModal('detailModal');
}

function viewDetailExpense(data) {
    const container = document.getElementById('detailContent');
    const dateNice = new Date(data.spending_date).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const catKey = String(data.type || 'operasional').toLowerCase().trim();
    const catMeta = EXPENSE_CATEGORIES[catKey] || { label: data.type || 'Operasional', icon: 'fas fa-receipt', color: '#9ca3af' };
    let proofHtml = data.proof ? `<button class="btn-icon" onclick="viewProof('/uploads/proofs/${data.proof}','#${data.id}')" style="margin-left:10px; background:#111; padding:5px 10px; border-radius:5px;"><i class="fas fa-file"></i> Lihat Bukti</button>` : '';
    container.innerHTML = `
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">KATEGORI</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;"><i class="${catMeta.icon}" style="color:${catMeta.color}; margin-right:6px;"></i>${escInv(catMeta.label)} ${proofHtml}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">WAKTU</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;">${dateNice}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">VENDOR & DETAIL</span><div class="detail-val" style="font-size:1rem; color:#eaeaea; font-weight:600;">${data.vendor || '-'} &bull; ${data.detail}</div></div>
        <div class="detail-row" style="margin-bottom:18px; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">NOMINAL</span><div class="detail-val" style="font-size:1rem; color:#ff5a5a; font-weight:600;">- Rp ${parseInt(data.amount).toLocaleString('id-ID')}</div></div>
        <div class="detail-row" style="border:none;"><span class="detail-label" style="font-size:0.65rem; color:#777; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:6px; font-weight:700;">CATATAN</span><div class="detail-desc" style="background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.05); padding:15px; border-radius:12px; color:#aaa; font-size:0.85rem; line-height:1.5;">${data.notes || '-'}</div></div>
    `;
    openModal('detailModal');
}

function editIncome(data) {
    document.getElementById('edit_in_id').value = data.payment_id;
    document.getElementById('edit_in_txid').value = data.payment_id;
    document.getElementById('edit_in_date').value = data.payment_date;
    document.getElementById('edit_in_company').value = data.company_name;
    document.getElementById('edit_in_email').value = data.email || '';
    document.getElementById('edit_in_ptype').value = data.payment_type;
    var rawAmt = parseAmountFromDB(data.amount);
    document.getElementById('edit_in_amount_raw').value = rawAmt;
    document.getElementById('edit_in_amount_display').value = rawAmt !== '' ? 'Rp '+parseInt(rawAmt,10).toLocaleString('id-ID') : '';
    document.getElementById('edit_in_inv').value = data.invoice_no || '';
    document.getElementById('edit_in_notes').value = data.notes || '';
    for(let i=1; i<=6; i++) document.getElementById('edit_svc_'+i).checked = false;
    if(data.service_type) {
        let svcs = data.service_type.split(', ');
        for(let i=1; i<=6; i++) {
            if(svcs.includes(document.getElementById('edit_svc_'+i).value)) {
                document.getElementById('edit_svc_'+i).checked = true;
            }
        }
    }
    openModal('editIncomeModal');
}

function editExpense(data) {
    document.getElementById('edit_ex_id').value = data.id;
    setCatPicker('edit', data.type || 'operasional');
    document.getElementById('edit_ex_date').value = data.spending_date;
    document.getElementById('edit_ex_vendor').value = data.vendor || '';
    var rawAmtEx = parseAmountFromDB(data.amount);
    document.getElementById('edit_ex_amount_raw').value = rawAmtEx;
    document.getElementById('edit_ex_amount_display').value = rawAmtEx !== '' ? 'Rp '+parseInt(rawAmtEx,10).toLocaleString('id-ID') : '';
    document.getElementById('edit_ex_detail').value = data.detail || '';
    document.getElementById('edit_ex_notes').value = data.notes || '';
    openModal('editExpenseModal');
}

function fillClientData(){
    var val=document.getElementById('search_client').value.trim();
    var opts=document.querySelectorAll('#clients_list option');
    var found=false;
    for(var i=0;i<opts.length;i++){
        if(opts[i].value.trim()===val){
            document.getElementById('field_company').value=val;
            document.getElementById('field_email').value=opts[i].getAttribute('data-email')||'';
            found=true; break;
        }
    }
    if(!found && val.length>1){
        document.getElementById('field_company').value=val;
        document.getElementById('wrap_mc').style.display='block';
        document.getElementById('wrap_me').style.display='block';
        document.getElementById('manual_company').value=val;
    } else if(found){
        document.getElementById('wrap_mc').style.display='none';
        document.getElementById('wrap_me').style.display='none';
    }
}
function onClientInput(){
    var val=document.getElementById('search_client').value.trim();
    document.getElementById('field_company').value=val;
    if(val.length===0){ document.getElementById('wrap_mc').style.display='none'; document.getElementById('wrap_me').style.display='none'; }
}

function parseAmountFromDB(v){
    if(v === null || v === undefined || v === '') return '';
    var s = String(v).trim();
    if(/^-?\d+(\.\d+)?$/.test(s)) return String(Math.round(parseFloat(s)));
    return s.replace(/,\d{1,2}$/, '').replace(/[^0-9]/g, '');
}
function parseRupiah(v){ return String(v || '').replace(/[^0-9]/g,''); }
function formatRupiah(v){ var n=parseRupiah(v); if(!n) return ''; return 'Rp '+parseInt(n,10).toLocaleString('id-ID'); }
function syncRupiahDisplay(el){
    var raw = parseRupiah(el.value);
    el.value = raw ? 'Rp '+parseInt(raw,10).toLocaleString('id-ID') : '';
    var hiddenId = el.getAttribute('data-raw');
    if(hiddenId && document.getElementById(hiddenId)) document.getElementById(hiddenId).value = raw;
}
document.addEventListener('input', function(e){ if(e.target && e.target.classList.contains('rupiah-display')) syncRupiahDisplay(e.target); });
document.addEventListener('change', function(e){ if(e.target && e.target.classList.contains('rupiah-display')) syncRupiahDisplay(e.target); });
document.addEventListener('submit', function(e){
    var displays = e.target.querySelectorAll ? e.target.querySelectorAll('.rupiah-display') : [];
    for(var i=0; i<displays.length; i++) syncRupiahDisplay(displays[i]);
});
var ri=document.querySelectorAll('.rupiah:not(.rupiah-display)');
for(var x=0;x<ri.length;x++) ri[x].addEventListener('input',function(){ this.value=formatRupiah(this.value); });

function previewFile(input, pid, iid){
    var inner=document.getElementById(iid), prev=document.getElementById(pid);
    if(input.files&&input.files[0]){
        var f=input.files[0];
        if(f.type.indexOf('image')!==-1){
            var rd=new FileReader();
            rd.onload=function(e){ prev.src=e.target.result; prev.style.display='block'; if(inner) inner.style.display='none'; };
            rd.readAsDataURL(f);
        } else {
            if(inner) inner.innerHTML='<i class="fas fa-file-pdf" style="color:var(--neon-red)"></i><span>'+f.name+'</span><small>'+(f.size/1024/1024).toFixed(2)+' MB</small>';
        }
    }
}

var ce=document.getElementById('cashflowChart');
var cashflowChartInstance = null;
function renderCashflowChart(){
    if(!ce) return;
    var isLight = document.documentElement.getAttribute('data-theme') === 'light';
    var gridCol = isLight ? 'rgba(17,24,39,0.06)' : 'rgba(255,255,255,.04)';
    var tickCol = isLight ? '#6b7280' : '#777';
    if(cashflowChartInstance) cashflowChartInstance.destroy();
    cashflowChartInstance = new Chart(ce,{
        type:'bar',
        data:{
            labels:@json($chartLabels),
            datasets:[
                {label:'Income',data:@json($chartIncome),backgroundColor:isLight?'rgba(184,248,59,0.7)':'rgba(78,253,196,.18)',borderColor:isLight?'#65a30d':'#4efdc4',borderWidth:2,borderRadius:8},
                {label:'Expense',data:@json($chartExpense),backgroundColor:isLight?'rgba(23,24,30,0.75)':'rgba(255,90,90,.18)',borderColor:isLight?'#17181e':'#ff5a5a',borderWidth:2,borderRadius:8}
            ]
        },
        options:{
            responsive:true,maintainAspectRatio:false,
            plugins:{legend:{display:false},tooltip:{backgroundColor:'#17181e',titleColor:'#fff',bodyColor:'#d4d4d8',borderColor:'rgba(255,255,255,.08)',borderWidth:1,callbacks:{label:function(c){ return ' Rp '+c.parsed.y.toLocaleString('id-ID'); }}}},
            scales:{
                x:{grid:{color:gridCol},ticks:{color:tickCol,font:{size:10}}},
                y:{grid:{color:gridCol},ticks:{color:tickCol,font:{size:10},callback:function(v){ return 'Rp '+(v/1000000).toFixed(1)+'jt'; }}}
            }
        }
    });
}
renderCashflowChart();
window.addEventListener('hvm:themechange', renderCashflowChart);

@if(session('popup'))
(function(){ var p=document.getElementById('popup'); document.getElementById('popupMsg').textContent=@json(session('popup')); p.classList.add('show'); setTimeout(function(){ p.classList.remove('show'); },4000); })();
@endif

const INVOICES_LIST = @json($invoicesData ?? []);
function escInv(s){ return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
function openInvDd(mode){
    filterInvDd(mode, document.getElementById(mode === 'add' ? 'add_inv_input' : 'edit_in_inv')?.value || '');
    document.getElementById(mode === 'add' ? 'add_inv_dd' : 'edit_inv_dd')?.classList.add('open');
}
function filterInvDd(mode, q){
    const box = document.getElementById(mode === 'add' ? 'add_inv_dd' : 'edit_inv_dd');
    if(!box) return;
    const term = String(q || '').trim().toLowerCase();
    const list = INVOICES_LIST.filter(inv => {
        if(!term) return true;
        return String(inv.inv_no || '').toLowerCase().includes(term) || String(inv.client_name || '').toLowerCase().includes(term);
    }).slice(0, 30);
    if(!list.length){
        box.innerHTML = '<div style="padding:10px;text-align:center;font-size:0.72rem;color:var(--text-muted);">Invoice tidak ditemukan (tetap bisa ketik manual).</div>';
        return;
    }
    box.innerHTML = list.map((inv, idx) => `
        <div class="inv-opt" onmousedown="selectInvDd('${mode}', '${escInv(inv.inv_no)}')">
            <div class="inv-opt-l">
                <div class="inv-opt-no">${escInv(inv.inv_no)}</div>
                <div class="inv-opt-cl">${escInv(inv.client_name || '-')} &bull; ${escInv(inv.status || 'Pending')}</div>
            </div>
            <div class="inv-opt-r">Rp ${Number(inv.total || 0).toLocaleString('id-ID')}</div>
        </div>
    `).join('');
}
function selectInvDd(mode, invNo){
    const inp = document.getElementById(mode === 'add' ? 'add_inv_input' : 'edit_in_inv');
    const dd  = document.getElementById(mode === 'add' ? 'add_inv_dd' : 'edit_inv_dd');
    if(inp) inp.value = invNo;
    if(dd) dd.classList.remove('open');
    if(mode === 'add'){
        const inv = INVOICES_LIST.find(x => String(x.inv_no) === String(invNo));
        if(inv){
            const sc = document.getElementById('search_client');
            const fc = document.getElementById('field_company');
            const fe = document.getElementById('field_email');
            const am = document.querySelector('#incomeModal input[name="amount"]');
            if(sc && inv.client_name) sc.value = inv.client_name;
            if(fc && inv.client_name) fc.value = inv.client_name;
            if(fe && inv.email) fe.value = inv.email;
            if(am && inv.total) am.value = 'Rp ' + Number(inv.total).toLocaleString('id-ID');
        }
    }
}
document.addEventListener('click', function(e){
    if(!e.target.closest('.inv-picker')){
        document.querySelectorAll('.inv-dd').forEach(d => d.classList.remove('open'));
    }
    if(!e.target.closest('.cat-picker')){
        document.querySelectorAll('.cat-picker').forEach(p => p.classList.remove('open'));
    }
});

const EXPENSE_CATEGORIES = @json($expenseCategories);
function getCatMeta(key, allowAll){
    const k = String(key || '').toLowerCase().trim();
    if(allowAll && k === '') return { label: 'Semua Kategori', icon: 'fas fa-layer-group', color: '#64748b' };
    return EXPENSE_CATEGORIES[k] || { label: key ? key.charAt(0).toUpperCase() + key.slice(1) : 'Operasional', icon: 'fas fa-receipt', color: '#9ca3af' };
}
function setCatPicker(mode, val){
    const allowAll = mode === 'filter';
    const v = (val === null || val === undefined) ? (allowAll ? '' : 'operasional') : String(val);
    const valEl = document.getElementById('cat_val_' + mode);
    const icoEl = document.getElementById('cat_ico_' + mode);
    const lblEl = document.getElementById('cat_lbl_' + mode);
    if(valEl) valEl.value = v;
    const meta = getCatMeta(v, allowAll);
    if(icoEl){
        icoEl.style.setProperty('--cat-col', meta.color);
        icoEl.innerHTML = `<i class="${escInv(meta.icon)}"></i>`;
    }
    if(lblEl) lblEl.textContent = meta.label;
}
function toggleCatDd(mode){
    const picker = document.getElementById('cat_picker_' + mode);
    if(!picker) return;
    const willOpen = !picker.classList.contains('open');
    document.querySelectorAll('.cat-picker').forEach(p => p.classList.remove('open'));
    if(willOpen){
        picker.classList.add('open');
        const inp = document.getElementById('cat_search_' + mode);
        if(inp){ inp.value = ''; setTimeout(() => inp.focus(), 20); }
        filterCatDd(mode, '');
    }
}
function filterCatDd(mode, q){
    const listEl = document.getElementById('cat_list_' + mode);
    if(!listEl) return;
    const term = String(q || '').toLowerCase().trim();
    const curVal = String(document.getElementById('cat_val_' + mode)?.value || '');
    const entries = [];
    if(mode === 'filter'){
        entries.push(['', { label: 'Semua Kategori', icon: 'fas fa-layer-group', color: '#64748b' }]);
    }
    Object.entries(EXPENSE_CATEGORIES).forEach(([k, m]) => entries.push([k, m]));
    const filtered = entries.filter(([k, m]) => !term || m.label.toLowerCase().includes(term) || k.includes(term));
    if(!filtered.length){
        listEl.innerHTML = '<div style="padding:10px;text-align:center;font-size:0.74rem;color:var(--text-muted);">Kategori tidak ditemukan.</div>';
        return;
    }
    listEl.innerHTML = filtered.map(([k, m]) => {
        const activeCls = curVal.toLowerCase() === k ? ' active' : '';
        return `<div class="cat-opt${activeCls}" onmousedown="selectCatDd('${mode}', '${escInv(k)}')">
            <span class="cat-opt-ico" style="--cat-col:${escInv(m.color)}"><i class="${escInv(m.icon)}"></i></span>
            <span>${escInv(m.label)}</span>
        </div>`;
    }).join('');
}
function selectCatDd(mode, val){
    setCatPicker(mode, val);
    document.getElementById('cat_picker_' + mode)?.classList.remove('open');
}

updateTransID();
</script>
@endpush
