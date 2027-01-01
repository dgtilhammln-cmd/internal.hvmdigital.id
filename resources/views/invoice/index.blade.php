@extends('layouts.app')

@section('title', 'Invoice Generator | HVM Digital')

@push('styles')
    <style>
        .mod-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .mod-head h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text);
        }

        .mod-head p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 3px;
        }

        .btn-prim {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--lime-solid);
            color: var(--lime-ink);
            border: none;
            border-radius: 999px;
            padding: 10px 18px;
            font-size: 0.8rem;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
        }

        .btn-sec {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--card-bg);
            color: var(--text);
            border: 1px solid var(--card-border);
            border-radius: 999px;
            padding: 10px 16px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
        }

        .kpi-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 18px;
        }

        .kpi-box {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 16px 18px;
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .kpi-ico {
            width: 40px;
            height: 40px;
            border-radius: 13px;
            background: var(--lime-solid);
            color: var(--lime-ink);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .kpi-val {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--text);
        }

        .kpi-lbl {
            font-size: 0.66rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .filter-bar {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 14px 16px;
            box-shadow: var(--card-shadow);
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 18px;
        }

        .f-inp {
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 12px;
            padding: 9px 12px;
            color: var(--text);
            font-size: 0.84rem;
            font-family: inherit;
            outline: none;
            width: 100%;
        }

        .filter-bar .f-inp {
            width: auto;
        }

        .tbl-card {
            background: transparent;
            border: none;
            box-shadow: none;
            overflow: visible;
        }

        .inv-pill-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .inv-pill-row {
            display: grid;
            grid-template-columns: minmax(220px, 1.5fr) minmax(130px, 0.8fr) auto auto;
            align-items: center;
            gap: 16px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 999px;
            padding: 12px 18px 12px 14px;
            box-shadow: var(--card-shadow);
            transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
        }

        .inv-pill-row:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.07) 0%, rgba(148, 163, 184, 0.12) 100%);
            border-color: rgba(184, 248, 59, 0.45);
            transform: translateY(-1px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
        }

        html[data-theme="light"] .inv-pill-row:hover {
            background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 58%, #e2e8f0 100%);
            border-color: #cbd5e1;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        }

        .inv-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .inv-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid var(--card-border);
            background: var(--pill-bg);
        }

        .inv-avatar-init {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 800;
            background: rgba(184, 248, 59, 0.16);
            color: var(--lime-solid);
            border: 1px solid rgba(184, 248, 59, 0.32);
        }

        html[data-theme="light"] .inv-avatar-init {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        .inv-comp {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }

        .inv-sub {
            font-size: 0.72rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }

        .inv-status-sel {
            appearance: none;
            -webkit-appearance: none;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.73rem;
            font-weight: 800;
            border: 1px solid var(--card-border);
            background: var(--pill-bg);
            color: var(--text);
            cursor: pointer;
            text-align: center;
            font-family: inherit;
            outline: none;
        }

        .inv-status-sel.st-lunas {
            background: rgba(74, 222, 128, 0.14);
            color: #4ade80;
            border-color: rgba(74, 222, 128, 0.35);
        }

        html[data-theme="light"] .inv-status-sel.st-lunas {
            background: #dcfce7;
            color: #15803d;
            border-color: #bbf7d0;
        }

        .inv-status-sel.st-dp,
        .inv-status-sel.st-pelunasan {
            background: rgba(251, 191, 36, 0.14);
            color: #fbbf24;
            border-color: rgba(251, 191, 36, 0.35);
        }

        html[data-theme="light"] .inv-status-sel.st-dp,
        html[data-theme="light"] .inv-status-sel.st-pelunasan {
            background: #fef3c7;
            color: #b45309;
            border-color: #fde68a;
        }

        .inv-status-sel.st-overdue {
            background: rgba(248, 113, 113, 0.14);
            color: #f87171;
            border-color: rgba(248, 113, 113, 0.35);
        }

        html[data-theme="light"] .inv-status-sel.st-overdue {
            background: #fee2e2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        .inv-amt-wrap {
            text-align: right;
            min-width: 0;
        }

        .inv-amt {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
        }

        .inv-acts {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .st-chip {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.73rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--text-muted);
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            white-space: nowrap;
        }

        .st-chip.active {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: transparent;
            font-weight: 800;
        }

        .inv-meta-mobile {
            display: contents;
        }

        .filter-search-row {
            display: flex;
            gap: 8px;
            flex: 1 1 240px;
            min-width: 0;
        }

        .filter-chips-row {
            display: flex;
            gap: 6px;
            align-items: center;
            overflow-x: auto;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
        }

        .filter-chips-row::-webkit-scrollbar {
            display: none;
        }

        @media (max-width: 980px) {
            .kpi-4 {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-bar {
                padding: 12px;
                gap: 10px;
                border-radius: 18px;
            }

            .filter-search-row {
                flex: 1 1 100%;
            }

            .filter-chips-row {
                width: 100%;
                padding-bottom: 2px;
            }

            .inv-pill-row {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                border-radius: 18px;
                padding: 13px 14px;
                gap: 10px;
            }

            .inv-meta-mobile {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding-top: 2px;
            }

            .inv-amt-wrap {
                text-align: left;
            }

            .inv-acts {
                justify-content: flex-start;
                border-top: 1px solid var(--divider);
                padding-top: 9px;
            }
        }

        @media (max-width: 600px) {
            .kpi-4 {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .kpi-box {
                padding: 12px;
                border-radius: 16px;
            }

            .kpi-val {
                font-size: 1rem;
            }

            .inv-comp {
                font-size: 0.84rem;
            }

            .inv-amt {
                font-size: 0.88rem;
            }
        }

        .c-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 6px 10px;
            border-radius: 10px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
        }

        .c-btn.del {
            color: var(--neon-red);
        }

        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.78);
            backdrop-filter: blur(6px);
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-box {
            background: var(--card-solid);
            border: 1px solid var(--card-border);
            border-radius: 22px;
            width: 100%;
            max-width: 820px;
            max-height: 92vh;
            overflow-y: auto;
            padding: 24px;
        }

        .m-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--divider);
        }

        .sec-title {
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            color: var(--text-muted);
            margin: 16px 0 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid var(--divider);
        }

        .f-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .f-grp {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .f-grp.full {
            grid-column: span 2;
        }

        .f-grp label {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .item-row {
            display: grid;
            grid-template-columns: 2fr 70px 135px 36px;
            gap: 8px;
            margin-bottom: 8px;
            align-items: center;
        }

        .sw-row {
            display: flex;
            gap: 6px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .sw-btn {
            padding: 6px 13px;
            border-radius: 999px;
            border: 1px solid var(--card-border);
            background: var(--pill-bg);
            color: var(--text-muted);
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .sw-btn.active {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: var(--lime-solid);
        }

        .tot-box {
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 14px 16px;
            margin-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 0.84rem;
        }

        .tot-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .toast-msg {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 100001;
            background: #17181e;
            color: #fff;
            padding: 12px 18px;
            border-radius: 14px;
            font-size: 0.82rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media(max-width:1100px) {
            .kpi-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width:768px) {
            .f-grid {
                grid-template-columns: 1fr;
            }

            .f-grp.full {
                grid-column: span 1;
            }

            .item-row {
                grid-template-columns: 1fr 65px 1fr 34px;
            }
        }
    </style>
@endpush

@section('content')
@if(session('role') === 'super_admin' && isset($invoiceRequests) && $invoiceRequests->count() > 0)
    <div style="background:var(--card-bg);border:1px solid rgba(184,248,59,.35);border-radius:16px;padding:14px 16px;margin-bottom:16px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
            <div style="font-size:0.86rem;font-weight:700;color:var(--text);display:flex;align-items:center;gap:8px;">
                <i class="fa-solid fa-bell" style="color:var(--lime-solid);"></i> Request Invoice Masuk ({{ $invoiceRequests->count() }})
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
            @foreach($invoiceRequests as $rq)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;background:var(--pill-bg);border:1px solid var(--card-border);">
                    <div style="min-width:0;">
                        <div style="font-size:0.82rem;font-weight:600;color:var(--text);">{{ $rq->client_name }} &bull; {{ $rq->service_name }} ({{ $rq->payment_type }})</div>
                        <div style="font-size:0.72rem;color:var(--text-muted);">
                            <strong style="color:var(--lime-solid);">Rp {{ number_format((float)$rq->amount, 0, ',', '.') }}</strong>
                            @if(!empty($rq->client_email)) &bull; {{ $rq->client_email }} @endif
                            @if($rq->due_date) &bull; Jatuh Tempo: {{ $rq->due_date }} @endif
                            &bull; Oleh: {{ $rq->requested_by ?: '-' }}
                            @if($rq->notes) &bull; {{ $rq->notes }} @endif
                        </div>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <a href="{{ route('invoice.create', ['req_id' => $rq->id]) }}" style="padding:6px 12px;border-radius:999px;background:var(--lime-solid);color:var(--lime-ink);font-size:0.72rem;font-weight:600;text-decoration:none;">Buat Invoice</a>
                        <form method="POST" action="{{ route('invoice.requests.done', $rq->id) }}" style="margin:0;">
                            @csrf
                            <button type="submit" style="padding:6px 12px;border-radius:999px;border:1px solid var(--card-border);background:var(--card-bg);color:var(--text-muted);font-size:0.72rem;font-weight:600;cursor:pointer;">Selesai</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
    <div class="mod-head">
        <div>
            <h1>Invoice Generator</h1>
            <p>Buat, kelola, duplikasi, dan cetak invoice resmi HVM Digital.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('invoice.export') }}" class="btn-sec"><i class="fa-solid fa-download"></i> Export CSV</a>
            <button type="button" class="btn-sec" onclick="document.getElementById('bankModal').classList.add('active')"><i
                    class="fa-solid fa-building-columns"></i> Rekening PT</button>
            <a href="{{ route('invoice.create') }}" class="btn-prim" style="text-decoration:none;"><i
                    class="fa-solid fa-plus"></i> Buat
                Invoice</a>
        </div>
    </div>

    @if(session('popup'))
        <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i>
            {{ session('popup') }}
        </div>
    @endif

    <div class="kpi-4">
        <div class="kpi-box">
            <div class="kpi-ico"><i class="fa-solid fa-file-invoice"></i></div>
            <div>
                <div class="kpi-val">{{ $totalInvoices }}</div>
                <div class="kpi-lbl">Total Invoice</div>
            </div>
        </div>
        <div class="kpi-box">
            <div class="kpi-ico"><i class="fa-solid fa-clock"></i></div>
            <div>
                <div class="kpi-val">Rp {{ number_format($unpaidTotal / 1e6, 1) }}jt</div>
                <div class="kpi-lbl">Unpaid / Overdue</div>
            </div>
        </div>
        <div class="kpi-box">
            <div class="kpi-ico"><i class="fa-solid fa-circle-check"></i></div>
            <div>
                <div class="kpi-val">Rp {{ number_format($paidTotal / 1e6, 1) }}jt</div>
                <div class="kpi-lbl">Lunas</div>
            </div>
        </div>
        <div class="kpi-box">
            <div class="kpi-ico"><i class="fa-solid fa-percent"></i></div>
            <div>
                <div class="kpi-val">{{ $dpCount }}</div>
                <div class="kpi-lbl">DP / Pelunasan</div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('invoice.index') }}" class="filter-bar">
        <div class="filter-search-row" style="flex-wrap:wrap;gap:8px;">
            <input type="text" name="q" class="f-inp" style="flex:1;min-width:180px;"
                placeholder="Cari invoice, client, layanan..." value="{{ $search }}">
            <select name="month" class="f-inp" style="width:auto;min-width:130px;" onchange="this.form.submit()">
                <option value="">Semua Bulan</option>
                @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $mNum => $mName)
                    <option value="{{ $mNum }}" @selected((string)($month ?? '') === (string)$mNum)>{{ $mName }}</option>
                @endforeach
            </select>
            <select name="year" class="f-inp" style="width:auto;min-width:105px;" onchange="this.form.submit()">
                <option value="">Semua Tahun</option>
                @foreach(($availableYears ?? [2027, 2026, 2025]) as $yr)
                    <option value="{{ $yr }}" @selected((string)($year ?? '') === (string)$yr)>{{ $yr }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-prim" style="padding:9px 15px;flex-shrink:0;">Cari</button>
        </div>
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="filter-chips-row">
            <a href="{{ route('invoice.index', array_filter(['q' => $search, 'month' => $month ?? '', 'year' => $year ?? ''])) }}"
                class="st-chip {{ $status === '' ? 'active' : '' }}">Semua</a>
            @foreach(['Pending', 'DP', 'Pelunasan', 'Lunas', 'Overdue'] as $st)
                <a href="{{ route('invoice.index', array_filter(['q' => $search, 'status' => $st, 'month' => $month ?? '', 'year' => $year ?? ''])) }}"
                    class="st-chip {{ $status === $st ? 'active' : '' }}">{{ $st }}</a>
            @endforeach
        </div>
    </form>

    <div class="tbl-card">
        <div class="inv-pill-list">
            @forelse($invoices as $inv)
                @php
                    $logoPath = $clientLogos['id:' . ($inv->client_ref_id ?? '')]
                        ?? ($clientLogos['name:' . mb_strtolower(trim((string) $inv->client_name))] ?? '');
                    $words = preg_split('/\s+/', trim((string) $inv->client_name)) ?: ['H'];
                    $initials = strtoupper(mb_substr($words[0] ?? 'H', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
                    $stCls = 'st-' . strtolower((string) ($inv->status ?: 'pending'));
                @endphp
                <div class="inv-pill-row">
                    <div class="inv-left">
                        @if($logoPath !== '')
                            <img src="/{{ ltrim($logoPath, '/') }}" alt="{{ $inv->client_name }}" class="inv-avatar">
                        @else
                            <span class="inv-avatar-init">{{ $initials ?: 'HV' }}</span>
                        @endif
                        <div style="min-width:0;">
                            <div class="inv-comp">
                                {{ $inv->client_name }}
                                @if($inv->pay_type && $inv->pay_type !== 'Lunas')
                                    <span
                                        style="font-size:0.64rem;font-weight:700;opacity:0.7;margin-left:4px;">({{ $inv->pay_type }}
                                        {{ $inv->dp1_pct }}%)</span>
                                @endif
                            </div>
                            <div class="inv-sub">
                                {{ $inv->inv_no }}
                                @if($inv->service_label) &bull; {{ $inv->service_label }} @endif
                                @if($inv->due_date) &bull; Due {{ date('d M Y', strtotime($inv->due_date)) }} @endif
                            </div>
                        </div>
                    </div>

                    <div class="inv-meta-mobile">
                        <div class="inv-amt-wrap">
                            <div class="inv-amt">Rp {{ number_format((float) $inv->total, 0, ',', '.') }}</div>
                            <div class="inv-sub">{{ $inv->inv_date ? date('d M Y', strtotime($inv->inv_date)) : '-' }}</div>
                        </div>

                        <form method="POST" action="{{ route('invoice.status', $inv->id) }}">
                            @csrf
                            <select name="status" class="inv-status-sel {{ $stCls }}" onchange="this.form.submit()"
                                aria-label="Status Invoice">
                                @foreach(['Pending', 'DP', 'Pelunasan', 'Lunas', 'Overdue'] as $st)
                                    <option value="{{ $st }}" @selected($inv->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="inv-acts">
                        <a href="{{ route('invoice.pdf', $inv->id) }}" target="_blank" class="c-btn"
                            title="Lihat Invoice / PDF">
                            <i class="fa-solid fa-eye"></i> Lihat
                        </a>
                        @php
                            $waPayload = json_encode([
                                'inv_no' => $inv->inv_no,
                                'client' => $inv->client_name,
                                'total' => $inv->total,
                                'due' => $inv->due_date,
                                'url' => $inv->payment_link_url,
                            ]);
                        @endphp
                        <button type="button" class="c-btn" data-wa="{{ $waPayload }}"
                            onclick="copyInvoiceWa(JSON.parse(this.dataset.wa))" title="Copy Pesan WA">
                            <i class="fa-brands fa-whatsapp"></i>
                        </button>
                        @if($inv->status !== 'Lunas' && ($inv->payment_status ?? 'unpaid') !== 'paid')
                            <form method="POST" action="{{ route('invoice.send_wa_reminder', $inv->id) }}" style="display:inline;" onsubmit="return confirm('Kirim reminder tagihan WA ke client via Meta WhatsApp API?')">
                                @csrf
                                <button type="submit" class="c-btn" style="color:#4ade80;" title="Kirim Reminder WA Otomatis (Meta API)">
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('invoice.regenerate_link', $inv->id) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="c-btn"
                                    title="{{ empty($inv->payment_link_url) ? 'Generate Payment Link' : 'Regenerate Payment Link Baru' }}">
                                    <i class="fa-solid fa-link"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('invoice.mark_paid', $inv->id) }}"
                                onsubmit="return confirm('Tandai invoice {{ $inv->inv_no }} lunas manual?')"
                                style="display:inline;">
                                @csrf
                                <button type="submit" class="c-btn" title="Tandai Lunas Manual">
                                    <i class="fa-solid fa-check-double"></i>
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('invoice.edit', $inv->id) }}" class="c-btn" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <form method="POST" action="{{ route('invoice.duplicate', $inv->id) }}" style="display:inline;">
                            @csrf
                            <input type="hidden" name="mode" value="copy">
                            <button type="submit" class="c-btn" title="Duplikasi Invoice"><i
                                    class="fa-solid fa-copy"></i></button>
                        </form>
                        @if($inv->pay_type === 'DP' || $inv->status === 'DP')
                            <form method="POST" action="{{ route('invoice.duplicate', $inv->id) }}" style="display:inline;">
                                @csrf
                                <input type="hidden" name="mode" value="pelunasan">
                                <button type="submit" class="c-btn" title="Buat Invoice Pelunasan"><i
                                        class="fa-solid fa-file-invoice-dollar"></i></button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('invoice.destroy', $inv->id) }}"
                            onsubmit="return confirm('Hapus invoice {{ $inv->inv_no }}?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="c-btn del" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                </div>
            @empty
                <div
                    style="background:var(--card-bg);border:1px solid var(--card-border);border-radius:20px;text-align:center;padding:34px;color:var(--text-muted);font-size:0.84rem;">
                    Belum ada invoice.
                </div>
            @endforelse
        </div>

        <!-- INVOICE CREATE / EDIT MODAL -->
        <div class="modal-overlay" id="invModal" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-box">
                <div class="m-head">
                    <h3 id="invTitle">Buat Invoice Baru</h3>
                    <button type="button" onclick="document.getElementById('invModal').classList.remove('active')"
                        style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>
                <form method="POST" action="{{ route('invoice.store') }}" id="invForm" onsubmit="syncItemsJson()">
                    @csrf
                    <input type="hidden" name="invoice_id" id="inv_id">
                    <input type="hidden" name="items_json" id="inv_items_json">
                    <input type="hidden" name="client_ref_type" id="inv_ref_type">
                    <input type="hidden" name="client_ref_id" id="inv_ref_id">

                    <div class="sec-title" style="margin-top:0;">INFORMASI INVOICE &amp; KLIEN</div>
                    <div class="f-grid">
                        <div class="f-grp"><label>No. Invoice</label><input type="text" name="inv_no" id="inv_no"
                                class="f-inp" value="{{ $nextNo }}"></div>
                        <div class="f-grp"><label>Label Layanan</label><input type="text" name="service_label" id="inv_svc"
                                class="f-inp" placeholder="SEO / Web Dev / Social Media..."></div>
                        <div class="f-grp"><label>Tanggal Issued</label><input type="date" name="inv_date" id="inv_date"
                                class="f-inp" value="{{ date('Y-m-d') }}"></div>
                        <div class="f-grp"><label>Jatuh Tempo</label><input type="date" name="due_date" id="inv_due"
                                class="f-inp" value="{{ date('Y-m-d', strtotime('+14 days')) }}"></div>

                        <div class="f-grp full">
                            <label>Sumber Klien / Perusahaan</label>
                            <div class="sw-row">
                                <button type="button" class="sw-btn active" id="swClient"
                                    onclick="switchClientSrc('Client')">Clients</button>
                                <button type="button" class="sw-btn" id="swProspect"
                                    onclick="switchClientSrc('Prospect')">Prospects</button>
                                <button type="button" class="sw-btn" id="swManual"
                                    onclick="switchClientSrc('manual')">Manual</button>
                            </div>
                            <select id="clientSelect" class="f-inp" onchange="onSelectCompany(this)"
                                style="margin-bottom:8px;">
                                <option value="">-- Pilih Client --</option>
                            </select>
                            <input type="text" name="client_name" id="inv_client" class="f-inp" required
                                placeholder="Nama Perusahaan / Klien...">
                        </div>

                        <div class="f-grp"><label>NPWP Klien (Opsional)</label><input type="text" name="npwp" id="inv_npwp"
                                class="f-inp" placeholder="01.234.567.8-012.000"></div>
                        <div class="f-grp"><label>NPWP HVM Digital / PT</label><input type="text" name="hvm_npwp"
                                id="inv_hvm_npwp" class="f-inp" placeholder="01.234.567.8-012.000"></div>
                    </div>

                    <div class="sec-title">DETAIL ITEM / LAYANAN</div>
                    <div id="itemsWrap"></div>
                    <button type="button" class="btn-sec" style="padding:7px 14px;font-size:0.74rem;margin-top:4px;"
                        onclick="addInvItem()"><i class="fa-solid fa-plus"></i> Tambah Item</button>

                    <div class="tot-box">
                        <div class="tot-line"><span>Subtotal</span><strong id="lblSub">Rp 0</strong></div>
                        <div class="tot-line">
                            <span>PPN (%)</span>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <input type="number" name="ppn" id="inv_ppn" class="f-inp"
                                    style="width:76px;padding:5px 8px;" value="0" min="0" max="100" step="0.5"
                                    oninput="recalcInvTotals()">
                                <select name="ppn_bearer" id="inv_ppn_bearer" class="f-inp"
                                    style="width:160px;padding:5px 8px;" onchange="recalcInvTotals()">
                                    <option value="client">+ Ditanggung Klien</option>
                                    <option value="hvm">- Ditanggung HVM</option>
                                </select>
                            </div>
                        </div>
                        <div class="tot-line">
                            <span>PPh (%)</span>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <input type="number" name="pph" id="inv_pph" class="f-inp"
                                    style="width:76px;padding:5px 8px;" value="0" min="0" max="100" step="0.5"
                                    oninput="recalcInvTotals()">
                                <select name="pph_bearer" id="inv_pph_bearer" class="f-inp"
                                    style="width:160px;padding:5px 8px;" onchange="recalcInvTotals()">
                                    <option value="hvm">- Ditanggung HVM</option>
                                    <option value="client">+ Ditanggung Klien</option>
                                </select>
                            </div>
                        </div>
                        <div class="tot-line" style="border-top:1px solid var(--divider);padding-top:8px;font-size:1rem;">
                            <strong>TOTAL</strong><strong id="lblTotal">Rp 0</strong>
                        </div>
                    </div>

                    <div class="sec-title">PEMBAYARAN, SKEMA DP &amp; REKENING</div>
                    <div class="f-grid">
                        <div class="f-grp"><label>Pilih Rekening PT</label>
                            <select id="bankSel" class="f-inp" onchange="pickBank(this)">
                                <option value="">-- Pilih Rekening --</option>
                                @foreach($banks as $b)
                                    <option
                                        value="{{ $b->bank_name }}|{{ $b->account_number }}|{{ $b->account_name }}|{{ $b->npwp ?? '' }}">
                                        {{ $b->bank_name }} - {{ $b->account_number }} ({{ $b->account_name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f-grp"><label>Jenis Pembayaran</label>
                            <select name="pay_type" id="inv_pay_type" class="f-inp" onchange="toggleDpBox()">
                                <option value="Lunas">Lunas</option>
                                <option value="DP">2x (DP)</option>
                                <option value="Pelunasan">Pelunasan</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>
                        <div class="f-grp"><label>Bank</label><input type="text" name="bank" id="inv_bank" class="f-inp">
                        </div>
                        <div class="f-grp"><label>No. Rekening</label><input type="text" name="rekening" id="inv_rek"
                                class="f-inp"></div>
                        <div class="f-grp"><label>Atas Nama</label><input type="text" name="atas_nama" id="inv_an"
                                class="f-inp"></div>
                        <div class="f-grp"><label>Status Invoice</label>
                            <select name="status" id="inv_status" class="f-inp">
                                @foreach(['Pending', 'DP', 'Pelunasan', 'Lunas', 'Overdue'] as $st)
                                <option value="{{ $st }}">{{ $st }}</option>@endforeach
                            </select>
                        </div>
                        <div class="f-grp full" id="dpBox" style="display:none;">
                            <label>DP 1 (%) &amp; Nominal DP1 / Pelunasan</label>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <input type="number" name="dp1_pct" id="inv_dp1_pct" class="f-inp" style="width:90px;"
                                    value="50" min="1" max="100" oninput="recalcInvTotals()">
                                <span id="lblDpInfo" style="font-size:0.8rem;color:var(--text-muted);">DP1: Rp 0 |
                                    Pelunasan: Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div class="sec-title">TANDA TANGAN &amp; CATATAN</div>
                    <div class="f-grid">
                        <div class="f-grp"><label>Nama Penandatangan</label><input type="text" name="sig_name"
                                id="inv_sig_name" class="f-inp" value="HIVIA"></div>
                        <div class="f-grp"><label>Jabatan</label><input type="text" name="sig_role" id="inv_sig_role"
                                class="f-inp" value="Public Relations"></div>
                        <div class="f-grp"><label>No. HP / WA</label><input type="text" name="contact" id="inv_contact"
                                class="f-inp" value="0851-6261-2373"></div>
                        <div class="f-grp"><label>Email</label><input type="email" name="email" id="inv_email" class="f-inp"
                                value="bisnis@hvmdigital.id"></div>
                        <div class="f-grp full"><label>Catatan Invoice</label><textarea name="note" id="inv_note"
                                class="f-inp"
                                rows="2">Mohon konfirmasi setelah melakukan pembayaran, untuk kami lanjut ke tahap selanjutnya.</textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i
                            class="fa-solid fa-floppy-disk"></i> Simpan Invoice</button>
                </form>
            </div>

            <!-- BANK MODAL -->
            <div class="modal-overlay" id="bankModal" onclick="if(event.target===this) this.classList.remove('active')">
                <div class="modal-box" style="max-width:540px;">
                    <div class="m-head">
                        <h3>Kelola Rekening PT</h3><button type="button"
                            onclick="document.getElementById('bankModal').classList.remove('active')"
                            style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                    </div>
                    @foreach($banks as $b)
                        <div
                            style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--divider);font-size:0.84rem;">
                            <div><strong>{{ $b->bank_name }}</strong> &mdash; {{ $b->account_number }}
                                <div style="font-size:0.74rem;color:var(--text-muted);">a.n. {{ $b->account_name }}
                                    {{ $b->npwp ? '| NPWP: ' . $b->npwp : '' }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('invoice.bank.destroy', $b->id) }}">@csrf
                                @method('DELETE')<button type="submit" class="c-btn del"><i
                                        class="fa-solid fa-trash"></i></button></form>
                        </div>
                    @endforeach
                    <form method="POST" action="{{ route('invoice.bank.store') }}" style="margin-top:16px;">
                        @csrf
                        <div class="f-grid">
                            <div class="f-grp"><label>Bank</label><input type="text" name="bank_name" class="f-inp"
                                    required></div>
                            <div class="f-grp"><label>No. Rekening</label><input type="text" name="account_number"
                                    class="f-inp" required></div>
                            <div class="f-grp"><label>Atas Nama</label><input type="text" name="account_name" class="f-inp"
                                    required></div>
                            <div class="f-grp"><label>NPWP (Opsional)</label><input type="text" name="npwp" class="f-inp">
                            </div>
                        </div>
                        <button type="submit" class="btn-prim"
                            style="width:100%;justify-content:center;margin-top:14px;">Tambah Rekening</button>
                    </form>
                </div>
@endsection

            @push('scripts')
                <script>
                    const clientsList = @json($clients);
                    const prospectsList = @json($prospects);
                    let curClientSrc = 'Client';

                    function switchClientSrc(src) {
                        curClientSrc = src;
                        document.getElementById('swClient').classList.toggle('active', src === 'Client');
                        document.getElementById('swProspect').classList.toggle('active', src === 'Prospect');
                        document.getElementById('swManual').classList.toggle('active', src === 'manual');
                        const sel = document.getElementById('clientSelect');
                        if (src === 'manual') {
                            sel.style.display = 'none';
                            document.getElementById('inv_ref_type').value = '';
                            document.getElementById('inv_ref_id').value = '';
                            return;
                        }
                        sel.style.display = 'block';
                        const arr = src === 'Client' ? clientsList : prospectsList;
                        sel.innerHTML = `<option value="">-- Pilih ${src} --</option>` + arr.map(x => `<option value="${src === 'Client' ? x.client_id : x.id}" data-name="${x.company_name}" data-email="${x.email || ''}">${x.company_name}</option>`).join('');
                    }

                    function onSelectCompany(sel) {
                        const opt = sel.options[sel.selectedIndex];
                        if (!opt || !opt.value) return;
                        document.getElementById('inv_ref_type').value = curClientSrc;
                        document.getElementById('inv_ref_id').value = opt.value;
                        document.getElementById('inv_client').value = opt.getAttribute('data-name') || '';
                    }

                    function addInvItem(desc = '', qty = 1, price = 0) {
                        const d = document.createElement('div');
                        d.className = 'item-row';
                        d.innerHTML = `
                            <input type="text" class="f-inp it-desc" placeholder="Deskripsi layanan..." value="${desc}" required>
                            <input type="number" class="f-inp it-qty" value="${qty}" min="1" oninput="recalcInvTotals()">
                            <input type="number" class="f-inp it-price" value="${price}" min="0" oninput="recalcInvTotals()">
                            <button type="button" onclick="this.parentElement.remove();recalcInvTotals();" class="c-btn del" style="padding:8px;">&times;</button>`;
                        document.getElementById('itemsWrap').appendChild(d);
                        recalcInvTotals();
                    }

                    function recalcInvTotals() {
                        let sub = 0;
                        document.querySelectorAll('#itemsWrap .item-row').forEach(r => {
                            const q = parseFloat(r.querySelector('.it-qty').value || 0);
                            const p = parseFloat(r.querySelector('.it-price').value || 0);
                            sub += q * p;
                        });
                        const ppn = parseFloat(document.getElementById('inv_ppn').value || 0);
                        const ppnB = document.getElementById('inv_ppn_bearer').value;
                        const pph = parseFloat(document.getElementById('inv_pph').value || 0);
                        const pphB = document.getElementById('inv_pph_bearer').value;
                        const ppnVal = Math.round(sub * ppn / 100);
                        const pphVal = Math.round(sub * pph / 100);
                        let tot = sub;
                        if (ppn > 0) tot += (ppnB === 'client') ? ppnVal : -ppnVal;
                        if (pph > 0) tot += (pphB === 'client') ? pphVal : -pphVal;

                        document.getElementById('lblSub').textContent = 'Rp ' + sub.toLocaleString('id-ID');
                        document.getElementById('lblTotal').textContent = 'Rp ' + tot.toLocaleString('id-ID');

                        const pct = Math.min(100, Math.max(1, parseInt(document.getElementById('inv_dp1_pct').value || 50)));
                        const dp1 = Math.round(tot * pct / 100);
                        const dp2 = tot - dp1;
                        document.getElementById('lblDpInfo').textContent = `DP1 (${pct}%): Rp ${dp1.toLocaleString('id-ID')} | Pelunasan (${100 - pct}%): Rp ${dp2.toLocaleString('id-ID')}`;
                    }

                    function toggleDpBox() {
                        const pt = document.getElementById('inv_pay_type').value;
                        document.getElementById('dpBox').style.display = (pt === 'DP' || pt === 'Pelunasan') ? 'flex' : 'none';
                    }

                    function syncItemsJson() {
                        const arr = [];
                        document.querySelectorAll('#itemsWrap .item-row').forEach(r => {
                            arr.push({
                                desc: r.querySelector('.it-desc').value,
                                qty: parseInt(r.querySelector('.it-qty').value || 1),
                                price: parseInt(r.querySelector('.it-price').value || 0)
                            });
                        });
                        document.getElementById('inv_items_json').value = JSON.stringify(arr);
                    }

                    function pickBank(sel) {
                        if (!sel.value) return;
                        const [b, r, a, n] = sel.value.split('|');
                        document.getElementById('inv_bank').value = b || '';
                        document.getElementById('inv_rek').value = r || '';
                        document.getElementById('inv_an').value = a || '';
                        if (n) document.getElementById('inv_hvm_npwp').value = n;
                    }

                    function openInvModal() {
                        document.getElementById('invTitle').textContent = 'Buat Invoice Baru';
                        document.getElementById('invForm').reset();
                        document.getElementById('inv_id').value = '';
                        document.getElementById('inv_no').value = '{{ $nextNo }}';
                        document.getElementById('inv_date').value = '{{ date('Y-m-d') }}';
                        document.getElementById('inv_due').value = '{{ date('Y-m-d', strtotime('+14 days')) }}';
                        document.getElementById('itemsWrap').innerHTML = '';
                        switchClientSrc('Client');
                        toggleDpBox();
                        addInvItem();
                        document.getElementById('invModal').classList.add('active');
                    }

                    function editInvoice(inv) {
                        document.getElementById('invTitle').textContent = 'Edit Invoice: ' + inv.inv_no;
                        document.getElementById('inv_id').value = inv.id;
                        document.getElementById('inv_no').value = inv.inv_no || '';
                        document.getElementById('inv_client').value = inv.client_name || '';
                        document.getElementById('inv_npwp').value = inv.npwp || '';
                        document.getElementById('inv_hvm_npwp').value = inv.hvm_npwp || '';
                        document.getElementById('inv_ref_type').value = inv.client_ref_type || '';
                        document.getElementById('inv_ref_id').value = inv.client_ref_id || '';
                        document.getElementById('inv_svc').value = inv.service_label || '';
                        document.getElementById('inv_date').value = inv.inv_date || '';
                        document.getElementById('inv_due').value = inv.due_date || '';
                        document.getElementById('inv_ppn').value = inv.ppn || 0;
                        document.getElementById('inv_ppn_bearer').value = inv.ppn_bearer || 'client';
                        document.getElementById('inv_pph').value = inv.pph || 0;
                        document.getElementById('inv_pph_bearer').value = inv.pph_bearer || 'hvm';
                        document.getElementById('inv_status').value = inv.status || 'Pending';
                        document.getElementById('inv_pay_type').value = inv.pay_type || 'Lunas';
                        document.getElementById('inv_dp1_pct').value = inv.dp1_pct || 50;
                        document.getElementById('inv_bank').value = inv.bank || '';
                        document.getElementById('inv_rek').value = inv.rekening || '';
                        document.getElementById('inv_an').value = inv.atas_nama || '';
                        document.getElementById('inv_sig_name').value = inv.sig_name || 'HIVIA';
                        document.getElementById('inv_sig_role').value = inv.sig_role || 'Public Relations';
                        document.getElementById('inv_contact').value = inv.contact || '0851-6261-2373';
                        document.getElementById('inv_email').value = inv.email || 'bisnis@hvmdigital.id';
                        document.getElementById('inv_note').value = inv.note || '';
                        toggleDpBox();

                        document.getElementById('itemsWrap').innerHTML = '';
                        try {
                            const items = JSON.parse(inv.items_json || '[]');
                            if (items.length) items.forEach(it => addInvItem(it.desc || it.name || '', it.qty || 1, it.price || 0));
                            else addInvItem(inv.service_label || '', 1, inv.subtotal || 0);
                        } catch (e) { addInvItem('', 1, 0); }

                        document.getElementById('invModal').classList.add('active');
                    }

                    function copyInvoiceWa(d) {
                        const rp = 'Rp ' + Math.round(Number(d.total || 0)).toLocaleString('id-ID');
                        let msg = `Halo Tim ${d.client || ''},\n\nBerikut kami kirimkan tagihan Invoice *${d.inv_no}* sebesar *${rp}*` + (d.due ? ` (Jatuh tempo: ${d.due}).` : '.');
                        if (d.url) {
                            msg += `\n\nUntuk pembayaran instan via Virtual Account / QRIS / GoPay, silakan klik link resmi berikut:\n${d.url}`;
                        }
                        msg += `\n\nTerima kasih,\nHVM Digital`;
                        navigator.clipboard?.writeText(msg).then(() => {
                            alert('Pesan WhatsApp berhasil disalin!');
                        });
                    }

                    setTimeout(() => { const t = document.getElementById('toastMsg'); if (t) t.style.display = 'none'; }, 3200);
                </script>
            @endpush