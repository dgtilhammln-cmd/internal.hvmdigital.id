@extends('layouts.app')

@php
    $isIncome = $kind === 'income';
    $titleText = $isIncome
        ? ($payment->company_name . ' (' . $payment->payment_id . ')')
        : (($spending->detail ?: $spending->vendor ?: 'Pengeluaran') . ' (#' . $spending->id . ')');
@endphp

@section('title', $titleText . ' | HVM Digital')

@push('styles')
<style>
.cd-crumb { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:14px; font-size:0.76rem; color:var(--text-muted); }
.cd-crumb a { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); text-decoration:none; font-weight:700; transition:0.15s; }
.cd-crumb a:hover { border-color:var(--lime-solid); }

.cd-hero { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:var(--card-shadow); display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px; min-width:0; max-width:100%; }
.cd-hero-left { display:flex; align-items:center; gap:14px; min-width:0; flex:1; }
.cd-logo { width:56px; height:56px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:1.15rem; font-weight:800; color:var(--text); overflow:hidden; flex-shrink:0; }
.cd-logo img { width:100%; height:100%; object-fit:cover; }
.cd-title { font-size:1.25rem; font-weight:800; color:var(--text); line-height:1.2; word-break:break-word; }
.cd-sub { font-size:0.76rem; color:var(--text-muted); margin-top:4px; display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.cd-acts { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }

.cd-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 15px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.76rem; font-weight:700; text-decoration:none; cursor:pointer; font-family:inherit; transition:0.16s; }
.cd-btn:hover { border-color:var(--lime-solid); }
.cd-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }
.cd-btn.danger { color:#f87171; border-color:rgba(248,113,113,0.3); }
.cd-btn.danger:hover { background:rgba(248,113,113,0.12); border-color:#f87171; }

.cd-tabs { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding:4px; background:var(--card-bg); border:1px solid var(--card-border); border-radius:16px; margin-bottom:16px; }
.cd-tabs::-webkit-scrollbar { display:none; }
.cd-tab { padding:8px 14px; border-radius:12px; border:none; background:transparent; color:var(--text-muted); font-size:0.76rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; display:inline-flex; align-items:center; gap:6px; transition:0.15s; }
.cd-tab.active { background:var(--lime-solid); color:var(--lime-ink); font-weight:800; }

.cd-pane { display:none; }
.cd-pane.active { display:block; }

.cd-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:18px; box-shadow:var(--card-shadow); min-width:0; max-width:100%; margin-bottom:14px; }
.cd-card-title { font-size:0.86rem; font-weight:800; color:var(--text); margin-bottom:12px; display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; }

.cd-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:0.68rem; font-weight:800; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); }
.cd-pill.lime { background:rgba(161,255,90,0.16); border-color:rgba(161,255,90,0.35); color:#a1ff5a; }
html[data-theme="light"] .cd-pill.lime { background:#ecfccb; border-color:#bef264; color:#365314; }
.cd-pill.red { background:rgba(248,113,113,0.15); border-color:rgba(248,113,113,0.35); color:#f87171; }
html[data-theme="light"] .cd-pill.red { background:#fee2e2; border-color:#fecaca; color:#991b1b; }
.cd-pill.amber { background:rgba(245,158,11,0.15); border-color:rgba(245,158,11,0.35); color:#fbbf24; }
html[data-theme="light"] .cd-pill.amber { background:#fef3c7; border-color:#fde68a; color:#92400e; }

.cd-kv-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; min-width:0; }
.cd-kv-grid.cols-2 { grid-template-columns:repeat(2, minmax(0, 1fr)); }
.cd-kv { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:11px 13px; min-width:0; transition:border-color 0.16s; position:relative; }
.cd-kv:hover { border-color:var(--lime-solid); }
.cd-kv-head { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.cd-kv-lbl { display:inline-flex; align-items:center; gap:6px; font-size:0.62rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.cd-kv-ico { width:13px; height:13px; color:var(--lime-solid); flex-shrink:0; opacity:0.9; }
html[data-theme="light"] .cd-kv-ico { color:#475569; }
.cd-kv-val { font-size:0.8rem; font-weight:600; color:var(--text); margin-top:5px; line-height:1.45; word-break:break-word; }

/* Confirmation Cards */
.conf-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; }
.conf-card {
    display:flex; align-items:center; justify-content:space-between; gap:12px;
    padding:14px 16px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border);
    transition:border-color 0.18s, background 0.18s;
}
.conf-card.is-ok { border-color:rgba(34,197,94,0.4); background:rgba(34,197,94,0.06); }
html[data-theme="light"] .conf-card.is-ok { background:#f0fdf4; border-color:#bbf7d0; }
.conf-left { display:flex; align-items:center; gap:12px; min-width:0; }
.conf-ico {
    width:38px; height:38px; border-radius:12px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size:0.95rem;
    background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-muted);
}
.conf-card.is-ok .conf-ico { background:#22c55e; color:#ffffff; border-color:transparent; }
.conf-title { font-size:0.82rem; font-weight:700; color:var(--text); }
.conf-sub { font-size:0.7rem; color:var(--text-muted); margin-top:2px; }
.conf-check-btn {
    display:inline-flex; align-items:center; gap:7px; padding:8px 13px; border-radius:999px;
    border:1px solid var(--card-border); background:var(--card-bg); color:var(--text);
    font-size:0.73rem; font-weight:700; cursor:pointer; font-family:inherit; flex-shrink:0; transition:0.15s;
}
.conf-check-btn:hover { border-color:var(--lime-solid); }
.conf-check-btn.checked { background:#22c55e; color:#fff; border-color:transparent; }

/* Proof Box */
.proof-box {
    border:1px dashed var(--card-border); border-radius:16px; padding:16px;
    background:var(--pill-bg); text-align:center;
}
.proof-img { max-width:100%; max-height:460px; border-radius:12px; object-fit:contain; border:1px solid var(--card-border); }
.proof-pdf { width:100%; height:480px; border-radius:12px; border:1px solid var(--card-border); }

/* In-Page Inline Edit Mode */
.cd-edit-only { display:none; }
#cdPageWrap.is-editing .cd-edit-only { display:block; }
#cdPageWrap.is-editing .cd-edit-flex { display:flex; }
#cdPageWrap.is-editing .cd-view-only { display:none !important; }
.cd-edit-banner { display:none; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-radius:14px; background:rgba(161,255,90,0.1); border:1px solid rgba(161,255,90,0.35); color:var(--text); font-size:0.75rem; font-weight:600; margin-bottom:12px; }
#cdPageWrap.is-editing .cd-edit-banner { display:flex; }
.cd-inp { width:100%; background:var(--card-bg); border:1px solid var(--card-border); color:var(--text); border-radius:9px; padding:8px 10px; font-size:0.78rem; font-family:inherit; font-weight:500; margin-top:5px; }
.cd-inp:focus { outline:none; border-color:var(--lime-solid); }
.cd-hero-edit-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:8px; width:100%; margin-top:8px; }

.svc-checks { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
.svc-chip-chk { display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:999px; border:1px solid var(--card-border); background:var(--card-bg); font-size:0.72rem; font-weight:600; color:var(--text); cursor:pointer; }
.svc-chip-chk input { accent-color:var(--lime-solid); }

/* Searchable Pickers */
.inv-picker, .cat-picker { position:relative; margin-top:5px; }
.inv-dd, .cat-dd {
    position:absolute; left:0; right:0; top:calc(100% + 5px); max-height:220px; overflow-y:auto;
    background:var(--card-solid, #151821); border:1px solid var(--card-border);
    border-radius:14px; padding:6px; z-index:1005; display:none; box-shadow:0 16px 40px rgba(0,0,0,0.4);
}
html[data-theme="light"] .inv-dd, html[data-theme="light"] .cat-dd { background:#ffffff; border-color:#e2e8f0; box-shadow:0 16px 36px rgba(15,23,42,0.12); }
.inv-dd.open, .cat-picker.open .cat-dd { display:block; }
.inv-opt, .cat-opt { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:8px 10px; border-radius:10px; cursor:pointer; font-size:0.76rem; color:var(--text); }
.inv-opt:hover, .cat-opt:hover { background:var(--pill-bg); }
.cat-opt { justify-content:flex-start; }
.cat-trigger {
    width:100%; display:flex; align-items:center; justify-content:space-between; gap:10px;
    padding:8px 10px; border-radius:9px; border:1px solid var(--card-border);
    background:var(--card-bg); color:var(--text); font-size:0.78rem; font-weight:600; cursor:pointer; text-align:left; font-family:inherit;
}
.cat-trigger-l { display:flex; align-items:center; gap:8px; min-width:0; }
.cat-trigger-ico, .cat-opt-ico {
    width:24px; height:24px; border-radius:7px; flex-shrink:0;
    display:inline-flex; align-items:center; justify-content:center; font-size:0.72rem;
    background:color-mix(in srgb, var(--cat-col, #64748b) 16%, transparent); color:var(--cat-col, #64748b);
}
.cat-search-inp { width:100%; padding:7px 10px; border-radius:9px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.75rem; margin-bottom:5px; outline:none; }

@media (max-width:1024px) {
    .cd-kv-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
}
@media (max-width:768px) {
    .cd-hero { padding:14px; border-radius:18px; }
    .cd-logo { width:44px; height:44px; }
    .cd-title { font-size:1.05rem; }
    .cd-card { padding:14px; border-radius:18px; }
    .cd-kv-grid, .cd-kv-grid.cols-2, .conf-grid, .cd-hero-edit-grid { grid-template-columns:minmax(0, 1fr); }
    .cd-acts { width:100%; }
    .cd-acts .cd-btn { flex:1; justify-content:center; padding:8px 10px; font-size:0.72rem; }
    .conf-card { flex-direction:column; align-items:flex-start; }
    .conf-check-btn { width:100%; justify-content:center; }
}
</style>
@endpush

@section('content')
@php
    $txFormId = $isIncome ? 'payInlineEditForm' : 'expInlineEditForm';
    if ($isIncome) {
        $words = preg_split('/\s+/', trim((string) $payment->company_name)) ?: ['H'];
        $init = strtoupper(mb_substr($words[0] ?? 'H', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
        $waClean = preg_replace('/[^0-9]/', '', (string) ($client?->whatsapp ?? ''));
        if (str_starts_with($waClean, '0')) $waClean = '62' . substr($waClean, 1);
        $proofFile = $payment->proof ?? '';
    } else {
        $catKey = strtolower(trim((string) ($spending->type ?: 'operasional')));
        $catMeta = $expenseCategories[$catKey] ?? ['label' => ucfirst($catKey), 'icon' => 'fas fa-receipt', 'color' => '#9ca3af'];
        $proofFile = $spending->proof ?? '';
    }
@endphp

@if(session('popup'))
    <div style="margin-bottom:12px;padding:11px 16px;border-radius:14px;background:rgba(34,197,94,0.12);border:1px solid rgba(34,197,94,0.35);color:#22c55e;font-size:0.78rem;font-weight:700;">
        <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('popup') }}
    </div>
@endif

<div id="cdPageWrap" class="{{ $startEditing ? 'is-editing' : '' }}">
<div class="cd-crumb">
    <a href="{{ route('payment.index', ['view' => $kind]) }}"><i class="fas fa-arrow-left"></i> Finance</a>
    <span>/</span>
    <span>{{ $isIncome ? $payment->payment_id : ('EXP #' . $spending->id) }}</span>
    <span>&bull;</span>
    <span>{{ $isIncome ? $payment->company_name : ($spending->detail ?: $catMeta['label']) }}</span>
</div>

<form id="{{ $txFormId }}" method="POST" action="{{ $isIncome ? route('payment.income.update') : route('payment.expense.update') }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="_redirect_detail" value="1">
    @if($isIncome)
        <input type="hidden" name="payment_id" value="{{ $payment->payment_id }}">
    @else
        <input type="hidden" name="spending_id" value="{{ $spending->id }}">
    @endif

    <div class="cd-edit-banner">
        <span><i class="fas fa-pen" style="margin-right:6px;"></i>Mode Edit Aktif &mdash; ubah field di bawah lalu simpan.</span>
        <div style="display:flex; gap:8px;">
            <button type="button" class="cd-btn" onclick="toggleTxEdit(false)">Batal</button>
            <button type="submit" class="cd-btn prim"><i class="fas fa-save"></i> Simpan Perubahan</button>
        </div>
    </div>

    <div class="cd-hero">
        <div class="cd-hero-left">
            <div class="cd-logo" @if(!$isIncome) style="background:color-mix(in srgb, {{ $catMeta['color'] }} 14%, transparent);color:{{ $catMeta['color'] }};border-color:color-mix(in srgb, {{ $catMeta['color'] }} 30%, transparent);" @endif>
                @if($isIncome && !empty($client?->logo_path))
                    <img src="/{{ ltrim($client->logo_path, '/') }}" alt="{{ $payment->company_name }}">
                @elseif($isIncome)
                    {{ $init ?: 'HV' }}
                @else
                    <i class="{{ $catMeta['icon'] }}"></i>
                @endif
            </div>
            <div style="min-width:0; flex:1;">
                <div class="cd-view-only">
                    <div class="cd-title">{{ $isIncome ? $payment->company_name : ($spending->detail ?: $catMeta['label']) }}</div>
                    <div class="cd-sub">
                        <span>{{ $isIncome ? $payment->payment_id : ('EXP #' . $spending->id) }}</span>
                        <span>&bull;</span>
                        <span>{{ $isIncome ? ($payment->payment_date ? date('d M Y', strtotime($payment->payment_date)) : '-') : ($spending->spending_date ? date('d M Y', strtotime($spending->spending_date)) : '-') }}</span>
                        @if($isIncome)
                            <span class="cd-pill lime">+ Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                            @if(!empty($payment->payment_type))<span class="cd-pill">{{ $payment->payment_type }}</span>@endif
                        @else
                            <span class="cd-pill red">- Rp {{ number_format((float) $spending->amount, 0, ',', '.') }}</span>
                            <span class="cd-pill">{{ $catMeta['label'] }}</span>
                        @endif
                    </div>
                </div>
                <div class="cd-edit-only">
                    <div style="font-size:0.68rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);">{{ $isIncome ? 'Nama Client / Perusahaan' : 'Deskripsi Pengeluaran' }}</div>
                    <input class="cd-inp" name="{{ $isIncome ? 'company_name' : 'detail' }}" value="{{ $isIncome ? $payment->company_name : $spending->detail }}" required style="font-size:1rem;font-weight:700;">
                </div>
            </div>
        </div>
        <div class="cd-acts cd-view-only">
            @if($isIncome && !empty($client))
                <a class="cd-btn" href="{{ route('clients.detail', $client->client_id) }}"><i class="fas fa-building"></i> Profil Client</a>
            @endif
            @if($isIncome && $waClean !== '')
                <a class="cd-btn" target="_blank" href="https://wa.me/{{ $waClean }}"><i class="fab fa-whatsapp"></i> WhatsApp</a>
            @endif
            <button type="button" class="cd-btn prim" onclick="toggleTxEdit(true)"><i class="fas fa-pen"></i> Edit {{ $isIncome ? 'Income' : 'Expense' }}</button>
            <a class="cd-btn danger" href="{{ $isIncome ? route('payment.income.destroy', ['id' => $payment->payment_id]) : route('payment.expense.destroy', ['id' => $spending->id]) }}" onclick="return confirm('Hapus transaksi ini?')">
                <i class="fas fa-trash"></i>
            </a>
        </div>
        <div class="cd-acts cd-edit-only cd-edit-flex">
            <button type="button" class="cd-btn" onclick="toggleTxEdit(false)">Batal</button>
            <button type="submit" class="cd-btn prim"><i class="fas fa-save"></i> Simpan</button>
        </div>
    </div>

    <div class="cd-tabs">
        <button type="button" class="cd-tab active" onclick="switchTxTab('overview', this)"><i class="fas fa-file-invoice-dollar"></i> Ringkasan & Detail</button>
        @if($isIncome && ($linkedInvoice || !empty($payment->invoice_no)))
            <button type="button" class="cd-tab" onclick="switchTxTab('invoice', this)"><i class="fas fa-file-alt"></i> Invoice Terkoneksi</button>
        @endif
        <button type="button" class="cd-tab" onclick="switchTxTab('proof', this)"><i class="fas fa-image"></i> Bukti Pembayaran {{ $proofFile !== '' ? '(1)' : '' }}</button>
    </div>

    {{-- TAB: OVERVIEW --}}
    <div class="cd-pane active" id="tx-pane-overview">
        @if($isIncome)
            <div class="cd-card">
                <div class="cd-card-title">
                    <span><i class="fas fa-check-double" style="margin-right:6px;color:var(--lime-solid);"></i>Status Konfirmasi Pembayaran</span>
                </div>
                <div class="conf-grid">
                    @php $emailOk = !empty($payment->email_confirmed_at); @endphp
                    <div class="conf-card {{ $emailOk ? 'is-ok' : '' }}">
                        <div class="conf-left">
                            <div class="conf-ico"><i class="fas fa-{{ $emailOk ? 'check' : 'envelope' }}"></i></div>
                            <div>
                                <div class="conf-title">Konfirmasi via Email</div>
                                <div class="conf-sub">
                                    @if($emailOk)
                                        Otomatis terkirim sistem &bull; {{ $payment->email_confirmed_at->format('d M Y, H:i') }}
                                    @else
                                        Otomatis tercentang saat email pelunasan invoice terkirim oleh sistem
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="cd-pill {{ $emailOk ? 'lime' : '' }}">
                            <i class="fas fa-{{ $emailOk ? 'check-circle' : 'clock' }}"></i>
                            {{ $emailOk ? 'Terkirim' : 'Menunggu Sistem' }}
                        </span>
                    </div>

                    @php $waOk = (bool) $payment->wa_group_confirmed; @endphp
                    <div class="conf-card {{ $waOk ? 'is-ok' : '' }}" id="waConfCard">
                        <div class="conf-left">
                            <div class="conf-ico"><i class="fab fa-whatsapp"></i></div>
                            <div>
                                <div class="conf-title">Konfirmasi WhatsApp Group</div>
                                <div class="conf-sub" id="waConfSub">
                                    @if($waOk && $payment->wa_group_confirmed_at)
                                        Sudah dikonfirmasi &bull; {{ $payment->wa_group_confirmed_at->format('d M Y, H:i') }}
                                    @elseif($waOk)
                                        Sudah dikonfirmasi di WhatsApp Group
                                    @else
                                        Centang manual setelah info pembayaran dikirim ke WA Group
                                    @endif
                                </div>
                            </div>
                        </div>
                        <button type="button" id="waConfBtn" class="conf-check-btn {{ $waOk ? 'checked' : '' }}" onclick="toggleWaGroup('{{ addslashes($payment->payment_id) }}')">
                            <i class="fas fa-{{ $waOk ? 'check-square' : 'square' }}"></i>
                            <span>{{ $waOk ? 'Sudah Diceklis' : 'Ceklis WA Group' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <div class="cd-card">
            <div class="cd-card-title">
                <span><i class="fas fa-info-circle" style="margin-right:6px;color:var(--lime-solid);"></i>Informasi Transaksi</span>
            </div>

            @if($isIncome)
                <div class="cd-kv-grid">
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-hashtag cd-kv-ico"></i>Trans ID</div>
                        <div class="cd-kv-val">{{ $payment->payment_id }}</div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-calendar cd-kv-ico"></i>Tanggal Pembayaran</div>
                        <div class="cd-kv-val cd-view-only">{{ $payment->payment_date ? date('d M Y', strtotime($payment->payment_date)) : '-' }}</div>
                        <div class="cd-edit-only"><input type="date" name="payment_date" class="cd-inp" value="{{ $payment->payment_date }}" required></div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-coins cd-kv-ico"></i>Nominal</div>
                        <div class="cd-kv-val cd-view-only" style="color:#4ade80;">+ Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
                        <div class="cd-edit-only">
                            <input type="text" id="edit_in_amt_disp" class="cd-inp rupiah-display" data-raw="edit_in_amt_raw" value="Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}" required>
                            <input type="hidden" name="amount" id="edit_in_amt_raw" value="{{ (int) round((float) $payment->amount) }}">
                        </div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-envelope cd-kv-ico"></i>Email Client</div>
                        <div class="cd-kv-val cd-view-only">{{ $payment->email ?: '-' }}</div>
                        <div class="cd-edit-only"><input type="email" name="email" class="cd-inp" value="{{ $payment->email }}"></div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-tag cd-kv-ico"></i>Tipe Pembayaran</div>
                        <div class="cd-kv-val cd-view-only">{{ $payment->payment_type ?: '-' }}</div>
                        <div class="cd-edit-only">
                            <select name="payment_type" class="cd-inp">
                                @foreach(['New Client'=>'New Client','Recurring'=>'Recurring','Down Payment'=>'Down Payment (DP)','Pelunasan'=>'Pelunasan','Add-on'=>'Add-on','Project'=>'Project Based','Retainer'=>'Retainer'] as $ptV => $ptL)
                                    <option value="{{ $ptV }}" @selected($payment->payment_type === $ptV)>{{ $ptL }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-file-invoice cd-kv-ico"></i>Nomor Invoice</div>
                        <div class="cd-kv-val cd-view-only">{{ $payment->invoice_no ?: '-' }}</div>
                        <div class="cd-edit-only">
                            <div class="inv-picker">
                                <input type="text" name="invoice_no" id="edit_in_inv" class="cd-inp" value="{{ $payment->invoice_no }}" placeholder="Cari no invoice..." autocomplete="off" onfocus="openInvDd()" oninput="filterInvDd(this.value)">
                                <div class="inv-dd" id="edit_inv_dd"></div>
                            </div>
                        </div>
                    </div>
                    <div class="cd-kv" style="grid-column:1 / -1;">
                        <div class="cd-kv-lbl"><i class="fas fa-layer-group cd-kv-ico"></i>Layanan (Service)</div>
                        <div class="cd-kv-val cd-view-only">{{ $payment->service_type ?: '-' }}</div>
                        <div class="cd-edit-only">
                            @php $curSvcs = array_map('trim', explode(',', (string) $payment->service_type)); @endphp
                            <div class="svc-checks">
                                @foreach(['SEO','Branding','Social Media','Web Dev','Content Creator','Google Ads','Meta Ads','Email Marketing','Web Development','Social Media Management'] as $svOpt)
                                    <label class="svc-chip-chk"><input type="checkbox" name="service_type[]" value="{{ $svOpt }}" @checked(in_array($svOpt, $curSvcs, true))> {{ $svOpt }}</label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="cd-kv" style="grid-column:1 / -1;">
                        <div class="cd-kv-lbl"><i class="fas fa-sticky-note cd-kv-ico"></i>Catatan Internal</div>
                        <div class="cd-kv-val cd-view-only">{{ $payment->notes ?: '-' }}</div>
                        <div class="cd-edit-only"><textarea name="notes" class="cd-inp" rows="3">{{ $payment->notes }}</textarea></div>
                    </div>
                </div>
            @else
                <div class="cd-kv-grid">
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-tags cd-kv-ico"></i>Kategori</div>
                        <div class="cd-kv-val cd-view-only"><i class="{{ $catMeta['icon'] }}" style="color:{{ $catMeta['color'] }};margin-right:6px;"></i>{{ $catMeta['label'] }}</div>
                        <div class="cd-edit-only">
                            <div class="cat-picker" id="cat_picker_edit">
                                <input type="hidden" name="type" id="cat_val_edit" value="{{ $catKey }}">
                                <button type="button" class="cat-trigger" onclick="toggleCatDd('edit')">
                                    <span class="cat-trigger-l">
                                        <span class="cat-trigger-ico" id="cat_ico_edit" style="--cat-col:{{ $catMeta['color'] }}"><i class="{{ $catMeta['icon'] }}"></i></span>
                                        <span id="cat_lbl_edit">{{ $catMeta['label'] }}</span>
                                    </span>
                                    <i class="fas fa-chevron-down" style="font-size:0.7rem;color:var(--text-muted);"></i>
                                </button>
                                <div class="cat-dd" id="cat_dd_edit">
                                    <input type="text" class="cat-search-inp" id="cat_search_edit" placeholder="Cari kategori..." autocomplete="off" oninput="filterCatDd('edit', this.value)">
                                    <div id="cat_list_edit"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-calendar cd-kv-ico"></i>Tanggal Pengeluaran</div>
                        <div class="cd-kv-val cd-view-only">{{ $spending->spending_date ? date('d M Y', strtotime($spending->spending_date)) : '-' }}</div>
                        <div class="cd-edit-only"><input type="date" name="spending_date" class="cd-inp" value="{{ $spending->spending_date }}" required></div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-coins cd-kv-ico"></i>Nominal</div>
                        <div class="cd-kv-val cd-view-only" style="color:#f87171;">- Rp {{ number_format((float) $spending->amount, 0, ',', '.') }}</div>
                        <div class="cd-edit-only">
                            <input type="text" id="edit_ex_amt_disp" class="cd-inp rupiah-display" data-raw="edit_ex_amt_raw" value="Rp {{ number_format((float) $spending->amount, 0, ',', '.') }}" required>
                            <input type="hidden" name="amount" id="edit_ex_amt_raw" value="{{ (int) round((float) $spending->amount) }}">
                        </div>
                    </div>
                    <div class="cd-kv">
                        <div class="cd-kv-lbl"><i class="fas fa-store cd-kv-ico"></i>Vendor / Penerima</div>
                        <div class="cd-kv-val cd-view-only">{{ $spending->vendor ?: '-' }}</div>
                        <div class="cd-edit-only"><input type="text" name="vendor" class="cd-inp" value="{{ $spending->vendor }}"></div>
                    </div>
                    <div class="cd-kv" style="grid-column:span 2;">
                        <div class="cd-kv-lbl"><i class="fas fa-sticky-note cd-kv-ico"></i>Catatan</div>
                        <div class="cd-kv-val cd-view-only">{{ $spending->notes ?: '-' }}</div>
                        <div class="cd-edit-only"><textarea name="notes" class="cd-inp" rows="2">{{ $spending->notes }}</textarea></div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- TAB: INVOICE TERKONEKSI --}}
    @if($isIncome && ($linkedInvoice || !empty($payment->invoice_no)))
        <div class="cd-pane" id="tx-pane-invoice">
            <div class="cd-card">
                <div class="cd-card-title">
                    <span><i class="fas fa-file-invoice" style="margin-right:6px;color:var(--lime-solid);"></i>Invoice Terkoneksi</span>
                    @if($linkedInvoice)
                        <a href="{{ route('invoice.pdf', $linkedInvoice->inv_no) }}" target="_blank" class="cd-btn prim"><i class="fas fa-external-link-alt"></i> Buka Invoice & PDF</a>
                    @endif
                </div>
                @if($linkedInvoice)
                    <div class="cd-kv-grid">
                        <div class="cd-kv">
                            <div class="cd-kv-lbl"><i class="fas fa-hashtag cd-kv-ico"></i>Nomor Invoice</div>
                            <div class="cd-kv-val">{{ $linkedInvoice->inv_no }}</div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl"><i class="fas fa-check-circle cd-kv-ico"></i>Status Invoice</div>
                            <div class="cd-kv-val"><span class="cd-pill {{ strtolower((string)$linkedInvoice->status) === 'lunas' ? 'lime' : 'amber' }}">{{ $linkedInvoice->status ?: 'Pending' }}</span></div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl"><i class="fas fa-money-bill-wave cd-kv-ico"></i>Total Tagihan</div>
                            <div class="cd-kv-val">Rp {{ number_format((float) $linkedInvoice->total, 0, ',', '.') }}</div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl"><i class="fas fa-briefcase cd-kv-ico"></i>Layanan Invoice</div>
                            <div class="cd-kv-val">{{ $linkedInvoice->service_label ?: '-' }}</div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl"><i class="fas fa-credit-card cd-kv-ico"></i>Metode Pembayaran</div>
                            <div class="cd-kv-val">{{ $linkedInvoice->payment_method ?: '-' }}</div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl"><i class="fas fa-calendar-check cd-kv-ico"></i>Tanggal Lunas</div>
                            <div class="cd-kv-val">{{ $linkedInvoice->paid_at ? date('d M Y, H:i', strtotime((string) $linkedInvoice->paid_at)) : '-' }}</div>
                        </div>
                    </div>
                @else
                    <div style="font-size:0.8rem;color:var(--text-muted);">
                        Nomor invoice tercatat: <strong style="color:var(--text);">{{ $payment->invoice_no }}</strong> (belum ditemukan di tabel invoice).
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB: BUKTI PEMBAYARAN (AUTO WEBP) --}}
    <div class="cd-pane" id="tx-pane-proof">
        <div class="cd-card">
            <div class="cd-card-title">
                <span><i class="fas fa-image" style="margin-right:6px;color:var(--lime-solid);"></i>Bukti Pembayaran <span class="cd-pill lime">AUTO &rarr; WebP</span></span>
                @if($proofFile !== '')
                    <a href="{{ asset('uploads/proofs/' . $proofFile) }}" download class="cd-btn"><i class="fas fa-download"></i> Download Bukti</a>
                @endif
            </div>
            <div class="proof-box">
                @if($proofFile !== '')
                    @if(str_ends_with(strtolower($proofFile), '.pdf'))
                        <iframe src="{{ asset('uploads/proofs/' . $proofFile) }}" class="proof-pdf"></iframe>
                    @else
                        <img src="{{ asset('uploads/proofs/' . $proofFile) }}" alt="Bukti Pembayaran" class="proof-img" id="curProofImg">
                    @endif
                @else
                    <div style="padding:28px 12px;color:var(--text-muted);font-size:0.8rem;">
                        <i class="fas fa-file-image" style="font-size:1.8rem;opacity:0.45;display:block;margin-bottom:8px;"></i>
                        Belum ada bukti pembayaran yang diunggah.
                    </div>
                @endif
                <div class="cd-edit-only" style="margin-top:14px;text-align:left;">
                    <label style="font-size:0.74rem;font-weight:700;color:var(--text-muted);">Unggah / Ganti Bukti Pembayaran (JPG, PNG, WebP otomatis di-convert ke WebP, atau PDF)</label>
                    <input type="file" name="proof_file" class="cd-inp" accept="image/*,application/pdf">
                </div>
            </div>
        </div>
    </div>
</form>
</div>
@endsection

@push('scripts')
<script>
function switchTxTab(tab, btn) {
    document.querySelectorAll('.cd-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.cd-pane').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.getElementById('tx-pane-' + tab)?.classList.add('active');
}

function toggleTxEdit(on) {
    const wrap = document.getElementById('cdPageWrap');
    if (wrap) wrap.classList.toggle('is-editing', !!on);
}

function parseRupiah(v){ return String(v || '').replace(/[^0-9]/g,''); }
function syncRupiahDisplay(el){
    const raw = parseRupiah(el.value);
    el.value = raw ? 'Rp ' + parseInt(raw, 10).toLocaleString('id-ID') : '';
    const hid = document.getElementById(el.getAttribute('data-raw'));
    if (hid) hid.value = raw;
}
document.addEventListener('input', e => { if (e.target?.classList.contains('rupiah-display')) syncRupiahDisplay(e.target); });

function toggleWaGroup(paymentId) {
    const btn = document.getElementById('waConfBtn');
    const card = document.getElementById('waConfCard');
    const sub = document.getElementById('waConfSub');
    if (!btn) return;
    const nextState = !btn.classList.contains('checked');
    btn.disabled = true;
    fetch("{{ route('payment.income.toggle_wa') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ payment_id: paymentId, confirmed: nextState })
    })
    .then(r => r.json())
    .then(res => {
        if (res.ok) {
            btn.classList.toggle('checked', !!res.wa_group_confirmed);
            card?.classList.toggle('is-ok', !!res.wa_group_confirmed);
            btn.innerHTML = `<i class="fas fa-${res.wa_group_confirmed ? 'check-square' : 'square'}"></i><span>${res.wa_group_confirmed ? 'Sudah Diceklis' : 'Ceklis WA Group'}</span>`;
            if (sub) {
                sub.textContent = res.wa_group_confirmed
                    ? ('Sudah dikonfirmasi' + (res.wa_group_confirmed_at ? ' • ' + res.wa_group_confirmed_at : ''))
                    : 'Centang manual setelah info pembayaran dikirim ke WA Group';
            }
        }
    })
    .finally(() => { btn.disabled = false; });
}

const INVOICES_LIST = @json($invoicesData ?? []);
const EXPENSE_CATEGORIES = @json($expenseCategories ?? []);
function escStr(s){ return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

function openInvDd(){ filterInvDd(document.getElementById('edit_in_inv')?.value || ''); document.getElementById('edit_inv_dd')?.classList.add('open'); }
function filterInvDd(q){
    const box = document.getElementById('edit_inv_dd'); if (!box) return;
    const term = String(q || '').trim().toLowerCase();
    const list = INVOICES_LIST.filter(i => !term || String(i.inv_no||'').toLowerCase().includes(term) || String(i.client_name||'').toLowerCase().includes(term)).slice(0, 25);
    box.innerHTML = list.length ? list.map(inv => `
        <div class="inv-opt" onmousedown="document.getElementById('edit_in_inv').value='${escStr(inv.inv_no)}';document.getElementById('edit_inv_dd').classList.remove('open');">
            <div><strong>${escStr(inv.inv_no)}</strong><div style="font-size:0.68rem;color:var(--text-muted);">${escStr(inv.client_name || '-')}</div></div>
            <div style="font-size:0.7rem;font-weight:700;color:var(--lime-solid);">Rp ${Number(inv.total||0).toLocaleString('id-ID')}</div>
        </div>
    `).join('') : '<div style="padding:8px;font-size:0.72rem;color:var(--text-muted);">Tidak ditemukan.</div>';
}

function toggleCatDd(mode){
    const p = document.getElementById('cat_picker_' + mode); if (!p) return;
    const open = !p.classList.contains('open');
    document.querySelectorAll('.cat-picker').forEach(x => x.classList.remove('open'));
    if (open) { p.classList.add('open'); const s = document.getElementById('cat_search_' + mode); if (s) { s.value = ''; setTimeout(() => s.focus(), 20); } filterCatDd(mode, ''); }
}
function filterCatDd(mode, q){
    const list = document.getElementById('cat_list_' + mode); if (!list) return;
    const term = String(q || '').toLowerCase().trim();
    const items = Object.entries(EXPENSE_CATEGORIES).filter(([k, m]) => !term || m.label.toLowerCase().includes(term) || k.includes(term));
    list.innerHTML = items.length ? items.map(([k, m]) => `
        <div class="cat-opt" onmousedown="selectCatDd('${mode}', '${escStr(k)}')">
            <span class="cat-opt-ico" style="--cat-col:${escStr(m.color)}"><i class="${escStr(m.icon)}"></i></span>
            <span>${escStr(m.label)}</span>
        </div>
    `).join('') : '<div style="padding:8px;font-size:0.72rem;color:var(--text-muted);">Tidak ditemukan.</div>';
}
function selectCatDd(mode, k){
    const m = EXPENSE_CATEGORIES[k] || { label: k, icon: 'fas fa-receipt', color: '#9ca3af' };
    document.getElementById('cat_val_' + mode).value = k;
    const ico = document.getElementById('cat_ico_' + mode);
    if (ico) { ico.style.setProperty('--cat-col', m.color); ico.innerHTML = `<i class="${escStr(m.icon)}"></i>`; }
    document.getElementById('cat_lbl_' + mode).textContent = m.label;
    document.getElementById('cat_picker_' + mode)?.classList.remove('open');
}

document.addEventListener('click', e => {
    if (!e.target.closest('.inv-picker')) document.querySelectorAll('.inv-dd').forEach(d => d.classList.remove('open'));
    if (!e.target.closest('.cat-picker')) document.querySelectorAll('.cat-picker').forEach(p => p.classList.remove('open'));
});
</script>
@endpush
