<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>HVM Report</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap');
@page{size:A4 portrait;margin:0}*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',Arial,sans-serif;background:#fff;color:#111;font-size:12px}
.hdr{background:#0a0a0a;color:#fff;padding:30px 40px;display:flex;justify-content:space-between;align-items:center}
.bn{font-size:20px;font-weight:900;letter-spacing:3px}.bs{font-size:9px;color:#666;letter-spacing:2px;margin-top:3px}
.rt{font-size:22px;font-weight:900;letter-spacing:2px;color:#a1ff5a;text-align:right}
.rs{font-size:9px;color:#888;margin-top:4px;text-align:right}
.ab{height:4px;background:linear-gradient(90deg,#a1ff5a,#4efdc4,#0984e3)}
.mr{display:flex;border-bottom:1px solid #eee;margin:0 40px}
.mi{padding:16px 24px 16px 0;flex:1;border-right:1px solid #eee}
.mi:last-child{border-right:none;padding-left:24px;padding-right:0;text-align:right}
.ml{font-size:8px;color:#999;text-transform:uppercase;letter-spacing:1.5px;font-weight:700;margin-bottom:5px}
.mv{font-size:14px;font-weight:800}
.ct{padding:24px 40px 80px}
table{width:100%;border-collapse:collapse}
thead tr{background:#0a0a0a}
th{padding:11px 9px;text-align:left;font-size:8px;text-transform:uppercase;letter-spacing:1px;font-weight:800;color:#fff}
td{padding:10px 9px;font-size:10px;border-bottom:1px solid #f0f0f0;color:#333;vertical-align:middle}
tr:nth-child(even) td{background:#fafafa}
.nr{text-align:right;font-family:'Courier New',monospace;font-weight:700}
.tr2 td{background:#0a0a0a!important;color:#fff;font-weight:900;border:none}
.tr2 .nr{color:#a1ff5a;font-size:12px}
.bi{display:inline-block;padding:2px 7px;border-radius:4px;font-size:8px;font-weight:700;background:rgba(78,253,196,.15);color:#00b894}
.be{display:inline-block;padding:2px 7px;border-radius:4px;font-size:8px;font-weight:700;background:rgba(255,90,90,.15);color:#e74c3c}
.sa{display:flex;justify-content:space-between;margin-top:50px}
.sb{text-align:center;width:170px}
.sl{font-size:8px;color:#999;text-transform:uppercase;letter-spacing:1px;margin-bottom:48px}
.sn{border-top:1.5px solid #000;padding-top:7px}
.snm{font-weight:900;font-size:10px;text-transform:uppercase}
.sr{font-size:8px;color:#888;margin-top:3px}
.ft{position:fixed;bottom:0;left:0;right:0;background:#0a0a0a;color:#888;padding:10px 40px;display:flex;justify-content:space-between;font-size:8px;letter-spacing:1px}
.nd{text-align:center;padding:50px;color:#bbb}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
<div id="pdfContent">
    <div class="hdr">
        <div><div class="bn">HVM DIGITAL</div><div class="bs">INTERNAL ACCOUNTING SYSTEM</div></div>
        <div><div class="rt">{{ strtoupper($type) }} STATEMENT</div><div class="rs">Generated: {{ date('d M Y, H:i') }} WIB</div></div>
    </div>
    <div class="ab"></div>
    <div class="mr">
        <div class="mi"><div class="ml">Period</div><div class="mv">{{ date('d M Y', strtotime($dStart)) }} &mdash; {{ date('d M Y', strtotime($dEnd)) }}</div></div>
        <div class="mi"><div class="ml">Total Records</div><div class="mv">{{ count($rows) }} Transaksi</div></div>
        <div class="mi"><div class="ml">Total Amount</div><div class="mv">Rp {{ number_format($totalSum, 0, ',', '.') }}</div></div>
    </div>
    <div class="ct">
        <table>
            <thead><tr>
                @foreach($cols as $col)
                    <th {!! $col === 'Nominal' ? 'style="text-align:right"' : '' !!}>{{ $col }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @if(empty($rows))
                <tr><td colspan="{{ max(1, count($cols)) }}" class="nd">Tidak ada data untuk periode ini.</td></tr>
            @else
                @foreach($rows as $row)
                <tr>
                    @foreach($row as $k => $v)
                        @if($k === 'Nominal')
                            <td class="nr">Rp {{ number_format((float)$v, 0, ',', '.') }}</td>
                        @elseif($k === 'Date')
                            <td>{{ $v ? date('d/m/Y', strtotime($v)) : '-' }}</td>
                        @elseif($k === 'Type')
                            <td><span class="{{ $v === 'INCOME' ? 'bi' : 'be' }}">{{ $v }}</span></td>
                        @else
                            <td>{{ $v !== null ? $v : '-' }}</td>
                        @endif
                    @endforeach
                </tr>
                @endforeach
                <tr class="tr2">
                    <td colspan="{{ max(1, count($cols) - 1) }}" style="text-align:right;padding-right:9px;letter-spacing:2px">TOTAL STATEMENT</td>
                    <td class="nr">Rp {{ number_format($totalSum, 0, ',', '.') }}</td>
                </tr>
            @endif
            </tbody>
        </table>
        <div class="sa">
            <div class="sb"><div class="sl">Prepared By,</div><div class="sn"><div class="snm">Evi Kurnia Putri</div><div class="sr">Creative Operations</div></div></div>
            <div class="sb"><div class="sl">Verified By,</div><div class="sn"><div class="snm">Ilham Maulana</div><div class="sr">Managing Director</div></div></div>
        </div>
    </div>
    <div class="ft"><span>CONFIDENTIAL &mdash; INTERNAL USE ONLY</span><span>HVM DIGITAL &copy; {{ date('Y') }}</span><span>Printed: {{ date('d/m/Y H:i') }}</span></div>
</div>
<script>
    window.onload = function() {
        var el = document.getElementById('pdfContent');
        html2pdf().from(el).set({
            margin: 0,
            filename: 'HVM_{{ strtoupper($type) }}_{{ date('Ymd') }}.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        }).save().then(function() {
            setTimeout(() => { window.close(); }, 1000);
        });
    };
</script>
</body>
</html>
