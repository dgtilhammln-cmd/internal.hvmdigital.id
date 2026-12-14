<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Report - {{ $client->company_name }} | HVM Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Montserrat',sans-serif; background:#f3f5f8; color:#111318; padding:20px 14px; line-height:1.45; }
        .wrap { max-width:900px; margin:0 auto; background:#fff; border-radius:20px; padding:26px; box-shadow:0 12px 32px rgba(0,0,0,0.06); }
        .top-bar { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; padding-bottom:18px; border-bottom:1px solid #e5e7eb; margin-bottom:20px; }
        .brand { display:flex; align-items:center; gap:10px; }
        .brand img { width:34px; height:34px; border-radius:9px; object-fit:contain; }
        .btn-print { background:#111318; color:#b8f83b; border:none; border-radius:999px; padding:10px 18px; font-size:0.78rem; font-weight:800; cursor:pointer; font-family:inherit; display:inline-flex; align-items:center; gap:7px; }
        .summary-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; margin-bottom:22px; }
        .sum-box { background:#f8fafc; border:1px solid #e5e7eb; border-radius:14px; padding:12px 14px; }
        .sum-lbl { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:#6b7280; letter-spacing:0.4px; }
        .sum-val { font-size:0.94rem; font-weight:800; color:#111318; margin-top:4px; }
        .prog-track { height:8px; background:#e5e7eb; border-radius:999px; overflow:hidden; margin-top:6px; }
        .prog-fill { height:100%; background:#84cc16; border-radius:999px; }
        h2 { font-size:1rem; font-weight:800; margin:22px 0 10px; color:#111318; }
        table { width:100%; border-collapse:collapse; font-size:0.78rem; margin-bottom:14px; }
        th, td { text-align:left; padding:9px 10px; border-bottom:1px solid #e5e7eb; }
        th { font-size:0.66rem; text-transform:uppercase; color:#6b7280; font-weight:800; background:#f8fafc; }
        .pill { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.68rem; font-weight:700; background:#ecfccb; color:#365314; }
        .month-card { border:1px solid #e5e7eb; border-radius:14px; padding:14px; margin-bottom:12px; page-break-inside:avoid; }
        .month-head { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px; }
        .task-list { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:6px; margin-bottom:10px; font-size:0.76rem; }
        .task-it { display:flex; align-items:center; gap:6px; }
        .art-item { display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; padding:8px 10px; background:#f8fafc; border-radius:10px; margin-bottom:6px; font-size:0.76rem; }
        .art-item a { color:#2563eb; text-decoration:none; word-break:break-all; }
        @media print {
            body { background:#fff; padding:0; }
            .wrap { box-shadow:none; padding:10px; }
            .no-print { display:none !important; }
        }
        @media (max-width:600px) {
            .wrap { padding:16px; border-radius:14px; }
            table { display:block; overflow-x:auto; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top-bar">
        <div class="brand">
            <img src="{{ asset('uploads/icon.png') }}" alt="HVM">
            <div>
                <div style="font-size:1.05rem;font-weight:800;">Service Progress Report</div>
                <div style="font-size:0.74rem;color:#6b7280;">HVM Digital &bull; Dicetak {{ now()->format('d M Y H:i') }}</div>
            </div>
        </div>
        <button type="button" class="btn-print no-print" onclick="window.print()">
            <i class="fa-solid fa-file-pdf"></i> Download / Print PDF
        </button>
    </div>

    <div class="summary-grid">
        <div class="sum-box">
            <div class="sum-lbl">Client</div>
            <div class="sum-val">{{ $client->company_name }}</div>
        </div>
        <div class="sum-box">
            <div class="sum-lbl">Layanan</div>
            <div class="sum-val">{{ $service['type'] ?? '-' }} ({{ $service['status'] ?? 'Active' }})</div>
        </div>
        <div class="sum-box">
            <div class="sum-lbl">Periode Kontrak</div>
            <div class="sum-val">{{ $service['start'] ?? '-' }} s/d {{ $service['end'] ?? '-' }}</div>
        </div>
        <div class="sum-box">
            <div class="sum-lbl">Progress Keseluruhan</div>
            <div class="sum-val">{{ $progressPct }}%</div>
            <div class="prog-track"><div class="prog-fill" style="width:{{ $progressPct }}%;"></div></div>
        </div>
    </div>

    @if($mode === 'seo')
        @php $kws = $trackerData['keywords'] ?? []; @endphp
        <h2><i class="fa-solid fa-key" style="color:#65a30d;"></i> Target Keywords ({{ count($kws) }})</h2>
        @if(count($kws))
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Keyword</th>
                        <th>Posisi Awal</th>
                        <th>Posisi Sekarang</th>
                        <th>Target</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($kws as $idx => $kw)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><strong>{{ $kw['keyword'] ?? '-' }}</strong></td>
                            <td>{{ $kw['start_pos'] ?: '-' }}</td>
                            <td><strong>{{ $kw['current_pos'] ?: '-' }}</strong></td>
                            <td>{{ $kw['target_pos'] ?: 'Page 1' }}</td>
                            <td><span class="pill">{{ $kw['status'] ?? 'Proses' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p style="font-size:0.8rem;color:#6b7280;">Belum ada keyword yang ditambahkan.</p>
        @endif
    @endif

    @if($mode === 'seo' || $mode === 'social')
        <h2><i class="fa-solid fa-calendar-check" style="color:#65a30d;"></i> Progress Bulanan</h2>
        @foreach(($trackerData['months'] ?? []) as $m)
            @php
                $articles = $m['articles'] ?? [];
                $tasks = $m['tasks'] ?? [];
                $hasAct = !empty($articles) || !empty($m['notes']) || !empty($m['report_url']) || collect($tasks)->contains(fn($t) => !empty($t['done']));
            @endphp
            @if($hasAct || ($m['month'] ?? 1) === 1)
                <div class="month-card">
                    <div class="month-head">
                        <strong>{{ $m['label'] ?? ('Bulan ' . ($m['month'] ?? 1)) }}</strong>
                        <span class="pill">{{ count($articles) }} / {{ $m['target_articles'] ?? 4 }} Artikel/Konten</span>
                    </div>
                    <div class="task-list">
                        @foreach($tasks as $t)
                            <div class="task-it">
                                <i class="fa-solid {{ !empty($t['done']) ? 'fa-circle-check' : 'fa-regular fa-circle' }}" style="color:{{ !empty($t['done']) ? '#65a30d' : '#9ca3af' }};"></i>
                                <span>{{ $t['label'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if(count($articles))
                        <div style="font-size:0.7rem;font-weight:800;text-transform:uppercase;color:#6b7280;margin-bottom:6px;">Daftar Link Artikel / Konten:</div>
                        @foreach($articles as $a)
                            <div class="art-item">
                                <div>
                                    <strong>{{ $a['title'] ?: 'Artikel' }}</strong>
                                    @if(!empty($a['keyword'])) <span style="color:#6b7280;">({{ $a['keyword'] }})</span> @endif
                                    @if(!empty($a['url']))
                                        <div><a href="{{ $a['url'] }}" target="_blank">{{ $a['url'] }}</a></div>
                                    @endif
                                </div>
                                <span style="color:#6b7280;">{{ $a['date'] ?? '' }}</span>
                            </div>
                        @endforeach
                    @endif
                    @if(!empty($m['notes']))
                        <div style="font-size:0.75rem;color:#374151;margin-top:6px;"><strong>Catatan:</strong> {{ $m['notes'] }}</div>
                    @endif
                </div>
            @endif
        @endforeach
    @else
        @php $meta = $trackerData['meta'] ?? []; @endphp
        @if(!empty($meta['live_url']) || !empty($meta['ga4_id']) || !empty($meta['gtm_id']))
            <div class="summary-grid" style="margin-top:14px;">
                @if(!empty($meta['live_url']))<div class="sum-box"><div class="sum-lbl">URL Live</div><div class="sum-val" style="font-size:0.8rem;">{{ $meta['live_url'] }}</div></div>@endif
                @if(!empty($meta['ga4_id']))<div class="sum-box"><div class="sum-lbl">GA4 ID</div><div class="sum-val">{{ $meta['ga4_id'] }}</div></div>@endif
                @if(!empty($meta['gtm_id']))<div class="sum-box"><div class="sum-lbl">GTM ID</div><div class="sum-val">{{ $meta['gtm_id'] }}</div></div>@endif
            </div>
        @endif
        @foreach(($trackerData['groups'] ?? []) as $g)
            <div class="month-card">
                <div class="month-head"><strong>{{ $g['title'] ?? 'Checklist' }}</strong></div>
                <div class="task-list">
                    @foreach(($g['items'] ?? []) as $it)
                        <div class="task-it">
                            <i class="fa-solid {{ !empty($it['done']) ? 'fa-circle-check' : 'fa-regular fa-circle' }}" style="color:{{ !empty($it['done']) ? '#65a30d' : '#9ca3af' }};"></i>
                            <span>{{ $it['label'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
</div>
</body>
</html>
