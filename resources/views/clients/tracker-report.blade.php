<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEO Report - {{ $client->company_name }} | HVM Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #0d0f13;
            color: #e5e7eb;
            padding: 18px 14px 48px;
            line-height: 1.45;
        }

        .studio-shell {
            max-width: 1150px;
            margin: 0 auto;
        }

        /* Top Action Toolbar */
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            background: #151921;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 14px 18px;
            margin-bottom: 16px;
        }

        .toolbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.06);
            color: #e5e7eb;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.08);
            flex-shrink: 0;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .toolbar-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: #fff;
        }

        .toolbar-sub {
            font-size: 0.72rem;
            color: #9ca3af;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #74e000, #00b14f);
            color: #09130a;
            border: none;
            border-radius: 999px;
            padding: 10px 18px;
            font-size: 0.78rem;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 6px 18px rgba(0, 177, 79, 0.25);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.07);
            color: #f3f4f6;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 999px;
            padding: 10px 15px;
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .size-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(116, 224, 0, 0.14);
            color: #9ef01a;
            border: 1px solid rgba(116, 224, 0, 0.3);
            display: none;
        }

        /* Editor Panels */
        .editor-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 14px;
            margin-bottom: 18px;
        }

        .panel {
            background: #151921;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 16px 18px;
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .panel-title {
            font-size: 0.82rem;
            font-weight: 800;
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .panel-title i {
            color: #80ed99;
        }

        .meta-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }

        .field-lbl {
            display: block;
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #9ca3af;
            margin-bottom: 4px;
        }

        .field-inp {
            width: 100%;
            background: #0d1015;
            color: #f3f4f6;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            padding: 8px 11px;
            font-size: 0.76rem;
            font-family: inherit;
            font-weight: 600;
        }

        .field-inp:focus {
            outline: none;
            border-color: #74e000;
        }

        .ap-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .ap-item-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .ap-num {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: rgba(116, 224, 0, 0.14);
            color: #9ef01a;
            font-size: 0.7rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 5px;
        }

        .ap-textarea {
            flex: 1;
            background: #0d1015;
            color: #f3f4f6;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            padding: 7px 10px;
            font-size: 0.75rem;
            font-family: inherit;
            resize: vertical;
            min-height: 44px;
            line-height: 1.4;
        }

        .ap-textarea:focus {
            outline: none;
            border-color: #74e000;
        }

        .btn-icon-del {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.2);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 4px;
        }

        .btn-mini {
            background: rgba(255, 255, 255, 0.07);
            color: #e5e7eb;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-mini:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .wa-box {
            width: 100%;
            background: #0d1015;
            color: #e5e7eb;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            padding: 11px 12px;
            font-size: 0.74rem;
            font-family: inherit;
            line-height: 1.5;
            min-height: 235px;
            resize: vertical;
        }

        .wa-box:focus {
            outline: none;
            border-color: #25d366;
        }

        .wa-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .btn-wa {
            background: #25d366;
            color: #062812;
            border: none;
            border-radius: 999px;
            padding: 8px 15px;
            font-size: 0.74rem;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Preview Frame */
        .preview-hint {
            display: none;
            font-size: 0.72rem;
            color: #9ca3af;
            margin-bottom: 8px;
            text-align: center;
        }

        .preview-scroller {
            overflow-x: auto;
            padding-bottom: 10px;
        }

        #pdfReportRoot {
            width: 1122px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* 16:9 Slide Canvas (1122 x 631 -> 297mm x 167mm) */
        .pdf-slide {
            width: 1122px;
            height: 631px;
            position: relative;
            overflow: hidden;
            background: #ffffff;
            color: #111318;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
            page-break-after: always;
            break-after: page;
        }

        .pdf-slide:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        /* Green Gradient Cover & Thank You Slide */
        .slide-green {
            background: linear-gradient(125deg, #7ae200 0%, #28c738 48%, #00a84b 100%);
            color: #ffffff;
        }

        .slide-green-svg-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .slide-green-content {
            position: relative;
            z-index: 2;
            height: 100%;
            padding: 48px 60px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-pill {
            display: inline-block;
            background: #111318;
            padding: 10px 20px;
            border-radius: 999px;
            width: fit-content;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
        }
        .brand-pill img { height: 24px; width: 151px; object-fit: contain; display: block; }
        .cover-layout {
            position: relative;
            z-index: 2;
            height: 100%;
            padding: 44px 56px;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 32px;
            align-items: center;
        }

        .cover-left {
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .cover-glass-card {
            background: rgba(17, 19, 24, 0.22);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.34);
            border-radius: 24px;
            padding: 26px 26px 22px;
            box-shadow: 0 22px 45px rgba(0, 45, 20, 0.22);
            color: #ffffff;
        }

        .cgc-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .cgc-tag {
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            background: rgba(255, 255, 255, 0.18);
            padding: 5px 11px;
            border-radius: 999px;
        }

        .cgc-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }

        .cgc-stat {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 14px;
            padding: 12px 10px;
            text-align: center;
        }

        .cgc-stat-v {
            font-size: 1.55rem;
            font-weight: 900;
            line-height: 1.1;
        }

        .cgc-stat-l {
            font-size: 0.62rem;
            font-weight: 700;
            opacity: 0.88;
            margin-top: 4px;
            text-transform: uppercase;
        }

        .cover-title {
            font-size: 3rem;
            font-weight: 900;
            line-height: 1.08;
            letter-spacing: -1px;
            color: #ffffff;
            text-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
        }

        .cover-client {
            font-size: 1.6rem;
            font-weight: 700;
            color: #ffffff;
            margin-top: 16px;
        }

        .cover-period {
            font-size: 1.05rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.92);
            margin-top: 5px;
        }

        .domain-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #111318;
            color: #ffffff;
            padding: 10px 22px;
            border-radius: 999px;
            font-size: 0.92rem;
            font-weight: 800;
            margin-top: 18px;
            width: fit-content;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.22);
        }

        /* Content Slides (Page 2, 3, 4) */
        .slide-topbar {
            height: 78px;
            background: linear-gradient(90deg, #62da00 0%, #14b84a 60%, #00a34a 100%);
            padding: 0 46px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
        }

        .slide-topbar h2 {
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            margin: 0;
        }

        .slide-body {
            height: 553px;
            padding: 24px 46px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .slide-body.spacious {
            padding: 36px 58px;
            justify-content: center;
        }

        /* Page 2 Light Matrix Card */
        .matrix-card {
            background: #ffffff;
            color: #0f172a;
            border-radius: 16px;
            padding: 16px 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
        }

        .matrix-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            gap: 12px;
        }

        .matrix-kpi-strip {
            display: grid;
            grid-template-columns: repeat(9, 1fr);
            gap: 6px;
            margin-bottom: 10px;
        }

        .mkpi {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 5px 4px;
            text-align: center;
        }

        .mkpi-l {
            font-size: 0.52rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.3px;
        }

        .mkpi-v {
            font-size: 0.84rem;
            font-weight: 800;
            color: #0f172a;
            margin-top: 1px;
        }

        .m-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.62rem;
        }

        .m-table th {
            background: #f1f5f9;
            color: #475569;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.54rem;
            padding: 6px 4px;
            border-bottom: 1px solid #cbd5e1;
            text-align: center;
        }

        .m-table th.tl,
        .m-table td.tl {
            text-align: left;
            padding-left: 7px;
        }

        .m-table td {
            padding: 5px 4px;
            border-bottom: 1px solid #e2e8f0;
            text-align: center;
            color: #334155;
            font-weight: 600;
        }

        .m-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .pos-p1 {
            color: #15803d;
            font-weight: 800;
        }

        .pos-p2 {
            color: #a16207;
            font-weight: 700;
        }

        .pos-low {
            color: #b91c1c;
        }

        .t-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 0.54rem;
            font-weight: 800;
        }

        .t-naik,
        .t-stabil {
            background: #dcfce7;
            color: #15803d;
        }

        .t-stagnan {
            background: #fef3c7;
            color: #b45309;
        }

        .t-drop,
        .t-deindex {
            background: #fee2e2;
            color: #b91c1c;
        }

        .t-proses {
            background: #f1f5f9;
            color: #475569;
        }

        .matrix-legend {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 9px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.56rem;
            color: #64748b;
        }

        /* Page 3 Ranked List */
        .ranked-list-wrap {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px 36px;
        }

        .ranked-list-wrap.two-col {
            grid-template-columns: 1fr 1fr;
        }

        .ranked-item {
            font-size: 1.04rem;
            line-height: 1.45;
            color: #111318;
            padding: 6px 0;
            border-bottom: 1px dashed #e5e7eb;
        }

        .ranked-item strong {
            font-weight: 800;
            color: #0d1015;
        }

        .ranked-pos {
            font-weight: 600;
            color: #374151;
        }

        .ranked-pos.is-p1 {
            color: #059669;
            font-weight: 700;
        }

        /* Page 4 Action Plan */
        .ap-slide-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
            padding: 8px 6px;
        }

        .ap-slide-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            font-size: 1.05rem;
            line-height: 1.5;
            color: #111318;
            font-weight: 500;
        }

        .ap-slide-num {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            background: #e9fbe5;
            color: #047857;
            font-weight: 800;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }

        /* Page 5 Thank You */
        .ty-center {
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            gap: 20px;
        }

        .ty-heading {
            font-size: 4.1rem;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: -1.5px;
            line-height: 1.05;
        }

        /* Non-SEO fallback card inside slide */
        .nonseo-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .nonseo-card {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 12px 14px;
        }

        @media (max-width: 820px) {
            .editor-grid {
                grid-template-columns: 1fr;
            }

            .meta-row {
                grid-template-columns: 1fr;
            }

            .preview-hint {
                display: block;
            }
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .preview-scroller {
                overflow: visible;
                padding: 0;
            }

            #pdfReportRoot {
                gap: 0;
            }

            .pdf-slide {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>

<body>
    @php
        $idMonths = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $now = now();
        $defaultPeriod = '1-' . $now->daysInMonth . ' ' . ($idMonths[(int) $now->month] ?? $now->format('F')) . ' ' . $now->year;
        $todayLabel = $now->format('d') . ' ' . ($idMonths[(int) $now->month] ?? $now->format('F')) . ' ' . $now->year;

        $rawDomain = trim((string) ($trackerData['target_domain'] ?? $client->link_website ?? ''));
        $cleanDomain = preg_replace('#^https?://(www\.)?#i', '', $rawDomain);
        $cleanDomain = rtrim((string) $cleanDomain, '/');
        if ($cleanDomain === '') {
            $cleanDomain = strtolower(preg_replace('/\s+/', '', $client->company_name)) . '.com';
        }

        $kws = $trackerData['keywords'] ?? [];
        $monthsAll = $trackerData['months'] ?? [];
        $totalCols = max(12, count($monthsAll));
        $parsePos = function ($val) {
            $s = trim((string) ($val ?? ''));
            if ($s === '')
                return null;
            if (str_contains($s, '>'))
                return 101;
            $n = preg_replace('/\D+/', '', $s);
            return $n === '' ? null : (int) $n;
        };

        $kpi = ['total' => count($kws), 'indexed' => 0, 'page1' => 0, 'noIndex' => 0, 'stabil' => 0, 'naik' => 0, 'drop' => 0, 'stagnan' => 0, 'deindex' => 0];
        $analyzed = [];
        $highestMonthFilled = 1;

        foreach ($kws as $kw) {
            $startNum = $parsePos($kw['start_pos'] ?? '');
            $mPos = is_array($kw['monthly_pos'] ?? null) ? $kw['monthly_pos'] : [];
            $vals = [];
            for ($m = 1; $m <= $totalCols; $m++) {
                $v = $parsePos($mPos[(string) $m] ?? '');
                if ($v !== null) {
                    $vals[] = $v;
                    if ($m > $highestMonthFilled)
                        $highestMonthFilled = $m;
                }
            }
            $lastNum = count($vals) ? $vals[count($vals) - 1] : $parsePos($kw['current_pos'] ?? '');
            $prevNum = count($vals) >= 2 ? $vals[count($vals) - 2] : $startNum;
            $trend = 'Proses';
            if ($lastNum !== null) {
                if ($prevNum !== null && $prevNum <= 100 && $lastNum > 100)
                    $trend = 'Deindex';
                elseif ($prevNum !== null && $lastNum < $prevNum)
                    $trend = 'Naik';
                elseif ($prevNum !== null && $lastNum > $prevNum)
                    $trend = 'Drop';
                elseif ($lastNum <= 10)
                    $trend = 'Stabil';
                else
                    $trend = 'Stagnan';
            }
            $isActive = ($kw['kw_status'] ?? 'Aktif') === 'Aktif';
            if ($isActive) {
                if ($lastNum !== null && $lastNum <= 100)
                    $kpi['indexed']++;
                if ($lastNum !== null && $lastNum >= 1 && $lastNum <= 10)
                    $kpi['page1']++;
                if ($lastNum !== null && $lastNum > 100)
                    $kpi['noIndex']++;
                if ($trend === 'Stabil')
                    $kpi['stabil']++;
                elseif ($trend === 'Naik')
                    $kpi['naik']++;
                elseif ($trend === 'Drop')
                    $kpi['drop']++;
                elseif ($trend === 'Stagnan')
                    $kpi['stagnan']++;
                elseif ($trend === 'Deindex')
                    $kpi['deindex']++;
            }
            $pageText = 'Dalam proses optimasi';
            $isPage1 = false;
            if ($lastNum !== null && $lastNum >= 1 && $lastNum <= 100) {
                $hal = (int) ceil($lastNum / 10);
                $baris = (($lastNum - 1) % 10) + 1;
                $pageText = "Halaman {$hal}, Baris {$baris}";
                $isPage1 = ($hal === 1);
            } elseif ($lastNum !== null && $lastNum > 100) {
                $pageText = 'Dalam proses optimasi (>100)';
            }
            $analyzed[] = [
                'lastLabel' => $lastNum === null ? '-' : ($lastNum > 100 ? '>100' : (string) $lastNum),
                'trend' => $trend,
                'kwStatus' => $kw['kw_status'] ?? 'Aktif',
                'pageText' => $pageText,
                'isPage1' => $isPage1,
            ];
        }

        // Smart condition-based Action Plan suggestions
        $suggestedPlans = [];
        if ($kpi['noIndex'] > 0) {
            $suggestedPlans[] = "Audit & submit ulang indexing Google Search Console untuk {$kpi['noIndex']} keyword yang belum terindeks (>100), disertai penguatan internal link dari halaman utama.";
        }
        if ($kpi['deindex'] > 0) {
            $suggestedPlans[] = "Investigasi teknis (robots.txt, canonical, status HTTP, dan kualitas konten) pada {$kpi['deindex']} keyword yang mengalami deindex agar kembali terindeks Google.";
        }
        if ($kpi['drop'] > 0) {
            $suggestedPlans[] = "Evaluasi kompetitor SERP dan lakukan refresh konten (update heading, meta tag, serta relevansi keyword) pada {$kpi['drop']} keyword yang mengalami penurunan posisi.";
        }
        if ($kpi['stagnan'] > 0) {
            $suggestedPlans[] = "Optimasi konten pendukung (artikel pilar & cluster) serta penguatan backlink berkualitas untuk mendorong {$kpi['stagnan']} keyword yang stagnan naik ke halaman 1.";
        }
        if ($kpi['page1'] > 0) {
            $suggestedPlans[] = "Pertahankan performa {$kpi['page1']} keyword yang sudah tembus Halaman 1 melalui pemantauan berkala, optimasi CTR (meta title & description), dan pembaruan konten.";
        }
        if ($kpi['naik'] > 0) {
            $suggestedPlans[] = "Lanjutkan momentum kenaikan {$kpi['naik']} keyword bulan ini dengan distribusi internal linking dan konsistensi publikasi konten terjadwal.";
        }
        if (count($suggestedPlans) < 3) {
            $suggestedPlans[] = "Monitoring performa klik, impresi, dan Core Web Vitals melalui Google Search Console serta penyusunan strategi konten periode berikutnya.";
        }
        if (count($suggestedPlans) < 3) {
            $suggestedPlans[] = "Evaluasi struktur on-page, kecepatan loading halaman, dan peluang ekspansi kata kunci turunan berpotensi konversi tinggi.";
        }

        $picName = trim((string) ($client->pic_name ?? 'Bapak/Ibu'));
        if ($picName === '')
            $picName = 'Bapak/Ibu';
        $waRaw = preg_replace('/\D+/', '', (string) ($client->whatsapp ?? ''));
        if (str_starts_with($waRaw, '0'))
            $waRaw = '62' . substr($waRaw, 1);

        $defaultWaText = "Selamat Pagi Pak/Bu {$picName} dan Tim,\n\n"
            . "Berikut update progress pengerjaan SEO {$client->company_name} - {$cleanDomain} hingga bulan ke-{$highestMonthFilled}.\n\n"
            . "📊 Ringkasan per {$todayLabel}:\n"
            . "* {$kpi['page1']} dari {$kpi['total']} keyword sudah tembus halaman 1 Google\n"
            . "* {$kpi['naik']} keyword naik posisi bulan ini\n"
            . "* {$kpi['drop']} keyword turun, {$kpi['stabil']} stabil\n\n"
            . "Detail progres ranking per bulannya dapat dicek melalui lampiran berikut:\n"
            . "Note: Semua keyword tersebut dalam pemantauan dan proses pengoptimalan agar keyword yang sudah di halaman 1 tetap bertahan.\n\n"
            . "Jika ada kendala atau pertanyaan, jangan ragu disampaikan ya Bapak/Ibu. Sukses dan sehat selalu 🙏\n\n"
            . "Terima kasih,\n"
            . "Tim Reporting HVM Digital";
    @endphp

    <div class="studio-shell">
        {{-- Toolbar --}}
        <div class="toolbar no-print">
            <div class="toolbar-left">
                <a href="{{ route('clients.tracker.page', [$client->client_id, $service['id']]) }}" class="btn-back"
                    title="Kembali ke Tracker">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <div class="toolbar-title">Report Presentation Builder &bull; {{ $client->company_name }}</div>
                    <div class="toolbar-sub">{{ $service['type'] ?? 'SEO' }} &bull; Font Montserrat &bull; 5 Halaman
                        16:9 (&lt; 2 MB)</div>
                </div>
            </div>
            <div class="toolbar-actions">
                <span id="pdfSizeBadge" class="size-badge"></span>
                <button type="button" id="btnDownloadPdf" class="btn-primary" onclick="generatePdfReport()">
                    <i class="fa-solid fa-file-arrow-down"></i> Download PDF (&lt; 2MB)
                </button>
                <button type="button" class="btn-secondary" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Print
                </button>
            </div>
        </div>

        {{-- Interactive Action Plan & WhatsApp Template Panel --}}
        <div class="editor-grid no-print">
            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title"><i class="fa-solid fa-wand-magic-sparkles"></i> Kustomisasi Cover &amp;
                        Action Plan</div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" class="btn-mini" onclick="resetActionPlans()"><i
                                class="fa-solid fa-rotate-left"></i> Reset Suggest</button>
                        <button type="button" class="btn-mini" onclick="addActionPlanRow()"><i
                                class="fa-solid fa-plus"></i> Tambah Poin</button>
                    </div>
                </div>
                <div class="meta-row">
                    <div>
                        <label class="field-lbl" for="inpPeriod">Periode Laporan (Cover)</label>
                        <input type="text" id="inpPeriod" class="field-inp" value="{{ $defaultPeriod }}"
                            oninput="syncCoverMeta()">
                    </div>
                    <div>
                        <label class="field-lbl" for="inpDomain">Domain Target (Cover &amp; Chat)</label>
                        <input type="text" id="inpDomain" class="field-inp" value="{{ $cleanDomain }}"
                            oninput="syncCoverMeta()">
                    </div>
                </div>
                <label class="field-lbl">Action Plan (Auto-Suggest sesuai kondisi ranking — dapat diedit)</label>
                <div id="apEditorList" class="ap-list"></div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div class="panel-title"><i class="fa-brands fa-whatsapp"></i> Suggest Template Chat Client</div>
                    <span style="font-size:0.66rem;color:#9ca3af;">Siap salin atau kirim langsung</span>
                </div>
                <textarea id="waTemplateInput" class="wa-box">{{ $defaultWaText }}</textarea>
                <div class="wa-actions">
                    <button type="button" id="btnCopyWa" class="btn-secondary" onclick="copyWaTemplate()">
                        <i class="fa-regular fa-copy"></i> Salin Chat
                    </button>
                    <a id="btnSendWa" href="https://wa.me/{{ $waRaw }}?text={{ rawurlencode($defaultWaText) }}"
                        target="_blank" rel="noopener" class="btn-wa">
                        <i class="fa-brands fa-whatsapp"></i> Kirim WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <div class="preview-hint no-print">
            <i class="fa-solid fa-arrows-left-right"></i> Geser ke samping untuk preview seluruh slide 16:9. Hasil PDF
            tetap presisi penuh.
        </div>

        {{-- 5-Slide PDF Canvas --}}
        <div class="preview-scroller">
            <div id="pdfReportRoot">
                {{-- SLIDE 1: COVER --}}
                <section class="pdf-slide slide-green">
                    <img src="{{ asset('uploads/bagroundreport.webp') }}" alt="" class="slide-green-svg-bg"
                        style="object-fit:cover;object-position:center;">

                    {{-- Flush-left HVM Digital Pill matching reference --}}
                    <div
                        style="position:absolute;top:62px;left:0;z-index:3;background:#0b0d0f;padding:12px 32px 12px 54px;border-radius:0 999px 999px 0;display:inline-flex;align-items:center;box-shadow:0 8px 22px rgba(0,0,0,0.18);">
                        <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital"
                            style="height:28px;width:auto;object-fit:contain;display:block;">
                    </div>

                    {{-- Main Typography Block matching reference position & scale --}}
                    <div style="position:relative;z-index:2;padding:144px 54px 0;max-width:740px;">
                        <h1
                            style="font-size:4.25rem;font-weight:800;line-height:1.06;letter-spacing:-1.5px;color:#ffffff;margin:0;">
                            Report
                            Monthly<br>{{ $mode === 'seo' ? 'Ranking SEO' : ($service['type'] ?? 'Service Progress') }}
                        </h1>
                        <div style="font-size:1.82rem;font-weight:700;color:#ffffff;margin-top:20px;line-height:1.24;">
                            {{ $client->company_name }}
                        </div>
                        <div style="font-size:1.82rem;font-weight:700;color:#ffffff;margin-top:2px;line-height:1.24;">
                            Periode <span id="coverPeriodText">{{ $defaultPeriod }}</span>
                        </div>
                        <div
                            style="display:inline-flex;align-items:center;background:#0b0d0f;color:#ffffff;padding:8px 26px;border-radius:999px;font-size:1.02rem;font-weight:500;margin-top:26px;box-shadow:0 6px 18px rgba(0,0,0,0.18);">
                            <span id="coverDomainText">{{ $cleanDomain }}</span>
                        </div>
                    </div>
                    <div style="font-size:1.82rem;font-weight:700;color:#ffffff;margin-top:2px;line-height:1.24;">
                        Periode <span id="coverPeriodText">{{ $defaultPeriod }}</span>
                    </div>
                    <div id="coverDomainText" style="display:inline-block;background:#0b0d0f;color:#ffffff;padding:9px 26px;border-radius:999px;font-size:1.02rem;font-weight:500;line-height:1.25;margin-top:26px;box-shadow:0 6px 18px rgba(0,0,0,0.18);">{{ $cleanDomain }}</div>
                </div>
            </section>

                @if($mode === 'seo')
                    {{-- SLIDE 2: PROGRESS KEYWORD GOOGLE (LIGHT MATRIX) --}}
                    <section class="pdf-slide">
                        <div class="slide-topbar">
                            <h2>Progress Keyword Google</h2>
                            <div style="font-size:0.78rem;font-weight:700;opacity:0.94;">{{ $client->company_name }} &bull;
                                {{ $cleanDomain }}</div>
                        </div>
                        <div class="slide-body">
                            <div class="matrix-card">
                                <div class="matrix-header">
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div class="brand-pill" style="padding:7px 14px;box-shadow:none;">
                                            <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital"
                                                style="height:18px;">
                                        </div>
                                        <div>
                                            <div style="font-size:0.86rem;font-weight:800;color:#0f172a;">SEO Tracking
                                                Matrix (B1 - B{{ $totalCols }})</div>
                                            <div style="font-size:0.64rem;color:#64748b;">{{ $client->company_name }} &bull;
                                                {{ $cleanDomain }}</div>
                                        </div>
                                    </div>
                                    <div style="text-align:right;font-size:0.64rem;color:#64748b;">
                                        <div>Start: <strong style="color:#0f172a;">{{ $service['start'] ?? '-' }}</strong>
                                        </div>
                                        <div>Update: <strong style="color:#15803d;">{{ $todayLabel }}</strong></div>
                                    </div>
                                </div>

                                <div class="matrix-kpi-strip">
                                    <div class="mkpi">
                                        <div class="mkpi-l">Total</div>
                                        <div class="mkpi-v">{{ $kpi['total'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Terindeks</div>
                                        <div class="mkpi-v" style="color:#1d4ed8;">{{ $kpi['indexed'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Page 1</div>
                                        <div class="mkpi-v" style="color:#15803d;">{{ $kpi['page1'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">No Index</div>
                                        <div class="mkpi-v" style="color:#dc2626;">{{ $kpi['noIndex'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Stabil</div>
                                        <div class="mkpi-v" style="color:#0369a1;">{{ $kpi['stabil'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Naik</div>
                                        <div class="mkpi-v" style="color:#15803d;">{{ $kpi['naik'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Drop</div>
                                        <div class="mkpi-v" style="color:#dc2626;">{{ $kpi['drop'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Stagnan</div>
                                        <div class="mkpi-v" style="color:#b45309;">{{ $kpi['stagnan'] }}</div>
                                    </div>
                                    <div class="mkpi">
                                        <div class="mkpi-l">Deindex</div>
                                        <div class="mkpi-v" style="color:#dc2626;">{{ $kpi['deindex'] }}</div>
                                    </div>
                                </div>

                                @if(count($kws))
                                    <table class="m-table">
                                        <thead>
                                            <tr>
                                                <th style="width:24px;">No</th>
                                                <th class="tl">Keyword</th>
                                                <th>Awal</th>
                                                @for($b = 1; $b <= $totalCols; $b++)
                                                    <th>B{{ $b }}</th>
                                                @endfor
                                                <th>Kini</th>
                                                <th>Trend</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($kws as $idx => $kw)
                                                @php
                                                    $an = $analyzed[$idx];
                                                    $mp = is_array($kw['monthly_pos'] ?? null) ? $kw['monthly_pos'] : [];
                                                    $tCls = match ($an['trend']) {
                                                        'Naik' => 't-naik',
                                                        'Stabil' => 't-stabil',
                                                        'Stagnan' => 't-stagnan',
                                                        'Drop' => 't-drop',
                                                        'Deindex' => 't-deindex',
                                                        default => 't-proses',
                                                    };
                                                @endphp
                                                <tr>
                                                    <td>{{ $idx + 1 }}</td>
                                                    <td class="tl" style="color:#0f172a;font-weight:700;">
                                                        {{ $kw['keyword'] ?? '-' }}</td>
                                                    <td>{{ $kw['start_pos'] ?: '-' }}</td>
                                                    @for($b = 1; $b <= $totalCols; $b++)
                                                        @php
                                                            $v = $mp[(string) $b] ?? '';
                                                            $vn = $parsePos($v);
                                                            $vCls = $vn === null ? '' : ($vn <= 10 ? 'pos-p1' : ($vn <= 20 ? 'pos-p2' : 'pos-low'));
                                                        @endphp
                                                        <td class="{{ $vCls }}">{{ $v !== '' ? $v : '-' }}</td>
                                                    @endfor
                                                    <td style="font-weight:800;color:#0f172a;">{{ $an['lastLabel'] }}</td>
                                                    <td><span class="t-badge {{ $tCls }}">{{ $an['trend'] }}</span></td>
                                                    <td
                                                        style="color:{{ $an['kwStatus'] === 'Aktif' ? '#15803d' : '#64748b' }};font-weight:700;">
                                                        {{ $an['kwStatus'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <div style="padding:28px;text-align:center;color:#64748b;font-size:0.82rem;">Belum ada
                                        keyword yang ditambahkan.</div>
                                @endif

                                <div class="matrix-legend">
                                    <div><strong>Posisi:</strong> 1-10 = Page 1 &bull; 11-20 = Page 2, dst &bull; &gt;100 =
                                        Dalam proses optimasi</div>
                                    <div><strong>Status:</strong> Aktif (Optimasi berjalan) &bull; Non Aktif (Perubahan
                                        keyword)</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- SLIDE 3: PROGRESS KEYWORD GOOGLE (RANKED LIST) --}}
                    <section class="pdf-slide">
                        <div class="slide-topbar">
                            <h2>Progress Keyword Google</h2>
                            <div style="font-size:0.78rem;font-weight:700;opacity:0.94;">Posisi Terkini per
                                {{ $todayLabel }}</div>
                        </div>
                        <div class="slide-body spacious">
                            @if(count($kws))
                                <div class="ranked-list-wrap {{ count($kws) > 9 ? 'two-col' : '' }}">
                                    @foreach($kws as $idx => $kw)
                                        @php $an = $analyzed[$idx]; @endphp
                                        <div class="ranked-item">
                                            <strong>{{ $idx + 1 }}. {{ $kw['keyword'] ?? '-' }}</strong>
                                            <span class="ranked-pos {{ $an['isPage1'] ? 'is-p1' : '' }}">&rarr;
                                                {{ $an['pageText'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="color:#6b7280;font-size:0.95rem;">Belum ada keyword yang terdaftar untuk laporan
                                    ini.</div>
                            @endif
                        </div>
                    </section>
                @elseif($mode === 'social')
                    @php
                        $scItems = is_array($trackerData['contents'] ?? null) ? $trackerData['contents'] : [];
                        $scPub = count(array_filter($scItems, fn ($c) => ($c['status'] ?? '') === 'Published'));
                        $scReady = count(array_filter($scItems, fn ($c) => ($c['status'] ?? '') === 'Siap Tayang'));
                        $scViews = array_sum(array_map(fn ($c) => (int) ($c['metrics']['views'] ?? 0), $scItems));
                        $scLikes = array_sum(array_map(fn ($c) => (int) ($c['metrics']['likes'] ?? 0), $scItems));
                        $scQuota = (int) ($trackerData['target_quota'] ?? 12);
                    @endphp
                    <section class="pdf-slide">
                        <div class="slide-topbar">
                            <h2>Progress Konten &amp; Social Media</h2>
                            <div style="font-size:0.78rem;font-weight:700;opacity:0.94;">{{ $client->company_name }} &bull; Kuota {{ count($scItems) }}/{{ $scQuota }}</div>
                        </div>
                        <div class="slide-body">
                            <div class="matrix-card">
                                <div class="matrix-header">
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div class="brand-pill" style="padding:7px 14px;box-shadow:none;">
                                            <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital" style="height:18px;">
                                        </div>
                                        <div>
                                            <div style="font-size:0.86rem;font-weight:800;color:#0f172a;">Content Calendar &amp; Performance</div>
                                            <div style="font-size:0.64rem;color:#64748b;">{{ $client->company_name }} &bull; {{ $service['type'] ?? 'Social Media' }}</div>
                                        </div>
                                    </div>
                                    <div style="text-align:right;font-size:0.64rem;color:#64748b;">
                                        <div>Progress: <strong style="color:#15803d;">{{ $progressPct }}%</strong></div>
                                        <div>Update: <strong style="color:#0f172a;">{{ $todayLabel }}</strong></div>
                                    </div>
                                </div>

                                <div class="matrix-kpi-strip" style="grid-template-columns:repeat(5,1fr);">
                                    <div class="mkpi"><div class="mkpi-l">Total Konten</div><div class="mkpi-v">{{ count($scItems) }}</div></div>
                                    <div class="mkpi"><div class="mkpi-l">Published</div><div class="mkpi-v" style="color:#15803d;">{{ $scPub }}</div></div>
                                    <div class="mkpi"><div class="mkpi-l">Siap Tayang</div><div class="mkpi-v" style="color:#0284c7;">{{ $scReady }}</div></div>
                                    <div class="mkpi"><div class="mkpi-l">Total Views</div><div class="mkpi-v">{{ number_format($scViews) }}</div></div>
                                    <div class="mkpi"><div class="mkpi-l">Total Likes</div><div class="mkpi-v">{{ number_format($scLikes) }}</div></div>
                                </div>

                                <table class="matrix-tbl">
                                    <thead>
                                        <tr>
                                            <th style="width:28px;">No</th>
                                            <th style="text-align:left;">Judul / Hook Konten</th>
                                            <th>Platform</th>
                                            <th>Pillar</th>
                                            <th>Tgl Tayang</th>
                                            <th>Status</th>
                                            <th>Views / Likes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse(array_slice($scItems, 0, 12) as $si => $sc)
                                            <tr>
                                                <td>{{ $si + 1 }}</td>
                                                <td class="kw-cell">{{ \Illuminate\Support\Str::limit($sc['title'] ?? '-', 44) }}</td>
                                                <td>{{ $sc['platform'] ?? '-' }}</td>
                                                <td>{{ $sc['pillar'] ?? '-' }}</td>
                                                <td>{{ $sc['publish_date'] ?? '-' }}</td>
                                                <td style="font-weight:700;color:{{ ($sc['status'] ?? '') === 'Published' ? '#15803d' : '#334155' }};">{{ $sc['status'] ?? 'Ide' }}</td>
                                                <td>{{ number_format((int) ($sc['metrics']['views'] ?? 0)) }} / {{ number_format((int) ($sc['metrics']['likes'] ?? 0)) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" style="text-align:center;color:#64748b;padding:14px;">Belum ada konten di kalender.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                @else
                    {{-- NON-SEO SLIDES (Web / Social / Checklist) --}}
                    <section class="pdf-slide">
                        <div class="slide-topbar">
                            <h2>Progress {{ $service['type'] ?? 'Layanan' }}</h2>
                            <div style="font-size:0.78rem;font-weight:700;opacity:0.92;">Progress Keseluruhan:
                                {{ $progressPct }}%</div>
                        </div>
                        <div class="slide-body" style="justify-content:flex-start;padding-top:28px;">
                            <div class="nonseo-grid">
                                @foreach(array_slice($trackerData['groups'] ?? [], 0, 4) as $g)
                                    <div class="nonseo-card">
                                        <div style="font-size:0.84rem;font-weight:800;margin-bottom:8px;color:#111318;">
                                            {{ $g['title'] ?? 'Checklist' }}</div>
                                        @foreach(array_slice($g['items'] ?? [], 0, 6) as $it)
                                            <div
                                                style="font-size:0.74rem;margin-bottom:4px;display:flex;align-items:center;gap:6px;">
                                                <i class="fa-solid {{ !empty($it['done']) ? 'fa-circle-check' : 'fa-regular fa-circle' }}"
                                                    style="color:{{ !empty($it['done']) ? '#16a34a' : '#9ca3af' }};"></i>
                                                <span>{{ $it['label'] ?? '' }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

                {{-- SLIDE 4: ACTION PLAN --}}
                <section class="pdf-slide">
                    <div class="slide-topbar">
                        <h2>Action plan</h2>
                        <div class="brand-pill" style="padding:7px 16px;box-shadow:none;">
                            <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital" style="height:20px;">
                        </div>
                    </div>
                    <div class="slide-body spacious">
                        <div id="apSlideList" class="ap-slide-list"></div>
                    </div>
                </section>

                {{-- SLIDE 5: THANK YOU --}}
                <section class="pdf-slide slide-green">
                    <svg class="slide-green-svg-bg" viewBox="0 0 1122 631" preserveAspectRatio="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <rect width="1122" height="631" fill="url(#glow1)" />
                        <circle cx="990" cy="110" r="175" fill="rgba(255,255,255,0.07)" />
                        <circle cx="920" cy="540" r="220" fill="rgba(255,255,255,0.06)" />
                        <g stroke="rgba(255,255,255,0.14)" stroke-width="1">
                            <line x1="0" y1="510" x2="1122" y2="510" />
                            <line x1="0" y1="550" x2="1122" y2="550" />
                            <line x1="0" y1="590" x2="1122" y2="590" />
                            <line x1="180" y1="440" x2="40" y2="631" />
                            <line x1="360" y1="440" x2="270" y2="631" />
                            <line x1="540" y1="440" x2="510" y2="631" />
                            <line x1="720" y1="440" x2="760" y2="631" />
                            <line x1="900" y1="440" x2="1020" y2="631" />
                        </g>
                    </svg>

                    <div class="cover-layout">
                        <div class="cover-left">
                            <div style="font-size:0.84rem;font-weight:700;opacity:0.9;">{{ $client->company_name }}
                                &bull; {{ $cleanDomain }}</div>

                            <div>
                                <div class="ty-heading">Thank You</div>
                                <div
                                    style="font-size:1.05rem;font-weight:500;color:rgba(255,255,255,0.92);margin-top:12px;max-width:480px;line-height:1.55;">
                                    Terima kasih atas kepercayaan Anda. Kami terus memantau dan mengoptimalkan performa
                                    website agar pertumbuhan bisnis tetap konsisten.
                                </div>
                                <div class="brand-pill" style="margin-top:24px;">
                                    <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital">
                                </div>
                            </div>

                            <div style="font-size:0.76rem;font-weight:600;opacity:0.86;">Reported {{ $todayLabel }}
                            </div>
                        </div>

                        <div class="cover-glass-card">
                            <div class="cgc-head">
                                <span class="cgc-tag">Next Milestone</span>
                                <i class="fa-solid fa-circle-check" style="font-size:1.1rem;color:#ffffff;"></i>
                            </div>
                            <div style="font-size:1.15rem;font-weight:800;margin-bottom:14px;line-height:1.35;">
                                Fokus Optimasi Periode Berikutnya
                            </div>
                            <div
                                style="display:flex;flex-direction:column;gap:10px;font-size:0.8rem;font-weight:600;opacity:0.94;">
                                <div style="display:flex;align-items:center;gap:9px;">
                                    <i class="fa-solid fa-arrow-trend-up"></i>
                                    <span>Menjaga stabilitas ranking Page 1 Google</span>
                                </div>
                                <div style="display:flex;align-items:center;gap:9px;">
                                    <i class="fa-solid fa-magnifying-glass-chart"></i>
                                    <span>Mendorong keyword potensial naik ke Top 10</span>
                                </div>
                                <div style="display:flex;align-items:center;gap:9px;">
                                    <i class="fa-solid fa-bolt"></i>
                                    <span>Penguatan kualitas konten &amp; otoritas domain</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        const SUGGESTED_PLANS = @json($suggestedPlans);
        let actionPlans = [...SUGGESTED_PLANS];
        const WA_NUMBER = @json($waRaw);

        function escHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function renderActionPlanEditor() {
            const list = document.getElementById('apEditorList');
            if (!list) return;
            list.innerHTML = actionPlans.map((txt, idx) => `
        <div class="ap-item-row">
            <div class="ap-num">${idx + 1}</div>
            <textarea class="ap-textarea" oninput="updateActionPlanItem(${idx}, this.value)">${escHtml(txt)}</textarea>
            <button type="button" class="btn-icon-del" onclick="removeActionPlanRow(${idx})" title="Hapus poin">
                <i class="fa-solid fa-trash-can" style="font-size:0.7rem;"></i>
            </button>
        </div>
    `).join('');
            renderActionPlanSlide();
        }

        function renderActionPlanSlide() {
            const container = document.getElementById('apSlideList');
            if (!container) return;
            const valid = actionPlans.map(s => s.trim()).filter(Boolean);
            if (!valid.length) {
                container.innerHTML = '<div style="color:#6b7280;font-size:0.95rem;">Belum ada Action Plan.</div>';
                return;
            }
            container.innerHTML = valid.map((txt, idx) => `
        <div class="ap-slide-item">
            <div class="ap-slide-num">${idx + 1}</div>
            <div>${escHtml(txt)}</div>
        </div>
    `).join('');
        }

        function updateActionPlanItem(idx, val) {
            actionPlans[idx] = val;
            renderActionPlanSlide();
        }

        function addActionPlanRow() {
            actionPlans.push('');
            renderActionPlanEditor();
        }

        function removeActionPlanRow(idx) {
            actionPlans.splice(idx, 1);
            renderActionPlanEditor();
        }

        function resetActionPlans() {
            actionPlans = [...SUGGESTED_PLANS];
            renderActionPlanEditor();
        }

        function syncCoverMeta() {
            const period = document.getElementById('inpPeriod').value.trim();
            const domain = document.getElementById('inpDomain').value.trim();
            document.getElementById('coverPeriodText').textContent = period || '-';
            document.getElementById('coverDomainText').textContent = domain || '-';
        }

        function updateWaLink() {
            const text = document.getElementById('waTemplateInput').value;
            const btn = document.getElementById('btnSendWa');
            if (btn) {
                btn.href = 'https://wa.me/' + encodeURIComponent(WA_NUMBER) + '?text=' + encodeURIComponent(text);
            }
        }

        function copyWaTemplate() {
            const text = document.getElementById('waTemplateInput').value;
            navigator.clipboard.writeText(text).then(() => {
                const btn = document.getElementById('btnCopyWa');
                const old = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check" style="color:#80ed99;"></i> Tersalin!';
                setTimeout(() => { btn.innerHTML = old; }, 1800);
            });
        }

        async function generatePdfReport() {
            const btn = document.getElementById('btnDownloadPdf');
            const badge = document.getElementById('pdfSizeBadge');
            const slides = Array.from(document.querySelectorAll('#pdfReportRoot .pdf-slide'));
            if (!slides.length || typeof html2canvas === 'undefined' || typeof window.jspdf === 'undefined') {
                alert('Library PDF masih dimuat atau terblokir. Silakan refresh halaman lalu coba lagi.');
                return;
            }
            btn.disabled = true;
            const oldHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses PDF...';

            const reportTitlePrefix = @json($mode === 'seo' ? 'SEO Monthly Report' : (($service['type'] ?? 'Service') . ' Monthly Report'));
            const rawCompany = @json(trim((string) $client->company_name));
            const safeCompany = rawCompany.replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim();
            const rawPeriod = (document.getElementById('inpPeriod')?.value || '').trim();
            const cleanPeriod = rawPeriod.replace(/^\d{1,2}\s*[-–]\s*\d{1,2}\s+/, '').replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim() || @json(($idMonths[(int) $now->month] ?? $now->format('F')) . ' ' . $now->year);
            const filename = `${reportTitlePrefix} - ${cleanPeriod} (${safeCompany}).pdf`;

            try {
                const { jsPDF } = window.jspdf;
                const pdf = new jsPDF({ unit: 'mm', format: [297, 167], orientation: 'landscape', compress: true });

                for (let i = 0; i < slides.length; i++) {
                    const slide = slides[i];
                    const canvas = await html2canvas(slide, {
                        scale: 1.5,
                        useCORS: true,
                        logging: false,
                        backgroundColor: '#ffffff',
                        width: 1122,
                        height: 631,
                        windowWidth: 1122,
                        windowHeight: 631,
                        scrollX: 0,
                        scrollY: 0,
                        onclone: (clonedDoc) => {
                            const scroller = clonedDoc.querySelector('.preview-scroller');
                            if (scroller) { scroller.style.overflow = 'visible'; scroller.style.padding = '0'; }
                            const root = clonedDoc.getElementById('pdfReportRoot');
                            if (root) { root.style.margin = '0'; root.style.gap = '0'; }
                            clonedDoc.querySelectorAll('.pdf-slide').forEach(s => {
                                s.style.margin = '0';
                                s.style.boxShadow = 'none';
                            });
                        }
                    });
                    const imgData = canvas.toDataURL('image/jpeg', 0.86);
                    if (i > 0) pdf.addPage([297, 167], 'landscape');
                    pdf.addImage(imgData, 'JPEG', 0, 0, 297, 167, undefined, 'FAST');
                }

                const blob = pdf.output('blob');
                const kb = Math.round(blob.size / 1024);
                badge.style.display = 'inline-block';
                badge.textContent = kb >= 1024 ? `${(kb / 1024).toFixed(2)} MB` : `${kb} KB (< 2MB)`;

                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 4000);
            } catch (err) {
                alert('Gagal generate PDF otomatis, gunakan dialog Print -> Save as PDF.');
                window.print();
            } finally {
                btn.disabled = false;
                btn.innerHTML = oldHtml;
            }
        }

        document.getElementById('waTemplateInput').addEventListener('input', updateWaLink);
        renderActionPlanEditor();
    </script>
</body>

</html>