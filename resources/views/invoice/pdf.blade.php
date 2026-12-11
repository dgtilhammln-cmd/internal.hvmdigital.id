<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Invoice {{ $invoice->inv_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:Arial,sans-serif; }
body { background:#f5f6f8; color:#111; padding:30px 20px; }
.sheet { max-width:800px; margin:0 auto; background:#fff; padding:42px; border-radius:8px; box-shadow:0 10px 30px rgba(0,0,0,0.08); }
.top { display:flex; justify-content:space-between; border-bottom:3px solid #111; padding-bottom:20px; margin-bottom:24px; }
.top h1 { font-size:24px; font-weight:900; letter-spacing:2px; }
.meta { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px; font-size:13px; line-height:1.6; }
table { width:100%; border-collapse:collapse; margin-bottom:20px; font-size:13px; }
th { background:#111; color:#fff; padding:10px 12px; text-align:left; font-size:11px; text-transform:uppercase; }
td { padding:10px 12px; border-bottom:1px solid #eee; }
.right { text-align:right; }
.totals { margin-left:auto; width:300px; font-size:13px; }
.totals div { display:flex; justify-content:space-between; padding:6px 0; }
.totals .grand { border-top:2px solid #111; font-size:16px; font-weight:900; padding-top:10px; margin-top:6px; }
.bank-box { margin-top:24px; padding:14px; background:#f8fafc; border-left:4px solid #65a30d; font-size:13px; line-height:1.6; }
.note-box { margin-top:16px; font-size:12px; color:#555; line-height:1.5; }
.sig-wrap { margin-top:34px; display:flex; justify-content:flex-end; }
.sig-box { text-align:center; width:200px; }
.sig-line { border-top:1px solid #111; margin-top:54px; padding-top:6px; font-weight:700; font-size:13px; }
.bar { max-width:800px; margin:0 auto 14px; display:flex; justify-content:space-between; }
.btn { background:#111; color:#fff; border:none; padding:10px 18px; border-radius:6px; cursor:pointer; font-weight:700; text-decoration:none; font-size:13px; }
@media print { body{background:#fff;padding:0;} .bar{display:none;} .sheet{box-shadow:none;padding:10px;} }
</style>
</head>
<body>
@php
    $sub = (float) $invoice->subtotal;
    $ppnAmt = $invoice->ppn > 0 ? round($sub * ((float)$invoice->ppn / 100)) : 0;
    $pphAmt = $invoice->pph > 0 ? round($sub * ((float)$invoice->pph / 100)) : 0;
    $dpPct = (int) ($invoice->dp1_pct ?: 50);
    $dp1Rp = round((float)$invoice->total * $dpPct / 100);
    $dp2Rp = (float)$invoice->total - $dp1Rp;
@endphp
<div class="bar">
    <a href="{{ route('invoice.index') }}" class="btn" style="background:#555;">&larr; Kembali</a>
    <button class="btn" onclick="window.print()">Cetak / Save PDF</button>
</div>
<div class="sheet">
    <div class="top">
        <div>
            <h1>HVM DIGITAL</h1>
            <p style="font-size:12px;color:#666;">PT HVM Orbit Studios</p>
            @if($invoice->hvm_npwp)<p style="font-size:11px;color:#555;">NPWP: {{ $invoice->hvm_npwp }}</p>@endif
            @if($invoice->contact || $invoice->email)<p style="font-size:11px;color:#555;">{{ $invoice->contact }} {{ $invoice->email ? '| '.$invoice->email : '' }}</p>@endif
        </div>
        <div class="right">
            <div style="font-size:20px;font-weight:900;">INVOICE</div>
            <div style="font-size:13px;color:#555;">{{ $invoice->inv_no }}</div>
            <div style="font-size:12px;margin-top:4px;"><strong>Status:</strong> {{ $invoice->status }}</div>
        </div>
    </div>
    <div class="meta">
        <div>
            <strong>Ditagihkan Kepada:</strong><br>
            {{ $invoice->client_name }}<br>
            @if($invoice->npwp)NPWP: {{ $invoice->npwp }}<br>@endif
            @if($invoice->service_label)Layanan: {{ $invoice->service_label }}@endif
        </div>
        <div class="right">
            <strong>Tanggal Issued:</strong> {{ $invoice->inv_date ? date('d M Y', strtotime($invoice->inv_date)) : '-' }}<br>
            <strong>Jatuh Tempo:</strong> {{ $invoice->due_date ? date('d M Y', strtotime($invoice->due_date)) : '-' }}<br>
            <strong>Pembayaran:</strong> {{ $invoice->pay_type ?: 'Lunas' }}
        </div>
    </div>
    <table>
        <thead><tr><th>Deskripsi</th><th class="right">Qty</th><th class="right">Harga</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
        @forelse($items as $it)
            @php $q = (int)($it['qty'] ?? 1); $p = (int)($it['price'] ?? 0); @endphp
            <tr><td>{{ $it['desc'] ?? '-' }}</td><td class="right">{{ $q }}</td><td class="right">Rp {{ number_format($p,0,',','.') }}</td><td class="right">Rp {{ number_format($q*$p,0,',','.') }}</td></tr>
        @empty
            <tr><td>{{ $invoice->service_label ?: 'Layanan Digital' }}</td><td class="right">1</td><td class="right">Rp {{ number_format($sub,0,',','.') }}</td><td class="right">Rp {{ number_format($sub,0,',','.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="totals">
        <div><span>Subtotal</span><strong>Rp {{ number_format($sub,0,',','.') }}</strong></div>
        @if($invoice->ppn > 0)
            <div><span>PPN ({{ $invoice->ppn }}% &bull; {{ $invoice->ppn_bearer === 'hvm' ? 'Ditanggung HVM' : 'Klien' }})</span><strong>{{ $invoice->ppn_bearer === 'client' ? '+' : '' }}Rp {{ number_format($ppnAmt,0,',','.') }}</strong></div>
        @endif
        @if($invoice->pph > 0)
            <div><span>PPh ({{ $invoice->pph }}% &bull; {{ $invoice->pph_bearer === 'hvm' ? 'Ditanggung HVM' : 'Klien' }})</span><strong>{{ $invoice->pph_bearer === 'client' ? '-' : '' }}Rp {{ number_format($pphAmt,0,',','.') }}</strong></div>
        @endif
        <div class="grand"><span>TOTAL</span><span>Rp {{ number_format((float)$invoice->total,0,',','.') }}</span></div>
        @if(in_array($invoice->pay_type, ['DP', 'Pelunasan']))
            <div style="font-size:12px;color:#555;"><span>DP 1 ({{ $dpPct }}%)</span><span>Rp {{ number_format($dp1Rp,0,',','.') }}</span></div>
            <div style="font-size:12px;color:#555;"><span>Pelunasan ({{ 100 - $dpPct }}%)</span><span>Rp {{ number_format($dp2Rp,0,',','.') }}</span></div>
        @endif
    </div>
    @if($invoice->bank)
        <div class="bank-box"><strong>Pembayaran Transfer:</strong><br>{{ $invoice->bank }} &mdash; {{ $invoice->rekening }}<br>a.n. {{ $invoice->atas_nama }}</div>
    @endif
    @if($invoice->note)
        <div class="note-box"><strong>Catatan:</strong><br>{{ $invoice->note }}</div>
    @endif
    <div class="sig-wrap">
        <div class="sig-box">
            <div class="sig-line">{{ $invoice->sig_name ?: 'HIVIA' }}</div>
            <div style="font-size:11px;color:#666;">{{ $invoice->sig_role ?: 'Public Relations' }}</div>
        </div>
    </div>
</div>
</body>
</html>
