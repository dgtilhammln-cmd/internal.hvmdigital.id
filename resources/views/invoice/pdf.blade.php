<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice {{ $invoice->inv_no }} | HVM Digital</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Montserrat', sans-serif; }
body { background:#111; color:#fff; padding:24px 16px; min-height:100vh; display:flex; flex-direction:column; align-items:center; }
.bar { width:100%; max-width:794px; display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
.btn-dl { background:#fff; color:#000; border:none; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:0.84rem; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
.btn-pr { background:transparent; border:1px solid rgba(255,255,255,0.22); color:#ccc; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:0.84rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
.btn-pr:hover { border-color:#fff; color:#fff; }

.invoice-paper-dark {
    width:100%;
    max-width:794px;
    background:#000;
    color:#fff;
    border:1px solid rgba(255,255,255,0.08);
    border-radius:12px;
    overflow:hidden;
    position:relative;
    box-shadow:0 24px 60px rgba(0,0,0,0.8);
}
.dark-inv-body { padding:34px 40px; position:relative; z-index:1; }
.dark-inv-logo-row { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px; }
.dark-inv-number { font-size:0.85rem; font-weight:700; color:#fff; margin-top:6px; }
.dark-inv-title { font-size:2.8rem; font-weight:800; color:#fff; letter-spacing:-2px; line-height:1; margin-bottom:10px; }
.dark-inv-status-badge { display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:20px; font-size:0.62rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; margin-bottom:18px; }
.dark-inv-status-badge.lunas { background:rgba(74,222,128,0.15); color:#4ade80; border:1px solid rgba(74,222,128,0.3); }
.dark-inv-status-badge.dp, .dark-inv-status-badge.pelunasan { background:rgba(251,191,36,0.15); color:#fbbf24; border:1px solid rgba(251,191,36,0.3); }
.dark-inv-status-badge.pending { background:rgba(148,163,184,0.1); color:#94a3b8; border:1px solid rgba(148,163,184,0.2); }
.dark-inv-status-badge.overdue { background:rgba(248,113,113,0.15); color:#f87171; border:1px solid rgba(248,113,113,0.3); }

.dark-inv-parties { display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-bottom:24px; }
.dark-inv-party-label { font-size:0.62rem; color:#666; text-transform:uppercase; letter-spacing:1px; margin-bottom:4px; font-weight:700; }
.dark-inv-party-name { font-size:0.9rem; font-weight:700; color:#fff; margin-bottom:4px; }
.dark-inv-party-info { font-size:0.75rem; color:#888; line-height:1.45; }

.dark-inv-table { width:100%; border-collapse:collapse; margin-bottom:18px; }
.dark-inv-table thead tr { border-bottom:1px solid #222; }
.dark-inv-table th { padding:8px 0; font-size:0.62rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#666; text-align:left; }
.dark-inv-table th:not(:first-child) { text-align:right; }
.dark-inv-table tbody tr { border-bottom:1px solid #1a1a1a; }
.dark-inv-table td { padding:10px 0; font-size:0.83rem; color:#ccc; vertical-align:top; }
.dark-inv-table td:not(:first-child) { text-align:right; }
.dark-inv-table td strong { color:#fff; font-weight:700; }

.dark-inv-totals { display:flex; justify-content:flex-end; margin-bottom:22px; }
.dark-inv-totals-box { width:270px; }
.dark-inv-totals-line { display:flex; justify-content:space-between; font-size:0.8rem; color:#888; margin-bottom:6px; }
.dark-inv-totals-div { border:none; border-top:1px solid #333; margin:10px 0; }
.dark-inv-totals-grand { display:flex; justify-content:space-between; font-size:1.05rem; font-weight:800; color:#fff; }

.dark-inv-payment-label { font-size:0.62rem; text-transform:uppercase; letter-spacing:1px; color:#666; font-weight:700; margin-bottom:8px; }
.dark-inv-payment-line { font-size:0.75rem; color:#888; margin-bottom:4px; }
.dark-inv-note-label { font-size:0.62rem; text-transform:uppercase; letter-spacing:1px; color:#666; font-weight:700; margin-bottom:6px; }
.dark-inv-note-text { font-size:0.75rem; color:#888; line-height:1.45; max-width:400px; }

@media(max-width:640px) {
    .dark-inv-body { padding:22px 18px; }
    .dark-inv-parties { grid-template-columns:1fr; gap:12px; }
    .dark-inv-parties > div:last-child { text-align:left !important; }
}
@media print {
    body { background:#000 !important; padding:0; }
    .bar { display:none !important; }
    .invoice-paper-dark { box-shadow:none; border:none; border-radius:0; max-width:100%; }
}
</style>
</head>
<body>
@php
    $sub     = (float) $invoice->subtotal;
    $ppnPct  = (float) $invoice->ppn;
    $pphPct  = (float) $invoice->pph;
    $ppnVal  = round($sub * ($ppnPct / 100));
    $pphVal  = round($sub * ($pphPct / 100));
    $dpPct   = ($invoice->dp1_pct > 0 && $invoice->dp1_pct <= 100) ? (int) $invoice->dp1_pct : 50;
    $dp1Val  = round((float) $invoice->total * ($dpPct / 100));
    $dp2Pct  = 100 - $dpPct;
    $dp2Val  = (float) $invoice->total - $dp1Val;
    $statusCls = strtolower((string) ($invoice->status ?: 'pending'));
    $displayNo = str_starts_with((string) $invoice->inv_no, 'HVM') ? $invoice->inv_no : ('HVM-' . $invoice->inv_no);
    $payTypeLabel = $invoice->pay_type === 'DP' ? "2x (DP {$dpPct}%)" : ($invoice->pay_type === 'Lunas' ? 'Lunas (Full Payment)' : ($invoice->pay_type ?: 'Lunas'));
    $waText = rawurlencode("Halo HVM Digital, saya ingin konfirmasi pembayaran untuk Invoice " . $displayNo);
@endphp

<div class="bar">
    <a href="{{ route('invoice.index') }}" class="btn-pr"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    <div style="display:flex;gap:8px;">
        <button type="button" class="btn-dl" onclick="downloadPDF()"><i class="fa-solid fa-file-arrow-down"></i> Download PDF</button>
        <button type="button" class="btn-pr" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
    </div>
</div>

<div class="invoice-paper-dark" id="invoicePaper">
    <div class="dark-inv-body">
        <div class="dark-inv-logo-row">
            <img src="/uploads/logohvm.png" style="height:36px;width:auto;object-fit:contain;" alt="HVM Digital">
            <div class="dark-inv-number">{{ $displayNo }}</div>
        </div>

        <div class="dark-inv-title">INVOICE</div>
        <div class="dark-inv-status-badge {{ $statusCls }}">
            <span style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;"></span>
            {{ $invoice->status ?: 'Pending' }}
        </div>

        <div class="dark-inv-parties">
            <div>
                <div class="dark-inv-party-label">From</div>
                <div class="dark-inv-party-name">HVM Digital</div>
                @if($invoice->hvm_npwp)
                    <div class="dark-inv-party-info" style="margin-top:2px;color:#a1ff5a;font-weight:600;">NPWP: {{ $invoice->hvm_npwp }}</div>
                @endif
                <div class="dark-inv-party-info">{{ $invoice->email ?: 'bisnis@hvmdigital.id' }}<br>{{ $invoice->contact ?: '0851-6261-2373' }}</div>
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
                <div class="dark-inv-party-name">{{ $invoice->inv_date ? date('d M Y', strtotime($invoice->inv_date)) : '-' }}</div>
                <div class="dark-inv-party-label" style="margin-top:10px;">Due</div>
                <div class="dark-inv-party-name">{{ $invoice->due_date ? date('d M Y', strtotime($invoice->due_date)) : '-' }}</div>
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
                    <td style="color:#fff;">
                        {{ $name }}
                        @if($subs)
                            <div style="font-size:0.75rem;color:#666;margin-top:4px;line-height:1.5;">{!! nl2br(e($subs)) !!}</div>
                        @endif
                    </td>
                    <td>{{ $q }}</td>
                    <td>Rp {{ number_format($p, 0, ',', '.') }}</td>
                    <td><strong>Rp {{ number_format($q * $p, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td style="color:#fff;">{{ $invoice->service_label ?: 'Layanan Digital' }}</td>
                    <td>1</td>
                    <td>Rp {{ number_format($sub, 0, ',', '.') }}</td>
                    <td><strong>Rp {{ number_format($sub, 0, ',', '.') }}</strong></td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <div class="dark-inv-totals">
            <div class="dark-inv-totals-box">
                <div class="dark-inv-totals-line"><span>Subtotal</span><span>Rp {{ number_format($sub, 0, ',', '.') }}</span></div>
                @if($ppnPct > 0)
                    <div class="dark-inv-totals-line" style="color:{{ $invoice->ppn_bearer === 'client' ? '#a1ff5a' : '#ff8888' }};">
                        <span>PPN ({{ $ppnPct }}%)</span>
                        <span>{{ $invoice->ppn_bearer === 'client' ? '+' : '-' }} Rp {{ number_format($ppnVal, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($pphPct > 0)
                    <div class="dark-inv-totals-line" style="color:{{ $invoice->pph_bearer === 'client' ? '#a1ff5a' : '#ff8888' }};">
                        <span>PPh ({{ $pphPct }}%)</span>
                        <span>{{ $invoice->pph_bearer === 'client' ? '+' : '-' }} Rp {{ number_format($pphVal, 0, ',', '.') }}</span>
                    </div>
                @endif
                <hr class="dark-inv-totals-div">
                <div class="dark-inv-totals-grand"><span>Total</span><span>Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</span></div>
                @if($invoice->pay_type === 'DP')
                    <div style="margin-top:8px;padding-top:8px;border-top:1px dashed rgba(255,255,255,0.15);">
                        <div class="dark-inv-totals-line" style="color:#4efdc4;font-weight:600;"><span>DP 1 ({{ $dpPct }}%)</span><span>Rp {{ number_format($dp1Val, 0, ',', '.') }}</span></div>
                        <div class="dark-inv-totals-line" style="color:#ffb84d;font-weight:600;"><span>Pelunasan ({{ $dp2Pct }}%)</span><span>Rp {{ number_format($dp2Val, 0, ',', '.') }}</span></div>
                    </div>
                @endif
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <div class="dark-inv-payment-label">PAYMENT DETAILS</div>
                <div class="dark-inv-payment-line">Jenis Pembayaran: <strong style="color:{{ $invoice->pay_type === 'DP' ? '#4efdc4' : '#fff' }};">{{ $payTypeLabel }}</strong></div>
                <div class="dark-inv-payment-line">Payment Method: Bank Transfer</div>
                <div class="dark-inv-payment-line">Bank: {{ $invoice->bank ?: '-' }}</div>
                <div class="dark-inv-payment-line">Account: {{ $invoice->rekening ?: '-' }}</div>
                <div class="dark-inv-payment-line">A/N: {{ $invoice->atas_nama ?: '-' }}</div>
                @if($invoice->note)
                    <div style="margin-top:14px;">
                        <div class="dark-inv-note-label">NOTES</div>
                        <div class="dark-inv-note-text">{{ $invoice->note }}</div>
                    </div>
                @endif
            </div>
            <div style="text-align:right;flex-shrink:0;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=https%3A%2F%2Fwa.me%2F6285179982373%3Ftext%3D{{ $waText }}" style="width:90px;height:90px;border-radius:4px;border:3px solid #fff;background:#fff;margin-bottom:8px;display:inline-block;" alt="QR">
                <div style="font-size:0.72rem;color:#ccc;line-height:1.4;">
                    <div style="color:#fff;">{{ $invoice->sig_name ?: 'HIVIA' }} | <span style="color:#a1ff5a;">{{ $invoice->sig_role ?: 'Public Relations' }}</span></div>
                    <div style="font-size:0.68rem;margin-top:2px;">{{ $invoice->contact ?: '0851-6261-2373' }} | {{ $invoice->email ?: 'bisnis@hvmdigital.id' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function downloadPDF() {
    const el = document.getElementById('invoicePaper');
    const opt = {
        margin: 0,
        filename: 'Invoice to {{ addslashes((string) $invoice->client_name) }} - HVM Digital.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, backgroundColor: '#000000' },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    html2pdf().from(el).set(opt).save();
}
</script>
</body>
</html>
