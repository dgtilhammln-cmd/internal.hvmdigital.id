<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->inv_no }} | HVM Digital</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #111;
            color: #fff;
            padding: 24px 16px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: background 0.2s, color 0.2s;
        }

        body.theme-light {
            background: #f1f5f9;
            color: #0f172a;
        }

        .bar {
            width: 100%;
            max-width: 794px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn-dl {
            background: #fff;
            color: #000;
            border: none;
            border-radius: 10px;
            padding: 10px 18px;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        body.theme-light .btn-dl {
            background: #111318;
            color: #fff;
        }

        .btn-pr {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ccc;
            border-radius: 10px;
            padding: 10px 18px;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-pr:hover {
            border-color: #fff;
            color: #fff;
        }

        body.theme-light .btn-pr {
            border-color: #cbd5e1;
            color: #334155;
        }

        body.theme-light .btn-pr:hover {
            border-color: #0f172a;
            color: #0f172a;
        }

        .theme-switch {
            display: inline-flex;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 10px;
            padding: 3px;
            gap: 3px;
        }

        body.theme-light .theme-switch {
            background: #e2e8f0;
            border-color: #cbd5e1;
        }

        .theme-opt {
            border: none;
            background: transparent;
            color: #9ca3af;
            font-family: inherit;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 7px 12px;
            border-radius: 7px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .theme-opt.active {
            background: #fff;
            color: #111318;
        }

        body.theme-light .theme-opt {
            color: #475569;
        }

        body.theme-light .theme-opt.active {
            background: #111318;
            color: #fff;
        }

        .invoice-paper-dark {
            width: 100%;
            max-width: 794px;
            background: #000;
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.8);
        }

        .dark-inv-body {
            padding: 34px 40px;
            position: relative;
            z-index: 1;
        }

        .dark-inv-logo-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
        }

        .dark-inv-number {
            font-size: 0.85rem;
            font-weight: 700;
            color: #fff;
            margin-top: 6px;
        }

        .dark-inv-title {
            font-size: 2.8rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -2px;
            line-height: 1;
            margin-bottom: 10px;
        }

        .dark-inv-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .dark-inv-status-badge.lunas {
            background: rgba(74, 222, 128, 0.15);
            color: #4ade80;
            border: 1px solid rgba(74, 222, 128, 0.3);
        }

        .dark-inv-status-badge.dp,
        .dark-inv-status-badge.pelunasan {
            background: rgba(251, 191, 36, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, 0.3);
        }

        .dark-inv-status-badge.pending {
            background: rgba(148, 163, 184, 0.1);
            color: #94a3b8;
            border: 1px solid rgba(148, 163, 184, 0.2);
        }

        .dark-inv-status-badge.overdue {
            background: rgba(248, 113, 113, 0.15);
            color: #f87171;
            border: 1px solid rgba(248, 113, 113, 0.3);
        }

        .dark-inv-parties {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        .dark-inv-party-label {
            font-size: 0.62rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
            font-weight: 700;
        }

        .dark-inv-party-name {
            font-size: 0.9rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }

        .dark-inv-party-info {
            font-size: 0.75rem;
            color: #888;
            line-height: 1.45;
        }

        .dark-inv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        .dark-inv-table thead tr {
            border-bottom: 1px solid #222;
        }

        .dark-inv-table th {
            padding: 8px 0;
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #666;
            text-align: left;
        }

        .dark-inv-table th:not(:first-child) {
            text-align: right;
        }

        .dark-inv-table tbody tr {
            border-bottom: 1px solid #1a1a1a;
        }

        .dark-inv-table td {
            padding: 10px 0;
            font-size: 0.83rem;
            color: #ccc;
            vertical-align: top;
        }

        .dark-inv-table td:not(:first-child) {
            text-align: right;
        }

        .dark-inv-table td strong {
            color: #fff;
            font-weight: 700;
        }

        .dark-inv-totals {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 22px;
        }

        .dark-inv-totals-box {
            width: 270px;
        }

        .dark-inv-totals-line {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #888;
            margin-bottom: 6px;
        }

        .dark-inv-totals-div {
            border: none;
            border-top: 1px solid #333;
            margin: 10px 0;
        }

        .dark-inv-totals-grand {
            display: flex;
            justify-content: space-between;
            font-size: 1.05rem;
            font-weight: 800;
            color: #fff;
        }

        .dark-inv-payment-label {
            font-size: 0.62rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #666;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .dark-inv-payment-line {
            font-size: 0.75rem;
            color: #888;
            margin-bottom: 4px;
        }

        .dark-inv-note-label {
            font-size: 0.62rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #666;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .dark-inv-note-text {
            font-size: 0.75rem;
            color: #888;
            line-height: 1.45;
            max-width: 400px;
        }

        @media(max-width:640px) {
            .dark-inv-body {
                padding: 22px 18px;
            }

            .dark-inv-parties {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .dark-inv-parties>div:last-child {
                text-align: left !important;
            }
        }

        @media print {
            body {
                background: #000 !important;
                padding: 0;
            }

            body.theme-light {
                background: #fff !important;
            }

            .bar {
                display: none !important;
            }

            .invoice-paper-dark {
                box-shadow: none;
                border: none;
                border-radius: 0;
                max-width: 100%;
            }
        }

        /* Light Theme Overrides (Identical Layout) */
        .invoice-paper-dark.theme-light {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }

        .theme-light .inv-logo-wrap {
            background: #111318;
            padding: 7px 14px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
        }

        .theme-light .dark-inv-number,
        .theme-light .dark-inv-title,
        .theme-light .dark-inv-party-name,
        .theme-light .dark-inv-totals-grand,
        .theme-light .dark-inv-table td strong {
            color: #0f172a;
        }

        .theme-light .dark-inv-party-label,
        .theme-light .dark-inv-table th,
        .theme-light .dark-inv-payment-label,
        .theme-light .dark-inv-note-label {
            color: #64748b;
        }

        .theme-light .dark-inv-party-info,
        .theme-light .dark-inv-totals-line,
        .theme-light .dark-inv-payment-line,
        .theme-light .dark-inv-note-text {
            color: #475569;
        }

        .theme-light .dark-inv-table thead tr {
            border-bottom-color: #cbd5e1;
        }

        .theme-light .dark-inv-table tbody tr {
            border-bottom-color: #e2e8f0;
        }

        .theme-light .dark-inv-table td {
            color: #334155;
        }

        .theme-light .inv-desc-cell {
            color: #0f172a !important;
        }

        .theme-light .inv-subs-cell {
            color: #64748b !important;
        }

        .theme-light .dark-inv-totals-div {
            border-top-color: #cbd5e1;
        }

        .theme-light .dark-inv-status-badge.lunas {
            background: #dcfce7;
            color: #15803d;
            border-color: #bbf7d0;
        }

        .theme-light .dark-inv-status-badge.dp,
        .theme-light .dark-inv-status-badge.pelunasan {
            background: #fef3c7;
            color: #b45309;
            border-color: #fde68a;
        }

        .theme-light .dark-inv-status-badge.pending {
            background: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        .theme-light .dark-inv-status-badge.overdue {
            background: #fee2e2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        .theme-light .inv-accent-green {
            color: #15803d !important;
        }

        .theme-light .inv-accent-red {
            color: #dc2626 !important;
        }

        .theme-light .inv-dp-divider {
            border-top-color: rgba(15, 23, 42, 0.12) !important;
        }

        .theme-light .inv-dp1-line {
            color: #0f766e !important;
        }

        .theme-light .inv-dp2-line {
            color: #b45309 !important;
        }

        .theme-light .inv-pay-val {
            color: #0f172a !important;
        }

        .theme-light .inv-pay-val.is-dp {
            color: #0f766e !important;
        }

        .theme-light .inv-qr-img {
            border-color: #e2e8f0 !important;
        }

        .theme-light .inv-sig-meta {
            color: #475569 !important;
        }

        .theme-light .inv-sig-name {
            color: #0f172a !important;
        }

        /* Instant Payment & Bank Logos Footer */
        .inv-instant-box {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .theme-light .inv-instant-box {
            border-color: #e2e8f0;
            background: #f8fafc;
        }

        .inv-pay-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border-radius: 999px;
            background: #ffffff;
            color: #0f172a;
            font-size: 0.74rem;
            font-weight: 800;
            text-decoration: none;
            white-space: nowrap;
        }

        .theme-light .inv-pay-btn {
            background: #111318;
            color: #ffffff;
        }

        .inv-methods-bar {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .theme-light .inv-methods-bar {
            border-top-color: #e2e8f0;
        }

        .inv-methods-lbl {
            font-size: 0.58rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #777;
            margin-bottom: 8px;
        }

        .theme-light .inv-methods-lbl {
            color: #64748b;
        }

        .inv-methods-logos {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .inv-bank-chip {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 3px 7px;
            width: 68px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .inv-bank-chip img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .inv-qris-chip {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 3px 7px;
            width: 68px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            font-size: 0.64rem;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }
    </style>
</head>

<body class="{{ request('theme') === 'light' ? 'theme-light' : '' }}">
    @php
        $initLight = request('theme') === 'light';
        $sub = (float) $invoice->subtotal;
        $ppnPct = (float) $invoice->ppn;
        $pphPct = (float) $invoice->pph;
        $ppnVal = round($sub * ($ppnPct / 100));
        $pphVal = round($sub * ($pphPct / 100));
        $dpPct = ($invoice->dp1_pct > 0 && $invoice->dp1_pct <= 100) ? (int) $invoice->dp1_pct : 50;
        $dp1Val = round((float) $invoice->total * ($dpPct / 100));
        $dp2Pct = 100 - $dpPct;
        $dp2Val = (float) $invoice->total - $dp1Val;
        $statusCls = strtolower((string) ($invoice->status ?: 'pending'));
        $displayNo = str_starts_with((string) $invoice->inv_no, 'HVM') ? $invoice->inv_no : ('HVM-' . $invoice->inv_no);
        $payTypeLabel = $invoice->pay_type === 'DP' ? "2x (DP {$dpPct}%)" : ($invoice->pay_type === 'Lunas' ? 'Lunas (Full Payment)' : ($invoice->pay_type ?: 'Lunas'));
        $waText = rawurlencode("Halo HVM Digital, saya ingin konfirmasi pembayaran untuk Invoice " . $displayNo);
    @endphp

    <div class="bar">
        <a href="{{ route('invoice.index') }}" class="btn-pr"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <div class="theme-switch" role="group" aria-label="Pilih Tema Invoice">
                <button type="button" id="btnThemeDark" class="theme-opt {{ !$initLight ? 'active' : '' }}"
                    onclick="setInvoiceTheme('dark')">
                    <i class="fa-solid fa-moon"></i> Dark
                </button>
                <button type="button" id="btnThemeLight" class="theme-opt {{ $initLight ? 'active' : '' }}"
                    onclick="setInvoiceTheme('light')">
                    <i class="fa-solid fa-sun"></i> Light
                </button>
            </div>
            <button type="button" class="btn-dl" onclick="downloadPDF()"><i class="fa-solid fa-file-arrow-down"></i>
                Download PDF</button>
            <button type="button" class="btn-pr" onclick="window.print()"><i class="fa-solid fa-print"></i>
                Print</button>
            @if($invoice->status !== 'Lunas' && ($invoice->payment_status ?? 'unpaid') !== 'paid')
                <form method="POST" action="{{ route('invoice.regenerate_link', $invoice->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-pr">
                        <i class="fa-solid {{ empty($invoice->payment_link_url) ? 'fa-link' : 'fa-rotate' }}"></i>
                        {{ empty($invoice->payment_link_url) ? 'Aktifkan Tombol Bayar' : 'Regenerate Link' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="invoice-paper-dark {{ $initLight ? 'theme-light' : '' }}" id="invoicePaper">
        <div class="dark-inv-body">
            <div class="dark-inv-logo-row">
                <div class="inv-logo-wrap">
                    <img src="/uploads/logohvm.png" style="height:34px;width:auto;object-fit:contain;display:block;"
                        alt="HVM Digital">
                </div>
                <div class="dark-inv-number">{{ $displayNo }}</div>
            </div>

            <div class="dark-inv-title">INVOICE</div>
            <div class="dark-inv-status-badge {{ $statusCls }}">
                <span
                    style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;"></span>
                {{ $invoice->status ?: 'Pending' }}
            </div>

            <div class="dark-inv-parties">
                <div>
                    <div class="dark-inv-party-label">From</div>
                    <div class="dark-inv-party-name">HVM Digital</div>
                    @if($invoice->hvm_npwp)
                        <div class="dark-inv-party-info" style="margin-top:2px;font-weight:600;">NPWP:
                            {{ $invoice->hvm_npwp }}
                        </div>
                    @endif
                    <div class="dark-inv-party-info">{{ $invoice->email ?: 'bisnis@hvmdigital.id'
                        }}<br>{{ $invoice->contact ?: '0851-6261-2373' }}</div>
                </div>
                <div>
                    <div class="dark-inv-party-label">Bill To</div>
                    <div class="dark-inv-party-name">{{ $invoice->client_name }}</div>
                    @if($invoice->npwp)
                        <div class="dark-inv-party-info" style="margin-top:2px;">NPWP: {{ $invoice->npwp }}</div>
                    @endif
                </div>
                <div style="text-align:right;">
                    <div class="dark-inv-party-label">Issued</div>
                    <div class="dark-inv-party-name">
                        {{ $invoice->inv_date ? date('d M Y', strtotime($invoice->inv_date)) : '-' }}
                    </div>
                    <div class="dark-inv-party-label" style="margin-top:10px;">Due</div>
                    <div class="dark-inv-party-name">
                        {{ $invoice->due_date ? date('d M Y', strtotime($invoice->due_date)) : '-' }}
                    </div>
                </div>
            </div>

            <table class="dark-inv-table">
                <thead>
                    <tr>
                        <th style="width:55%;">DESCRIPTION</th>
                        <th>QTY</th>
                        <th>RATE</th>
                        <th>AMOUNT</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $it)
                        @php
                            $q = (float) ($it['qty'] ?? 1);
                            $p = (float) ($it['price'] ?? 0);
                            $name = $it['desc'] ?? ($it['name'] ?? ($invoice->service_label ?: 'Layanan Digital'));
                            $subs = $it['subs'] ?? '';
                        @endphp
                        <tr>
                            <td class="inv-desc-cell" style="color:#fff;">
                                {{ $name }}
                                @if($subs)
                                    <div class="inv-subs-cell"
                                        style="font-size:0.75rem;color:#666;margin-top:4px;line-height:1.5;">
                                        {!! nl2br(e($subs)) !!}
                                    </div>
                                @endif
                            </td>
                            <td>{{ $q }}</td>
                            <td>Rp {{ number_format($p, 0, ',', '.') }}</td>
                            <td><strong>Rp {{ number_format($q * $p, 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="inv-desc-cell" style="color:#fff;">{{ $invoice->service_label ?: 'Layanan Digital' }}
                            </td>
                            <td>1</td>
                            <td>Rp {{ number_format($sub, 0, ',', '.') }}</td>
                            <td><strong>Rp {{ number_format($sub, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="dark-inv-totals">
                <div class="dark-inv-totals-box">
                    <div class="dark-inv-totals-line"><span>Subtotal</span><span>Rp
                            {{ number_format($sub, 0, ',', '.') }}</span></div>
                    @if($ppnPct > 0)
                        <div class="dark-inv-totals-line">
                            <span>PPN ({{ $ppnPct }}%)</span>
                            <span>{{ $invoice->ppn_bearer === 'client' ? '+' : '-' }} Rp
                                {{ number_format($ppnVal, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($pphPct > 0)
                        <div class="dark-inv-totals-line">
                            <span>PPh ({{ $pphPct }}%)</span>
                            <span>{{ $invoice->pph_bearer === 'client' ? '+' : '-' }} Rp
                                {{ number_format($pphVal, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <hr class="dark-inv-totals-div">
                    <div class="dark-inv-totals-grand"><span>Total</span><span>Rp
                            {{ number_format((float) $invoice->total, 0, ',', '.') }}</span></div>
                    @if($invoice->pay_type === 'DP')
                        <div class="inv-dp-divider"
                            style="margin-top:8px;padding-top:8px;border-top:1px dashed rgba(255,255,255,0.15);">
                            <div class="dark-inv-totals-line" style="font-weight:700;"><span>DP 1
                                    ({{ $dpPct }}%)</span><span>Rp {{ number_format($dp1Val, 0, ',', '.') }}</span></div>
                            <div class="dark-inv-totals-line" style="font-weight:600;"><span>Pelunasan
                                    ({{ $dp2Pct }}%)</span><span>Rp {{ number_format($dp2Val, 0, ',', '.') }}</span></div>
                        </div>
                    @endif
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap;">
                <div style="flex:1;min-width:220px;">
                    @php
                        $showManual  = (bool) ($invoice->show_manual_bank ?? true);
                        $showInstant = (bool) ($invoice->show_instant_pay ?? true);
                        $methodTxt   = ($showManual && $showInstant)
                            ? 'Bank Transfer / Pembayaran Instan'
                            : ($showInstant ? 'Pembayaran Instan (VA / QRIS / E-Wallet)' : 'Bank Transfer');
                    @endphp
                    <div class="dark-inv-payment-label">PAYMENT DETAILS</div>
                    <div class="dark-inv-payment-line">Jenis Pembayaran: <strong class="inv-pay-val"
                            style="color:#fff;">{{ $payTypeLabel }}</strong></div>
                    <div class="dark-inv-payment-line">Payment Method: {{ $methodTxt }}</div>
                    @if($showManual)
                        <div class="dark-inv-payment-line">Bank: {{ $invoice->bank ?: '-' }}</div>
                        <div class="dark-inv-payment-line">Account: {{ $invoice->rekening ?: '-' }}</div>
                        <div class="dark-inv-payment-line">A/N: {{ $invoice->atas_nama ?: '-' }}</div>
                    @endif
                    @if($invoice->note)
                        <div style="margin-top:14px;">
                            <div class="dark-inv-note-label">NOTES</div>
                            <div class="dark-inv-note-text">{{ $invoice->note }}</div>
                        </div>
                    @endif
                </div>
                <div style="text-align:right;flex-shrink:0;">
                    @php
                        $qrTarget = ($showInstant && !empty($invoice->payment_link_url) && $invoice->status !== 'Lunas')
                            ? $invoice->payment_link_url
                            : ('https://wa.me/6285179982373?text=' . $waText);
                    @endphp
                    <img class="inv-qr-img"
                        src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ rawurlencode($qrTarget) }}"
                        style="width:90px;height:90px;border-radius:4px;border:3px solid #fff;background:#fff;margin-bottom:8px;display:inline-block;"
                        alt="QR">
                    <div class="inv-sig-meta" style="font-size:0.72rem;color:#ccc;line-height:1.4;">
                        <div class="inv-sig-name" style="color:#fff;">{{ $invoice->sig_name ?: 'HIVIA' }} | <span
                                style="opacity:0.75;">{{ $invoice->sig_role ?: 'Public Relations' }}</span></div>
                        <div style="font-size:0.68rem;margin-top:2px;">{{ $invoice->contact ?: '0851-6261-2373' }} | {{
                            $invoice->email ?: 'bisnis@hvmdigital.id' }}</div>
                    </div>
                </div>
            </div>

            @if($showInstant && !empty($invoice->payment_link_url) && $invoice->status !== 'Lunas')
                @php
                    $mtFeeCfg = app(\App\Services\MidtransPaymentLinkService::class)->getConfig();
                    $feeType = $mtFeeCfg['admin_fee_type'] ?? 'none';
                    $feeVal = (float) ($mtFeeCfg['admin_fee_value'] ?? 0);
                    $feeNote = '';
                    if ($feeType === 'flat' && $feeVal > 0) {
                        $feeNote = ' (biaya admin Rp ' . number_format($feeVal, 0, ',', '.') . ' ditanggung pembayar)';
                    } elseif ($feeType === 'percent' && $feeVal > 0) {
                        $feeNote = ' (biaya admin ' . rtrim(rtrim(number_format($feeVal, 2, '.', ''), '0'), '.') . '% ditanggung pembayar)';
                    }
                @endphp
                <div class="inv-instant-box">
                    <div>
                        <div class="dark-inv-payment-label" style="margin-bottom:3px;">PEMBAYARAN INSTAN (Semua Metode
                            Pembayaran)</div>
                        <div class="dark-inv-payment-line" style="margin-bottom:0;font-size:0.7rem;">Klik tombol atau scan
                            QR untuk menyelesaikan pembayaran secara instan{{ $feeNote }}:</div>
                    </div>
                    <a id="btnPayNowPdf" href="{{ $invoice->payment_link_url }}" target="_blank" rel="noopener"
                        class="inv-pay-btn">
                        <i class="fa-solid fa-bolt"></i> Bayar Sekarang
                    </a>
                </div>
            @endif

            @if($showInstant)
            <div class="inv-methods-bar">
                <div class="inv-methods-lbl">Mendukung Semua Metode Pembayaran - Klik tombol Bayar Sekarang di atas!
                </div>
                <div class="inv-methods-logos">
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/mandiri.webp" alt="Mandiri"></span>
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/bni.png" alt="BNI"></span>
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/bri.jpg" alt="BRI"></span>
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/permata.webp" alt="Permata"></span>
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/cimb.jpg" alt="CIMB Niaga"></span>
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/bsi.png" alt="BSI"></span>
                    <span class="inv-bank-chip"><img src="/uploads/bank_logos/gopay.webp" alt="GoPay"></span>
                    <span class="inv-qris-chip"><i class="fa-solid fa-qrcode"></i> QRIS</span>
                </div>
            </div>
            @endif

            <div style="margin-top:14px;padding:10px 14px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);background:rgba(148,163,184,0.06);font-size:0.72rem;line-height:1.5;color:#94a3b8;text-align:center;">
                Dengan melakukan pembayaran tagihan/DP ini, Klien menyatakan telah membaca, memahami, dan menyetujui <strong style="color:inherit;">Syarat &amp; Ketentuan Layanan (Service Agreement)</strong> resmi dari HVM Digital.
            </div>
        </div>
    </div>

    <script>
        function setInvoiceTheme(theme) {
            const isLight = theme === 'light';
            document.body.classList.toggle('theme-light', isLight);
            document.getElementById('invoicePaper').classList.toggle('theme-light', isLight);
            document.getElementById('btnThemeDark').classList.toggle('active', !isLight);
            document.getElementById('btnThemeLight').classList.toggle('active', isLight);
        }

        async function downloadPDF() {
            const el = document.getElementById('invoicePaper');
            const isLight = el.classList.contains('theme-light');
            if (typeof html2canvas === 'undefined' || typeof window.jspdf === 'undefined') {
                window.print();
                return;
            }

            const payBtn = document.getElementById('btnPayNowPdf');
            let linkRect = null;
            if (payBtn) {
                const pRect = el.getBoundingClientRect();
                const bRect = payBtn.getBoundingClientRect();
                linkRect = {
                    xRatio: (bRect.left - pRect.left) / pRect.width,
                    yRatio: (bRect.top - pRect.top) / pRect.height,
                    wRatio: bRect.width / pRect.width,
                    hRatio: bRect.height / pRect.height,
                    url: payBtn.getAttribute('href')
                };
            }

            const canvas = await html2canvas(el, {
                scale: 2,
                useCORS: true,
                backgroundColor: isLight ? '#ffffff' : '#000000',
                scrollX: 0,
                scrollY: 0
            });

            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait', compress: true });
            const pageW = pdf.internal.pageSize.getWidth();
            const pageH = pdf.internal.pageSize.getHeight();
            const imgW = pageW;
            const imgH = (canvas.height * imgW) / canvas.width;

            if (!isLight) {
                pdf.setFillColor(0, 0, 0);
                pdf.rect(0, 0, pageW, pageH, 'F');
            }

            pdf.addImage(canvas.toDataURL('image/jpeg', 0.94), 'JPEG', 0, 0, imgW, imgH, undefined, 'FAST');

            if (linkRect && linkRect.url) {
                pdf.link(
                    linkRect.xRatio * imgW,
                    linkRect.yRatio * imgH,
                    linkRect.wRatio * imgW,
                    linkRect.hRatio * imgH,
                    { url: linkRect.url }
                );
            }

            pdf.save('Invoice to {{ addslashes((string) $invoice->client_name) }} - HVM Digital.pdf');
        }
    </script>
</body>

</html>