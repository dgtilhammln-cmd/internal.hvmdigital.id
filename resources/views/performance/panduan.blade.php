<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panduan Neraca Keuangan HVM Digital</title>
<link rel="shortcut icon" href="{{ asset('uploads/icon.png') }}" type="image/x-icon">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
<style>
:root { --primary:#0a0a0a; --accent:#117a3f; --border:#ddd; --text:#222; }
* { margin:0; padding:0; box-sizing:border-box; font-family:'Montserrat',sans-serif; }
body { background:#f5f6f8; color:var(--text); padding:30px 20px; }
.page-container { max-width:850px; margin:0 auto; background:#fff; padding:50px 60px; box-shadow:0 10px 40px rgba(0,0,0,0.08); border-radius:8px; }
.toolbar-bar { max-width:850px; margin:0 auto 20px; display:flex; justify-content:space-between; align-items:center; }
.btn-print { background:#000; color:#fff; border:none; padding:10px 24px; border-radius:6px; font-size:0.85rem; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:8px; }
.btn-print:hover { background:#333; }
.btn-back { color:#555; text-decoration:none; font-size:0.85rem; font-weight:600; display:inline-flex; align-items:center; gap:6px; }
.btn-back:hover { color:#000; }
.doc-header { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:3px double #000; padding-bottom:25px; margin-bottom:35px; }
.company-brand h2 { font-size:1.6rem; font-weight:900; }
.company-brand p { font-size:0.8rem; color:#666; margin-top:4px; }
.doc-meta { text-align:right; font-size:0.75rem; color:#555; line-height:1.5; }
.doc-meta strong { color:#000; }
.doc-title-block { text-align:center; margin-bottom:40px; }
.doc-tag { font-size:0.72rem; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--accent); margin-bottom:8px; }
.doc-title-block h1 { font-family:'Playfair Display',serif; font-size:2rem; font-weight:900; line-height:1.25; margin-bottom:12px; }
.doc-title-block p { font-size:0.9rem; color:#666; max-width:620px; margin:0 auto; }
.chapter { margin-bottom:35px; page-break-inside:avoid; }
.chapter-title { font-size:1.05rem; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #000; padding-bottom:8px; margin-bottom:16px; display:flex; align-items:center; gap:10px; }
.chapter-title i { font-size:1rem; color:var(--accent); }
.chapter p { font-size:0.88rem; line-height:1.7; color:#333; margin-bottom:14px; text-align:justify; }
.guide-table { width:100%; border-collapse:collapse; margin:16px 0; font-size:0.82rem; }
.guide-table th, .guide-table td { border:1px solid #ddd; padding:10px 14px; text-align:left; }
.guide-table th { background:#f8f8f8; font-weight:800; text-transform:uppercase; font-size:0.75rem; }
.guide-table tr:nth-child(even) { background:#fafafa; }
.callout { background:#f4faf6; border-left:4px solid var(--accent); padding:14px 18px; border-radius:0 6px 6px 0; margin:18px 0; font-size:0.84rem; line-height:1.6; }
.doc-footer { border-top:1px solid #eee; padding-top:20px; margin-top:50px; display:flex; justify-content:space-between; font-size:0.72rem; color:#888; }
@media print { body { background:#fff; padding:0; } .toolbar-bar { display:none !important; } .page-container { box-shadow:none; padding:20px 0; border-radius:0; } }
</style>
</head>
<body>
<div class="toolbar-bar">
    <a href="{{ route('performance.neraca') }}" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Neraca</a>
    <button type="button" class="btn-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak / Simpan sebagai PDF</button>
</div>
<div class="page-container">
    <div class="doc-header">
        <div class="company-brand"><h2>HVM DIGITAL</h2><p>PT HVM Orbit Studios &bull; internal.hvmdigital.id</p></div>
        <div class="doc-meta">
            Dokumen: <strong>FIN-MANUAL-01</strong><br>
            Klasifikasi: <strong>Internal / Confidential</strong><br>
            Tanggal Terbit: <strong>{{ date('d F Y') }}</strong><br>
            Otorisasi: <strong>{{ $adminName }}</strong>
        </div>
    </div>
    <div class="doc-title-block">
        <div class="doc-tag">Standard Operating Procedure &amp; Executive Guidelines</div>
        <h1>Panduan Resmi Penyusunan &amp; Analisis Neraca Keuangan</h1>
        <p>Pedoman standar pemahaman struktur aset, kewajiban, ekuitas, dan rasio likuiditas untuk mendukung pertumbuhan berkesinambungan HVM Digital.</p>
    </div>
    <div class="chapter">
        <div class="chapter-title"><i class="fa-solid fa-compass"></i> Bab 1: Urgensi Neraca bagi Agensi Digital</div>
        <p>Di industri agensi pemasaran digital, model bisnis sering melibatkan pembayaran di muka (uang muka kontrak atau retainer 3 hingga 6 bulan). Kondisi ini kerap memicu <em>retention/retainer trap</em>, di mana saldo rekening kas terlihat berlimpah sehingga tim manajemen merasa memiliki likuiditas bebas, padahal sebagian besar uang tersebut merupakan kewajiban penyelesaian jasa di bulan-bulan mendatang.</p>
        <p><strong>Neraca Keuangan (Balance Sheet)</strong> hadir untuk memberikan potret riil posisi kekayaan dan kesehatan finansial HVM pada satu titik waktu tertentu.</p>
        <div class="callout"><strong>Prinsip Kunci:</strong> Laporan Laba Rugi menjawab "Berapa keuntungan kita bulan ini?", sedangkan Neraca Keuangan menjawab "Berapa nilai kekayaan bersih dan ketahanan modal HVM hari ini?".</div>
    </div>
    <div class="chapter">
        <div class="chapter-title"><i class="fa-solid fa-scale-balanced"></i> Bab 2: Anatomi &amp; Persamaan Dasar Neraca</div>
        <div style="background:#111; color:#a1ff5a; padding:12px 20px; border-radius:6px; font-family:monospace; text-align:center; font-size:1.05rem; font-weight:800; margin:14px 0;">TOTAL ASET (AKTIVA) = TOTAL KEWAJIBAN (UTANG) + EKUITAS (MODAL)</div>
        <table class="guide-table">
            <thead><tr><th>Komponen</th><th>Sub-Kategori</th><th>Implementasi Riil di HVM Digital</th></tr></thead>
            <tbody>
                <tr><td rowspan="2"><strong>ASET (AKTIVA)</strong></td><td>Aset Lancar</td><td>Kas di rekening bank (BCA, Mandiri), Kas Kecil, Piutang invoice klien yang belum lunas, dan Biaya dibayar di muka.</td></tr>
                <tr><td>Aset Tetap &amp; Digital</td><td>Peralatan workstation, dikurangi akumulasi penyusutan, serta portofolio domain dan lisensi software permanen.</td></tr>
                <tr><td rowspan="2"><strong>KEWAJIBAN</strong></td><td>Kewajiban Lancar</td><td>Utang vendor/freelancer, Pendapatan Diterima di Muka (DP proyek yang belum selesai), Utang pajak, dan beban gaji berjalan.</td></tr>
                <tr><td>Kewajiban Jangka Panjang</td><td>Pinjaman modal ekspansi atau pembiayaan perbankan dengan tenor pelunasan di atas 12 bulan.</td></tr>
                <tr><td><strong>EKUITAS</strong></td><td>Modal &amp; Laba</td><td>Modal awal disetor pendiri, Laba ditahan tahun sebelumnya, dan Laba bersih periode berjalan.</td></tr>
            </tbody>
        </table>
    </div>
    <div class="chapter">
        <div class="chapter-title"><i class="fa-solid fa-list-check"></i> Bab 3: SOP Rekonsiliasi Bulanan Super Admin</div>
        <ol style="margin-left:22px; font-size:0.86rem; line-height:1.75; color:#333;">
            <li><strong>Sinkronisasi Otomatis Piutang:</strong> Klik tombol <em>"Sinkronisasi Data"</em> pada modul Neraca.</li>
            <li><strong>Rekonsiliasi Kas Bank:</strong> Cocokkan saldo rekening koran resmi dengan pos Kas &amp; Bank.</li>
            <li><strong>Verifikasi Keseimbangan:</strong> Pastikan status Neraca menunjukkan <strong>SEIMBANG</strong>.</li>
            <li><strong>Arsip Dokumen:</strong> Cetak atau simpan dokumen neraca berkala sebagai arsip PDF.</li>
        </ol>
    </div>
    <div class="doc-footer">
        <div>HVM Digital Nusantara &copy; {{ date('Y') }}</div>
        <div>Halaman 1 dari 1 &bull; Dokumen Resmi Finance</div>
    </div>
</div>
</body>
</html>
