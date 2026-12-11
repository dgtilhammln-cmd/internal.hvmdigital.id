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
.totals { margin-left:auto; width:280px; font-size:13px; }
.totals div { display:flex; justify-content:space-between; padding:6px 0; }
.totals .grand { border-top:2px solid #111; font-size:16px; font-weight:900; padding-top:10px; margin-top:6px; }
.bank-box { margin-top:28px; padding:14px; background:#f8fafc; border-left:4px solid #65a30d; font-size:13px; line-height:1.6; }
.bar { max-width:800px; margin:0 auto 14px; display:flex; justify-content:space-between; }
.btn { background:#111; color:#fff; border:none; padding:10px 18px; border-radius:6px; cursor:pointer; font-weight:700; text-decoration:none; font-size:13px; }
@media print { body{background:#fff;padding:0;} .bar{display:none;} .sheet{box-shadow:none;padding:10px;} }
</style>
</head>
<body>
<div class="bar">
    <a href="{{ route('invoice.index') }}" class="btn" style="background:#555;">&larr; Kembali</a>
    <button class="btn" onclick="window.print()">Cetak / Save PDF</button>
</div>
<div class="sheet">
    <div class="top">
        <div><h1>HVM DIGITAL</h1><p style="font-size:12px;color:#666;">PT HVM Orbit Studios</p></div>
        <div class="right"><div style="font-size:20px;font-weight:900;">INVOICE</div><div style="font-size:13px;color:#555;">{{ $invoice->inv_no }}</div></div>
    </div>
    <div class="meta">
        <div><strong>Ditagihkan Kepada:</strong><br>{{ $invoice->client_name }}<br>{{ $invoice->email }}</div>
        <div class="right"><strong>Tanggal:</strong> {{ $invoice->inv_date ? date('d M Y', strtotime($invoice->inv_date)) : '-' }}<br><strong>Jatuh Tempo:</strong> {{ $invoice->due_date ? date('d M Y', strtotime($invoice->due_date)) : '-' }}<br><strong>Status:</strong> {{ $invoice->status }}</div>
    </div>
    <table>
        <thead><tr><th>Deskripsi</th><th class="right">Qty</th><th class="right">Harga</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
        @forelse($items as $it)
            @php $q = (int)($it['qty'] ?? 1); $p = (int)($it['price'] ?? 0); @endphp
            <tr><td>{{ $it['desc'] ?? '-' }}</td><td class="right">{{ $q }}</td><td class="right">Rp {{ number_format($p,0,',','.') }}</td><td class="right">Rp {{ number_format($q*$p,0,',','.') }}</td></tr>
        @empty
            <tr><td>{{ $invoice->service_label ?: 'Layanan Digital' }}</td><td class="right">1</td><td class="right">Rp {{ number_format((float)$invoice->subtotal,0,',','.') }}</td><td class="right">Rp {{ number_format((float)$invoice->subtotal,0,',','.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="totals">
        <div><span>Subtotal</span><strong>Rp {{ number_format((float)$invoice->subtotal,0,',','.') }}</strong></div>
        @if($invoice->ppn > 0)<div><span>PPN ({{ $invoice->ppn }}%)</span><strong>Rp {{ number_format((float)$invoice->subtotal * $invoice->ppn / 100,0,',','.') }}</strong></div>@endif
        <div class="grand"><span>TOTAL</span><span>Rp {{ number_format((float)$invoice->total,0,',','.') }}</span></div>
    </div>
    @if($invoice->bank)
        <div class="bank-box"><strong>Pembayaran Transfer:</strong><br>{{ $invoice->bank }} &mdash; {{ $invoice->rekening }}<br>a.n. {{ $invoice->atas_nama }}</div>
    @endif
</div>
</body>
</html>
