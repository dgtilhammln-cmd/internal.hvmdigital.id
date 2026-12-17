<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Invoice {{ $displayNo }}</title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap');
    @page { margin: 0; }
    * { box-sizing: border-box; }
    html, body {
        margin: 0;
        padding: 0;
        background-color: #000000;
        color: #ffffff;
        font-family: 'Montserrat', 'DejaVu Sans', sans-serif;
        font-size: 11px;
    }
    .wrap {
        background-color: #000000;
        color: #ffffff;
        padding: 36px 42px;
    }
    .top-tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .inv-title { font-size: 34px; font-weight: 800; letter-spacing: -1.5px; color: #ffffff; line-height: 1; margin: 0 0 10px; }
    .badge-lunas {
        display: inline-block;
        padding: 3px 11px;
        border-radius: 20px;
        background: #0f2e1a;
        border: 1px solid #166534;
        color: #4ade80;
        font-size: 8.5px;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 20px;
    }
    .parties-tbl { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
    .plbl { font-size: 8px; color: #666666; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; margin-bottom: 4px; }
    .pname { font-size: 12px; font-weight: 700; color: #ffffff; margin-bottom: 4px; }
    .pinfo { font-size: 10px; color: #888888; line-height: 1.45; }
    .items-tbl { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    .items-tbl th {
        padding: 8px 0;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #666666;
        border-bottom: 1px solid #222222;
        text-align: left;
    }
    .items-tbl th.r, .items-tbl td.r { text-align: right; }
    .items-tbl td {
        padding: 10px 0;
        font-size: 11px;
        color: #cccccc;
        border-bottom: 1px solid #1a1a1a;
        vertical-align: top;
    }
    .subs { font-size: 9.5px; color: #666666; margin-top: 4px; line-height: 1.5; }
    .totals-tbl { width: 260px; margin-left: auto; border-collapse: collapse; margin-bottom: 22px; }
    .totals-tbl td { padding: 3px 0; font-size: 10.5px; color: #888888; }
    .totals-tbl td.r { text-align: right; }
    .totals-div td { border-top: 1px solid #333333; padding-top: 9px; }
    .grand td { font-size: 14px; font-weight: 800; color: #ffffff; }
    .grand td.g { color: #4ade80; }
    .foot-tbl { width: 100%; border-collapse: collapse; border-top: 1px solid #1f1f1f; }
    .paid-box {
        margin-top: 16px;
        padding: 10px 14px;
        border-radius: 8px;
        background: #0b1f13;
        border: 1px solid #166534;
        color: #dcfce7;
        font-size: 10px;
    }
</style>
</head>
<body>
@php
    $sub    = (float) $invoice->subtotal;
    $ppnPct = (float) $invoice->ppn;
    $pphPct = (float) $invoice->pph;
    $ppnVal = round($sub * ($ppnPct / 100));
    $pphVal = round($sub * ($pphPct / 100));
    $dpPct  = ($invoice->dp1_pct > 0 && $invoice->dp1_pct <= 100) ? (int) $invoice->dp1_pct : 50;
    $dp1Val = round((float) $invoice->total * ($dpPct / 100));
    $dp2Val = (float) $invoice->total - $dp1Val;
    $payTypeLabel = $invoice->pay_type === 'DP' ? "2x (DP {$dpPct}%)" : ($invoice->pay_type === 'Lunas' ? 'Lunas (Full Payment)' : ($invoice->pay_type ?: 'Lunas'));
    $paidAtStr = $invoice->paid_at ? date('d M Y, H:i', strtotime((string) $invoice->paid_at)) . ' WIB' : date('d M Y, H:i') . ' WIB';
    $methodLabel = strtoupper(str_replace('_', ' ', (string) ($invoice->payment_method ?: 'Pembayaran Instan')));
    $logoPath = public_path('uploads/logohvm.png');
    $logoB64 = file_exists($logoPath) ? ('data:image/png;base64,' . base64_encode(file_get_contents($logoPath))) : '';
@endphp
<div class="wrap">
    <table class="top-tbl">
        <tr>
            <td>
                @if($logoB64)
                    <img src="{{ $logoB64 }}" style="height:30px;width:auto;">
                @else
                    <strong style="font-size:16px;color:#fff;">HVM Digital</strong>
                @endif
            </td>
            <td style="text-align:right;font-size:11.5px;font-weight:700;color:#fff;">{{ $displayNo }}</td>
        </tr>
    </table>

    <div class="inv-title">INVOICE</div>
    <div class="badge-lunas">LUNAS</div>

    <table class="parties-tbl">
        <tr>
            <td width="35%" valign="top" style="padding-right:12px;">
                <div class="plbl">From</div>
                <div class="pname">HVM Digital</div>
                @if($invoice->hvm_npwp)
                    <div class="pinfo">NPWP: {{ $invoice->hvm_npwp }}</div>
                @endif
                <div class="pinfo">{{ $invoice->email ?: 'bisnis@hvmdigital.id' }}<br>{{ $invoice->contact ?: '0851-6261-2373' }}</div>
            </td>
            <td width="35%" valign="top" style="padding-right:12px;">
                <div class="plbl">Bill To</div>
                <div class="pname">{{ $invoice->client_name }}</div>
                @if($invoice->npwp)
                    <div class="pinfo">NPWP: {{ $invoice->npwp }}</div>
                @endif
            </td>
            <td width="30%" valign="top" style="text-align:right;">
                <div class="plbl">Issued</div>
                <div class="pname">{{ $invoice->inv_date ? date('d M Y', strtotime($invoice->inv_date)) : '-' }}</div>
                <div class="plbl" style="margin-top:8px;">Paid At</div>
                <div class="pname" style="color:#4ade80;font-size:10.5px;">{{ $paidAtStr }}</div>
            </td>
        </tr>
    </table>

    <table class="items-tbl">
        <thead>
            <tr>
                <th width="54%">DESCRIPTION</th>
                <th class="r">QTY</th>
                <th class="r">RATE</th>
                <th class="r">AMOUNT</th>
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
                <td style="padding-right:8px;color:#ffffff;">
                    {{ $name }}
                    @if($subs)
                        <div class="subs">{!! nl2br(e($subs)) !!}</div>
                    @endif
                </td>
                <td class="r">{{ $q }}</td>
                <td class="r">Rp {{ number_format($p, 0, ',', '.') }}</td>
                <td class="r" style="color:#ffffff;font-weight:700;">Rp {{ number_format($q * $p, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr>
                <td style="color:#ffffff;">{{ $invoice->service_label ?: 'Layanan Digital' }}</td>
                <td class="r">1</td>
                <td class="r">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                <td class="r" style="color:#ffffff;font-weight:700;">Rp {{ number_format($sub, 0, ',', '.') }}</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <table class="totals-tbl">
        <tr>
            <td>Subtotal</td>
            <td class="r">Rp {{ number_format($sub, 0, ',', '.') }}</td>
        </tr>
        @if($ppnPct > 0)
            <tr>
                <td>PPN ({{ $ppnPct }}%)</td>
                <td class="r">{{ $invoice->ppn_bearer === 'client' ? '+' : '-' }} Rp {{ number_format($ppnVal, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if($pphPct > 0)
            <tr>
                <td>PPh ({{ $pphPct }}%)</td>
                <td class="r">{{ $invoice->pph_bearer === 'client' ? '+' : '-' }} Rp {{ number_format($pphVal, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="totals-div grand">
            <td>Total</td>
            <td class="r g">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</td>
        </tr>
        @if($invoice->pay_type === 'DP')
            <tr>
                <td>DP 1 ({{ $dpPct }}%)</td>
                <td class="r">Rp {{ number_format($dp1Val, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Pelunasan ({{ 100 - $dpPct }}%)</td>
                <td class="r">Rp {{ number_format($dp2Val, 0, ',', '.') }}</td>
            </tr>
        @endif
    </table>

    <table class="foot-tbl">
        <tr>
            <td width="60%" valign="top" style="padding-top:12px;">
                <div class="plbl">Payment Details</div>
                <div class="pinfo">
                    Jenis Pembayaran: <strong style="color:#fff;">{{ $payTypeLabel }}</strong><br>
                    Metode: <strong style="color:#4ade80;">{{ $methodLabel }}</strong>
                    @if($invoice->show_manual_bank ?? true)
                        <br>Bank: {{ $invoice->bank ?: '-' }}<br>
                        Account: {{ $invoice->rekening ?: '-' }}<br>
                        A/N: {{ $invoice->atas_nama ?: '-' }}
                    @endif
                </div>
                @if($invoice->note)
                    <div class="pinfo" style="margin-top:8px;">Note: {{ $invoice->note }}</div>
                @endif
            </td>
            <td width="40%" valign="bottom" style="text-align:right;padding-top:12px;">
                <div style="font-size:10.5px;font-weight:700;color:#fff;">{{ $invoice->sig_name ?: 'HIVIA' }} <span style="color:#888888;font-weight:400;">| {{ $invoice->sig_role ?: 'Public Relations' }}</span></div>
                <div class="pinfo">{{ $invoice->contact ?: '0851-6261-2373' }} | {{ $invoice->email ?: 'bisnis@hvmdigital.id' }}</div>
            </td>
        </tr>
    </table>

    <div class="paid-box">
        <strong style="color:#4ade80;">TERKONFIRMASI LUNAS</strong> &mdash; Pembayaran telah diterima pada {{ $paidAtStr }} melalui {{ $methodLabel }}.
    </div>
</div>
</body>
</html>
