<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $insight->title }} — Notulen PDF</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, sans-serif; color: #111827; background: #f3f4f6; line-height: 1.6; font-size: 13px; }
        .toolbar { max-width: 820px; margin: 16px auto 0; display: flex; justify-content: flex-end; gap: 8px; padding: 0 12px; }
        .btn { border: none; border-radius: 999px; padding: 9px 18px; font-family: inherit; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-back { background: #ffffff; color: #374151; border: 1px solid #d1d5db; }
        .btn-pdf { background: #111827; color: #b8f83b; }

        .sheet { max-width: 820px; margin: 14px auto 32px; background: #ffffff; border-radius: 14px; padding: 36px 40px; box-shadow: 0 8px 30px rgba(0,0,0,0.06); }
        .brand-row { display: flex; justify-content: space-between; align-items: center; padding-bottom: 18px; border-bottom: 2px solid #f3f4f6; margin-bottom: 22px; }
        .brand-left { display: flex; align-items: center; gap: 10px; }
        .brand-left img { width: 30px; height: 30px; object-fit: contain; border-radius: 7px; }
        .brand-name { font-size: 13px; font-weight: 800; letter-spacing: 0.3px; color: #111827; }
        .brand-sub { font-size: 10px; color: #6b7280; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; }
        .score-badge { background: #ecfccb; color: #3f6212; border: 1px solid #bef264; padding: 5px 12px; border-radius: 999px; font-size: 11px; font-weight: 800; }

        h1 { font-size: 22px; font-weight: 800; color: #111827; letter-spacing: -0.3px; margin-bottom: 6px; }
        .subtitle { font-size: 12px; color: #6b7280; margin-bottom: 20px; }

        .meta-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px 16px; margin-bottom: 24px; }
        .m-lbl { font-size: 9px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: #6b7280; margin-bottom: 3px; }
        .m-val { font-size: 11.5px; font-weight: 700; color: #111827; }

        .sec { margin-bottom: 20px; page-break-inside: avoid; }
        .sec-title { font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; color: #111827; padding-left: 10px; border-left: 3px solid #84cc16; margin-bottom: 8px; }
        .sec-body { font-size: 12.5px; color: #374151; white-space: pre-line; background: #ffffff; border: 1px solid #f3f4f6; border-radius: 10px; padding: 14px 16px; }

        .footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #e5e7eb; display: flex; justify-content: space-between; font-size: 10px; color: #9ca3af; }

        @media print {
            body { background: #ffffff; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; padding: 0; box-shadow: none; border-radius: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
@php
    $modeLabel = $insight->mode === 'meet_tab' ? 'Online Meeting' : ($insight->mode === 'upload' ? 'Upload Audio' : 'Mic Offline');
    $targetName = $insight->client_name ?: ($insight->prospect_name ?: 'Internal / Umum');
    $picName = $insight->client_pic ?: ($insight->prospect_pic ?: ($insight->created_by ?: 'Tim HVM'));
@endphp

<div class="toolbar">
    <a href="{{ route('ai.meeting.show', $insight->id) }}" class="btn btn-back">&larr; Kembali</a>
    <button type="button" class="btn btn-pdf" onclick="window.print()">Simpan PDF / Print</button>
</div>

<div class="sheet">
    <div class="brand-row">
        <div class="brand-left">
            <img src="{{ asset('uploads/icon.png') }}" alt="HVM">
            <div>
                <div class="brand-name">HVM Digital Internal</div>
                <div class="brand-sub">Meeting Intelligence Report</div>
            </div>
        </div>
        @if($insight->deal_score !== null)
            <span class="score-badge">Deal Score: {{ $insight->deal_score }}%</span>
        @endif
    </div>

    <h1>{{ $insight->title }}</h1>
    <div class="subtitle">{{ $modeLabel }} &bull; {{ $targetName }} &bull; {{ \Carbon\Carbon::parse($insight->created_at)->format('d M Y, H:i') }}</div>

    <div class="meta-grid">
        <div>
            <div class="m-lbl">Tanggal</div>
            <div class="m-val">{{ \Carbon\Carbon::parse($insight->created_at)->format('d M Y H:i') }}</div>
        </div>
        <div>
            <div class="m-lbl">Target</div>
            <div class="m-val">{{ $targetName }}</div>
        </div>
        <div>
            <div class="m-lbl">PIC / Pembicara</div>
            <div class="m-val">{{ $picName }}</div>
        </div>
        <div>
            <div class="m-lbl">Dicatat Oleh</div>
            <div class="m-val">{{ $insight->created_by ?: 'Tim HVM' }}</div>
        </div>
    </div>

    <div class="sec">
        <div class="sec-title">Summary &amp; Notulen</div>
        <div class="sec-body">{{ $insight->notulen ?: '-' }}</div>
    </div>

    <div class="sec">
        <div class="sec-title">Analisis Karakter PIC</div>
        <div class="sec-body">{{ $insight->character_analysis ?: '-' }}</div>
    </div>

    <div class="sec">
        <div class="sec-title">Analisis Perusahaan &amp; Peluang</div>
        <div class="sec-body">{{ $insight->company_analysis ?: '-' }}</div>
    </div>

    <div class="sec">
        <div class="sec-title">Pitching Battlecard</div>
        <div class="sec-body">{{ $insight->pitching_battlecard ?: '-' }}</div>
    </div>

    <div class="footer">
        <span>Dokumen Internal HVM Digital</span>
        <span>Dicetak: {{ now()->format('d M Y H:i') }}</span>
    </div>
</div>

<script>
    window.addEventListener('load', function() {
        setTimeout(function() { window.print(); }, 350);
    });
</script>
</body>
</html>
