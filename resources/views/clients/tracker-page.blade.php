@extends('layouts.app')

@section('title', ($service['type'] ?? 'Service') . ' Tracker - ' . $client->company_name . ' | HVM Digital')

    @push('styles')
        <style>
            .tp-crumb {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
                margin-bottom: 14px;
                font-size: 0.76rem;
                color: var(--text-muted);
            }

            .tp-crumb a {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 6px 12px;
                border-radius: 999px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                color: var(--text);
                text-decoration: none;
                font-weight: 700;
                transition: 0.15s;
            }

            .tp-crumb a:hover {
                border-color: var(--lime-solid);
            }

            .tp-head-card {
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                border-radius: 22px;
                padding: 18px 20px;
                box-shadow: var(--card-shadow);
                margin-bottom: 14px;
            }

            .tp-head-top {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
                flex-wrap: wrap;
            }

            .tp-title {
                font-size: 1.25rem;
                font-weight: 800;
                color: var(--text);
                line-height: 1.2;
            }

            .tp-sub {
                font-size: 0.76rem;
                color: var(--text-muted);
                margin-top: 3px;
            }

            .tp-acts {
                display: flex;
                gap: 8px;
                align-items: center;
                flex-wrap: wrap;
            }

            .tp-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                padding: 9px 15px;
                border-radius: 999px;
                border: 1px solid var(--card-border);
                background: var(--pill-bg);
                color: var(--text);
                font-size: 0.76rem;
                font-weight: 700;
                text-decoration: none;
                cursor: pointer;
                font-family: inherit;
                transition: 0.16s;
                white-space: nowrap;
            }

            .tp-btn.prim {
                background: var(--lime-solid);
                color: var(--lime-ink);
                border-color: transparent;
                font-weight: 800;
            }

            .tp-btn.danger {
                background: rgba(248, 113, 113, 0.14);
                border-color: rgba(248, 113, 113, 0.35);
                color: #f87171;
            }

            html[data-theme="light"] .tp-btn.danger {
                background: #fee2e2;
                border-color: #fecaca;
                color: #991b1b;
            }

            .tp-svc-switch {
                display: flex;
                gap: 6px;
                overflow-x: auto;
                scrollbar-width: none;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid var(--divider);
            }

            .tp-svc-switch::-webkit-scrollbar {
                display: none;
            }

            .tp-svc-pill {
                padding: 6px 13px;
                border-radius: 999px;
                border: 1px solid var(--card-border);
                background: var(--pill-bg);
                color: var(--text-muted);
                font-size: 0.73rem;
                font-weight: 700;
                text-decoration: none;
                white-space: nowrap;
            }

            .tp-svc-pill.active {
                background: var(--lime-solid);
                color: var(--lime-ink);
                border-color: transparent;
                font-weight: 800;
            }

            .tp-prog-row {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-top: 12px;
            }

            .tp-prog-track {
                flex: 1;
                height: 8px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 999px;
                overflow: hidden;
            }

            .tp-prog-fill {
                height: 100%;

                width: {
                    {
                        $progressPct
                    }
                }

                %;
                background: var(--lime-solid);
                border-radius: 999px;
                transition: width 0.25s ease;
            }

            .tp-prog-pct {
                font-size: 0.82rem;
                font-weight: 800;
                color: var(--text);
                min-width: 44px;
                text-align: right;
            }

            .tp-canvas {
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                border-radius: 20px;
                padding: 18px;
                box-shadow: var(--card-shadow);
                margin-bottom: 14px;
            }

            .tp-sec-head {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                flex-wrap: wrap;
                margin-bottom: 12px;
            }

            .tp-sec-title {
                font-size: 0.88rem;
                font-weight: 800;
                color: var(--text);
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .tp-badge {
                padding: 2px 9px;
                border-radius: 999px;
                font-size: 0.68rem;
                font-weight: 800;
                background: rgba(161, 255, 90, 0.16);
                color: #a1ff5a;
            }

            html[data-theme="light"] .tp-badge {
                background: #ecfccb;
                color: #365314;
                border: 1px solid #bef264;
            }

            /* MODERN SPREADSHEET TABLE */
            .sheet-wrap {
                overflow-x: auto;
                border: 1px solid var(--card-border);
                border-radius: 14px;
                background: var(--card-solid);
            }

            .sheet-tbl {
                width: 100%;
                border-collapse: collapse;
                min-width: 640px;
            }

            .sheet-tbl th {
                font-size: 0.64rem;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: var(--text-muted);
                background: var(--pill-bg);
                padding: 9px 10px;
                text-align: left;
                border-bottom: 1px solid var(--card-border);
            }

            .sheet-tbl td {
                padding: 6px 8px;
                border-bottom: 1px solid var(--divider);
                vertical-align: middle;
            }

            .sheet-tbl tr:last-child td {
                border-bottom: none;
            }

            .sheet-tbl tr:hover td {
                background: rgba(255, 255, 255, 0.02);
            }

            html[data-theme="light"] .sheet-tbl tr:hover td {
                background: rgba(0, 0, 0, 0.02);
            }

            .s-cell-inp {
                width: 100%;
                background: transparent;
                border: 1px solid transparent;
                border-radius: 8px;
                padding: 7px 9px;
                color: var(--text);
                font-size: 0.8rem;
                font-family: inherit;
                outline: none;
                transition: 0.15s;
            }

            .s-cell-inp:focus {
                background: var(--input-bg);
                border-color: var(--lime-solid);
            }

            select.s-cell-inp {
                background: var(--pill-bg);
                border-color: var(--card-border);
            }

            /* SEO 9-KPI STRIP & B1-B12 MATRIX (MINIMALIST MONOCHROME + SVG) */
            .seo-kpi-strip {
                display: grid;
                grid-template-columns: repeat(9, minmax(0, 1fr));
                gap: 8px;
                margin-bottom: 14px;
            }

            .seo-kpi-box {
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 14px;
                padding: 10px 10px;
                min-width: 0;
                display: flex;
                flex-direction: column;
                gap: 5px;
                transition: border-color 0.15s;
            }

            .seo-kpi-box:hover {
                border-color: var(--card-border-h);
            }

            .seo-kpi-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 4px;
            }

            .seo-kpi-lbl {
                font-size: 0.6rem;
                font-weight: 700;
                text-transform: uppercase;
                color: var(--text-muted);
                letter-spacing: 0.35px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .seo-kpi-ico {
                width: 14px;
                height: 14px;
                flex-shrink: 0;
                color: var(--text-muted);
                opacity: 0.85;
            }

            .seo-kpi-val {
                font-size: 1.15rem;
                font-weight: 800;
                color: var(--text);
                line-height: 1.1;
                font-variant-numeric: tabular-nums;
            }

            .seo-kpi-box.is-lime .seo-kpi-ico {
                color: var(--lime-solid);
                opacity: 1;
            }

            html[data-theme="light"] .seo-kpi-box.is-lime .seo-kpi-ico {
                color: #4d7c0f;
            }

            .seo-kpi-box.is-warn .seo-kpi-ico {
                color: #f87171;
                opacity: 1;
            }

            .sheet-sticky-kw {
                position: sticky;
                left: 0;
                z-index: 2;
                background: var(--card-solid);
                min-width: 190px;
                max-width: 240px;
                border-right: 1px solid var(--card-border);
            }

            .sheet-tbl th.sheet-sticky-kw {
                background: var(--pill-bg);
                z-index: 3;
            }

            .m-num-inp {
                width: 48px;
                text-align: center;
                padding: 6px 4px;
                font-size: 0.76rem;
                font-weight: 700;
                border-radius: 8px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                color: var(--text);
                font-family: inherit;
                outline: none;
            }

            .m-num-inp:focus {
                border-color: var(--lime-solid);
                background: var(--input-bg);
            }

            .m-col-active {
                background: rgba(161, 255, 90, 0.08) !important;
            }

            .trend-pill {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 3px 9px;
                border-radius: 999px;
                font-size: 0.68rem;
                font-weight: 800;
                white-space: nowrap;
            }

            .tr-naik {
                background: rgba(34, 197, 94, 0.16);
                color: #4ade80;
            }

            .tr-stabil {
                background: rgba(56, 189, 248, 0.16);
                color: #38bdf8;
            }

            .tr-drop,
            .tr-deindex {
                background: rgba(248, 113, 113, 0.16);
                color: #f87171;
            }

            .tr-stagnan {
                background: rgba(245, 158, 11, 0.16);
                color: #fbbf24;
            }

            .tr-proses {
                background: var(--pill-bg);
                color: var(--text-muted);
            }

            html[data-theme="light"] .tr-naik {
                background: #dcfce7;
                color: #15803d;
            }

            html[data-theme="light"] .tr-stabil {
                background: #e0f2fe;
                color: #0369a1;
            }

            html[data-theme="light"] .tr-drop,
            html[data-theme="light"] .tr-deindex {
                background: #fee2e2;
                color: #b91c1c;
            }

            html[data-theme="light"] .tr-stagnan {
                background: #fef3c7;
                color: #b45309;
            }

            .seo-legend-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid var(--divider);
                font-size: 0.73rem;
                color: var(--text-muted);
            }

            @media (max-width:1100px) {
                .seo-kpi-strip {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                }
            }

            @media (max-width:768px) {
                .seo-kpi-strip {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                    gap: 6px;
                }

                .seo-kpi-val {
                    font-size: 0.96rem;
                }

                .sheet-sticky-kw {
                    min-width: 145px;
                    max-width: 170px;
                }

                .seo-legend-grid {
                    grid-template-columns: 1fr;
                    gap: 8px;
                }
            }

            /* MONTH TIMELINE PILLS */
            .m-pills-bar {
                display: flex;
                align-items: center;
                gap: 6px;
                overflow-x: auto;
                scrollbar-width: none;
                padding-bottom: 10px;
                margin-bottom: 14px;
                border-bottom: 1px solid var(--divider);
            }

            .m-pills-bar::-webkit-scrollbar {
                display: none;
            }

            .m-pill-wrap {
                display: inline-flex;
                align-items: center;
                border-radius: 999px;
                border: 1px solid var(--card-border);
                background: var(--pill-bg);
                overflow: hidden;
                flex-shrink: 0;
            }

            .m-pill-wrap.active {
                background: var(--lime-solid);
                border-color: transparent;
            }

            .m-pill-btn {
                border: none;
                background: transparent;
                color: var(--text-muted);
                padding: 7px 12px;
                font-size: 0.73rem;
                font-weight: 700;
                cursor: pointer;
                font-family: inherit;
                white-space: nowrap;
            }

            .m-pill-wrap.active .m-pill-btn {
                color: var(--lime-ink);
                font-weight: 800;
            }

            .m-pill-del {
                border: none;
                background: transparent;
                color: #f87171;
                padding: 6px 9px 6px 2px;
                font-size: 0.76rem;
                font-weight: 800;
                cursor: pointer;
            }

            .m-pill-wrap.active .m-pill-del {
                color: #991b1b;
            }

            .chk-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
                gap: 8px;
                margin-bottom: 14px;
            }

            .chk-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 10px 12px;
                border-radius: 12px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                cursor: pointer;
                transition: 0.15s;
            }

            .chk-item:hover {
                border-color: var(--lime-solid);
            }

            .chk-item label {
                display: flex;
                align-items: center;
                gap: 9px;
                font-size: 0.78rem;
                font-weight: 600;
                color: var(--text);
                cursor: pointer;
                flex: 1;
                min-width: 0;
            }

            .chk-item input[type="checkbox"] {
                accent-color: #b8f83b;
                width: 16px;
                height: 16px;
                flex-shrink: 0;
            }

            .web-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .f-inp {
                width: 100%;
                background: var(--input-bg);
                border: 1px solid var(--input-border);
                border-radius: 11px;
                padding: 9px 12px;
                color: var(--text);
                font-size: 0.82rem;
                font-family: inherit;
                outline: none;
            }

            .ps-num-inp {
                text-align: center;
                font-weight: 700;
                -moz-appearance: textfield;
            }

            .ps-num-inp::-webkit-outer-spin-button,
            .ps-num-inp::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .ps-meta-bar {
                grid-column: 1 / -1;
                padding: 12px 14px;
                border-radius: 14px;
                border: 1px solid var(--card-border);
                background: rgba(255, 255, 255, 0.02);
            }

            .ps-meta-grid {
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr));
                gap: 10px;
            }

            @media (max-width: 768px) {
                .ps-meta-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            .f-lbl {
                font-size: 0.65rem;
                font-weight: 800;
                text-transform: uppercase;
                color: var(--text-muted);
                margin-bottom: 4px;
                display: block;
            }

            .tp-inp-group {
                display: flex;
                align-items: center;
                gap: 6px;
                min-width: 0;
            }

            .tp-inp-group .f-inp {
                flex: 1;
                min-width: 0;
            }

            .tp-ico-btn {
                width: 36px;
                height: 36px;
                flex-shrink: 0;
                border-radius: 10px;
                border: 1px solid var(--card-border);
                background: var(--pill-bg);
                color: var(--text);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                text-decoration: none;
                transition: border-color 0.15s, background 0.15s, color 0.15s, transform 0.15s;
            }

            .tp-ico-btn:hover {
                border-color: var(--lime-solid);
                background: var(--lime-solid);
                color: var(--lime-ink);
                transform: translateY(-1px);
            }

            .tp-ico-btn svg {
                width: 15px;
                height: 15px;
            }

            /* Social Media Content Calendar */
            .sc-kpi-6 {
                grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
                margin-bottom: 14px;
            }

            .sc-toolbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                flex-wrap: wrap;
                margin-bottom: 12px;
            }

            .sc-view-pills {
                display: inline-flex;
                gap: 4px;
                padding: 3px;
                border-radius: 12px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
            }

            .sc-vbtn {
                padding: 6px 12px;
                border-radius: 9px;
                border: none;
                background: transparent;
                color: var(--text-muted);
                font-size: 0.74rem;
                font-weight: 700;
                cursor: pointer;
                font-family: inherit;
            }

            .sc-vbtn.active {
                background: var(--lime-solid);
                color: var(--lime-ink);
                font-weight: 800;
            }

            .sc-filters {
                display: flex;
                gap: 6px;
                flex-wrap: wrap;
                align-items: center;
                margin-bottom: 12px;
            }

            .sc-filters .f-inp {
                width: auto;
                min-width: 130px;
                padding: 7px 10px;
                font-size: 0.74rem;
            }

            .sc-cal-wrap {
                overflow-x: auto;
            }

            .sc-cal-grid {
                display: grid;
                grid-template-columns: repeat(7, minmax(125px, 1fr));
                gap: 6px;
                min-width: 780px;
            }

            .sc-dow {
                text-align: center;
                font-size: 0.66rem;
                font-weight: 800;
                text-transform: uppercase;
                color: var(--text-muted);
                padding: 6px 4px;
            }

            .sc-day {
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 12px;
                min-height: 112px;
                padding: 6px;
                display: flex;
                flex-direction: column;
                gap: 5px;
                transition: border-color 0.15s, background 0.15s;
            }

            .sc-day.is-today {
                border-color: var(--lime-solid);
            }

            .sc-day.is-holiday {
                background: rgba(239, 68, 68, 0.06);
                border-color: rgba(239, 68, 68, 0.3);
            }

            .sc-day.is-cuti {
                background: rgba(245, 158, 11, 0.06);
                border-color: rgba(245, 158, 11, 0.3);
            }

            .sc-day.drag-over {
                border-color: var(--lime-solid);
                background: rgba(161, 255, 90, 0.08);
            }

            .sc-day-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                font-size: 0.72rem;
                font-weight: 800;
                color: var(--text);
            }

            .sc-hol-tag {
                font-size: 0.58rem;
                font-weight: 700;
                padding: 2px 6px;
                border-radius: 6px;
                background: rgba(239, 68, 68, 0.16);
                color: #f87171;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .sc-hol-tag.cuti {
                background: rgba(245, 158, 11, 0.16);
                color: #fbbf24;
            }

            html[data-theme="light"] .sc-hol-tag {
                background: #fee2e2;
                color: #dc2626;
            }

            html[data-theme="light"] .sc-hol-tag.cuti {
                background: #fef3c7;
                color: #b45309;
            }

            .sc-day-add {
                width: 20px;
                height: 20px;
                border-radius: 6px;
                border: 1px solid var(--card-border);
                background: var(--card-bg);
                color: var(--text-muted);
                font-size: 0.7rem;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .sc-day-add:hover {
                border-color: var(--lime-solid);
                color: var(--lime-solid);
            }

            .sc-chip {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                gap: 3px;
                padding: 8px 9px;
                border-radius: 10px;
                background: var(--card-solid);
                border: 1px solid var(--card-border);
                cursor: pointer;
                font-size: 0.72rem;
                transition: transform 0.12s, border-color 0.12s, box-shadow 0.12s;
            }

            .sc-chip:hover {
                border-color: var(--lime-solid);
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            }

            .sc-chip-t {
                font-weight: 700;
                color: var(--text);
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                line-height: 1.3;
            }

            .sc-chip-p {
                font-size: 0.65rem;
                color: var(--text-muted);
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 100%;
            }

            .sc-chip-fmt {
                display: inline-block;
                margin-top: 2px;
                padding: 2px 7px;
                border-radius: 6px;
                font-size: 0.6rem;
                font-weight: 700;
                background: var(--pill-bg);
                color: var(--text-soft);
                border: 1px solid var(--card-border);
            }

            .sc-chip-fmt.is-video {
                background: rgba(239, 68, 68, 0.12);
                color: #f87171;
                border-color: rgba(239, 68, 68, 0.22);
            }

            .sc-chip-fmt.is-carousel {
                background: rgba(168, 85, 247, 0.12);
                color: #c084fc;
                border-color: rgba(168, 85, 247, 0.22);
            }

            .sc-chip-fmt.is-story {
                background: rgba(234, 179, 8, 0.12);
                color: #fbbf24;
                border-color: rgba(234, 179, 8, 0.22);
            }

            html[data-theme="light"] .sc-chip-fmt.is-video {
                background: #fef2f2;
                color: #b91c1c;
                border-color: #fecaca;
            }

            html[data-theme="light"] .sc-chip-fmt.is-carousel {
                background: #faf5ff;
                color: #7e22ce;
                border-color: #e9d5ff;
            }

            html[data-theme="light"] .sc-chip-fmt.is-story {
                background: #fefce8;
                color: #a16207;
                border-color: #fef08a;
            }

            .sc-badge {
                display: inline-flex;
                align-items: center;
                padding: 2px 8px;
                border-radius: 999px;
                font-size: 0.66rem;
                font-weight: 800;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                color: var(--text);
            }

            .sc-badge.pub {
                background: rgba(34, 197, 94, 0.15);
                border-color: rgba(34, 197, 94, 0.35);
                color: #4ade80;
            }

            html[data-theme="light"] .sc-badge.pub {
                background: #dcfce7;
                border-color: #bbf7d0;
                color: #15803d;
            }

            .sc-badge.rev {
                background: rgba(248, 113, 113, 0.15);
                border-color: rgba(248, 113, 113, 0.35);
                color: #f87171;
            }

            .sc-badge.ready {
                background: rgba(56, 189, 248, 0.15);
                border-color: rgba(56, 189, 248, 0.35);
                color: #38bdf8;
            }

            @media (max-width:1024px) {
                .sc-kpi-6 {
                    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                }
            }

            @media (max-width:768px) {
                .sc-kpi-6 {
                    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                }

                .sc-filters .f-inp {
                    flex: 1;
                    min-width: 110px;
                }

                .sc-week-grid {
                    grid-template-columns: 1fr !important;
                }
            }

            .toast-msg {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 100001;
                background: #17181e;
                color: #fff;
                padding: 12px 18px;
                border-radius: 14px;
                font-size: 0.82rem;
                font-weight: 700;
                display: none;
                align-items: center;
                gap: 8px;
                border: 1px solid rgba(184, 248, 59, 0.4);
                box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
            }

            @media (max-width:768px) {
                .tp-head-card,
                .tp-canvas {
                    padding: 14px;
                    border-radius: 18px;
                }

                .tp-title {
                    font-size: 1.05rem;
                }

                .tp-acts {
                    width: 100%;
                }

                .tp-acts .tp-btn {
                    flex: 1;
                    padding: 8px 10px;
                    font-size: 0.73rem;
                }

                .web-grid {
                    grid-template-columns: 1fr;
                }

                .chk-grid {
                    grid-template-columns: 1fr;
                }
            }

            /* History Log Modal */
            .tp-hist-backdrop {
                position: fixed;
                inset: 0;
                z-index: 9990;
                background: rgba(0, 0, 0, 0.65);
                backdrop-filter: blur(6px);
                display: none;
                align-items: center;
                justify-content: center;
                padding: 14px;
            }

            .tp-hist-backdrop.open {
                display: flex;
            }

            .tp-hist-modal {
                width: 100%;
                max-width: 460px;
                max-height: 82vh;
                display: flex;
                flex-direction: column;
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                border-radius: 20px;
                padding: 18px;
                color: var(--text);
                box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
            }

            .tp-hist-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding-bottom: 10px;
                margin-bottom: 12px;
                border-bottom: 1px solid var(--divider);
            }

            .tp-hist-list {
                overflow-y: auto;
                display: flex;
                flex-direction: column;
                gap: 8px;
                padding-right: 2px;
            }

            .tp-hist-item {
                display: flex;
                align-items: center;
                gap: 11px;
                padding: 10px 12px;
                border-radius: 14px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
            }

            .tp-hist-ava {
                width: 34px;
                height: 34px;
                border-radius: 50%;
                object-fit: cover;
                border: 1px solid var(--card-border);
                flex-shrink: 0;
            }

            .tp-hist-init {
                width: 34px;
                height: 34px;
                border-radius: 50%;
                background: var(--lime-solid);
                color: var(--lime-ink);
                font-size: 0.78rem;
                font-weight: 800;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .tp-hist-meta {
                min-width: 0;
                flex: 1;
            }

            .tp-hist-actor {
                font-size: 0.8rem;
                font-weight: 800;
                color: var(--text);
            }

            .tp-hist-act {
                font-size: 0.72rem;
                color: var(--text-muted);
                margin-top: 2px;
            }

            .tp-hist-time {
                font-size: 0.66rem;
                font-weight: 700;
                color: var(--text-muted);
                white-space: nowrap;
            }
        </style>
    @endpush

    @section('content')
            <div class="tp-crumb">
                <a href="{{ route('clients.index') }}"><i class="fa-solid fa-users"></i> Clients</a>
                <span>/</span>
                <a href="{{ route('clients.detail', $client->client_id) }}">{{ $client->company_name }}</a>
                <span>/</span>
                <span>{{ $service['type'] ?? 'Tracker' }}</span>
            </div>

            <div class="tp-head-card">
                <div class="tp-head-top">
                    <div style="min-width:0;">
                        <div class="tp-title">{{ $service['type'] ?? 'Service' }} Tracker &mdash; {{ $client->company_name
                            }}</div>
                        <div class="tp-sub">
                            Periode: {{ $service['start'] ?? '-' }} s/d {{ $service['end'] ?? '-' }}
                            <span id="tpMetaStatus">&bull;
                                {{ $updatedBy ? "Terakhir disimpan oleh {$updatedBy}" : 'Belum pernah disimpan' }}</span>
                        </div>
                    </div>
                    <div class="tp-acts">
                        <button type="button" class="tp-btn" onclick="openHistoryModal()" title="Riwayat Perubahan">
                            <i class="fa-solid fa-clock-rotate-left"></i> Histori
                        </button>
                        <a href="{{ route('clients.tracker.report', [$client->client_id, $serviceId]) }}" target="_blank"
                            class="tp-btn">
                            <i class="fa-solid fa-file-arrow-down"></i> Download Report
                        </a>
                        <button type="button" class="tp-btn" onclick="openPublicLinkModal()"
                            title="Link Report Publik Klien">
                            <i class="fa-solid fa-share-nodes"></i> Share Report
                        </button>
                        <button type="button" id="tpSaveBtn" class="tp-btn prim" onclick="saveTrackerPage()">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Progress
                        </button>
                    </div>
                </div>

                <div class="tp-prog-row">
                    <div class="tp-prog-track">
                        <div class="tp-prog-fill" id="tpProgFill"></div>
                    </div>
                    <div class="tp-prog-pct" id="tpProgPct">{{ $progressPct }}%</div>
                </div>

                @php
                                    $tpSwitchItems = [];
                    $tpSocialIdx = null;
                    foreach ($allServices as $as) {
                        $asId = (string) ($as['id'] ?? '');
                        $asType = (string) ($as['type'] ?? 'Service');
                        $asLow = strtolower($asType);
                        $isSoc = str_contains($asLow, 'social') || str_contains($asLow, 'content') || str_contains(
                            $asLow,
                            'sosmed'
                        );
                        if ($isSoc) {
                            if ($tpSocialIdx === null) {
                                $tpSocialIdx = count($tpSwitchItems);
                                $tpSwitchItems[] = [
                                    'id' => $asId,
                                    'label' => $asType,
                                    'active' => ($mode === 'social'),
                                    'types' => [$asType],
                                ];
                            } else {
                                $tpSwitchItems[$tpSocialIdx]['types'][] = $asType;
                                $tpSwitchItems[$tpSocialIdx]['label'] = implode(
                                    ' & ',
                                    array_unique($tpSwitchItems[$tpSocialIdx]['types'])
                                );
                                if (str_contains($asLow, 'social') || str_contains($asLow, 'sosmed')) {
                                    $tpSwitchItems[$tpSocialIdx]['id'] = $asId;
                                }
                            }
                        } else {
                            $tpSwitchItems[] = [
                                'id' => $asId,
                                'label' => $asType,
                                'active' => ($asId === $serviceId),
                            ];
                        }
                    }
                @endphp
                @if(count($tpSwitchItems) > 1)
                    <div class="tp-svc-switch">
                        @foreach($tpSwitchItems as $sw)
                            <a href="{{ route('clients.tracker.page', [$client->client_id, $sw['id']]) }}"
                                class="tp-svc-pill {{ $sw['active'] ? 'active' : '' }}">
                                {{ $sw['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div id="tpWorkspace"></div>
            <div class="toast-msg" id="tpToast"><i class="fa-solid fa-circle-check" style="color:#b8f83b;"></i> <span
                id="tpToastTxt">Tersimpan!</span></div>

            <div id="tpHistoryModal" class="tp-hist-backdrop" onclick="if(event.target===this) closeHistoryModal()">
                <div class="tp-hist-modal">
                    <div class="tp-hist-head">
                        <div style="font-size:0.92rem;font-weight:800;display:flex;align-items:center;gap:8px;">
                            <i class="fa-solid fa-clock-rotate-left" style="color:var(--lime-solid);"></i> Riwayat Edit
                            Tracker
                        </div>
                        <button type="button" class="tp-btn" style="padding:5px 10px;" onclick="closeHistoryModal()"><i
                            class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div id="tpHistoryList" class="tp-hist-list"></div>
                </div>
            </div>

            <!-- MODAL CONTENT PLANNER (SOCIAL MEDIA) -->
            <div class="tp-hist-backdrop" id="scContentModal" onclick="if(event.target===this) closeScModal()">
                <div class="tp-hist-modal" style="max-width:660px;width:95%;">
                    <div class="tp-hist-head">
                        <div class="tp-sec-title" style="font-size:0.96rem;" id="scModalTitle"><i
                            class="fa-solid fa-calendar-plus" style="color:var(--lime-solid);"></i> Detail Konten</div>
                        <button type="button" onclick="closeScModal()"
                            style="background:none;border:none;color:var(--text-muted);font-size:1.25rem;cursor:pointer;"><i
                                class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div style="overflow-y:auto;padding-right:4px;">
                        <input type="hidden" id="scId">
                        <div class="web-grid" style="gap:10px;">
                            <div style="grid-column:1/-1;">
                                <label class="f-lbl">Judul / Hook Utama</label>
                                <input type="text" id="scTitle" class="f-inp"
                                    placeholder="Contoh: 5 Kesalahan Pilih Supplier Filter...">
                            </div>
                            <div>
                                <label class="f-lbl">Platform &amp; Format</label>
                                <select id="scPlatform" class="f-inp">
                                    <option value="All Sosmed (Cross-Post)">All Sosmed (Cross-Post)</option>
                                    <option value="IG Reels">IG Reels</option>
                                    <option value="IG Feed">IG Feed</option>
                                    <option value="IG Carousel">IG Carousel</option>
                                    <option value="IG Story">IG Story</option>
                                    <option value="TikTok">TikTok</option>
                                    <option value="TikTok Carousel">TikTok Carousel</option>
                                    <option value="YouTube Shorts">YouTube Shorts</option>
                                    <option value="YouTube Video">YouTube Video</option>
                                    <option value="Facebook">Facebook</option>
                                    <option value="Threads">Threads</option>
                                    <option value="X / Twitter">X / Twitter</option>
                                    <option value="LinkedIn">LinkedIn</option>
                                    <option value="Pinterest">Pinterest</option>
                                    <option value="WhatsApp Channel">WhatsApp Channel</option>
                                    <option value="Google Business">Google Business</option>
                                </select>
                            </div>
                            <div>
                                <label class="f-lbl">Content Pillar</label>
                                <select id="scPillar" class="f-inp">
                                    <option value="Edukasi">Edukasi</option>
                                    <option value="Soft Selling">Soft Selling</option>
                                    <option value="Promo">Promo / Hard Selling</option>
                                    <option value="Testimoni">Testimoni / Case Study</option>
                                    <option value="Behind the Scene">Behind the Scene</option>
                                    <option value="Engagement">Engagement / Interaktif</option>
                                    <option value="Trend">Trend / Hiburan</option>
                                </select>
                            </div>
                            <div>
                                <label class="f-lbl">Status Produksi</label>
                                <select id="scStatus" class="f-inp">
                                    <option value="Ide">Ide</option>
                                    <option value="Script">Script / Brief</option>
                                    <option value="Produksi">Produksi / Desain</option>
                                    <option value="Revisi">Revisi</option>
                                    <option value="Siap Tayang">Siap Tayang</option>
                                    <option value="Published">Published</option>
                                </select>
                            </div>
                            <div>
                                <label class="f-lbl">PIC Produksi</label>
                                <select id="scPicSelect" class="f-inp" onchange="toggleScPicManual(this)">
                                    <option value="">-- Pilih PIC Tim --</option>
                                    @foreach(($teamsList ?? []) as $tm)
                                        <option value="{{ $tm->name }}">{{ $tm->name }}</option>
                                    @endforeach
                                    <option value="__manual__">+ Input Manual...</option>
                                </select>
                                <input type="text" id="scPic" class="f-inp" placeholder="Tulis nama PIC..."
                                    style="display:none;margin-top:6px;">
                            </div>
                            <div>
                                <label class="f-lbl">Tanggal Produksi</label>
                                <input type="date" id="scProdDate" class="f-inp">
                            </div>
                            <div>
                                <label class="f-lbl">Tanggal Tayang (Publish)</label>
                                <input type="date" id="scPubDate" class="f-inp">
                            </div>
                            <div style="grid-column:1/-1;">
                                <label class="f-lbl">Script / Konsep Visual / Storyboard</label>
                                <textarea id="scScript" class="f-inp" rows="3"
                                    placeholder="Scene 1: Hook... Scene 2: Masalah... CTA..."></textarea>
                            </div>
                            <div style="grid-column:1/-1;">
                                <div
                                    style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                    <label class="f-lbl" style="margin:0;">Caption &amp; Hashtag</label>
                                    <button type="button" class="tp-btn" style="padding:3px 9px;font-size:0.66rem;"
                                        onclick="copyScCaption()"><i class="fa-regular fa-copy"></i> Copy Caption</button>
                                </div>
                                <textarea id="scCaption" class="f-inp" rows="3"
                                    placeholder="Tulis caption dan hashtag..."></textarea>
                            </div>
                            <div>
                                <label class="f-lbl">Link Desain / Drive / Canva</label>
                                <input type="text" id="scAssetUrl" class="f-inp"
                                    placeholder="https://drive.google.com/... / canva.com/...">
                            </div>
                            <div>
                                <label class="f-lbl">Lampiran File HVM Cloud</label>
                                <select id="scCloudFile" class="f-inp">
                                    <option value="">-- Tanpa File Cloud --</option>
                                    @foreach(($cloudFiles ?? []) as $cf)
                                        <option value="{{ $cf->id }}">{{ $cf->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="grid-column:1/-1;">
                                <div
                                    style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                                    <label class="f-lbl" style="margin:0;">Live Post URL per Platform (1 Konten = Semua
                                        Sosmed)</label>
                                    <button type="button" id="scFetchMetricsBtn" class="tp-btn"
                                        style="padding:4px 10px;font-size:0.7rem;" onclick="fetchScMetrics()"><i
                                            class="fa-solid fa-wand-magic-sparkles"></i> Ambil Semua Metrik</button>
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;">
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <input type="text" id="scUrlYt" class="f-inp" style="flex:1;"
                                            placeholder="YouTube Shorts URL...">
                                        <button type="button" class="tp-btn" style="padding:7px 9px;font-size:0.7rem;"
                                            title="Ambil metrik YT Shorts" onclick="fetchScMetrics('scUrlYt')"><i
                                                class="fa-brands fa-youtube" style="color:#ef4444;"></i></button>
                                    </div>
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <input type="text" id="scUrlReels" class="f-inp" style="flex:1;"
                                            placeholder="IG Reels URL...">
                                        <button type="button" class="tp-btn" style="padding:7px 9px;font-size:0.7rem;"
                                            title="Ambil metrik IG Reels" onclick="fetchScMetrics('scUrlReels')"><i
                                                class="fa-brands fa-instagram" style="color:#f97316;"></i></button>
                                    </div>
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <input type="text" id="scUrlTiktok" class="f-inp" style="flex:1;"
                                            placeholder="TikTok URL...">
                                        <button type="button" class="tp-btn" style="padding:7px 9px;font-size:0.7rem;"
                                            title="Ambil metrik TikTok" onclick="fetchScMetrics('scUrlTiktok')"><i
                                                class="fa-brands fa-tiktok" style="color:#ec4899;"></i></button>
                                    </div>
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <input type="text" id="scUrlThreads" class="f-inp" style="flex:1;"
                                            placeholder="Threads URL...">
                                        <button type="button" class="tp-btn" style="padding:7px 9px;font-size:0.7rem;"
                                            title="Ambil metrik Threads" onclick="fetchScMetrics('scUrlThreads')"><i
                                                class="fa-brands fa-threads"></i></button>
                                    </div>
                                </div>
                                <div id="scFetchStatus"
                                    style="display:none;margin-top:6px;font-size:0.72rem;font-weight:700;">
                                </div>
                            </div>
                            <div
                                style="grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;">
                                <div><label class="f-lbl">Views</label><input type="number" id="scMViews" class="f-inp"
                                    min="0" value="0"></div>
                                <div><label class="f-lbl">Reach</label><input type="number" id="scMReach" class="f-inp"
                                    min="0" value="0"></div>
                                <div><label class="f-lbl">Likes</label><input type="number" id="scMLikes" class="f-inp"
                                    min="0" value="0"></div>
                                <div><label class="f-lbl">Comments</label><input type="number" id="scMComments"
                                    class="f-inp" min="0" value="0"></div>
                                <div><label class="f-lbl">Shares</label><input type="number" id="scMShares" class="f-inp"
                                    min="0" value="0"></div>
                                <div><label class="f-lbl">Saves</label><input type="number" id="scMSaves" class="f-inp"
                                    min="0" value="0"></div>
                            </div>
                        </div>
                        <div
                            style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:14px;flex-wrap:wrap;">
                            <div style="display:flex;gap:6px;">
                                <button type="button" class="tp-btn" id="scDelBtn"
                                    style="display:none;color:#f87171;border-color:rgba(248,113,113,0.35);"
                                    onclick="deleteScItem()"><i class="fa-solid fa-trash"></i> Hapus</button>
                                <button type="button" class="tp-btn" id="scDupBtn" style="display:none;"
                                    onclick="duplicateScItem()"><i class="fa-regular fa-copy"></i> Duplikat</button>
                            </div>
                            <div style="display:flex;gap:8px;margin-left:auto;">
                                <button type="button" class="tp-btn" onclick="closeScModal()">Batal</button>
                                <button type="button" class="tp-btn prim" onclick="saveScItem()"><i
                                    class="fa-solid fa-check"></i>
                                    Simpan Konten</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tp-hist-backdrop" id="publicLinkModal" onclick="if(event.target===this) closePublicLinkModal()">
                <div class="tp-hist-modal" style="max-width:560px;">
                    <div class="tp-hist-head">
                        <div>
                            <h3 style="margin:0;font-size:1rem;font-weight:800;"><i class="fa-solid fa-share-nodes"
                                style="color:var(--accent);margin-right:6px;"></i> Link Report Publik Klien</h3>
                            <div style="font-size:0.74rem;color:var(--text-muted);margin-top:2px;">Klien dapat memantau
                                progress
                                secara real-time tanpa login ke dashboard internal.</div>
                        </div>
                        <button type="button" class="tp-btn" onclick="closePublicLinkModal()" aria-label="Tutup"><i
                            class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div style="padding:16px 20px;">
                        <label class="f-lbl">URL Publik Unik (report.hvmdigital.id)</label>
                        <div style="display:flex;gap:8px;align-items:stretch;flex-wrap:wrap;margin-bottom:12px;">
                            <input type="text" id="pubLinkUrlInput" class="f-inp" readonly
                                style="flex:1;min-width:220px;font-family:monospace;font-size:0.78rem;"
                                value="{{ $publicLinkUrl ?? '' }}" placeholder="Membuat link unik...">
                            <button type="button" class="tp-btn prim" onclick="copyPublicLink()"><i
                                class="fa-regular fa-copy"></i>
                                Salin</button>
                            <a id="pubLinkOpenBtn" href="{{ !empty($publicLinkUrl) ? $publicLinkUrl : '#' }}"
                                target="_blank" class="tp-btn"><i class="fa-solid fa-arrow-up-right-from-square"></i>
                                Buka</a>
                        </div>
                        <div
                            style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;border-radius:12px;background:rgba(255,255,255,0.03);border:1px solid var(--card-border);">
                            <div>
                                <div id="pubLinkStatusText" style="font-size:0.8rem;font-weight:700;">
                                    {{ ($publicLink && $publicLink->is_active) ? 'Link Aktif — Bisa diakses klien' :
        ($publicLink ? 'Link Nonaktif' : 'Belum dibuat') }}
                                </div>
                                <div id="pubLinkViewsText"
                                    style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">Total
                                    dibuka: {{ (int) ($publicLink->view_count ?? 0) }}x</div>
                            </div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <button type="button" id="pubLinkToggleBtn" class="tp-btn"
                                    onclick="managePublicLink('toggle')">{{ ($publicLink && $publicLink->is_active) ?
        'Nonaktifkan' : 'Aktifkan' }}</button>
                                <button type="button" class="tp-btn"
                                    style="color:#f59e0b;border-color:rgba(245,158,11,0.35);"
                                    onclick="if(confirm('Buat ulang link baru? Link lama otomatis tidak bisa dibuka lagi.')) managePublicLink('regenerate')"><i
                                        class="fa-solid fa-arrows-rotate"></i> Reset Link</button>
                            </div>
                        </div>
                        <div
                            style="margin-top:12px;padding:12px 14px;border-radius:12px;background:rgba(255,255,255,0.03);border:1px solid var(--card-border);display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;align-items:end;">
                            <div>
                                <label class="f-lbl">Masa Berlaku (Opsional)</label>
                                <input type="date" id="pubLinkExpires" class="f-inp"
                                    value="{{ ($publicLink && !empty($publicLink->expires_at)) ? substr((string) $publicLink->expires_at, 0, 10) : '' }}">
                            </div>
                            <div>
                                <label class="f-lbl">PIN Akses Opsional <span id="pubLinkPinBadge"
                                    style="color:var(--accent);font-weight:800;">{{ ($publicLink &&
        !empty($publicLink->access_pin_hash)) ? '(PIN Aktif)' : '' }}</span></label>
                                <input type="password" id="pubLinkPin" name="report_pin_optional"
                                    autocomplete="new-password" class="f-inp"
                                    placeholder="{{ ($publicLink && !empty($publicLink->access_pin_hash)) ? 'Isi PIN baru jika ganti' : '4-16 karakter (kosong = tanpa PIN)' }}">
                            </div>
                            @php $agEnabledInit = (($publicLink->agreement_mode ?? 'praktis') !== 'none'); @endphp
                            <div style="grid-column:1/-1;">
                                <label
                                    style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.78rem;font-weight:700;color:var(--text);margin-bottom:8px;">
                                    <input type="checkbox" id="pubLinkAgreementEnabled" {{ $agEnabledInit ? 'checked' : ''
                                        }} onchange="togglePubLinkAgreementWrap()"
                                        style="width:15px;height:15px;accent-color:#84cc16;">
                                    <span>Tampilkan Persetujuan Layanan (Digital Agreement) di Report</span>
                                </label>
                                <div id="pubLinkAgModeWrap" style="display:{{ $agEnabledInit ? 'block' : 'none' }};">
                                    <label class="f-lbl">Mode Persetujuan Agreement Klien</label>
                                    <select id="pubLinkAgreementMode" class="f-inp">
                                        <option value="praktis" {{ (($publicLink->agreement_mode ?? 'praktis') ===
        'praktis') ? 'selected' : '' }}>
                                            Praktis — 1-Klik Setuju &amp; Terikat Pembayaran (Tanpa OTP)
                                        </option>
                                        <option value="manual" {{ (($publicLink->agreement_mode ?? 'praktis') === 'manual')
        ? 'selected' : '' }}>
                                            Manual — Tanda Tangan Digital + Verifikasi OTP Email
                                        </option>
                                    </select>
                                    <div id="pubLinkAgreementStatus"
                                        style="font-size:0.72rem;color:var(--text-muted);margin-top:6px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                                        @if(($publicLink->agreement_status ?? 'pending') === 'approved')
                                            <span style="color:#4ade80;font-weight:700;"><i
                                                class="fa-solid fa-circle-check"></i> Disetujui
                                                oleh {{ $publicLink->agreement_signed_by ?: 'Klien' }}
                                                ({{ substr((string) ($publicLink->agreement_approved_at ?? ''), 0, 10)
                                                }})</span>
                                            <button type="button" class="tp-btn"
                                                style="padding:3px 8px;font-size:0.68rem;color:#f59e0b;"
                                                onclick="if(confirm('Reset status persetujuan agar klien bisa menyetujui ulang?')) managePublicLink('configure', { reset_agreement: true })">Reset
                                                Persetujuan</button>
                                        @else
                                            <span>Status Agreement: Menunggu persetujuan klien</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div style="grid-column:1/-1;display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                                <button type="button" id="pubLinkClearPinBtn" class="tp-btn"
                                    style="display:{{ ($publicLink && !empty($publicLink->access_pin_hash)) ? 'inline-flex' : 'none' }};color:#f87171;"
                                    onclick="managePublicLink('configure', { clear_pin: true })">Hapus PIN</button>
                                <button type="button" class="tp-btn prim" onclick="savePublicLinkSecurity()"><i
                                    class="fa-solid fa-shield-halved"></i> Simpan Pengaman</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    @endsection

    @push('scripts')
            <script>
                const tpCsrf = '{{ csrf_token() }}';
                const tpClientId = @json($client->client_id);
                const tpClientWeb = @json($client->link_website ?? '');
                const tpServiceStart = @json($service['start'] ?? '');
                const tpServiceId = @json($serviceId);
                const tpMode = @json($mode);
                let tpData = @json($trackerData);
                let tpMonthIdx = 0;

                function esc(str) {
                    return String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                }

                function showTpToast(msg, isErr = false) {
                    const t = document.getElementById('tpToast');
                    document.getElementById('tpToastTxt').textContent = msg;
                    t.style.borderColor = isErr ? 'rgba(248,113,113,0.5)' : 'rgba(184,248,59,0.45)';
                    t.style.display = 'flex';
                    clearTimeout(window._tpT);
                    window._tpT = setTimeout(() => { t.style.display = 'none'; }, 3000);
                }

                function calcLiveProgress() {
                    let total = 0, done = 0;
                    if (tpMode === 'social' && Array.isArray(tpData.contents) && tpData.contents.length > 0) {
                        const curYm = new Date().toISOString().slice(0, 7);
                        const mItems = tpData.contents.filter(c => String(c.publish_date || '').startsWith(curYm));
                        const pool = mItems.length ? mItems : tpData.contents;
                        const quota = Math.max(1, Number(tpData.target_quota ?? 12));
                        const pub = pool.filter(c => c.status === 'Published').length;
                        total += quota; done += Math.min(quota, pub);
                        ((tpData.months && tpData.months[0] && tpData.months[0].tasks) || []).forEach(t => { total++; if (t.done) done++; });
                    } else if (tpMode === 'seo' || tpMode === 'social') {
                        (tpData.months || []).forEach(m => {
                            const tasks = m.tasks || [];
                            const arts = m.articles || [];
                            const hasAct = arts.length > 0 || !!(m.notes || '').trim() || tasks.some(t => !!t.done);
                            if (!hasAct && Number(m.month || 1) > 1) return;
                            tasks.forEach(t => { total++; if (t.done) done++; });
                            const tgt = Math.max(0, Number(m.target_articles ?? 0));
                            if (tgt > 0) { total += tgt; done += Math.min(tgt, arts.length); }
                        });
                    } else {
                        (tpData.groups || []).forEach(g => {
                            (g.items || []).forEach(it => { total++; if (it.done) done++; });
                        });
                    }
                    let pct = total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0;
                    if (tpData && tpData.meta && tpData.meta.manual_progress !== undefined && String(tpData.meta.manual_progress).trim() !== '') {
                        const mp = parseInt(tpData.meta.manual_progress, 10);
                        if (!isNaN(mp)) pct = Math.max(0, Math.min(100, mp));
                    }
                    document.getElementById('tpProgFill').style.width = pct + '%';
                    document.getElementById('tpProgPct').textContent = pct + '%';
                }

                function parsePosNum(val) {
                    const s = String(val ?? '').trim();
                    if (!s) return null;
                    if (s.includes('>')) return 101;
                    const n = parseInt(s.replace(/\D+/g, ''), 10);
                    return isNaN(n) ? null : n;
                }

                function analyzeKeywordMatrix(k, totalMonths) {
                    const startNum = parsePosNum(k.start_pos);
                    const vals = [];
                    for (let m = 1; m <= totalMonths; m++) {
                        const v = parsePosNum((k.monthly_pos || {})[String(m)]);
                        if (v !== null) vals.push({ m, v });
                    }
                    const lastNum = vals.length ? vals[vals.length - 1].v : parsePosNum(k.current_pos);
                    const prevNum = vals.length >= 2 ? vals[vals.length - 2].v : startNum;

                    let trend = 'Proses';
                    if (lastNum !== null) {
                        if (prevNum !== null && prevNum <= 100 && lastNum > 100) trend = 'Deindex';
                        else if (prevNum !== null && lastNum < prevNum) trend = 'Naik';
                        else if (prevNum !== null && lastNum > prevNum) trend = 'Drop';
                        else if (lastNum <= 10) trend = 'Stabil';
                        else trend = 'Stagnan';
                    }

                    return {
                        startNum,
                        lastNum,
                        lastLabel: lastNum === null ? '-' : (lastNum > 100 ? '>100' : String(lastNum)),
                        indexed: lastNum !== null && lastNum <= 100,
                        page1: lastNum !== null && lastNum >= 1 && lastNum <= 10,
                        trend,
                    };
                }

                let scViewMode = window.innerWidth < 768 ? 'list' : 'month';
                let scCalDate = new Date();
                let scFilterPlat = '';
                let scFilterStatus = '';
                let scFilterPillar = '';
                let scSearchQ = '';
                let scDragId = null;
                let scHolidays = {};
                fetch('/dashboard/holidays').then(r => r.json()).then(h => {
                    scHolidays = h || {};
                    if (tpMode === 'social') renderWorkspace();
                }).catch(() => { });

                function scFormatLabel(plat) {
                    const l = String(plat || '').toLowerCase();
                    if (l.includes('carousel')) return { txt: 'Carousel', cls: 'is-carousel' };
                    if (l.includes('story')) return { txt: 'Story', cls: 'is-story' };
                    if (l.includes('reels') || l.includes('tiktok') || l.includes('youtube') || l.includes('video')) return { txt: 'Video', cls: 'is-video' };
                    return { txt: 'Single Post', cls: '' };
                }
                function scChipHtml(it, draggable = false) {
                    const fmt = scFormatLabel(it.platform);
                    const dragAttr = draggable ? `draggable="true" ondragstart="scDragId='${esc(it.id)}'"` : '';
                    return `<div class="sc-chip" ${dragAttr} onclick="event.stopPropagation();openScModal('${esc(it.id)}')">
                    <div class="sc-chip-t">${esc(it.title)}</div>
                    <div class="sc-chip-p">${esc(it.pillar || '-')}</div>
                    <span class="sc-chip-fmt ${fmt.cls}">${fmt.txt}</span>
                </div>`;
                }
                function scStatusClass(s) {
                    if (s === 'Published') return 'pub';
                    if (s === 'Revisi') return 'rev';
                    if (s === 'Siap Tayang') return 'ready';
                    return '';
                }

                function renderSocialWorkspace(root) {
                    tpData.contents = Array.isArray(tpData.contents) ? tpData.contents : [];
                    const months = tpData.months || [];
                    if (tpMonthIdx >= months.length) tpMonthIdx = Math.max(0, months.length - 1);
                    const m = months[tpMonthIdx] || { month: 1, label: 'Bulan 1', target_articles: 12, tasks: [], report_url: '', notes: '' };

                    const y = scCalDate.getFullYear(), mo = scCalDate.getMonth();
                    const ym = `${y}-${String(mo + 1).padStart(2, '0')}`;
                    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    const allItems = tpData.contents;
                    const filtered = allItems.filter(c => {
                        if (scFilterPlat && c.platform !== scFilterPlat) return false;
                        if (scFilterStatus && c.status !== scFilterStatus) return false;
                        if (scFilterPillar && c.pillar !== scFilterPillar) return false;
                        if (scSearchQ && !String(c.title || '').toLowerCase().includes(scSearchQ.toLowerCase())) return false;
                        return true;
                    });

                    const curMonthItems = filtered.filter(c => String(c.publish_date || '').startsWith(ym));
                    const pubCnt = curMonthItems.filter(c => c.status === 'Published').length;
                    const readyCnt = curMonthItems.filter(c => c.status === 'Siap Tayang').length;
                    const prodCnt = curMonthItems.filter(c => ['Ide', 'Script', 'Produksi'].includes(c.status)).length;
                    const revCnt = curMonthItems.filter(c => c.status === 'Revisi').length;
                    const totalViews = curMonthItems.reduce((acc, c) => acc + Number((c.metrics && c.metrics.views) || 0), 0);
                    const quota = Number(tpData.target_quota ?? 12);

                    const todayStr = new Date().toISOString().slice(0, 10);
                    let calHtml = '';
                    if (scViewMode === 'month') {
                        const firstDow = new Date(y, mo, 1).getDay();
                        const daysInMo = new Date(y, mo + 1, 0).getDate();
                        let cells = '';
                        for (let b = 0; b < firstDow; b++) cells += '<div class="sc-day" style="opacity:0.35;"></div>';
                        for (let d = 1; d <= daysInMo; d++) {
                            const ds = `${ym}-${String(d).padStart(2, '0')}`;
                            const dayItems = curMonthItems.filter(c => c.publish_date === ds);
                            const hol = scHolidays[ds] || null;
                            const isSun = new Date(y, mo, d).getDay() === 0;
                            const holCls = hol ? (hol.is_cuti ? 'is-cuti' : 'is-holiday') : '';
                            const holTag = hol ? `<div class="sc-hol-tag ${hol.is_cuti ? 'cuti' : ''}" title="${esc(hol.name)}">${esc(hol.name)}</div>` : '';
                            cells += `<div class="sc-day ${ds === todayStr ? 'is-today' : ''} ${holCls}" style="cursor:pointer;" onclick="openScModal(null,'${ds}')" ondragover="event.preventDefault();this.classList.add('drag-over')" ondragleave="this.classList.remove('drag-over')" ondrop="dropScItem(event,'${ds}',this)">
                                                                                                                                                <div class="sc-day-top"><span style="${(hol && !hol.is_cuti) || isSun ? 'color:#f87171;' : (hol && hol.is_cuti ? 'color:#fbbf24;' : '')}">${d}</span><button type="button" class="sc-day-add" onclick="event.stopPropagation();openScModal(null,'${ds}')" title="Tambah konten"><i class="fa-solid fa-plus"></i></button></div>
                                                                                                                                                ${holTag}
                                                                                                                                                ${dayItems.map(it => scChipHtml(it, true)).join('')}
                                                                                                                                            </div>`;
                        }
                        calHtml = `<div class="sc-cal-wrap"><div class="sc-cal-grid">
                                                                                                                                            ${['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'].map(w => `<div class="sc-dow">${w}</div>`).join('')}
                                                                                                                                            ${cells}
                                                                                                                                        </div></div>`;
                    } else if (scViewMode === 'week') {
                        const startOfWeek = new Date(scCalDate);
                        startOfWeek.setDate(startOfWeek.getDate() - startOfWeek.getDay());
                        let wCards = '';
                        for (let i = 0; i < 7; i++) {
                            const d = new Date(startOfWeek); d.setDate(d.getDate() + i);
                            const ds = d.toISOString().slice(0, 10);
                            const dayItems = filtered.filter(c => c.publish_date === ds);
                            const hol = scHolidays[ds] || null;
                            const isSun = d.getDay() === 0;
                            const holCls = hol ? (hol.is_cuti ? 'is-cuti' : 'is-holiday') : '';
                            const holTag = hol ? `<div class="sc-hol-tag ${hol.is_cuti ? 'cuti' : ''}" title="${esc(hol.name)}">${esc(hol.name)}</div>` : '';
                            wCards += `<div class="sc-day ${ds === todayStr ? 'is-today' : ''} ${holCls}" style="min-height:140px;cursor:pointer;" onclick="openScModal(null,'${ds}')">
                                                                                                                                                <div class="sc-day-top"><span style="${(hol && !hol.is_cuti) || isSun ? 'color:#f87171;' : (hol && hol.is_cuti ? 'color:#fbbf24;' : '')}">${['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][i]}, ${d.getDate()} ${monthNames[d.getMonth()].slice(0, 3)}</span><button type="button" class="sc-day-add" onclick="event.stopPropagation();openScModal(null,'${ds}')"><i class="fa-solid fa-plus"></i></button></div>
                                                                                                                                                ${holTag}
                                                                                                                                                ${dayItems.map(it => scChipHtml(it, false)).join('') || '<div style="font-size:0.68rem;color:var(--text-muted);padding:8px 2px;">Kosong</div>'}
                                                                                                                                            </div>`;
                        }
                        calHtml = `<div class="sc-week-grid" style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px;">${wCards}</div>`;
                    } else {
                        const sorted = [...curMonthItems].sort((a, b) => String(a.publish_date || '').localeCompare(String(b.publish_date || '')));
                        calHtml = sorted.length ? `<div style="display:flex;flex-direction:column;gap:8px;">${sorted.map(it => `
                                                                                                                                            <div class="chk-item" style="cursor:pointer;flex-wrap:wrap;gap:10px;align-items:center;" onclick="openScModal('${esc(it.id)}')">
                                                                                                                                                ${it.thumbnail ? `<img src="${esc(it.thumbnail)}" alt="" style="width:42px;height:42px;border-radius:9px;object-fit:cover;border:1px solid var(--card-border);flex-shrink:0;" onerror="this.style.display='none'">` : ''}
                                                                                                                                                <div style="min-width:0;flex:1;">
                                                                                                                                                    <div style="font-weight:700;font-size:0.82rem;color:var(--text);">${esc(it.title)}</div>
                                                                                                                                                    <div style="font-size:0.7rem;color:var(--text-muted);margin-top:2px;">${esc(it.publish_date || '-')} &bull; ${esc(it.platform)} &bull; ${esc(it.pillar || '-')} ${it.pic ? '&bull; ' + esc(it.pic) : ''}</div>
                                                                                                                                                </div>
                                                                                                                                                <div style="display:flex;gap:6px;align-items:center;">
                                                                                                                                                    ${Number((it.metrics && it.metrics.views) || 0) > 0 ? `<span class="sc-badge"><i class="fa-regular fa-eye" style="margin-right:4px;"></i>${Number(it.metrics.views).toLocaleString('id-ID')}</span>` : ''}
                                                                                                                                                    <span class="sc-badge ${scStatusClass(it.status)}">${esc(it.status)}</span>
                                                                                                                                                </div>
                                                                                                                                            </div>
                                                                                                                                        `).join('')}</div>` : '<div style="text-align:center;padding:24px;color:var(--text-muted);font-size:0.78rem;">Belum ada konten di bulan ini. Klik <strong>+ Tambah Konten</strong> atau generate lewat MCP!</div>';
                    }

                    root.innerHTML = `
                                                                                                                                        <div class="tp-canvas" style="margin-bottom:14px;">
                                                                                                                                            <div class="seo-kpi-strip sc-kpi-6">
                                                                                                                                                <div class="seo-kpi-box"><div class="seo-kpi-top"><span class="seo-kpi-lbl">Konten</span></div><div class="seo-kpi-val">${curMonthItems.length}/${quota}</div></div>
                                                                                                                                                <div class="seo-kpi-box is-lime"><div class="seo-kpi-top"><span class="seo-kpi-lbl">Published</span></div><div class="seo-kpi-val">${pubCnt}</div></div>
                                                                                                                                                <div class="seo-kpi-box"><div class="seo-kpi-top"><span class="seo-kpi-lbl">Siap Tayang</span></div><div class="seo-kpi-val" style="color:#38bdf8;">${readyCnt}</div></div>
                                                                                                                                                <div class="seo-kpi-box"><div class="seo-kpi-top"><span class="seo-kpi-lbl">Produksi</span></div><div class="seo-kpi-val">${prodCnt}</div></div>
                                                                                                                                                <div class="seo-kpi-box ${revCnt > 0 ? 'is-warn' : ''}"><div class="seo-kpi-top"><span class="seo-kpi-lbl">Revisi</span></div><div class="seo-kpi-val">${revCnt}</div></div>
                                                                                                                                                <div class="seo-kpi-box"><div class="seo-kpi-top"><span class="seo-kpi-lbl">Total Views</span></div><div class="seo-kpi-val">${totalViews.toLocaleString('id-ID')}</div></div>
                                                                                                                                            </div>

                                                                                                                                            <div class="sc-toolbar">
                                                                                                                                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                                                                                                                                    <button type="button" class="tp-btn" onclick="navScCal(-1)"><i class="fa-solid fa-chevron-left"></i></button>
                                                                                                                                                    <strong style="font-size:0.9rem;color:var(--text);min-width:130px;text-align:center;">${monthNames[mo]} ${y}</strong>
                                                                                                                                                    <button type="button" class="tp-btn" onclick="navScCal(1)"><i class="fa-solid fa-chevron-right"></i></button>
                                                                                                                                                    <button type="button" class="tp-btn" onclick="scCalDate=new Date();renderWorkspace();">Hari Ini</button>
                                                                                                                                                </div>
                                                                                                                                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                                                                                                                                    <div class="sc-view-pills">
                                                                                                                                                        <button type="button" class="sc-vbtn ${scViewMode === 'month' ? 'active' : ''}" onclick="scViewMode='month';renderWorkspace();">Kalender</button>
                                                                                                                                                        <button type="button" class="sc-vbtn ${scViewMode === 'week' ? 'active' : ''}" onclick="scViewMode='week';renderWorkspace();">Mingguan</button>
                                                                                                                                                        <button type="button" class="sc-vbtn ${scViewMode === 'list' ? 'active' : ''}" onclick="scViewMode='list';renderWorkspace();">List</button>
                                                                                                                                                    </div>
                                                                                                                                                    <button type="button" id="scBulkFetchBtn" class="tp-btn" onclick="bulkFetchAllContentMetrics()" title="Tarik metrik otomatis semua konten yang sudah ada link"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--lime-solid);"></i> Tarik Semua Metrik</button>
                                                                                                                                                    <button type="button" class="tp-btn prim" onclick="openScModal()"><i class="fa-solid fa-plus"></i> Tambah Konten</button>
                                                                                                                                                </div>
                                                                                                                                            </div>

                                                                                                                                            <div class="sc-filters">
                                                                                                                                                <input type="text" class="f-inp" placeholder="Cari judul konten..." value="${esc(scSearchQ)}" oninput="scSearchQ=this.value;renderWorkspace();">
                                                                                                                                                <select class="f-inp" onchange="scFilterPlat=this.value;renderWorkspace();">
                                                                                                                                                    <option value="">Semua Platform</option>
                                                                                                                                                    ${['All Sosmed (Cross-Post)', 'IG Reels', 'IG Feed', 'IG Carousel', 'IG Story', 'TikTok', 'TikTok Carousel', 'YouTube Shorts', 'YouTube Video', 'Facebook', 'Threads', 'X / Twitter', 'LinkedIn', 'Pinterest', 'WhatsApp Channel', 'Google Business'].map(p => `<option value="${p}" ${scFilterPlat === p ? 'selected' : ''}>${p}</option>`).join('')}
                                                                                                                                                </select>
                                                                                                                                                <select class="f-inp" onchange="scFilterStatus=this.value;renderWorkspace();">
                                                                                                                                                    <option value="">Semua Status</option>
                                                                                                                                                    ${['Ide', 'Script', 'Produksi', 'Revisi', 'Siap Tayang', 'Published'].map(s => `<option value="${s}" ${scFilterStatus === s ? 'selected' : ''}>${s}</option>`).join('')}
                                                                                                                                                </select>
                                                                                                                                                <div style="margin-left:auto;display:flex;align-items:center;gap:6px;">
                                                                                                                                                    <span style="font-size:0.7rem;color:var(--text-muted);font-weight:700;">Kuota/Bln:</span>
                                                                                                                                                    <input type="number" class="f-inp" style="width:72px;min-width:72px;" min="1" value="${quota}" oninput="tpData.target_quota=Math.max(1,parseInt(this.value||12,10));calcLiveProgress();">
                                                                                                                                                </div>
                                                                                                                                            </div>

                                                                                                                                            ${calHtml}
                                                                                                                                        </div>

                                                                                                                                        ${renderSocialAccountsCard()}
                                                                                                                                    `;
                }

                const SOCIAL_ACC_DEFS = [
                    { key: 'instagram', label: 'Instagram', icon: 'fa-brands fa-instagram', color: '#e1306c', phUser: '@username / email' },
                    { key: 'tiktok',    label: 'TikTok',    icon: 'fa-brands fa-tiktok',    color: '#ec4899', phUser: '@username / email' },
                    { key: 'facebook',  label: 'Facebook',  icon: 'fa-brands fa-facebook',  color: '#3b82f6', phUser: 'Email / No HP / Page' },
                    { key: 'youtube',   label: 'YouTube',   icon: 'fa-brands fa-youtube',   color: '#ef4444', phUser: 'Email Google / Channel' },
                    { key: 'threads',   label: 'Threads',   icon: 'fa-brands fa-threads',   color: 'var(--text)', phUser: '@username / email' }
                ];
                function renderSocialAccountsCard() {
                    if (!tpData.social_accounts || typeof tpData.social_accounts !== 'object') tpData.social_accounts = {};
                    const rows = SOCIAL_ACC_DEFS.map(p => {
                        if (!tpData.social_accounts[p.key] || typeof tpData.social_accounts[p.key] !== 'object') {
                            tpData.social_accounts[p.key] = { username: '', password: '', url: '' };
                        }
                        const acc = tpData.social_accounts[p.key];
                        const pwId = 'scAccPw_' + p.key;
                        return `
                        <div class="chk-item" style="flex-direction:column;align-items:stretch;gap:8px;padding:12px 14px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="display:inline-flex;align-items:center;gap:7px;font-size:0.8rem;font-weight:700;color:var(--text);">
                                    <i class="${p.icon}" style="color:${p.color};font-size:0.95rem;"></i> ${p.label}
                                </span>
                                ${acc.url ? `<a href="${esc(acc.url)}" target="_blank" rel="noopener noreferrer" style="font-size:0.7rem;color:var(--lime-solid);text-decoration:none;font-weight:600;">Buka Profil ↗</a>` : ''}
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;">
                                <div style="display:flex;align-items:center;gap:4px;">
                                    <input type="text" class="f-inp" autocomplete="off" value="${esc(acc.username || '')}" placeholder="${p.phUser}" oninput="tpData.social_accounts['${p.key}'].username=this.value" style="font-size:0.76rem;">
                                    <button type="button" class="tp-ico-btn" onclick="copyMetaVal(tpData.social_accounts['${p.key}'].username,'Username ${p.label}')" title="Salin Username"><i class="fa-regular fa-copy"></i></button>
                                </div>
                                <div style="display:flex;align-items:center;gap:4px;">
                                    <input type="password" id="${pwId}" class="f-inp" autocomplete="new-password" value="${esc(acc.password || '')}" placeholder="Password ${p.label}" oninput="tpData.social_accounts['${p.key}'].password=this.value" style="font-size:0.76rem;">
                                    <button type="button" class="tp-ico-btn" onclick="const el=document.getElementById('${pwId}');if(el)el.type=el.type==='password'?'text':'password';" title="Lihat / Sembunyikan Password"><i class="fa-regular fa-eye"></i></button>
                                    <button type="button" class="tp-ico-btn" onclick="copyMetaVal(tpData.social_accounts['${p.key}'].password,'Password ${p.label}')" title="Salin Password"><i class="fa-regular fa-copy"></i></button>
                                </div>
                                <input type="text" class="f-inp" autocomplete="off" value="${esc(acc.url || '')}" placeholder="URL Profil / Catatan 2FA (opsional)" oninput="tpData.social_accounts['${p.key}'].url=this.value" style="font-size:0.76rem;">
                            </div>
                        </div>
                    `;
                    }).join('');
                    return `
                    <div class="tp-canvas" style="margin-bottom:14px;">
                        <div class="tp-sec-head" style="margin-bottom:0;cursor:pointer;" onclick="const b=document.getElementById('scAccLoginBody');const ic=document.getElementById('scAccLoginChev');if(b){const open=b.style.display==='none';b.style.display=open?'flex':'none';if(ic)ic.style.transform=open?'rotate(180deg)':'';}">
                            <div>
                                <div class="tp-sec-title" style="font-size:0.86rem;"><i class="fa-solid fa-key" style="color:var(--lime-solid);"></i> Akses Login Akun Sosial Media</div>
                                <div style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">Simpan kredensial login IG, TikTok, Facebook, YouTube, dan Threads tim/client</div>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <button type="button" class="tp-btn prim" style="padding:6px 12px;font-size:0.72rem;" onclick="event.stopPropagation();saveTrackerData();"><i class="fa-solid fa-floppy-disk"></i> Simpan Akses</button>
                                <button type="button" class="tp-btn" style="padding:6px 9px;font-size:0.72rem;" aria-label="Toggle"><i id="scAccLoginChev" class="fa-solid fa-chevron-down" style="transition:transform .2s;"></i></button>
                            </div>
                        </div>
                        <div id="scAccLoginBody" style="display:none;flex-direction:column;gap:8px;margin-top:12px;">
                            ${rows}
                        </div>
                    </div>
                `;
                }

                function navScCal(delta) {
                    if (scViewMode === 'week') scCalDate.setDate(scCalDate.getDate() + (delta * 7));
                    else scCalDate.setMonth(scCalDate.getMonth() + delta);
                    renderWorkspace();
                }
                function dropScItem(ev, ds, el) {
                    ev.preventDefault(); el.classList.remove('drag-over');
                    if (!scDragId) return;
                    const it = (tpData.contents || []).find(x => String(x.id) === String(scDragId));
                    if (it) { it.publish_date = ds; renderWorkspace(); showTpToast('Jadwal konten dipindahkan ke ' + ds); }
                    scDragId = null;
                }
                const scFetchMetricsUrl = {!! json_encode(route('clients.tracker.fetch_social_metrics', [$client->client_id, $serviceId], false)) !!};
                async function bulkFetchAllContentMetrics() {
                    const btn = document.getElementById('scBulkFetchBtn');
                    const list = Array.isArray(tpData.contents) ? tpData.contents : [];
                    const targets = list.filter(it => {
                        const lu = it && typeof it.live_urls === 'object' && it.live_urls ? it.live_urls : {};
                        return Object.values(lu).some(v => String(v || '').trim() !== '') || String((it && it.live_url) || '').trim() !== '';
                    });
                    if (!targets.length) {
                        showTpToast('Belum ada konten yang memiliki link postingan.');
                        return;
                    }
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    if (btn) { btn.disabled = true; btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Menarik 0/${targets.length}...`; }
                    let updatedItems = 0, okLinks = 0, failLinks = 0;
                    for (let i = 0; i < targets.length; i++) {
                        const it = targets[i];
                        if (btn) btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Menarik ${i + 1}/${targets.length}...`;
                        const lu = it.live_urls && typeof it.live_urls === 'object' ? it.live_urls : {};
                        const entries = Object.entries(lu).filter(([, v]) => String(v || '').trim() !== '');
                        if (!entries.length && String(it.live_url || '').trim() !== '') {
                            entries.push(['ig_reels', String(it.live_url).trim()]);
                        }
                        if (!it.platform_metrics || typeof it.platform_metrics !== 'object') it.platform_metrics = {};
                        if (!it.thumbnails || typeof it.thumbnails !== 'object') it.thumbnails = {};
                        let itemChanged = false;
                        for (const [pk, rawUrl] of entries) {
                            const url = String(rawUrl || '').trim();
                            if (!url) continue;
                            try {
                                const res = await fetch(scFetchMetricsUrl, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                    body: JSON.stringify({ url })
                                });
                                const data = await res.json();
                                if (res.ok && data && data.ok) {
                                    const cur = it.platform_metrics[pk] && typeof it.platform_metrics[pk] === 'object' ? it.platform_metrics[pk] : { views: 0, reach: 0, likes: 0, comments: 0, shares: 0, saves: 0 };
                                    ['views', 'reach', 'likes', 'comments', 'shares', 'saves'].forEach(mk => {
                                        if (data[mk] !== null && data[mk] !== undefined) cur[mk] = Math.max(0, parseInt(data[mk], 10) || 0);
                                    });
                                    it.platform_metrics[pk] = cur;
                                    if (data.thumbnail && !it.thumbnails[pk]) it.thumbnails[pk] = String(data.thumbnail);
                                    if (data.thumbnail && !it.thumbnail) it.thumbnail = String(data.thumbnail);
                                    itemChanged = true;
                                    okLinks++;
                                } else {
                                    failLinks++;
                                }
                            } catch (e) {
                                failLinks++;
                            }
                        }
                        if (itemChanged) {
                            const tot = { views: 0, reach: 0, likes: 0, comments: 0, shares: 0, saves: 0 };
                            Object.values(it.platform_metrics).forEach(pm => {
                                if (!pm || typeof pm !== 'object') return;
                                Object.keys(tot).forEach(mk => { tot[mk] += Math.max(0, parseInt(pm[mk] || 0, 10) || 0); });
                            });
                            it.metrics = tot;
                            updatedItems++;
                        }
                    }
                    renderWorkspace();
                    calcLiveProgress();
                    if (typeof saveTrackerData === 'function') await saveTrackerData();
                    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles" style="color:var(--lime-solid);"></i> Tarik Semua Metrik'; }
                    showTpToast(`Selesai! ${updatedItems}/${targets.length} konten diperbarui (${okLinks} link sukses${failLinks ? `, ${failLinks} dilewati` : ''}).`);
                }

                const scCreateUrl = {!! json_encode(route('clients.tracker.content.create', [$client->client_id, $serviceId], false)) !!};
                const scEditUrlTpl = {!! json_encode(route('clients.tracker.content.edit', [$client->client_id, $serviceId, '__CID__'], false)) !!};
                function openScModal(id = null, defDate = null) {
                    if (id) {
                        window.location.href = scEditUrlTpl.replace('__CID__', encodeURIComponent(id));
                    } else {
                        const q = defDate ? ('?date=' + encodeURIComponent(defDate)) : '';
                        window.location.href = scCreateUrl + q;
                    }
                }
                function closeScModal() { document.getElementById('scContentModal').classList.remove('open'); }
                async function fetchScMetrics(singleInputId = null) {
                    const urlIds = singleInputId ? [singleInputId] : ['scUrlYt', 'scUrlReels', 'scUrlTiktok', 'scUrlThreads'];
                    const urls = urlIds.map(id => (document.getElementById(id)?.value || '').trim()).filter(Boolean);
                    const statusEl = document.getElementById('scFetchStatus');
                    const btn = document.getElementById('scFetchMetricsBtn');
                    if (!urls.length) {
                        if (statusEl) { statusEl.style.display = 'block'; statusEl.style.color = '#f87171'; statusEl.textContent = 'Isi minimal satu Live Post URL terlebih dahulu.'; }
                        return;
                    }
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengambil...';
                    if (statusEl) { statusEl.style.display = 'block'; statusEl.style.color = 'var(--text-muted)'; statusEl.textContent = 'Menarik metrik engagement dari ' + urls.length + ' link...'; }
                    try {
                        let sum = { views: 0, reach: 0, likes: 0, comments: 0, shares: 0, saves: 0 };
                        let okCount = 0;
                        let lastMsg = '';
                        for (const url of urls) {
                            const res = await fetch({!! json_encode(route('clients.tracker.fetch_social_metrics', [$client->client_id, $serviceId], false)) !!}, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tpCsrf },
                                body: JSON.stringify({ url })
                            });
                            const json = await res.json().catch(() => ({}));
                            if (res.ok && json.ok) {
                                okCount++;
                                sum.views += Number(json.views || 0);
                                sum.reach += Number(json.reach || 0);
                                sum.likes += Number(json.likes || 0);
                                sum.comments += Number(json.comments || 0);
                                sum.shares += Number(json.shares || 0);
                                sum.saves += Number(json.saves || 0);
                                lastMsg = json.message || '';
                            } else if (json.message) {
                                lastMsg = json.message;
                            }
                        }
                        if (okCount === 0) {
                            if (statusEl) { statusEl.style.color = '#f59e0b'; statusEl.textContent = lastMsg || 'Belum bisa menarik metrik otomatis dari URL tersebut.'; }
                            return;
                        }
                        if (sum.views > 0) document.getElementById('scMViews').value = sum.views;
                        if (sum.reach > 0) document.getElementById('scMReach').value = sum.reach;
                        if (sum.likes > 0) document.getElementById('scMLikes').value = sum.likes;
                        if (sum.comments > 0) document.getElementById('scMComments').value = sum.comments;
                        if (sum.shares > 0) document.getElementById('scMShares').value = sum.shares;
                        if (sum.saves > 0) document.getElementById('scMSaves').value = sum.saves;
                        if (statusEl) { statusEl.style.color = '#22c55e'; statusEl.textContent = okCount + ' dari ' + urls.length + ' link berhasil diambil metriknya.'; }
                    } catch (e) {
                        if (statusEl) { statusEl.style.color = '#f87171'; statusEl.textContent = 'Koneksi gagal saat mengambil metrik.'; }
                    } finally {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Ambil Semua Metrik';
                    }
                }
                function toggleScPicManual(sel) {
                    const inp = document.getElementById('scPic');
                    if (!inp) return;
                    const isMan = sel && sel.value === '__manual__';
                    inp.style.display = isMan ? 'block' : 'none';
                    if (isMan) inp.focus();
                }
                function saveScItem() {
                    const title = document.getElementById('scTitle').value.trim();
                    if (!title) return showTpToast('Judul / Hook konten wajib diisi!', true);
                    const id = document.getElementById('scId').value || ('cnt_' + Date.now());
                    const picSelVal = (document.getElementById('scPicSelect')?.value || '').trim();
                    const picFinal = picSelVal === '__manual__' ? document.getElementById('scPic').value.trim() : picSelVal;
                    const item = {
                        id,
                        title,
                        platform: document.getElementById('scPlatform').value,
                        pillar: document.getElementById('scPillar').value,
                        status: document.getElementById('scStatus').value,
                        pic: picFinal,
                        prod_date: document.getElementById('scProdDate').value,
                        publish_date: document.getElementById('scPubDate').value,
                        script: document.getElementById('scScript').value,
                        caption: document.getElementById('scCaption').value,
                        asset_url: document.getElementById('scAssetUrl').value.trim(),
                        cloud_file_id: document.getElementById('scCloudFile').value || null,
                        live_urls: {
                            youtube_shorts: document.getElementById('scUrlYt').value.trim(),
                            ig_reels: document.getElementById('scUrlReels').value.trim(),
                            tiktok: document.getElementById('scUrlTiktok').value.trim(),
                            threads: document.getElementById('scUrlThreads').value.trim(),
                        },
                        live_url: (document.getElementById('scUrlYt').value.trim()
                                || document.getElementById('scUrlReels').value.trim()
                                || document.getElementById('scUrlTiktok').value.trim()
                                || document.getElementById('scUrlThreads').value.trim()),
                        metrics: {
                            views: Number(document.getElementById('scMViews').value || 0),
                            reach: Number(document.getElementById('scMReach').value || 0),
                            likes: Number(document.getElementById('scMLikes').value || 0),
                            comments: Number(document.getElementById('scMComments').value || 0),
                            shares: Number(document.getElementById('scMShares').value || 0),
                            saves: Number(document.getElementById('scMSaves').value || 0),
                        }
                    };
                    tpData.contents = Array.isArray(tpData.contents) ? tpData.contents : [];
                    const idx = tpData.contents.findIndex(x => String(x.id) === String(id));
                    if (idx >= 0) tpData.contents[idx] = item;
                    else tpData.contents.push(item);
                    closeScModal();
                    calcLiveProgress();
                    renderWorkspace();
                    showTpToast('Konten diperbarui (klik Simpan Progress untuk menyimpan permanen).');
                }
                function deleteScItem() {
                    const id = document.getElementById('scId').value;
                    if (!id || !confirm('Hapus konten ini?')) return;
                    tpData.contents = (tpData.contents || []).filter(x => String(x.id) !== String(id));
                    closeScModal(); calcLiveProgress(); renderWorkspace();
                }
                function duplicateScItem() {
                    const id = document.getElementById('scId').value;
                    const src = (tpData.contents || []).find(x => String(x.id) === String(id));
                    if (!src) return;
                    const copy = JSON.parse(JSON.stringify(src));
                    copy.id = 'cnt_' + Date.now();
                    copy.title = src.title + ' (Copy)';
                    copy.status = 'Ide';
                    tpData.contents.push(copy);
                    closeScModal(); calcLiveProgress(); renderWorkspace();
                }
                function copyScCaption() {
                    const txt = document.getElementById('scCaption')?.value || '';
                    if (!txt.trim()) return showTpToast('Caption masih kosong.', true);
                    navigator.clipboard?.writeText(txt).then(() => showTpToast('Caption berhasil disalin!'));
                }

                let adsSearchQ = '';
                let activeAdsTab = '';
                const ADS_PLATFORM_DEFS = [
                    { key: 'google_ads',      label: 'Google Ads',      svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M3.3 17.5L9.8 6.2a2.2 2.2 0 0 1 3.8 2.2L7.1 19.7a2.2 2.2 0 0 1-3.8-2.2z" fill="#FBBC04"/><path d="M20.7 17.5L14.2 6.2a2.2 2.2 0 0 0-3.8 2.2l6.5 11.3a2.2 2.2 0 0 0 3.8-2.2z" fill="#4285F4"/><circle cx="5.2" cy="18.6" r="2.2" fill="#34A853"/></svg>' },
                    { key: 'meta_ads',        label: 'Meta Ads',        svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="#0668E1"><path d="M16.9 6c-2.1 0-3.6 1.6-4.9 3.6C10.7 7.6 9.2 6 7.1 6 4 6 2 8.7 2 12.4c0 3.4 1.8 5.6 4.4 5.6 2.1 0 3.5-1.4 5.2-4.2l.4-.7.4.7c1.7 2.8 3.1 4.2 5.2 4.2 2.6 0 4.4-2.2 4.4-5.6C22 8.7 20 6 16.9 6zm-10.5 9.8c-1.4 0-2.3-1.3-2.3-3.4 0-2.3 1-4.1 2.9-4.1 1.4 0 2.5 1.2 3.8 3.4l.1.2-.2.3c-1.4 2.4-2.5 3.6-4.3 3.6zm11.2 0c-1.8 0-2.9-1.2-4.3-3.6l-.2-.3.1-.2c1.3-2.2 2.4-3.4 3.8-3.4 1.9 0 2.9 1.8 2.9 4.1 0 2.1-.9 3.4-2.3 3.4z"/></svg>' },
                    { key: 'tiktok_ads',      label: 'TikTok Ads',      svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3.15 15a6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.34-6.34V8.8a8.22 8.22 0 0 0 4.76 1.5v-3.4a4.85 4.85 0 0 1-1-.21z"/></svg>' },
                    { key: 'youtube_ads',     label: 'YouTube Ads',     svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="#FF0000"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31.2 31.2 0 0 0 0 12a31.2 31.2 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31.2 31.2 0 0 0 24 12a31.2 31.2 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>' },
                    { key: 'linkedin_ads',    label: 'LinkedIn Ads',    svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="#0A66C2"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>' },
                    { key: 'shopee_ads',      label: 'Shopee Ads',      svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M6 7h12l1.2 13.2a1.5 1.5 0 0 1-1.5 1.6H6.3a1.5 1.5 0 0 1-1.5-1.6L6 7z" fill="#EE4D2D"/><path d="M9 7a3 3 0 0 1 6 0" stroke="#EE4D2D" stroke-width="2" stroke-linecap="round"/><text x="12" y="17" text-anchor="middle" fill="#fff" font-size="9.5" font-weight="800" font-family="sans-serif">S</text></svg>' },
                    { key: 'tokopedia_ads',   label: 'Tokopedia Ads',   svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M6 7h12l1.2 13.2a1.5 1.5 0 0 1-1.5 1.6H6.3a1.5 1.5 0 0 1-1.5-1.6L6 7z" fill="#03AC0E"/><path d="M9 7a3 3 0 0 1 6 0" stroke="#03AC0E" stroke-width="2" stroke-linecap="round"/><circle cx="10" cy="14" r="1.4" fill="#fff"/><circle cx="14" cy="14" r="1.4" fill="#fff"/></svg>' },
                    { key: 'marketplace_ads', label: 'Marketplace Ads', svg: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l2-5h14l2 5"/><path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9"/><path d="M9 20v-6h6v6"/></svg>' }
                ];
                function adsPlatDef(key) {
                    return ADS_PLATFORM_DEFS.find(p => p.key === key) || ADS_PLATFORM_DEFS[1];
                }
                function ensureAdsByPlatform() {
                    if (!Array.isArray(tpData.ads_platforms) || !tpData.ads_platforms.length) tpData.ads_platforms = ['meta_ads'];
                    if (!tpData.ads_by_platform || typeof tpData.ads_by_platform !== 'object' || Array.isArray(tpData.ads_by_platform)) {
                        tpData.ads_by_platform = {};
                    }
                    const firstPlat = tpData.ads_platforms[0];
                    if (Object.keys(tpData.ads_by_platform).length === 0) {
                        const legacySum = tpData.ads_summary || { spend: 0, impressions: 0, clicks: 0, ctr: '', avg_cpc: '', leads: 0 };
                        const legacyDev = tpData.devices || { mobile: 0, desktop: 0, tablet: 0 };
                        const legacyKw = Array.isArray(tpData.ads_keywords) ? tpData.ads_keywords : [];
                        const legacyCr = Array.isArray(tpData.ads_creatives) ? tpData.ads_creatives : [];
                        tpData.ads_by_platform[firstPlat] = {
                            summary: { ...legacySum },
                            devices: { ...legacyDev },
                            keywords: legacyPlatIsSearch(firstPlat) ? legacyKw : [],
                            creatives: legacyPlatIsSearch(firstPlat) ? [] : legacyCr
                        };
                        if (legacyKw.length && !legacyPlatIsSearch(firstPlat)) {
                            tpData.ads_by_platform['google_ads'] = {
                                summary: { ...legacySum },
                                devices: { ...legacyDev },
                                keywords: legacyKw,
                                creatives: []
                            };
                        }
                    }
                    if (!activeAdsTab || !ADS_PLATFORM_DEFS.some(p => p.key === activeAdsTab)) {
                        activeAdsTab = firstPlat;
                    }
                    if (!tpData.ads_by_platform[activeAdsTab]) {
                        tpData.ads_by_platform[activeAdsTab] = {
                            summary: { spend: 0, impressions: 0, clicks: 0, ctr: '', avg_cpc: '', leads: 0 },
                            devices: { mobile: 0, desktop: 0, tablet: 0 },
                            keywords: [],
                            creatives: []
                        };
                    }
                    return tpData.ads_by_platform[activeAdsTab];
                }
                function legacyPlatIsSearch(pk) {
                    return pk === 'google_ads';
                }
                function syncAdsLegacyTotals() {
                    const plats = Array.isArray(tpData.ads_platforms) ? tpData.ads_platforms : [];
                    let spend = 0, impr = 0, clicks = 0, leads = 0;
                    plats.forEach(pk => {
                        const b = tpData.ads_by_platform?.[pk];
                        if (!b || !b.summary) return;
                        spend += Number(b.summary.spend || 0);
                        impr += Number(b.summary.impressions || 0);
                        clicks += Number(b.summary.clicks || 0);
                        leads += Number(b.summary.leads || 0);
                    });
                    tpData.ads_summary = {
                        spend: Math.round(spend),
                        impressions: Math.round(impr),
                        clicks: Math.round(clicks),
                        ctr: impr > 0 ? Number(((clicks / impr) * 100).toFixed(2)) : 0,
                        avg_cpc: clicks > 0 ? Math.round(spend / clicks) : 0,
                        leads: Math.round(leads)
                    };
                }
                function switchAdsTab(pk) {
                    activeAdsTab = pk;
                    adsSearchQ = '';
                    renderWorkspace();
                }
                function toggleAdsPlatform(pk) {
                    if (!Array.isArray(tpData.ads_platforms)) tpData.ads_platforms = [];
                    const idx = tpData.ads_platforms.indexOf(pk);
                    if (idx >= 0) {
                        if (tpData.ads_platforms.length > 1) {
                            tpData.ads_platforms.splice(idx, 1);
                        } else {
                            showTpToast('Minimal 1 platform harus aktif di Report.', true);
                        }
                    } else {
                        tpData.ads_platforms.push(pk);
                    }
                    syncAdsLegacyTotals();
                    renderWorkspace();
                }
                function fmtRpNum(n) {
                    return Math.round(Number(n || 0)).toLocaleString('id-ID');
                }
                function parseRpNum(v) {
                    return Number(String(v ?? '').replace(/[^\d]/g, '') || 0);
                }
                function resolveAdsEmbedUrl(rawUrl) {
                    const u = String(rawUrl || '').trim();
                    if (!u) return '';
                    const ytM = u.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([A-Za-z0-9_-]{6,})/);
                    if (ytM && ytM[1]) return `https://www.youtube.com/embed/${ytM[1]}`;
                    const ttM = u.match(/tiktok\.com\/.*\/(?:video|photo)\/(\d+)/);
                    if (ttM && ttM[1]) return `https://www.tiktok.com/embed/v2/${ttM[1]}`;
                    const igM = u.match(/instagram\.com\/(?:p|reel|reels|tv)\/([A-Za-z0-9_-]+)/);
                    if (igM && igM[1]) return `https://www.instagram.com/${igM[0].includes('/p/') ? 'p' : 'reel'}/${igM[1]}/embed/`;
                    if (/facebook\.com\//i.test(u) && !/\/(?:login(?:\.php)?|checkpoint|share)(?:[/?#]|$)/i.test(u)) {
                        let fbUrl = u.replace(/\/(posts|videos|photos)\/[^/?#]+\/(\d{6,})(\/?)/i, '/$1/$2$3');
                        try {
                            const parsed = new URL(fbUrl);
                            ['mibextid', 'rdid', 'share_url', '__tn__', '__cft__[0]'].forEach(k => parsed.searchParams.delete(k));
                            fbUrl = parsed.toString();
                        } catch (_) {}
                        const stM = fbUrl.match(/story\.php\?[^#]*story_fbid=([^&]+)&[^#]*id=([^&]+)/i);
                        if (stM) fbUrl = `https://www.facebook.com/permalink.php?story_fbid=${stM[1]}&id=${stM[2]}`;
                        const isVid = /(\/reel\/|\/reels\/|\/videos\/|\/watch)/i.test(fbUrl);
                        return `https://www.facebook.com/plugins/${isVid ? 'video.php' : 'post.php'}?href=${encodeURIComponent(fbUrl)}&show_text=false&width=320`;
                    }
                    return '';
                }
                async function fetchAdsCreativeMetrics(ci, btn) {
                    const bucket = ensureAdsByPlatform();
                    const c = bucket.creatives[ci];
                    if (!c) return;
                    const url = String(c.url || '').trim();
                    if (!url) { showTpToast('Isi link konten terlebih dahulu.', true); return; }
                    const orig = btn ? btn.innerHTML : '';
                    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menarik...'; }
                    try {
                        const res = await fetch({!! json_encode(route('clients.tracker.fetch_social_metrics', [$client->client_id, $serviceId], false)) !!}, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tpCsrf },
                            body: JSON.stringify({ url })
                        });
                        const json = await res.json().catch(() => ({}));
                        if (json.resolved_url) c.resolved_url = json.resolved_url;
                        if (json.thumbnail) c.thumbnail = json.thumbnail;
                        if (!res.ok || !json.ok) {
                            renderWorkspace();
                            showTpToast(json.message || 'Auto-fetch belum tersedia untuk link ini — silakan isi manual.', true);
                            return;
                        }
                        const orgViews = Number(json.views || 0);
                        const orgReach = Number(json.reach || 0);
                        const orgLikes = Number(json.likes || 0);
                        const orgComments = Number(json.comments || 0);
                        const orgShares = Number(json.shares || 0);
                        const orgSaves = Number(json.saves || 0);
                        c.organic = { views: orgViews, reach: orgReach, likes: orgLikes, comments: orgComments, shares: orgShares, saves: orgSaves };
                        const orgEng = orgLikes + orgComments + orgShares + orgSaves;
                        if (!Number(c.impressions || 0) && (orgReach > 0 || orgViews > 0)) {
                            c.impressions = orgReach > 0 ? orgReach : orgViews;
                        }
                        if (!Number(c.clicks || 0) && orgEng > 0) {
                            c.clicks = orgEng;
                        }
                        renderWorkspace();
                        showTpToast(`Metrik berhasil ditarik (${orgViews > 0 ? orgViews.toLocaleString('id-ID') + ' views, ' : ''}${orgLikes} likes, ${orgComments} komentar).`);
                    } catch (e) {
                        showTpToast('Gagal terhubung ke server.', true);
                    } finally {
                        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
                    }
                }
                function addAdsCreative() {
                    const bucket = ensureAdsByPlatform();
                    if (!Array.isArray(bucket.creatives)) bucket.creatives = [];
                    bucket.creatives.push({ title: '', platform: activeAdsTab, url: '', resolved_url: '', thumbnail: '', spend: 0, impressions: 0, clicks: 0, leads: 0, organic: null });
                    if (!tpData.ads_platforms.includes(activeAdsTab)) tpData.ads_platforms.push(activeAdsTab);
                    renderWorkspace();
                }
                function autoSumAdsFromKeywords() {
                    const bucket = ensureAdsByPlatform();
                    const rows = legacyPlatIsSearch(activeAdsTab) ? (bucket.keywords || []) : (bucket.creatives || []);
                    if (!rows.length) { showTpToast('Belum ada data pada tab ini untuk dihitung.'); return; }
                    let spend = 0, impr = 0, clicks = 0, leads = 0;
                    rows.forEach(k => {
                        spend += Number(k.spend || 0);
                        impr += Number(k.impressions || 0);
                        clicks += Number(k.clicks || 0);
                        leads += Number(k.leads || 0);
                    });
                    bucket.summary = {
                        spend: Math.round(spend),
                        impressions: Math.round(impr),
                        clicks: Math.round(clicks),
                        ctr: impr > 0 ? Number(((clicks / impr) * 100).toFixed(2)) : 0,
                        avg_cpc: clicks > 0 ? Math.round(spend / clicks) : 0,
                        leads: Math.round(leads)
                    };
                    syncAdsLegacyTotals();
                    renderWorkspace();
                    showTpToast(`Ringkasan ${adsPlatDef(activeAdsTab).label} dihitung otomatis.`);
                }
                function renderAdsWorkspace(root) {
                    const bucket = ensureAdsByPlatform();
                    bucket.summary = bucket.summary || { spend: 0, impressions: 0, clicks: 0, ctr: '', avg_cpc: '', leads: 0 };
                    bucket.devices = bucket.devices || { mobile: 0, desktop: 0, tablet: 0 };
                    bucket.keywords = Array.isArray(bucket.keywords) ? bucket.keywords : [];
                    bucket.creatives = Array.isArray(bucket.creatives) ? bucket.creatives : [];

                    const curDef = adsPlatDef(activeAdsTab);
                    const isSearchTab = legacyPlatIsSearch(activeAdsTab);
                    const isShownInReport = tpData.ads_platforms.includes(activeAdsTab);
                    const s = bucket.summary;
                    const dv = bucket.devices;
                    const kws = bucket.keywords;
                    const crs = bucket.creatives;

                    const sSpend = Number(s.spend || 0), sImpr = Number(s.impressions || 0), sClicks = Number(s.clicks || 0), sLeads = Number(s.leads || 0);
                    const sCtr = sImpr > 0 ? ((sClicks / sImpr) * 100).toFixed(2) : (s.ctr || '0');
                    const sCpc = sClicks > 0 ? Math.round(sSpend / sClicks) : Number(s.avg_cpc || 0);
                    const sCpl = sLeads > 0 ? Math.round(sSpend / sLeads) : 0;

                    const dvMob = Number(dv.mobile || 0), dvDsk = Number(dv.desktop || 0);
                    const dvSum = dvMob + dvDsk;
                    const dvTot = Math.max(1, dvSum);
                    const pMob = dvSum > 0 ? Math.round((dvMob / dvTot) * 100) : 0;
                    const pDsk = dvSum > 0 ? Math.max(0, 100 - pMob) : 0;

                    const platTabs = ADS_PLATFORM_DEFS.map(p => {
                        const isCur = p.key === activeAdsTab;
                        const isActiveRep = tpData.ads_platforms.includes(p.key);
                        const dot = isActiveRep ? `<span style="width:5px;height:5px;border-radius:50%;background:${isCur ? '#0a0e12' : '#22c55e'};flex-shrink:0;"></span>` : '';
                        return `<button type="button" class="ads-tab ${isCur ? 'active' : ''}" onclick="switchAdsTab('${p.key}')">${p.svg}<span>${p.label}</span>${dot}</button>`;
                    }).join('');

                    const creativeCards = crs.length ? crs.map((c, ci) => {
                        const emb = resolveAdsEmbedUrl(c.resolved_url || c.url || '');
                        const cSp = Number(c.spend || 0), cIm = Number(c.impressions || 0), cCl = Number(c.clicks || 0), cLd = Number(c.leads || 0);
                        const cCtr = cIm > 0 ? ((cCl / cIm) * 100).toFixed(2) : '0';
                        const cCpl = cLd > 0 ? Math.round(cSp / cLd) : 0;
                        const org = c.organic && typeof c.organic === 'object' ? c.organic : null;
                        const orgStrip = org ? `
                        <div class="ads-org-strip">
                            <span>${Number(org.views||0).toLocaleString('id-ID')} views</span>
                            ${Number(org.reach||0) > 0 ? `<span>${Number(org.reach).toLocaleString('id-ID')} reach</span>` : ''}
                            <span>${Number(org.likes||0).toLocaleString('id-ID')} likes</span>
                            <span>${Number(org.comments||0).toLocaleString('id-ID')} komen</span>
                            <span>${Number(org.shares||0).toLocaleString('id-ID')} share</span>
                            <span>${Number(org.saves||0).toLocaleString('id-ID')} save</span>
                        </div>` : '';
                        const mediaHtml = emb
                            ? `<iframe src="${esc(emb)}" scrolling="no" style="width:100%;height:100%;border:0;background:#0f172a;overflow:hidden;" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe>`
                            : (c.thumbnail
                                    ? `<img src="${esc(c.thumbnail)}" alt="Preview" style="width:100%;height:100%;object-fit:cover;">`
                                    : `<div style="display:flex;flex-direction:column;align-items:center;gap:6px;color:var(--text-muted);padding:12px;text-align:center;">${curDef.svg}<span style="font-size:0.64rem;font-weight:500;">Preview</span></div>`);
                        return `
                        <div class="ads-cr-card">
                            <div class="ads-cr-media">${mediaHtml}</div>
                            <div class="ads-cr-body">
                                <div class="ads-cr-head">
                                    <input type="text" class="f-inp ads-inp" style="flex:1;min-width:140px;font-weight:500;" value="${esc(c.title || '')}" placeholder="Nama kampanye / judul materi" oninput="tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].title=this.value">
                                    <button type="button" class="ads-mini-btn" onclick="fetchAdsCreativeMetrics(${ci}, this)" title="Tarik metrik & thumbnail"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--lime-solid);"></i> Tarik</button>
                                    <button type="button" class="ads-del-btn" onclick="tpData.ads_by_platform['${activeAdsTab}'].creatives.splice(${ci},1);renderWorkspace()" title="Hapus">&times;</button>
                                </div>
                                <input type="url" class="f-inp ads-inp" value="${esc(c.url || '')}" placeholder="Link IG Reel/Post, TikTok, FB, YouTube, atau Produk..." onchange="tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].url=this.value;tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].resolved_url='';renderWorkspace()">
                                ${orgStrip}
                                <div class="ads-cr-metrics">
                                    <div><label class="ads-lbl">Spend (Rp)</label><input type="text" inputmode="numeric" class="f-inp ads-inp" value="${fmtRpNum(cSp)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].spend=parseRpNum(this.value)" onblur="this.value=fmtRpNum(tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].spend)"></div>
                                    <div><label class="ads-lbl">Impressions</label><input type="number" min="0" class="f-inp ads-inp" value="${cIm}" oninput="tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].impressions=Number(this.value||0)"></div>
                                    <div><label class="ads-lbl">Clicks / Views</label><input type="number" min="0" class="f-inp ads-inp" value="${cCl}" oninput="tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].clicks=Number(this.value||0)"></div>
                                    <div><label class="ads-lbl">Leads / Order</label><input type="number" min="0" class="f-inp ads-inp" style="color:#16a34a;font-weight:600;" value="${cLd}" oninput="tpData.ads_by_platform['${activeAdsTab}'].creatives[${ci}].leads=Number(this.value||0)"></div>
                                </div>
                                <div class="ads-cr-foot">
                                    <span>CTR <strong style="font-weight:600;color:var(--text);">${cCtr}%</strong>${cCpl > 0 ? ` &bull; CPL <strong style="font-weight:600;color:#16a34a;">Rp ${fmtRpNum(cCpl)}</strong>` : ''}</span>
                                    ${c.url ? `<a href="${esc(c.url)}" target="_blank" rel="noopener" style="color:var(--text-muted);text-decoration:none;font-weight:500;">Buka Link ↗</a>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                    }).join('') : `<div style="text-align:center;padding:24px;color:var(--text-muted);font-size:0.76rem;font-weight:400;">Belum ada konten iklan ${curDef.label}. Klik <strong>+ Tambah Konten</strong> untuk mulai.</div>`;

                    const qLow = (adsSearchQ || '').toLowerCase().trim();
                    const filteredIdx = kws.map((k, ki) => ({ k, ki })).filter(({ k }) => !qLow || String(k.keyword || '').toLowerCase().includes(qLow));

                    const kwRows = filteredIdx.length ? filteredIdx.map(({ k, ki }) => `
                        <tr>
                            <td style="text-align:center;color:var(--text-muted);font-weight:500;font-size:0.72rem;">${ki + 1}</td>
                            <td><input type="text" class="s-cell-inp" value="${esc(k.keyword || '')}" placeholder="Search keyword..." oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].keyword=this.value"></td>
                            <td><input type="number" min="0" class="m-num-inp" style="width:72px;" value="${Number(k.clicks || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].clicks=Number(this.value||0)"></td>
                            <td><input type="number" min="0" class="m-num-inp" style="width:86px;" value="${Number(k.impressions || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].impressions=Number(this.value||0)"></td>
                            <td><input type="text" class="m-num-inp" style="width:64px;" value="${esc(k.ctr ?? '')}" placeholder="%" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].ctr=this.value"></td>
                            <td><input type="number" min="0" class="m-num-inp" style="width:86px;" value="${Number(k.avg_cpc || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].avg_cpc=Number(this.value||0)"></td>
                            <td><input type="number" min="0" class="m-num-inp" style="width:96px;" value="${Number(k.spend || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].spend=Number(this.value||0)"></td>
                            <td><input type="number" min="0" class="m-num-inp" style="width:68px;color:#16a34a;font-weight:600;" value="${Number(k.leads || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].leads=Number(this.value||0)"></td>
                            <td><button type="button" class="ads-del-btn" onclick="tpData.ads_by_platform['${activeAdsTab}'].keywords.splice(${ki},1);renderWorkspace()">&times;</button></td>
                        </tr>
                    `).join('') : '<tr><td colspan="9" style="text-align:center;padding:22px;color:var(--text-muted);font-weight:400;">Belum ada keyword Google Ads.</td></tr>';

                    const kwMobileCards = filteredIdx.length ? filteredIdx.map(({ k, ki }) => `
                        <div class="ads-kw-mob">
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span style="font-size:0.7rem;font-weight:500;color:var(--text-muted);">#${ki + 1}</span>
                                <input type="text" class="f-inp ads-inp" value="${esc(k.keyword || '')}" placeholder="Search keyword" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].keyword=this.value" style="flex:1;">
                                <button type="button" class="ads-del-btn" onclick="tpData.ads_by_platform['${activeAdsTab}'].keywords.splice(${ki},1);renderWorkspace()">&times;</button>
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;">
                                <div><label class="ads-lbl">Clicks</label><input type="number" min="0" class="f-inp ads-inp" value="${Number(k.clicks || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].clicks=Number(this.value||0)"></div>
                                <div><label class="ads-lbl">Impr.</label><input type="number" min="0" class="f-inp ads-inp" value="${Number(k.impressions || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].impressions=Number(this.value||0)"></div>
                                <div><label class="ads-lbl">CTR %</label><input type="text" class="f-inp ads-inp" value="${esc(k.ctr ?? '')}" placeholder="Auto" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].ctr=this.value"></div>
                                <div><label class="ads-lbl">Avg. CPC</label><input type="number" min="0" class="f-inp ads-inp" value="${Number(k.avg_cpc || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].avg_cpc=Number(this.value||0)"></div>
                                <div><label class="ads-lbl">Spend</label><input type="number" min="0" class="f-inp ads-inp" value="${Number(k.spend || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].spend=Number(this.value||0)"></div>
                                <div><label class="ads-lbl">Leads</label><input type="number" min="0" class="f-inp ads-inp" style="color:#16a34a;font-weight:600;" value="${Number(k.leads || 0)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].keywords[${ki}].leads=Number(this.value||0)"></div>
                            </div>
                        </div>
                    `).join('') : '<div style="text-align:center;padding:18px;color:var(--text-muted);font-size:0.74rem;font-weight:400;">Belum ada keyword Google Ads.</div>';

                    root.innerHTML = `
                        <style>
                            .ads-tab-bar{display:flex;gap:6px;overflow-x:auto;flex-wrap:nowrap;scrollbar-width:none;-webkit-overflow-scrolling:touch;padding-bottom:12px;border-bottom:1px solid var(--divider);margin-bottom:14px;}
                            .ads-tab-bar::-webkit-scrollbar{display:none;}
                            .ads-tab{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text-muted);font-family:inherit;font-size:0.73rem;font-weight:500;cursor:pointer;white-space:nowrap;flex-shrink:0;transition:all .15s;}
                            .ads-tab:hover{color:var(--text);}
                            .ads-tab.active{background:var(--lime-solid);border-color:var(--lime-solid);color:#0a0e12;font-weight:600;}
                            .ads-top-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(240px,0.8fr);gap:12px;align-items:stretch;}
                            .ads-sub-card{border:1px solid var(--card-border);border-radius:14px;background:var(--pill-bg);padding:14px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;}
                            .ads-sub-head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
                            .ads-sub-title{font-size:0.8rem;font-weight:600;color:var(--text);}
                            .ads-lbl{display:block;font-size:0.64rem;font-weight:500;color:var(--text-muted);text-transform:uppercase;letter-spacing:.03em;margin-bottom:4px;}
                            .ads-inp{font-size:0.75rem!important;font-weight:500!important;padding:7px 10px!important;border-radius:10px!important;background:var(--card-bg)!important;}
                            .ads-mini-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:999px;border:1px solid var(--card-border);background:var(--card-bg);color:var(--text);font-family:inherit;font-size:0.69rem;font-weight:500;cursor:pointer;white-space:nowrap;transition:.15s;}
                            .ads-mini-btn.on{background:rgba(184,248,59,0.2);border-color:var(--lime-solid);color:var(--text);}
                            .ads-del-btn{width:28px;height:28px;border-radius:999px;border:1px solid rgba(239,68,68,0.22);background:rgba(239,68,68,0.08);color:#ef4444;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
                            .ads-chip-row{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}
                            .ads-auto-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;background:var(--card-bg);border:1px solid var(--card-border);font-size:0.68rem;font-weight:400;color:var(--text-muted);}
                            .ads-auto-chip strong{font-weight:600;color:var(--text);}
                            .ads-cr-card{display:flex;gap:14px;padding:12px;border:1px solid var(--card-border);border-radius:14px;background:var(--pill-bg);align-items:flex-start;}
                            .ads-cr-media{width:168px;min-width:168px;aspect-ratio:4/5;border-radius:11px;overflow:hidden;border:1px solid var(--card-border);background:#0f172a;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
                            .ads-cr-body{flex:1;min-width:0;display:flex;flex-direction:column;gap:9px;padding-top:2px;}
                            .ads-cr-head{display:flex;align-items:center;gap:6px;}
                            .ads-cr-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;}
                            .ads-cr-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:0.69rem;color:var(--text-muted);font-weight:400;padding-top:2px;}
                            .ads-org-strip{display:flex;gap:10px;flex-wrap:wrap;padding:6px 10px;border-radius:9px;background:rgba(184,248,59,0.1);border:1px solid rgba(184,248,59,0.28);font-size:0.68rem;font-weight:500;color:var(--text);}
                            .ads-mob-list{display:none;}
                            .ads-kw-mob{display:flex;flex-direction:column;gap:8px;padding:11px;border:1px solid var(--card-border);border-radius:12px;background:var(--pill-bg);}
                            .ads-desk-tbl table th{font-size:0.66rem!important;font-weight:600!important;text-transform:uppercase;letter-spacing:.04em;color:var(--text-muted)!important;padding:8px 8px!important;}
                            @media (max-width:900px){
                                .ads-top-grid{grid-template-columns:1fr!important;}
                            }
                            @media (max-width:768px){
                                .ads-desk-tbl{display:none!important;}
                                .ads-mob-list{display:flex;flex-direction:column;gap:8px;}
                                .ads-cr-card{flex-direction:column!important;align-items:stretch!important;}
                                .ads-cr-media{width:100%!important;max-width:240px!important;min-width:0!important;margin:0 auto!important;}
                                .ads-cr-metrics{grid-template-columns:repeat(2,minmax(0,1fr))!important;}
                            }
                        </style>
                        <div class="tp-canvas" style="margin-bottom:14px;">
                            <div class="ads-tab-bar">${platTabs}</div>

                            <div class="ads-top-grid">
                                <div class="ads-sub-card">
                                    <div class="ads-sub-head">
                                        <span class="ads-sub-title">Ringkasan ${curDef.label}</span>
                                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                            <button type="button" class="ads-mini-btn ${isShownInReport ? 'on' : ''}" onclick="toggleAdsPlatform('${activeAdsTab}')">
                                                <i class="fa-solid ${isShownInReport ? 'fa-eye' : 'fa-eye-slash'}" style="font-size:0.64rem;"></i>
                                                <span>${isShownInReport ? 'Tampil di Report' : 'Sembunyikan'}</span>
                                            </button>
                                            <button type="button" class="ads-mini-btn" onclick="autoSumAdsFromKeywords()">
                                                <i class="fa-solid fa-calculator" style="color:var(--lime-solid);font-size:0.64rem;"></i> Hitung
                                            </button>
                                        </div>
                                    </div>
                                    <div class="ads-cr-metrics">
                                        <div><label class="ads-lbl">Spend (Rp)</label><input type="text" inputmode="numeric" class="f-inp ads-inp" value="${fmtRpNum(sSpend)}" oninput="tpData.ads_by_platform['${activeAdsTab}'].summary.spend=parseRpNum(this.value);syncAdsLegacyTotals();" onblur="this.value=fmtRpNum(tpData.ads_by_platform['${activeAdsTab}'].summary.spend)"></div>
                                        <div><label class="ads-lbl">Impressions</label><input type="number" min="0" class="f-inp ads-inp" value="${sImpr}" oninput="tpData.ads_by_platform['${activeAdsTab}'].summary.impressions=Number(this.value||0);syncAdsLegacyTotals();"></div>
                                        <div><label class="ads-lbl">Clicks</label><input type="number" min="0" class="f-inp ads-inp" value="${sClicks}" oninput="tpData.ads_by_platform['${activeAdsTab}'].summary.clicks=Number(this.value||0);syncAdsLegacyTotals();"></div>
                                        <div><label class="ads-lbl">Leads / Order</label><input type="number" min="0" class="f-inp ads-inp" style="color:#16a34a;font-weight:600;" value="${sLeads}" oninput="tpData.ads_by_platform['${activeAdsTab}'].summary.leads=Number(this.value||0);syncAdsLegacyTotals();"></div>
                                    </div>
                                    <div class="ads-chip-row">
                                        <span class="ads-auto-chip">CTR <strong>${sCtr}%</strong></span>
                                        <span class="ads-auto-chip">CPC <strong>Rp ${fmtRpNum(sCpc)}</strong></span>
                                        <span class="ads-auto-chip">CPL <strong style="color:#16a34a;">${sCpl > 0 ? 'Rp ' + fmtRpNum(sCpl) : '-'}</strong></span>
                                    </div>
                                </div>

                                <div class="ads-sub-card">
                                    <div class="ads-sub-head">
                                        <span class="ads-sub-title">Perangkat (%)</span>
                                        <span style="font-size:0.68rem;font-weight:500;color:${dvSum === 100 || dvSum === 0 ? 'var(--text-muted)' : '#d97706'};">${dvSum > 0 ? `${pMob}% · ${pDsk}%` : 'Opsional'}</span>
                                    </div>
                                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">
                                        <div><label class="ads-lbl">Mobile (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp ads-inp" value="${dvMob}" oninput="tpData.ads_by_platform['${activeAdsTab}'].devices.mobile=Number(this.value||0)"></div>
                                        <div><label class="ads-lbl">Desktop (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp ads-inp" value="${dvDsk}" oninput="tpData.ads_by_platform['${activeAdsTab}'].devices.desktop=Number(this.value||0)"></div>
                                    </div>
                                    <div>
                                        <div style="height:6px;border-radius:999px;background:rgba(148,163,184,0.22);overflow:hidden;display:flex;">
                                            <div style="width:${pMob}%;background:var(--lime-solid);"></div>
                                            <div style="width:${pDsk}%;background:#38bdf8;"></div>
                                        </div>
                                        <div style="display:flex;justify-content:space-between;font-size:0.64rem;font-weight:400;color:var(--text-muted);margin-top:5px;">
                                            <span><span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--lime-solid);margin-right:4px;"></span>Mobile</span>
                                            <span><span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#38bdf8;margin-right:4px;"></span>Desktop</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        ${!isSearchTab ? `
                        <div class="tp-canvas">
                            <div class="tp-sec-head" style="flex-wrap:wrap;gap:8px;">
                                <div class="tp-sec-title" style="font-weight:600;font-size:0.86rem;"><span>Konten Iklan</span><span class="tp-badge" style="font-weight:500;">${crs.length}</span></div>
                                <button type="button" class="tp-btn prim" style="font-weight:600;font-size:0.73rem;padding:6px 12px;" onclick="addAdsCreative()"><i class="fa-solid fa-plus"></i> Tambah Konten</button>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:10px;">${creativeCards}</div>
                        </div>
                        ` : `
                        <div class="tp-canvas">
                            <div class="tp-sec-head" style="flex-wrap:wrap;gap:8px;">
                                <div class="tp-sec-title" style="font-weight:600;font-size:0.86rem;"><span>Search Keyword</span><span class="tp-badge" style="font-weight:500;">${kws.length}</span></div>
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <input type="text" class="f-inp ads-inp" placeholder="Cari keyword..." value="${esc(adsSearchQ)}" oninput="adsSearchQ=this.value;renderWorkspace();" style="width:160px;">
                                    <button type="button" class="tp-btn prim" style="font-weight:600;font-size:0.73rem;padding:6px 12px;" onclick="tpData.ads_by_platform['${activeAdsTab}'].keywords.push({keyword:'',clicks:0,impressions:0,ctr:'',avg_cpc:0,spend:0,leads:0});if(!tpData.ads_platforms.includes('${activeAdsTab}'))tpData.ads_platforms.push('${activeAdsTab}');renderWorkspace()"><i class="fa-solid fa-plus"></i> Tambah</button>
                                </div>
                            </div>
                            <div class="tbl-wrap ads-desk-tbl" style="overflow-x:auto;">
                                <table class="seo-sheet-tbl" style="width:100%;">
                                    <thead>
                                        <tr>
                                            <th style="width:36px;text-align:center;">#</th>
                                            <th>Search Keyword</th>
                                            <th style="width:82px;text-align:center;">Clicks</th>
                                            <th style="width:94px;text-align:center;">Impressions</th>
                                            <th style="width:74px;text-align:center;">CTR</th>
                                            <th style="width:94px;text-align:center;">Avg. CPC</th>
                                            <th style="width:104px;text-align:center;">Spend</th>
                                            <th style="width:76px;text-align:center;">Leads</th>
                                            <th style="width:42px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>${kwRows}</tbody>
                                </table>
                            </div>
                            <div class="ads-mob-list">${kwMobileCards}</div>
                        </div>
                        `}
                    `;
                }

                const APP_TYPES_LIST = [
                    'Mobile App (Android/iOS)',
                    'Web App / SaaS',
                    'Dashboard / ERP Internal',
                    'POS / Kasir',
                    'Booking / Reservasi',
                    'E-Commerce App',
                    'PWA (Progressive Web App)',
                    'Custom'
                ];
                const APP_PLATS_DEFS = [
                    { key: 'android', label: 'Android', svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="#3DDC84"><path d="M17.6 9.48l1.84-3.18a.63.63 0 1 0-1.09-.63l-1.88 3.24a11.46 11.46 0 0 0-8.94 0L5.65 5.67a.63.63 0 1 0-1.09.63L6.4 9.48A10.8 10.8 0 0 0 1 18h22a10.8 10.8 0 0 0-5.4-8.52zM7 15.25a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5zm10 0a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5z"/></svg>' },
                    { key: 'ios',     label: 'iOS',     svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.96 6.32c.68-.82 1.14-1.97 1.01-3.12-.98.04-2.17.65-2.87 1.47-.63.72-1.18 1.89-1.03 3.01 1.1.08 2.21-.54 2.89-1.36z"/></svg>' },
                    { key: 'web',     label: 'Web App', svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>' },
                    { key: 'desktop', label: 'Desktop', svg: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>' }
                ];
                let activeAppsTab = 'overview';
                let activeBrandTab = 'identity';

                function toggleAppPlatform(pk) {
                    tpData.apps = tpData.apps || {};
                    if (!Array.isArray(tpData.apps.platforms)) tpData.apps.platforms = [];
                    const i = tpData.apps.platforms.indexOf(pk);
                    if (i >= 0) {
                        if (tpData.apps.platforms.length > 1) tpData.apps.platforms.splice(i, 1);
                    } else {
                        tpData.apps.platforms.push(pk);
                    }
                    renderWorkspace();
                }

                function renderAppsWorkspace(root) {
                    tpData.apps = tpData.apps || {};
                    const a = tpData.apps;
                    if (!Array.isArray(a.platforms)) a.platforms = ['android', 'web'];
                    if (!Array.isArray(a.modules)) a.modules = [];
                    const mDone = a.modules.filter(m => String(m.status || '').toLowerCase() === 'done').length;
                    const pctCalc = a.modules.length ? Math.round((mDone / a.modules.length) * 100) : (String(a.status || '').toLowerCase().includes('live') ? 100 : 40);
                    const appTypeLbl = (a.app_type === 'Custom' && a.app_type_custom) ? a.app_type_custom : (a.app_type || 'Web App / SaaS');

                    const platPills = APP_PLATS_DEFS.map(p => {
                        const on = a.platforms.includes(p.key);
                        return `<button type="button" class="ads-tab ${on ? 'active' : ''}" onclick="toggleAppPlatform('${p.key}')">${p.svg}<span>${p.label}</span></button>`;
                    }).join('');

                    const modRows = a.modules.length ? a.modules.map((m, mi) => `
                    <div class="ads-kw-mob" style="padding:10px 12px;">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <input type="text" class="f-inp ads-inp" style="flex:1;min-width:150px;" value="${esc(m.name || '')}" placeholder="Nama modul / fitur" oninput="tpData.apps.modules[${mi}].name=this.value">
                            <select class="f-inp ads-inp" style="width:auto;min-width:96px;" onchange="tpData.apps.modules[${mi}].platform=this.value">
                                ${['All', 'Android', 'iOS', 'Web', 'Admin'].map(pl => `<option value="${pl}" ${(m.platform || 'All') === pl ? 'selected' : ''}>${pl}</option>`).join('')}
                            </select>
                            <select class="f-inp ads-inp" style="width:auto;min-width:104px;" onchange="tpData.apps.modules[${mi}].status=this.value;renderWorkspace()">
                                ${['Todo', 'Progress', 'Testing', 'Done'].map(st => `<option value="${st}" ${(m.status || 'Todo') === st ? 'selected' : ''}>${st}</option>`).join('')}
                            </select>
                            <button type="button" class="ads-del-btn" onclick="tpData.apps.modules.splice(${mi},1);renderWorkspace()">&times;</button>
                        </div>
                        <input type="text" class="f-inp ads-inp" value="${esc(m.note || '')}" placeholder="Catatan singkat / revisi (opsional)" oninput="tpData.apps.modules[${mi}].note=this.value">
                    </div>
                `).join('') : '<div style="text-align:center;padding:22px;color:var(--text-muted);font-size:0.75rem;font-weight:400;">Belum ada modul fitur. Klik <strong>+ Tambah Modul</strong>.</div>';

                    root.innerHTML = `
                    <style>
                        .ads-tab-bar{display:flex;gap:6px;overflow-x:auto;flex-wrap:nowrap;scrollbar-width:none;padding-bottom:12px;border-bottom:1px solid var(--divider);margin-bottom:14px;}
                        .ads-tab-bar::-webkit-scrollbar{display:none;}
                        .ads-tab{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text-muted);font-family:inherit;font-size:0.73rem;font-weight:500;cursor:pointer;white-space:nowrap;flex-shrink:0;}
                        .ads-tab.active{background:var(--lime-solid);border-color:var(--lime-solid);color:#0a0e12;font-weight:600;}
                        .ads-lbl{display:block;font-size:0.64rem;font-weight:500;color:var(--text-muted);text-transform:uppercase;letter-spacing:.03em;margin-bottom:4px;}
                        .ads-inp{font-size:0.75rem!important;font-weight:500!important;padding:7px 10px!important;border-radius:10px!important;background:var(--card-bg)!important;}
                        .ads-sub-card{border:1px solid var(--card-border);border-radius:14px;background:var(--pill-bg);padding:14px;display:flex;flex-direction:column;gap:10px;}
                        .ads-kw-mob{display:flex;flex-direction:column;gap:8px;padding:11px;border:1px solid var(--card-border);border-radius:12px;background:var(--pill-bg);}
                        .ads-del-btn{width:28px;height:28px;border-radius:999px;border:1px solid rgba(239,68,68,0.22);background:rgba(239,68,68,0.08);color:#ef4444;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
                        .ab-kpi{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:14px;}
                        .ab-kpi-box{border:1px solid var(--card-border);border-radius:12px;background:var(--pill-bg);padding:10px 12px;}
                        .ab-kpi-k{font-size:0.63rem;font-weight:500;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;}
                        .ab-kpi-v{font-size:0.92rem;font-weight:600;color:var(--text);margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
                        .ab-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
                        .ab-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;}
                        @media (max-width:768px){.ab-kpi{grid-template-columns:repeat(2,minmax(0,1fr))!important;}.ab-grid-2,.ab-grid-3{grid-template-columns:1fr!important;}}
                    </style>
                    <div class="tp-canvas" style="margin-bottom:14px;">
                        <div class="ab-kpi">
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Progress</div><div class="ab-kpi-v" style="color:#16a34a;">${pctCalc}%</div></div>
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Modul Selesai</div><div class="ab-kpi-v">${mDone} / ${a.modules.length}</div></div>
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Jenis Aplikasi</div><div class="ab-kpi-v">${esc(appTypeLbl)}</div></div>
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Status &bull; Build</div><div class="ab-kpi-v">${esc(a.status || 'Development')} (${esc(a.version || 'v1.0.0')})</div></div>
                        </div>
                        <div class="ads-tab-bar" style="margin-bottom:0;border-bottom:none;padding-bottom:0;">
                            <button type="button" class="ads-tab ${activeAppsTab === 'overview' ? 'active' : ''}" onclick="activeAppsTab='overview';renderWorkspace()">Info &amp; Build</button>
                            <button type="button" class="ads-tab ${activeAppsTab === 'modules' ? 'active' : ''}" onclick="activeAppsTab='modules';renderWorkspace()">Modul &amp; Fitur (${a.modules.length})</button>
                            <button type="button" class="ads-tab ${activeAppsTab === 'access' ? 'active' : ''}" onclick="activeAppsTab='access';renderWorkspace()">Akses &amp; Source Code</button>
                        </div>
                    </div>

                    ${activeAppsTab === 'overview' ? `
                    <div class="tp-canvas">
                        <div class="ads-sub-card" style="margin-bottom:12px;">
                            <div class="ab-grid-3">
                                <div>
                                    <label class="ads-lbl">Jenis Aplikasi</label>
                                    <select class="f-inp ads-inp" onchange="tpData.apps.app_type=this.value;renderWorkspace()">
                                        ${APP_TYPES_LIST.map(t => `<option value="${t}" ${(a.app_type || 'Web App / SaaS') === t ? 'selected' : ''}>${t}</option>`).join('')}
                                    </select>
                                </div>
                                ${(a.app_type === 'Custom') ? `<div><label class="ads-lbl">Jenis Custom (Isi Sendiri)</label><input type="text" class="f-inp ads-inp" value="${esc(a.app_type_custom || '')}" placeholder="Contoh: Fleet Tracking App" oninput="tpData.apps.app_type_custom=this.value"></div>` : `<div><label class="ads-lbl">Tech Stack</label><input type="text" class="f-inp ads-inp" value="${esc(a.tech_stack || '')}" placeholder="Flutter, Laravel, Firebase..." oninput="tpData.apps.tech_stack=this.value"></div>`}
                                <div>
                                    <label class="ads-lbl">Scope / Penggunaan</label>
                                    <select class="f-inp ads-inp" onchange="tpData.apps.scope=this.value">
                                        ${['Internal', 'Publik', 'Internal & Publik'].map(sc => `<option value="${sc}" ${(a.scope || 'Internal & Publik') === sc ? 'selected' : ''}>${sc}</option>`).join('')}
                                    </select>
                                </div>
                            </div>
                            <div class="ab-grid-3">
                                <div>
                                    <label class="ads-lbl">Status Rilis</label>
                                    <select class="f-inp ads-inp" onchange="tpData.apps.status=this.value;renderWorkspace()">
                                        ${['UI/UX', 'Development', 'Testing / QA', 'Review Store', 'Live'].map(st => `<option value="${st}" ${(a.status || 'Development') === st ? 'selected' : ''}>${st}</option>`).join('')}
                                    </select>
                                </div>
                                <div><label class="ads-lbl">Versi Build</label><input type="text" class="f-inp ads-inp" value="${esc(a.version || 'v1.0.0')}" placeholder="v1.0.0" oninput="tpData.apps.version=this.value"></div>
                                ${(a.app_type === 'Custom') ? `<div><label class="ads-lbl">Tech Stack</label><input type="text" class="f-inp ads-inp" value="${esc(a.tech_stack || '')}" placeholder="Flutter, Laravel..." oninput="tpData.apps.tech_stack=this.value"></div>` : `<div><label class="ads-lbl">Platform Target</label><div style="display:flex;gap:5px;flex-wrap:wrap;">${platPills}</div></div>`}
                            </div>
                            ${(a.app_type === 'Custom') ? `<div><label class="ads-lbl">Platform Target</label><div style="display:flex;gap:6px;flex-wrap:wrap;">${platPills}</div></div>` : ''}
                        </div>
                        <div class="ads-sub-card">
                            <div class="ab-grid-3">
                                <div><label class="ads-lbl">Link Prototype / Figma</label><input type="url" class="f-inp ads-inp" value="${esc(a.figma_url || '')}" placeholder="https://figma.com/..." oninput="tpData.apps.figma_url=this.value"></div>
                                <div><label class="ads-lbl">Link Test Build / APK / Staging</label><input type="url" class="f-inp ads-inp" value="${esc(a.staging_url || '')}" placeholder="https://..." oninput="tpData.apps.staging_url=this.value"></div>
                                <div><label class="ads-lbl">Link Live Web App</label><input type="url" class="f-inp ads-inp" value="${esc(a.live_url || '')}" placeholder="https://..." oninput="tpData.apps.live_url=this.value"></div>
                            </div>
                            <div><label class="ads-lbl">Changelog / Catatan Update</label><textarea class="f-inp ads-inp" rows="2" placeholder="Ringkasan progres build terbaru untuk klien..." oninput="tpData.apps.changelog=this.value">${esc(a.changelog || '')}</textarea></div>
                        </div>
                    </div>
                    ` : (activeAppsTab === 'modules' ? `
                    <div class="tp-canvas">
                        <div class="tp-sec-head" style="flex-wrap:wrap;gap:8px;">
                            <div class="tp-sec-title" style="font-weight:600;font-size:0.86rem;"><span>Daftar Modul &amp; Fitur</span><span class="tp-badge" style="font-weight:500;">${a.modules.length}</span></div>
                            <button type="button" class="tp-btn prim" style="font-weight:600;font-size:0.73rem;padding:6px 12px;" onclick="tpData.apps.modules.push({name:'',platform:'All',status:'Todo',note:''});renderWorkspace()"><i class="fa-solid fa-plus"></i> Tambah Modul</button>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:8px;">${modRows}</div>
                    </div>
                    ` : `
                    <div class="tp-canvas">
                        <div class="ads-sub-card" style="margin-bottom:12px;">
                            <div class="ab-grid-2">
                                <div><label class="ads-lbl">Status Google Play Store</label><select class="f-inp ads-inp" onchange="tpData.apps.play_status=this.value">${['Tidak Pakai','Draft','Review','Published'].map(x => `<option value="${x}" ${(a.play_status||'Draft')===x?'selected':''}>${x}</option>`).join('')}</select></div>
                                <div><label class="ads-lbl">Link Google Play Store</label><input type="url" class="f-inp ads-inp" value="${esc(a.playstore_url || '')}" placeholder="https://play.google.com/store/apps/..." oninput="tpData.apps.playstore_url=this.value"></div>
                                <div><label class="ads-lbl">Status Apple App Store</label><select class="f-inp ads-inp" onchange="tpData.apps.apple_status=this.value">${['Tidak Pakai','Draft','Review','Published'].map(x => `<option value="${x}" ${(a.apple_status||'Draft')===x?'selected':''}>${x}</option>`).join('')}</select></div>
                                <div><label class="ads-lbl">Link Apple App Store</label><input type="url" class="f-inp ads-inp" value="${esc(a.appstore_url || '')}" placeholder="https://apps.apple.com/..." oninput="tpData.apps.appstore_url=this.value"></div>
                            </div>
                        </div>
                        <div class="ads-sub-card" style="margin-bottom:12px;">
                            <div class="ab-grid-3">
                                <div><label class="ads-lbl">URL Login Demo / Admin</label><input type="url" class="f-inp ads-inp" value="${esc(a.demo_url || '')}" placeholder="https://..." oninput="tpData.apps.demo_url=this.value"></div>
                                <div><label class="ads-lbl">Email / Username Demo</label><input type="text" class="f-inp ads-inp" value="${esc(a.demo_user || '')}" placeholder="admin@..." oninput="tpData.apps.demo_user=this.value"></div>
                                <div><label class="ads-lbl">Password Demo</label><input type="text" class="f-inp ads-inp" value="${esc(a.demo_pass || '')}" placeholder="••••••••" oninput="tpData.apps.demo_pass=this.value"></div>
                            </div>
                        </div>
                        <div class="ads-sub-card">
                            <div class="ab-grid-2">
                                <div><label class="ads-lbl">Link Repository / Source Code</label><input type="url" class="f-inp ads-inp" value="${esc(a.repo_url || '')}" placeholder="https://github.com/..." oninput="tpData.apps.repo_url=this.value"></div>
                                <div><label class="ads-lbl">Link Dokumentasi / Panduan</label><input type="url" class="f-inp ads-inp" value="${esc(a.docs_url || '')}" placeholder="https://drive.google.com/..." oninput="tpData.apps.docs_url=this.value"></div>
                            </div>
                        </div>
                    </div>
                    `)}
                `;
                }

                function renderBrandingWorkspace(root) {
                    tpData.branding = tpData.branding || {};
                    const b = tpData.branding;
                    if (!Array.isArray(b.colors)) b.colors = [{ name: 'Primary', hex: '#0A0E12' }, { name: 'Accent', hex: '#B8F83B' }];
                    if (!Array.isArray(b.deliverables)) b.deliverables = [];
                    const dDone = b.deliverables.filter(d => String(d.status || '').toLowerCase() === 'approved').length;
                    const pctCalc = b.deliverables.length ? Math.round((dDone / b.deliverables.length) * 100) : (String(b.status || '').toLowerCase().includes('final') ? 100 : 25);

                    const colorSwatches = b.colors.map((c, ci) => {
                        const hex = /^#[0-9a-fA-F]{6}$/.test(String(c.hex || '')) ? c.hex : '#0A0E12';
                        return `
                        <div style="display:flex;align-items:center;gap:8px;border:1px solid var(--card-border);border-radius:12px;background:var(--card-bg);padding:8px 10px;">
                            <input type="color" value="${hex}" oninput="tpData.branding.colors[${ci}].hex=this.value.toUpperCase();this.nextElementSibling.querySelector('.br-hex-inp').value=this.value.toUpperCase();" style="width:34px;height:34px;border:none;border-radius:50%;padding:0;background:none;cursor:pointer;flex-shrink:0;">
                            <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:3px;">
                                <input type="text" value="${esc(c.name || '')}" placeholder="Nama warna" oninput="tpData.branding.colors[${ci}].name=this.value" style="border:none;background:none;font-size:0.71rem;font-weight:600;color:var(--text);padding:0;outline:none;">
                                <input type="text" class="br-hex-inp" value="${esc(hex.toUpperCase())}" placeholder="#000000" onchange="tpData.branding.colors[${ci}].hex=this.value.toUpperCase();renderWorkspace()" style="border:none;background:none;font-size:0.68rem;font-family:monospace;color:var(--text-muted);padding:0;outline:none;">
                            </div>
                            <button type="button" class="ads-del-btn" style="width:24px;height:24px;font-size:0.8rem;" onclick="tpData.branding.colors.splice(${ci},1);renderWorkspace()">&times;</button>
                        </div>
                    `;
                    }).join('');

                    const delivRows = b.deliverables.length ? b.deliverables.map((d, di) => `
                    <div class="ads-kw-mob" style="padding:10px 12px;">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <input type="text" class="f-inp ads-inp" style="flex:1;min-width:150px;" value="${esc(d.name || '')}" placeholder="Nama item (Logo, Kartu Nama, Guideline...)" oninput="tpData.branding.deliverables[${di}].name=this.value">
                            <select class="f-inp ads-inp" style="width:auto;min-width:118px;" onchange="tpData.branding.deliverables[${di}].status=this.value;renderWorkspace()">
                                ${['Draft', 'Review Klien', 'Revisi', 'Approved'].map(st => `<option value="${st}" ${(d.status || 'Draft') === st ? 'selected' : ''}>${st}</option>`).join('')}
                            </select>
                            <button type="button" class="ads-del-btn" onclick="tpData.branding.deliverables.splice(${di},1);renderWorkspace()">&times;</button>
                        </div>
                        <div class="ab-grid-2">
                            <input type="url" class="f-inp ads-inp" value="${esc(d.preview_url || '')}" placeholder="Link preview (Figma / Canva / Drive / Gambar)" oninput="tpData.branding.deliverables[${di}].preview_url=this.value">
                            <input type="text" class="f-inp ads-inp" value="${esc(d.note || '')}" placeholder="Catatan / feedback revisi" oninput="tpData.branding.deliverables[${di}].note=this.value">
                        </div>
                    </div>
                `).join('') : '<div style="text-align:center;padding:22px;color:var(--text-muted);font-size:0.75rem;font-weight:400;">Belum ada deliverable. Klik <strong>+ Tambah Item</strong>.</div>';

                    root.innerHTML = `
                    <style>
                        .ads-tab-bar{display:flex;gap:6px;overflow-x:auto;flex-wrap:nowrap;scrollbar-width:none;padding-bottom:12px;border-bottom:1px solid var(--divider);margin-bottom:14px;}
                        .ads-tab-bar::-webkit-scrollbar{display:none;}
                        .ads-tab{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text-muted);font-family:inherit;font-size:0.73rem;font-weight:500;cursor:pointer;white-space:nowrap;flex-shrink:0;}
                        .ads-tab.active{background:var(--lime-solid);border-color:var(--lime-solid);color:#0a0e12;font-weight:600;}
                        .ads-lbl{display:block;font-size:0.64rem;font-weight:500;color:var(--text-muted);text-transform:uppercase;letter-spacing:.03em;margin-bottom:4px;}
                        .ads-inp{font-size:0.75rem!important;font-weight:500!important;padding:7px 10px!important;border-radius:10px!important;background:var(--card-bg)!important;}
                        .ads-sub-card{border:1px solid var(--card-border);border-radius:14px;background:var(--pill-bg);padding:14px;display:flex;flex-direction:column;gap:10px;}
                        .ads-kw-mob{display:flex;flex-direction:column;gap:8px;padding:11px;border:1px solid var(--card-border);border-radius:12px;background:var(--pill-bg);}
                        .ads-del-btn{width:28px;height:28px;border-radius:999px;border:1px solid rgba(239,68,68,0.22);background:rgba(239,68,68,0.08);color:#ef4444;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
                        .ab-kpi{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:14px;}
                        .ab-kpi-box{border:1px solid var(--card-border);border-radius:12px;background:var(--pill-bg);padding:10px 12px;}
                        .ab-kpi-k{font-size:0.63rem;font-weight:500;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;}
                        .ab-kpi-v{font-size:0.92rem;font-weight:600;color:var(--text);margin-top:3px;}
                        .ab-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
                        .ab-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;}
                        @media (max-width:768px){.ab-kpi{grid-template-columns:repeat(2,minmax(0,1fr))!important;}.ab-grid-2,.ab-grid-3{grid-template-columns:1fr!important;}}
                    </style>
                    <div class="tp-canvas" style="margin-bottom:14px;">
                        <div class="ab-kpi">
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Progress</div><div class="ab-kpi-v" style="color:#16a34a;">${pctCalc}%</div></div>
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Deliverable</div><div class="ab-kpi-v">${dDone} / ${b.deliverables.length}</div></div>
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Revisi Terpakai</div><div class="ab-kpi-v">${Number(b.rev_used || 0)} / ${Number(b.rev_quota || 3)}</div></div>
                            <div class="ab-kpi-box"><div class="ab-kpi-k">Status Brand</div><div class="ab-kpi-v">${esc(b.status || 'Konsep')}</div></div>
                        </div>
                        <div class="ads-tab-bar" style="margin-bottom:0;border-bottom:none;padding-bottom:0;">
                            <button type="button" class="ads-tab ${activeBrandTab === 'identity' ? 'active' : ''}" onclick="activeBrandTab='identity';renderWorkspace()">Brand Identity</button>
                            <button type="button" class="ads-tab ${activeBrandTab === 'deliverables' ? 'active' : ''}" onclick="activeBrandTab='deliverables';renderWorkspace()">Deliverables &amp; Revisi (${b.deliverables.length})</button>
                            <button type="button" class="ads-tab ${activeBrandTab === 'master' ? 'active' : ''}" onclick="activeBrandTab='master';renderWorkspace()">File Master &amp; Aset</button>
                        </div>
                    </div>

                    ${activeBrandTab === 'identity' ? `
                    <div class="tp-canvas">
                        <div class="ads-sub-card" style="margin-bottom:12px;">
                            <div class="ab-grid-3">
                                <div><label class="ads-lbl">Status Brand</label><select class="f-inp ads-inp" onchange="tpData.branding.status=this.value;renderWorkspace()">${['Konsep','Revisi','Final Approved'].map(x => `<option value="${x}" ${(b.status||'Konsep')===x?'selected':''}>${x}</option>`).join('')}</select></div>
                                <div><label class="ads-lbl">Revisi Terpakai</label><input type="number" min="0" class="f-inp ads-inp" value="${Number(b.rev_used || 0)}" oninput="tpData.branding.rev_used=Number(this.value||0)"></div>
                                <div><label class="ads-lbl">Kuota Revisi</label><input type="number" min="1" class="f-inp ads-inp" value="${Number(b.rev_quota || 3)}" oninput="tpData.branding.rev_quota=Number(this.value||3)"></div>
                            </div>
                            <div class="ab-grid-2">
                                <div>
                                    <label class="ads-lbl">Link Preview Logo Utama</label>
                                    <input type="url" class="f-inp ads-inp" value="${esc(b.logo_primary || '')}" placeholder="https://..." onchange="tpData.branding.logo_primary=this.value;renderWorkspace()">
                                    ${b.logo_primary ? `<div style="margin-top:8px;border:1px solid var(--card-border);border-radius:10px;background:#fff;padding:12px;text-align:center;"><img src="${esc(b.logo_primary)}" style="max-height:72px;max-width:100%;object-fit:contain;" alt="Logo Utama"></div>` : ''}
                                </div>
                                <div>
                                    <label class="ads-lbl">Link Preview Logo Alternatif / Monogram</label>
                                    <input type="url" class="f-inp ads-inp" value="${esc(b.logo_alt || '')}" placeholder="https://..." onchange="tpData.branding.logo_alt=this.value;renderWorkspace()">
                                    ${b.logo_alt ? `<div style="margin-top:8px;border:1px solid var(--card-border);border-radius:10px;background:#0a0e12;padding:12px;text-align:center;"><img src="${esc(b.logo_alt)}" style="max-height:72px;max-width:100%;object-fit:contain;" alt="Logo Alternatif"></div>` : ''}
                                </div>
                            </div>
                        </div>
                        <div class="ads-sub-card" style="margin-bottom:12px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <label class="ads-lbl" style="margin:0;">Color Palette (Klik bundaran untuk pilih warna)</label>
                                <button type="button" class="tp-btn" style="padding:4px 10px;font-size:0.68rem;" onclick="tpData.branding.colors.push({name:'Warna Baru',hex:'#3B82F6'});renderWorkspace()">+ Tambah Warna</button>
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px;">${colorSwatches}</div>
                        </div>
                        <div class="ads-sub-card">
                            <div class="ab-grid-2">
                                <div><label class="ads-lbl">Font Heading</label><input type="text" class="f-inp ads-inp" value="${esc(b.font_heading || '')}" placeholder="Montserrat / Plus Jakarta Sans" oninput="tpData.branding.font_heading=this.value"></div>
                                <div><label class="ads-lbl">Font Body</label><input type="text" class="f-inp ads-inp" value="${esc(b.font_body || '')}" placeholder="Inter / DM Sans" oninput="tpData.branding.font_body=this.value"></div>
                            </div>
                            <div><label class="ads-lbl">Tone / Karakter Brand</label><textarea class="f-inp ads-inp" rows="2" placeholder="Minimalis, modern, tegas, ramah..." oninput="tpData.branding.tone=this.value">${esc(b.tone || '')}</textarea></div>
                        </div>
                    </div>
                    ` : (activeBrandTab === 'deliverables' ? `
                    <div class="tp-canvas">
                        <div class="tp-sec-head" style="flex-wrap:wrap;gap:8px;">
                            <div class="tp-sec-title" style="font-weight:600;font-size:0.86rem;"><span>Deliverables &amp; Revisi</span><span class="tp-badge" style="font-weight:500;">${b.deliverables.length}</span></div>
                            <button type="button" class="tp-btn prim" style="font-weight:600;font-size:0.73rem;padding:6px 12px;" onclick="tpData.branding.deliverables.push({name:'',status:'Draft',preview_url:'',note:''});renderWorkspace()"><i class="fa-solid fa-plus"></i> Tambah Item</button>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:8px;">${delivRows}</div>
                    </div>
                    ` : `
                    <div class="tp-canvas">
                        <div class="ads-sub-card">
                            <div><label class="ads-lbl">Link Folder Master File (Drive: PNG, SVG, PDF, AI/CDR)</label><input type="url" class="f-inp ads-inp" value="${esc(b.master_url || '')}" placeholder="https://drive.google.com/..." oninput="tpData.branding.master_url=this.value"></div>
                            <div><label class="ads-lbl">Link Brand Guideline (PDF)</label><input type="url" class="f-inp ads-inp" value="${esc(b.guideline_url || '')}" placeholder="https://..." oninput="tpData.branding.guideline_url=this.value"></div>
                            <div><label class="ads-lbl">Link Template Editable (Canva / Figma)</label><input type="url" class="f-inp ads-inp" value="${esc(b.template_url || '')}" placeholder="https://canva.com/... atau https://figma.com/..." oninput="tpData.branding.template_url=this.value"></div>
                        </div>
                    </div>
                    `)}
                `;
                }

                function renderWorkspace() {
                    const root = document.getElementById('tpWorkspace');
                    if (tpMode === 'apps') {
                        renderAppsWorkspace(root);
                        return;
                    }
                    if (tpMode === 'branding') {
                        renderBrandingWorkspace(root);
                        return;
                    }
                    if (tpMode === 'social') {
                        renderSocialWorkspace(root);
                        return;
                    }
                    if (tpMode === 'ads') {
                        renderAdsWorkspace(root);
                        return;
                    }
                    if (tpMode === 'seo') {
                        const months = tpData.months || [];
                        if (tpMonthIdx >= months.length) tpMonthIdx = Math.max(0, months.length - 1);
                        const m = months[tpMonthIdx] || { month: 1, label: 'Bulan 1', target_articles: 4, tasks: [], articles: [], report_url: '', notes: '' };
                        const kws = tpData.keywords || [];
                        const totalCols = Math.max(12, months.length);

                        let kwSection = '';
                        if (tpMode === 'seo') {
                            const defDomain = tpData.target_domain || tpClientWeb || '';
                            const defDay = Number(tpData.auto_check_day ?? (tpServiceStart ? (new Date(tpServiceStart).getDate() || 1) : 1));

                            let kpi = { total: kws.length, indexed: 0, page1: 0, noIndex: 0, stabil: 0, naik: 0, drop: 0, stagnan: 0, deindex: 0 };
                            const analyzed = kws.map(k => {
                                const a = analyzeKeywordMatrix(k, totalCols);
                                if ((k.kw_status || 'Aktif') === 'Aktif') {
                                    if (a.indexed) kpi.indexed++;
                                    if (a.page1) kpi.page1++;
                                    if (a.lastNum !== null && !a.indexed) kpi.noIndex++;
                                    if (a.trend === 'Stabil') kpi.stabil++;
                                    else if (a.trend === 'Naik') kpi.naik++;
                                    else if (a.trend === 'Drop') kpi.drop++;
                                    else if (a.trend === 'Stagnan') kpi.stagnan++;
                                    else if (a.trend === 'Deindex') kpi.deindex++;
                                }
                                return a;
                            });

                            const bHeaders = Array.from({ length: totalCols }, (_, i) => {
                                const bNum = i + 1;
                                return `<th style="text-align:center;min-width:56px;" class="${bNum === (tpMonthIdx + 1) ? 'm-col-active' : ''}">B${bNum}</th>`;
                            }).join('');

                            kwSection = `
                                                                                                                                            <div class="tp-canvas">
                                                                                                                                                <div class="tp-sec-head">
                                                                                                                                                    <div class="tp-sec-title"><i class="fa-solid fa-table-cells" style="color:var(--lime-solid);"></i> SEO Tracking Matrix (B1 - B${totalCols})</div>
                                                                                                                                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                                                                                                                                        <button type="button" id="btnCheckSerp" class="tp-btn" style="padding:7px 13px;font-size:0.72rem;" onclick="checkSerpRankings()"><i class="fa-solid fa-magnifying-glass-chart" style="color:var(--lime-solid);"></i> Cek B${tpMonthIdx + 1} (Serper)</button>
                                                                                                                                                        <button type="button" class="tp-btn prim" style="padding:7px 13px;font-size:0.72rem;" onclick="addTpKeyword()"><i class="fa-solid fa-plus"></i> Tambah Keyword</button>
                                                                                                                                                    </div>
                                                                                                                                                </div>

                                                                                                                                                <div class="seo-kpi-strip" id="seoKpiStrip">
                                                                                                                                                    <div class="seo-kpi-box">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Total</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.total}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Terindeks</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.indexed}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box is-lime">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Page 1</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.page1}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box ${kpi.noIndex > 0 ? 'is-warn' : ''}">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">No Index</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.noIndex}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Stabil</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.stabil}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box is-lime">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Naik</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.naik}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box ${kpi.drop > 0 ? 'is-warn' : ''}">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Drop</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/><polyline points="16 17 22 17 22 11"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.drop}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Stagnan</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.stagnan}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="seo-kpi-box ${kpi.deindex > 0 ? 'is-warn' : ''}">
                                                                                                                                                        <div class="seo-kpi-top"><span class="seo-kpi-lbl">Deindex</span><svg class="seo-kpi-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
                                                                                                                                                        <div class="seo-kpi-val">${kpi.deindex}</div>
                                                                                                                                                    </div>
                                                                                                                                                </div>

                                                                                                                                                <div class="web-grid" style="margin-bottom:12px;gap:10px;">
                                                                                                                                                    <div>
                                                                                                                                                        <label class="f-lbl">Domain Target (Untuk Auto-SERP)</label>
                                                                                                                                                        <input type="text" id="tpTargetDomain" class="f-inp" value="${esc(defDomain)}" placeholder="contoh: globalgenset.co.id" oninput="tpData.target_domain=this.value">
                                                                                                                                                    </div>
                                                                                                                                                    <div style="display:flex;gap:10px;align-items:flex-end;">
                                                                                                                                                        <div style="flex:1;">
                                                                                                                                                            <label class="f-lbl">Tgl Auto-Cek Bulanan (1-28)</label>
                                                                                                                                                            <input type="number" min="1" max="28" class="f-inp" value="${Math.min(28, Math.max(1, defDay))}" onchange="tpData.auto_check_day=Math.min(28,Math.max(1,Number(this.value||1)))">
                                                                                                                                                        </div>
                                                                                                                                                        <div style="font-size:0.7rem;color:var(--text-muted);padding-bottom:8px;">
                                                                                                                                                            ${tpData.last_serp_sync ? 'Update: ' + esc(tpData.last_serp_sync) : 'Belum auto-cek'}
                                                                                                                                                        </div>
                                                                                                                                                    </div>
                                                                                                                                                </div>

                                                                                                                                                <div class="sheet-wrap">
                                                                                                                                                    <table class="sheet-tbl">
                                                                                                                                                        <thead>
                                                                                                                                                            <tr>
                                                                                                                                                                <th style="width:36px;text-align:center;">No</th>
                                                                                                                                                                <th class="sheet-sticky-kw">Keyword</th>
                                                                                                                                                                <th style="width:74px;text-align:center;">Awal</th>
                                                                                                                                                                ${bHeaders}
                                                                                                                                                                <th style="width:82px;text-align:center;">Terakhir</th><th style="width:74px;text-align:center;">Leads</th>
                                                                                                                                                                <th style="width:105px;text-align:center;">Trend</th>
                                                                                                                                                                <th style="width:108px;text-align:center;">Status</th>
                                                                                                                                                                <th style="width:42px;"></th>
                                                                                                                                                            </tr>
                                                                                                                                                        </thead>
                                                                                                                                                        <tbody>
                                                                                                                                                            ${kws.length ? kws.map((k, ki) => {
                            const an = analyzed[ki];
                            const trCls = 'tr-' + an.trend.toLowerCase();
                            const trIcon = an.trend === 'Naik' ? 'fa-arrow-trend-up' : (an.trend === 'Drop' || an.trend === 'Deindex' ? 'fa-arrow-trend-down' : (an.trend === 'Stabil' ? 'fa-fire' : (an.trend === 'Stagnan' ? 'fa-triangle-exclamation' : 'fa-spinner')));
                            const bCells = Array.from({ length: totalCols }, (_, bi) => {
                                const mKey = String(bi + 1);
                                const mVal = (k.monthly_pos && k.monthly_pos[mKey] !== undefined) ? k.monthly_pos[mKey] : '';
                                return `<td style="text-align:center;" class="${(bi === tpMonthIdx) ? 'm-col-active' : ''}"><input type="text" class="m-num-inp" value="${esc(mVal)}" placeholder="-" oninput="setMonthlyCell(${ki}, '${mKey}', this.value)"></td>`;
                            }).join('');
                            return `
                                                                                                                                                                <tr>
                                                                                                                                                                    <td style="text-align:center;color:var(--text-muted);font-weight:700;font-size:0.74rem;">${ki + 1}</td>
                                                                                                                                                                    <td class="sheet-sticky-kw">
                                                                                                                                                                        <input type="text" class="s-cell-inp" style="font-weight:600;" value="${esc(k.keyword || '')}" placeholder="Keyword..." oninput="tpData.keywords[${ki}].keyword=this.value">
                                                                                                                                                                        ${k.matched_url ? `<div style="font-size:0.62rem;color:var(--text-muted);padding-left:9px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><a href="${esc(k.matched_url)}" target="_blank" style="color:var(--text-muted);">${esc(k.matched_url)}</a></div>` : ''}
                                                                                                                                                                    </td>
                                                                                                                                                                    <td style="text-align:center;"><input type="text" class="m-num-inp" value="${esc(k.start_pos || '')}" placeholder="100" oninput="tpData.keywords[${ki}].start_pos=this.value;refreshSeoMatrixSummary();"></td>
                                                                                                                                                                    ${bCells}
                                                                                                                                                                    <td style="text-align:center;font-weight:800;font-size:0.84rem;color:${an.page1 ? '#4ade80' : (an.lastNum > 100 ? '#f87171' : 'var(--text)')};" id="kwLast_${ki}">${an.lastLabel}</td><td style="text-align:center;"><input type="number" min="0" class="m-num-inp" style="width:62px;" value="${Number(k.leads || 0)}" oninput="tpData.keywords[${ki}].leads=Number(this.value||0)"></td>
                                                                                                                                                                    <td style="text-align:center;" id="kwTrend_${ki}"><span class="trend-pill ${trCls}"><i class="fa-solid ${trIcon}"></i> ${an.trend}</span></td>
                                                                                                                                                                    <td>
                                                                                                                                                                        <select class="s-cell-inp" style="font-size:0.72rem;font-weight:700;padding:5px 6px;" onchange="tpData.keywords[${ki}].kw_status=this.value;refreshSeoMatrixSummary();">
                                                                                                                                                                            <option value="Aktif" ${(k.kw_status || 'Aktif') === 'Aktif' ? 'selected' : ''}>Aktif</option>
                                                                                                                                                                            <option value="Non Aktif" ${k.kw_status === 'Non Aktif' ? 'selected' : ''}>Non Aktif</option>
                                                                                                                                                                        </select>
                                                                                                                                                                    </td>
                                                                                                                                                                    <td><button type="button" class="tp-btn danger" style="padding:5px 8px;" onclick="tpData.keywords.splice(${ki},1);renderWorkspace()">&times;</button></td>
                                                                                                                                                                </tr>`;
                        }).join('') : `<tr><td colspan="${totalCols + 7}" style="text-align:center;padding:22px;color:var(--text-muted);">Belum ada keyword. Klik "+ Tambah Keyword" untuk mulai.</td></tr>`}
                                                                                                                                                        </tbody>
                                                                                                                                                    </table>
                                                                                                                                                </div>

                                                                                                                                                <div style="margin:10px 0 4px;padding-top:10px;border-top:1px solid var(--divider);display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;">
            <div><label class="f-lbl">Device Mobile (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp" value="${Number((tpData.devices && tpData.devices.mobile) || 0)}" oninput="tpData.devices=tpData.devices||{};tpData.devices.mobile=Number(this.value||0)"></div>
            <div><label class="f-lbl">Device Desktop (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp" value="${Number((tpData.devices && tpData.devices.desktop) || 0)}" oninput="tpData.devices=tpData.devices||{};tpData.devices.desktop=Number(this.value||0)"></div>
            <div><label class="f-lbl">Device Tablet (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp" value="${Number((tpData.devices && tpData.devices.tablet) || 0)}" oninput="tpData.devices=tpData.devices||{};tpData.devices.tablet=Number(this.value||0)"></div>
        </div>
        <div class="seo-legend-grid">
                                                                                                                                                    <div>
                                                                                                                                                        <strong style="color:var(--text);display:block;margin-bottom:4px;">Keterangan Posisi Keyword</strong>
                                                                                                                                                        <div><strong>1-10:</strong> Page 1 &bull; <strong>11-20:</strong> Page 2, dst &bull; <strong>&gt;100:</strong> Dalam proses optimasi</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div>
                                                                                                                                                        <strong style="color:var(--text);display:block;margin-bottom:4px;">Status Keyword</strong>
                                                                                                                                                        <div><strong>Aktif:</strong> Sedang dioptimasi &bull; <strong>Non Aktif:</strong> Diganti / dihentikan di tengah periode</div>
                                                                                                                                                    </div>
                                                                                                                                                </div>
                                                                                                                                            </div>`;
                        }

                        const monthPills = months.map((mo, idx) => {
                            const isAct = idx === tpMonthIdx;
                            const artCount = (mo.articles || []).length;
                            const isRenewal = Number(mo.month || (idx + 1)) > 12;
                            return `
                                                                                                                                            <div class="m-pill-wrap ${isAct ? 'active' : ''}">
                                                                                                                                                <button type="button" class="m-pill-btn" onclick="tpMonthIdx=${idx};renderWorkspace()">
                                                                                                                                                    ${esc(mo.label || ('Bulan ' + (idx + 1)))}${artCount ? ` (${artCount})` : ''}
                                                                                                                                                </button>
                                                                                                                                                ${isRenewal ? `<button type="button" class="m-pill-del" title="Hapus Bulan Renewal" onclick="removeRenewalMonth(${idx})">&times;</button>` : ''}
                                                                                                                                            </div>`;
                        }).join('');

                        const artRows = (m.articles || []).map((a, ai) => `
                                                                                                                                            <tr>
                                                                                                                                                <td style="color:var(--text-muted);font-weight:700;font-size:0.74rem;padding-left:12px;">${ai + 1}</td>
                                                                                                                                                <td><input type="text" class="s-cell-inp" value="${esc(a.title || '')}" placeholder="Judul Artikel / Konten..." oninput="tpData.months[${tpMonthIdx}].articles[${ai}].title=this.value"></td>
                                                                                                                                                <td>
                                                                                                                                                    <div style="display:flex;align-items:center;gap:4px;">
                                                                                                                                                        <input type="url" class="s-cell-inp" value="${esc(a.url || '')}" placeholder="https://..." oninput="tpData.months[${tpMonthIdx}].articles[${ai}].url=this.value">
                                                                                                                                                        ${a.url ? `<a href="${esc(a.url)}" target="_blank" class="tp-btn" style="padding:5px 8px;" title="Buka Link"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>` : ''}
                                                                                                                                                    </div>
                                                                                                                                                </td>
                                                                                                                                                <td><input type="text" class="s-cell-inp" value="${esc(a.keyword || '')}" placeholder="Keyword..." oninput="tpData.months[${tpMonthIdx}].articles[${ai}].keyword=this.value"></td>
                                                                                                                                                <td><input type="date" class="s-cell-inp" value="${esc(a.date || '')}" onchange="tpData.months[${tpMonthIdx}].articles[${ai}].date=this.value"></td>
                                                                                                                                                <td><button type="button" class="tp-btn danger" style="padding:5px 9px;" onclick="tpData.months[${tpMonthIdx}].articles.splice(${ai},1);renderWorkspace()">&times;</button></td>
                                                                                                                                            </tr>
                                                                                                                                        `).join('');

                        root.innerHTML = `
                                                                                                                                            ${kwSection}
                                                                                                                                            <div class="tp-canvas">
                                                                                                                                                <div class="m-pills-bar">
                                                                                                                                                    ${monthPills}
                                                                                                                                                    <button type="button" class="tp-btn" style="padding:6px 12px;font-size:0.72rem;flex-shrink:0;" onclick="addRenewalMonth()">
                                                                                                                                                        <i class="fa-solid fa-plus"></i> Renewal
                                                                                                                                                    </button>
                                                                                                                                                </div>

                                                                                                                                                <div class="tp-sec-head">
                                                                                                                                                    <div class="tp-sec-title">
                                                                                                                                                        <span>${esc(m.label || '')}</span>
                                                                                                                                                        <span class="tp-badge">${(m.articles || []).length} / ${Number(m.target_articles ?? 4)} Artikel</span>
                                                                                                                                                    </div>
                                                                                                                                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                                                                                                                                        <div style="display:flex;align-items:center;gap:6px;font-size:0.74rem;color:var(--text-muted);">
                                                                                                                                                            <span>Target:</span>
                                                                                                                                                            <input type="number" min="0" class="f-inp" style="width:68px;padding:5px 8px;text-align:center;" value="${Number(m.target_articles ?? 4)}" onchange="tpData.months[${tpMonthIdx}].target_articles=Number(this.value||0);calcLiveProgress();renderWorkspace();">
                                                                                                                                                        </div>
                                                                                                                                                        ${Number(m.month || 1) > 12 ? `<button type="button" class="tp-btn danger" style="padding:6px 11px;font-size:0.72rem;" onclick="removeRenewalMonth(${tpMonthIdx})"><i class="fa-solid fa-trash"></i> Hapus Bulan Ini</button>` : ''}
                                                                                                                                                    </div>
                                                                                                                                                </div>

                                                                                                                                                <div class="chk-grid">
                                                                                                                                                    ${(() => {
                                                                                                                                                        if (!Array.isArray(m.tasks)) m.tasks = [];
                                                                                                                                                        const extraSeoTasks = [
                                                                                                                                                            'Optimasi Konten & Heading (H1–H3)',
                                                                                                                                                            'Optimasi Gambar & Alt Text',
                                                                                                                                                            'Cek Indexing & Sitemap GSC',
                                                                                                                                                            'Monitoring Kompetitor & Tren',
                                                                                                                                                            'Audit Mobile-Friendly & Core Web Vitals',
                                                                                                                                                        ];
                                                                                                                                                        for (const et of extraSeoTasks) {
                                                                                                                                                            if (m.tasks.length >= 10) break;
                                                                                                                                                            if (!m.tasks.some(x => (x.label || '').toLowerCase() === et.toLowerCase())) {
                                                                                                                                                                m.tasks.push({ label: et, done: false });
                                                                                                                                                            }
                                                                                                                                                        }
                                                                                                                                                        return m.tasks.map((t, ti) => `
                                                                                                                                                        <div class="chk-item" style="display:flex;align-items:center;gap:8px;">
                                                                                                                                                            <input type="checkbox" ${t.done ? 'checked' : ''} onchange="tpData.months[${tpMonthIdx}].tasks[${ti}].done=this.checked;calcLiveProgress();" style="flex-shrink:0;cursor:pointer;">
                                                                                                                                                            <input type="text" value="${esc(t.label || '')}" oninput="tpData.months[${tpMonthIdx}].tasks[${ti}].label=this.value;" placeholder="Nama checklist..." style="flex:1;min-width:0;background:transparent;border:none;color:inherit;font-size:inherit;font-weight:500;font-family:inherit;outline:none;padding:2px 0;">
                                                                                                                                                        </div>
                                                                                                                                                    `).join('');
                                                                                                                                                    })()}
                                                                                                                                                </div>

                                                                                                                                                <div class="tp-sec-head" style="margin-top:8px;">
                                                                                                                                                    <div class="tp-sec-title" style="font-size:0.82rem;"><i class="fa-solid fa-newspaper" style="color:var(--lime-solid);"></i> Spreadsheet Link Artikel &amp; Judul</div>
                                                                                                                                                    <button type="button" class="tp-btn prim" style="padding:6px 12px;font-size:0.72rem;" onclick="addTpArticle()"><i class="fa-solid fa-plus"></i> Tambah Artikel</button>
                                                                                                                                                </div>

                                                                                                                                                <div class="sheet-wrap" style="margin-bottom:14px;">
                                                                                                                                                    <table class="sheet-tbl">
                                                                                                                                                        <thead>
                                                                                                                                                            <tr>
                                                                                                                                                                <th style="width:40px;">#</th>
                                                                                                                                                                <th>Judul Artikel / Konten</th>
                                                                                                                                                                <th>URL Link Artikel</th>
                                                                                                                                                                <th style="width:160px;">Keyword Target</th>
                                                                                                                                                                <th style="width:140px;">Tgl Publish</th>
                                                                                                                                                                <th style="width:46px;"></th>
                                                                                                                                                            </tr>
                                                                                                                                                        </thead>
                                                                                                                                                        <tbody>
                                                                                                                                                            ${artRows || '<tr><td colspan="6" style="text-align:center;padding:20px;color:var(--text-muted);">Belum ada artikel di bulan ini. Klik "+ Tambah Artikel".</td></tr>'}
                                                                                                                                                        </tbody>
                                                                                                                                                    </table>
                                                                                                                                                </div>

                                                                                                                                                <div class="web-grid">
                                                                                                                                                    <div>
                                                                                                                                                        <label class="f-lbl">Link Report (GSC / Looker Studio)</label>
                                                                                                                                                        <input type="text" class="f-inp" value="${esc(m.report_url || '')}" placeholder="https://..." oninput="tpData.months[${tpMonthIdx}].report_url=this.value">
                                                                                                                                                    </div>
                                                                                                                                                    <div>
                                                                                                                                                        <label class="f-lbl">Catatan Bulan Ini</label>
                                                                                                                                                        <input type="text" class="f-inp" value="${esc(m.notes || '')}" placeholder="Highlight hasil / kendala bulan ini..." oninput="tpData.months[${tpMonthIdx}].notes=this.value">
                                                                                                                                                    </div>
                                                                                                                                                </div>
                                                                                                                                            </div>
                                                                                                                                        `;
                    } else {
                        const meta = tpData.meta || {};
                        const groups = tpData.groups || [];
                        const metaCard = tpMode === 'web'
                            ? `<div class="tp-canvas">
                                <div class="tp-sec-head"><div class="tp-sec-title"><i class="fa-solid fa-globe" style="color:var(--lime-solid);"></i> Info Teknis, Akses Admin &amp; Tracking Website</div></div>
                                <div class="web-grid">
                                    <div>
                                        <label class="f-lbl">URL Live Website</label>
                                        <div class="tp-inp-group">
                                            <input type="text" class="f-inp" value="${esc(meta.live_url || '')}" placeholder="https://domainklien.com" oninput="tpData.meta.live_url=this.value">
                                            <button type="button" class="tp-ico-btn" onclick="openMetaUrl(tpData.meta.live_url)" title="Buka URL Website">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="f-lbl">Link Admin Login</label>
                                        <div class="tp-inp-group">
                                            <input type="text" class="f-inp" value="${esc(meta.admin_url || '')}" placeholder="https://domainklien.com/admin" oninput="tpData.meta.admin_url=this.value">
                                            <button type="button" class="tp-ico-btn" onclick="openMetaUrl(tpData.meta.admin_url)" title="Buka Halaman Login Admin">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="f-lbl">Email / Username Login</label>
                                        <div class="tp-inp-group">
                                            <input type="text" class="f-inp" autocomplete="off" value="${esc(meta.admin_user || '')}" placeholder="admin@domainklien.com" oninput="tpData.meta.admin_user=this.value">
                                            <button type="button" class="tp-ico-btn" onclick="copyMetaVal(tpData.meta.admin_user, 'Email / Username')" title="Salin Email / Username">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="f-lbl">Password Login</label>
                                        <div class="tp-inp-group">
                                            <input type="password" id="tpAdminPassInp" autocomplete="new-password" class="f-inp" value="${esc(meta.admin_pass || '')}" placeholder="••••••••" oninput="tpData.meta.admin_pass=this.value">
                                            <button type="button" class="tp-ico-btn" onclick="toggleAdminPass(this)" title="Lihat / Sembunyikan Password">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                            <button type="button" class="tp-ico-btn" onclick="copyMetaVal(tpData.meta.admin_pass, 'Password')" title="Salin Password">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div><label class="f-lbl">GA4 Measurement ID</label><input type="text" class="f-inp" value="${esc(meta.ga4_id || '')}" placeholder="G-XXXXXXXXXX" oninput="tpData.meta.ga4_id=this.value"></div>
                                    <div><label class="f-lbl">GTM Container ID</label><input type="text" class="f-inp" value="${esc(meta.gtm_id || '')}" placeholder="GTM-XXXXXXX" oninput="tpData.meta.gtm_id=this.value"></div>
                                    <div>
                                        <label class="f-lbl">Status Website (Tampil di Report)</label>
                                        <select class="f-inp" onchange="tpData.meta.web_status=this.value">
                                            <option value="Development" ${(meta.web_status || 'Development') === 'Development' ? 'selected' : ''}>Development</option>
                                            <option value="Maintenance" ${meta.web_status === 'Maintenance' ? 'selected' : ''}>Maintenance</option>
                                            <option value="Live" ${meta.web_status === 'Live' ? 'selected' : ''}>Live</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="f-lbl">Persentase Progress Manual (%)</label>
                                        <input type="number" min="0" max="100" class="f-inp" value="${esc(meta.manual_progress ?? '')}" placeholder="0 - 100 (kosong = otomatis checklist)" oninput="tpData.meta.manual_progress=this.value;calcLiveProgress();">
                                    </div>
                                    <div style="grid-column:1 / -1;"><label class="f-lbl">Catatan Teknis</label><input type="text" class="f-inp" value="${esc(meta.notes || '')}" placeholder="Catatan tambahan..." oninput="tpData.meta.notes=this.value"></div>
                                    <div class="ps-meta-bar">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                                            <div>
                                                <div style="font-size:0.78rem;font-weight:700;color:var(--text);"><i class="fa-solid fa-gauge-high" style="color:var(--lime-solid);margin-right:5px;"></i> Skor PageSpeed Insights</div>
                                                <div id="tpPsMeta" style="font-size:0.68rem;color:var(--text-muted);margin-top:2px;">${meta.ps_checked_at ? 'Terakhir dicek: ' + esc(meta.ps_checked_at) : 'Isi manual (0-100) atau klik Auto Cek PageSpeed'}</div>
                                            </div>
                                            <button type="button" id="tpPsBtn" class="tp-btn" style="padding:6px 12px;font-size:0.72rem;" onclick="runPageSpeedCheck()"><i class="fa-solid fa-bolt"></i> Auto Cek PageSpeed</button>
                                        </div>
                                        <div class="ps-meta-grid">
                                            <div><label class="f-lbl">Desktop</label><input type="number" id="psDeskInp" min="0" max="100" class="f-inp ps-num-inp" value="${esc(meta.ps_desktop ?? '')}" placeholder="0-100" oninput="tpData.meta.ps_desktop=this.value"></div>
                                            <div><label class="f-lbl">Mobile</label><input type="number" id="psMobInp" min="0" max="100" class="f-inp ps-num-inp" value="${esc(meta.ps_mobile ?? '')}" placeholder="0-100" oninput="tpData.meta.ps_mobile=this.value"></div>
                                            <div><label class="f-lbl">Accessibility</label><input type="number" id="psAccInp" min="0" max="100" class="f-inp ps-num-inp" value="${esc(meta.ps_accessibility ?? '')}" placeholder="0-100" oninput="tpData.meta.ps_accessibility=this.value"></div>
                                            <div><label class="f-lbl">Best Practices</label><input type="number" id="psBpInp" min="0" max="100" class="f-inp ps-num-inp" value="${esc(meta.ps_best_practices ?? '')}" placeholder="0-100" oninput="tpData.meta.ps_best_practices=this.value"></div>
                                            <div><label class="f-lbl">SEO Score</label><input type="number" id="psSeoInp" min="0" max="100" class="f-inp ps-num-inp" value="${esc(meta.ps_seo ?? '')}" placeholder="0-100" oninput="tpData.meta.ps_seo=this.value"></div>
                                        </div>
                                        <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--divider);display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;">
                                            <div><label class="f-lbl">Device Mobile (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp" value="${Number((tpData.devices && tpData.devices.mobile) || 0)}" oninput="tpData.devices=tpData.devices||{};tpData.devices.mobile=Number(this.value||0)"></div>
                                            <div><label class="f-lbl">Device Desktop (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp" value="${Number((tpData.devices && tpData.devices.desktop) || 0)}" oninput="tpData.devices=tpData.devices||{};tpData.devices.desktop=Number(this.value||0)"></div>
                                            <div><label class="f-lbl">Device Tablet (%)</label><input type="number" min="0" max="100" step="0.1" class="f-inp" value="${Number((tpData.devices && tpData.devices.tablet) || 0)}" oninput="tpData.devices=tpData.devices||{};tpData.devices.tablet=Number(this.value||0)"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>`
                            : `<div class="tp-canvas"><label class="f-lbl">Catatan / Link Layanan</label><input type="text" class="f-inp" value="${esc(meta.notes || '')}" oninput="tpData.meta.notes=this.value"></div>`;

                        const briefCard = tpMode === 'web' ? renderInternalBriefCard() : '';
                        root.innerHTML = metaCard + briefCard + `<div class="web-grid">` + groups.map((g, gi) => {
                            const doneCnt = (g.items || []).filter(i => i.done).length;
                            const totCnt = (g.items || []).length;
                            return `
                                                <div class="tp-canvas" style="margin-bottom:0;">
                                                    <div class="tp-sec-head">
                                                        <div class="tp-sec-title">${esc(g.title || 'Checklist')} <span class="tp-badge">${doneCnt}/${totCnt}</span></div>
                                                        <button type="button" class="tp-btn" style="padding:5px 10px;font-size:0.7rem;" onclick="addChecklistItem(${gi})"><i class="fa-solid fa-plus"></i> Item</button>
                                                    </div>
                                                    <div style="display:flex;flex-direction:column;gap:7px;">
                                                        ${(g.items || []).map((it, ii) => `
                                                            <div class="chk-item">
                                                                <label>
                                                                    <input type="checkbox" ${it.done ? 'checked' : ''} onchange="tpData.groups[${gi}].items[${ii}].done=this.checked;calcLiveProgress();renderWorkspace();">
                                                                    <span style="${it.done ? 'text-decoration:line-through;opacity:0.65;' : ''}">${esc(it.label || '')}</span>
                                                                </label>
                                                                <button type="button" onclick="tpData.groups[${gi}].items.splice(${ii},1);calcLiveProgress();renderWorkspace();" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.95rem;" title="Hapus">&times;</button>
                                                            </div>
                                                        `).join('')}
                                                    </div>
                                                </div>`;
                        }).join('') + `</div>`;
                    }
                    calcLiveProgress();
                }

                function ensureTpBrief() {
                    if (!tpData.brief || typeof tpData.brief !== 'object') {
                        tpData.brief = {
                            brand_name: '', color_primary: '#0A0E12', color_secondary: '#B8F83B', style: 'Minimalis',
                            ref_url_1: '', ref_url_2: '', summary: '', notes: '',
                            whatsapp: '', email: '', address: '', social_url: '',
                            files: [], cloud_folder_id: null, status: 'draft', edit_count: 0, is_locked: false,
                        };
                    }
                    if (!Array.isArray(tpData.brief.files)) tpData.brief.files = [];
                    return tpData.brief;
                }

                function renderInternalBriefCard() {
                    const b = ensureTpBrief();
                    const isLocked = !!b.is_locked || b.status === 'final';
                    const stLabel = isLocked ? 'Final • Terkunci' : (b.status === 'submitted' ? 'Terkirim • Sisa 1× Koreksi' : 'Draft / Belum Diisi');
                    const stBg = isLocked ? 'rgba(34,197,94,.12)' : (b.status === 'submitted' ? 'rgba(245,158,11,.14)' : 'rgba(148,163,184,.16)');
                    const stCol = isLocked ? '#15803d' : (b.status === 'submitted' ? '#b45309' : 'var(--text-muted)');
                    const stylesList = ['Minimalis', 'Elegan', 'Modern', 'Korporat', 'Bold', 'Ramah / Hangat'];
                    const kindLabel = { logo: 'Logo', company_profile: 'Company Profile (PDF)', other: 'Dokumen Lain' };
                    const filesHtml = (b.files || []).length
                        ? b.files.map(f => `
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 10px;border:1px solid var(--border);border-radius:10px;background:var(--bg);font-size:.75rem;">
                            <div style="min-width:0;display:flex;align-items:center;gap:7px;">
                                <span style="padding:2px 7px;border-radius:999px;background:rgba(15,23,42,.08);font-size:.63rem;font-weight:600;">${esc(kindLabel[f.kind] || 'File')}</span>
                                <a href="/dashboard/cloud/file/${f.drive_id}" target="_blank" style="color:var(--text);font-weight:500;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(f.name)}</a>
                                <span style="color:var(--text-muted);font-size:.65rem;">(${Math.max(1, Math.round((f.size || 0) / 1024))} KB)</span>
                            </div>
                            <button type="button" onclick="deleteInternalBriefFile(${f.drive_id})" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:.72rem;font-weight:500;">Hapus</button>
                        </div>`).join('')
                        : `<div style="font-size:.74rem;color:var(--text-muted);">Belum ada file diunggah. Semua file otomatis masuk ke HVM Cloud → <b>Brief Website</b>.</div>`;

                    return `<div class="tp-canvas">
                    <div class="tp-sec-head" style="flex-wrap:wrap;gap:8px;">
                        <div class="tp-sec-title"><i class="fa-solid fa-file-lines" style="color:var(--lime-solid);"></i> Brief Website (Sinkron HVM Cloud &amp; Report)
                            <span style="margin-left:6px;padding:3px 9px;border-radius:999px;font-size:.66rem;font-weight:600;background:${stBg};color:${stCol};">${stLabel}</span>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button" class="tp-btn" style="padding:5px 10px;font-size:.7rem;" onclick="copyBriefPublicUrl()"><i class="fa-solid fa-link"></i> Salin Link Brief</button>
                            <a href="/dashboard/cloud" target="_blank" class="tp-btn" style="padding:5px 10px;font-size:.7rem;text-decoration:none;"><i class="fa-solid fa-cloud"></i> Buka HVM Cloud</a>
                            <button type="button" class="tp-btn" style="padding:5px 10px;font-size:.7rem;" onclick="toggleInternalBriefLock('${isLocked ? 'unlock' : 'lock'}')">
                                <i class="fa-solid fa-${isLocked ? 'lock-open' : 'lock'}"></i> ${isLocked ? 'Buka 1× Koreksi Klien' : 'Kunci Brief'}
                            </button>
                        </div>
                    </div>
                    <div class="web-grid">
                        <div><label class="f-lbl">Nama Brand / Usaha</label><input type="text" class="f-inp" value="${esc(b.brand_name || '')}" oninput="ensureTpBrief().brand_name=this.value"></div>
                        <div>
                            <label class="f-lbl">Gaya Tampilan</label>
                            <select class="f-inp" onchange="ensureTpBrief().style=this.value">
                                ${stylesList.map(s => `<option value="${s}" ${(b.style || 'Minimalis') === s ? 'selected' : ''}>${s}</option>`).join('')}
                            </select>
                        </div>
                        <div>
                            <label class="f-lbl">Warna Utama</label>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <input type="color" value="${esc(b.color_primary || '#0A0E12')}" style="width:36px;height:36px;border:none;border-radius:50%;padding:0;background:none;cursor:pointer;" oninput="ensureTpBrief().color_primary=this.value;this.nextElementSibling.value=this.value;">
                                <input type="text" class="f-inp" value="${esc(b.color_primary || '#0A0E12')}" oninput="ensureTpBrief().color_primary=this.value;">
                            </div>
                        </div>
                        <div>
                            <label class="f-lbl">Warna Pendukung (Opsional)</label>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <input type="color" value="${esc(b.color_secondary || '#B8F83B')}" style="width:36px;height:36px;border:none;border-radius:50%;padding:0;background:none;cursor:pointer;" oninput="ensureTpBrief().color_secondary=this.value;this.nextElementSibling.value=this.value;">
                                <input type="text" class="f-inp" value="${esc(b.color_secondary || '#B8F83B')}" oninput="ensureTpBrief().color_secondary=this.value;">
                            </div>
                        </div>
                        <div><label class="f-lbl">WhatsApp Utama</label><input type="text" class="f-inp" value="${esc(b.whatsapp || '')}" oninput="ensureTpBrief().whatsapp=this.value"></div>
                        <div><label class="f-lbl">Email Bisnis</label><input type="text" class="f-inp" value="${esc(b.email || '')}" oninput="ensureTpBrief().email=this.value"></div>
                        <div><label class="f-lbl">Link Website Referensi 1</label><input type="text" class="f-inp" value="${esc(b.ref_url_1 || '')}" oninput="ensureTpBrief().ref_url_1=this.value"></div>
                        <div><label class="f-lbl">Link Website Referensi 2</label><input type="text" class="f-inp" value="${esc(b.ref_url_2 || '')}" oninput="ensureTpBrief().ref_url_2=this.value"></div>
                        <div><label class="f-lbl">Alamat Singkat</label><input type="text" class="f-inp" value="${esc(b.address || '')}" oninput="ensureTpBrief().address=this.value"></div>
                        <div><label class="f-lbl">Link Sosmed Utama</label><input type="text" class="f-inp" value="${esc(b.social_url || '')}" oninput="ensureTpBrief().social_url=this.value"></div>
                        <div style="grid-column:1 / -1;"><label class="f-lbl">Ringkasan Singkat Bisnis / Keunggulan</label><textarea class="f-inp" rows="2" oninput="ensureTpBrief().summary=this.value">${esc(b.summary || '')}</textarea></div>
                        <div style="grid-column:1 / -1;"><label class="f-lbl">Catatan Tambahan</label><textarea class="f-inp" rows="2" oninput="ensureTpBrief().notes=this.value">${esc(b.notes || '')}</textarea></div>
                    </div>
                    <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <div style="font-size:.78rem;font-weight:600;">Dokumen &amp; Aset Brief (HVM Cloud)</div>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <label class="tp-btn" style="padding:5px 10px;font-size:.69rem;cursor:pointer;">+ Logo <input type="file" accept=".png,.jpg,.jpeg,.webp,.svg" style="display:none;" onchange="uploadInternalBriefFile(this,'logo')"></label>
                                <label class="tp-btn" style="padding:5px 10px;font-size:.69rem;cursor:pointer;">+ Company Profile PDF <input type="file" accept=".pdf" style="display:none;" onchange="uploadInternalBriefFile(this,'company_profile')"></label>
                                <label class="tp-btn" style="padding:5px 10px;font-size:.69rem;cursor:pointer;">+ Dokumen Lain <input type="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.webp,.zip,.ppt,.pptx" style="display:none;" onchange="uploadInternalBriefFile(this,'other')"></label>
                            </div>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:6px;">${filesHtml}</div>
                    </div>
                </div>`;
                }

                async function copyBriefPublicUrl() {
                    let baseUrl = (document.getElementById('pubLinkUrlInput')?.value || '').trim();
                    if (!baseUrl) {
                        await managePublicLink('ensure');
                        baseUrl = (document.getElementById('pubLinkUrlInput')?.value || '').trim();
                    }
                    if (!baseUrl) return;
                    const briefUrl = baseUrl.replace(/\/([a-fA-F0-9]{12,64})\/?$/, '/brief$1');
                    try {
                        await navigator.clipboard.writeText(briefUrl);
                        showTpToast('Link Brief disalin: ' + briefUrl);
                    } catch (_) {
                        prompt('Salin link Brief Website berikut:', briefUrl);
                    }
                }

                async function uploadInternalBriefFile(input, kind) {
                    const file = input.files && input.files[0];
                    if (!file) return;
                    const fd = new FormData();
                    fd.append('file', file);
                    fd.append('kind', kind);
                    fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                    try {
                        const res = await fetch(`/dashboard/clients/${encodeURIComponent(tpClientId)}/tracker/${encodeURIComponent(tpServiceId)}/brief/upload`, { method: 'POST', body: fd });
                        const js = await res.json();
                        if (!res.ok || !js.ok) throw new Error(js.message || 'Gagal mengunggah file.');
                        ensureTpBrief().files = js.files || [];
                        ensureTpBrief().cloud_folder_id = js.cloud_folder_id || ensureTpBrief().cloud_folder_id;
                        renderWorkspace();
                    } catch (e) {
                        alert(e.message || 'Gagal upload.');
                    } finally {
                        input.value = '';
                    }
                }

                async function deleteInternalBriefFile(driveId) {
                    if (!confirm('Hapus file ini dari brief dan HVM Cloud?')) return;
                    try {
                        const res = await fetch(`/dashboard/clients/${encodeURIComponent(tpClientId)}/tracker/${encodeURIComponent(tpServiceId)}/brief/delete-file`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                            body: JSON.stringify({ drive_id: driveId })
                        });
                        const js = await res.json();
                        if (!res.ok || !js.ok) throw new Error(js.message || 'Gagal menghapus file.');
                        ensureTpBrief().files = js.files || [];
                        renderWorkspace();
                    } catch (e) {
                        alert(e.message || 'Gagal menghapus file.');
                    }
                }

                async function toggleInternalBriefLock(action) {
                    try {
                        const res = await fetch(`/dashboard/clients/${encodeURIComponent(tpClientId)}/tracker/${encodeURIComponent(tpServiceId)}/brief/toggle-lock`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                            body: JSON.stringify({ action })
                        });
                        const js = await res.json();
                        if (!res.ok || !js.ok) throw new Error(js.message || 'Gagal mengubah status kunci.');
                        tpData.brief = js.brief;
                        renderWorkspace();
                    } catch (e) {
                        alert(e.message || 'Gagal.');
                    }
                }

                function setMonthlyCell(ki, mKey, val) {
                    if (!tpData.keywords[ki].monthly_pos) tpData.keywords[ki].monthly_pos = {};
                    tpData.keywords[ki].monthly_pos[mKey] = val;
                    refreshSeoMatrixSummary();
                }

                function refreshSeoMatrixSummary() {
                    const totalCols = Math.max(12, (tpData.months || []).length);
                    const kws = tpData.keywords || [];
                    let kpi = { total: kws.length, indexed: 0, page1: 0, noIndex: 0, stabil: 0, naik: 0, drop: 0, stagnan: 0, deindex: 0 };
                    kws.forEach((k, ki) => {
                        const an = analyzeKeywordMatrix(k, totalCols);
                        k.current_pos = an.lastLabel === '-' ? '' : an.lastLabel;
                        k.status = an.trend;
                        const lastEl = document.getElementById('kwLast_' + ki);
                        const trEl = document.getElementById('kwTrend_' + ki);
                        if (lastEl) {
                            lastEl.textContent = an.lastLabel;
                            lastEl.style.color = an.page1 ? '#4ade80' : (an.lastNum > 100 ? '#f87171' : 'var(--text)');
                        }
                        if (trEl) {
                            const trIcon = an.trend === 'Naik' ? 'fa-arrow-trend-up' : (an.trend === 'Drop' || an.trend === 'Deindex' ? 'fa-arrow-trend-down' : (an.trend === 'Stabil' ? 'fa-fire' : (an.trend === 'Stagnan' ? 'fa-triangle-exclamation' : 'fa-spinner')));
                            trEl.innerHTML = `<span class="trend-pill tr-${an.trend.toLowerCase()}"><i class="fa-solid ${trIcon}"></i> ${an.trend}</span>`;
                        }
                        if ((k.kw_status || 'Aktif') === 'Aktif') {
                            if (an.indexed) kpi.indexed++;
                            if (an.page1) kpi.page1++;
                            if (an.lastNum !== null && !an.indexed) kpi.noIndex++;
                            if (an.trend === 'Stabil') kpi.stabil++;
                            else if (an.trend === 'Naik') kpi.naik++;
                            else if (an.trend === 'Drop') kpi.drop++;
                            else if (an.trend === 'Stagnan') kpi.stagnan++;
                            else if (an.trend === 'Deindex') kpi.deindex++;
                        }
                    });
                    const strip = document.getElementById('seoKpiStrip');
                    if (strip) {
                        const vals = [kpi.total, kpi.indexed, kpi.page1, kpi.noIndex, kpi.stabil, kpi.naik, kpi.drop, kpi.stagnan, kpi.deindex];
                        strip.querySelectorAll('.seo-kpi-val').forEach((el, idx) => { el.textContent = vals[idx] ?? 0; });
                    }
                }

                function addTpKeyword() {
                    if (!tpData.keywords) tpData.keywords = [];
                    tpData.keywords.push({ keyword: '', start_pos: '', current_pos: '', monthly_pos: {}, kw_status: 'Aktif', target_pos: 'Page 1', status: 'Proses' });
                    renderWorkspace();
                }

                function addTpArticle() {
                    const m = tpData.months[tpMonthIdx];
                    if (!m.articles) m.articles = [];
                    m.articles.push({ title: '', url: '', keyword: '', date: new Date().toISOString().slice(0, 10) });
                    renderWorkspace();
                }

                function addRenewalMonth() {
                    const nextNum = (tpData.months || []).length + 1;
                    const tplTasks = (tpData.months?.[0]?.tasks || []).map(t => ({ label: t.label, done: false }));
                    tpData.months.push({
                        month: nextNum,
                        label: 'Bulan ' + nextNum + (nextNum > 12 ? ' (Renewal)' : ''),
                        target_articles: tpMode === 'social' ? 12 : 4,
                        tasks: tplTasks,
                        articles: [],
                        report_url: '',
                        notes: ''
                    });
                    tpMonthIdx = tpData.months.length - 1;
                    renderWorkspace();
                }

                function removeRenewalMonth(idx) {
                    const mo = tpData.months[idx];
                    if (!mo || Number(mo.month || 1) <= 12) return;
                    if (!confirm('Hapus "' + (mo.label || 'Bulan Renewal') + '"?')) return;
                    tpData.months.splice(idx, 1);
                    tpData.months.forEach((item, i) => {
                        item.month = i + 1;
                        if (i >= 12) item.label = 'Bulan ' + (i + 1) + ' (Renewal)';
                    });
                    tpMonthIdx = Math.max(0, Math.min(tpMonthIdx, tpData.months.length - 1));
                    renderWorkspace();
                }

                function openMetaUrl(raw) {
                    let u = String(raw || '').trim();
                    if (!u) { showTpToast('URL belum diisi.', true); return; }
                    if (!/^https?:\/\//i.test(u)) u = 'https://' + u;
                    window.open(u, '_blank', 'noopener,noreferrer');
                }

                function copyMetaVal(val, label) {
                    const txt = String(val || '').trim();
                    if (!txt) { showTpToast((label || 'Data') + ' masih kosong.', true); return; }
                    navigator.clipboard?.writeText(txt).then(() => showTpToast((label || 'Data') + ' berhasil disalin!'));
                }

                function toggleAdminPass(btn) {
                    const inp = document.getElementById('tpAdminPassInp');
                    if (!inp) return;
                    const show = inp.type === 'password';
                    inp.type = show ? 'text' : 'password';
                    const ico = btn.querySelector('i');
                    if (ico) ico.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
                }

                function addChecklistItem(gi) {
                    const lbl = prompt('Nama page / item checklist baru:');
                    if (!lbl || !lbl.trim()) return;
                    tpData.groups[gi].items.push({ label: lbl.trim(), done: false });
                    renderWorkspace();
                }

                async function checkSerpRankings() {
                    const btn = document.getElementById('btnCheckSerp');
                    const dom = (document.getElementById('tpTargetDomain')?.value || tpData.target_domain || tpClientWeb || '').trim();
                    if (!dom) {
                        showTpToast('Isi Domain Target terlebih dahulu!', true);
                        return;
                    }
                    const activeIndices = (tpData.keywords || []).reduce((acc, kw, idx) => {
                        if ((kw.kw_status || 'Aktif') !== 'Non Aktif' && String(kw.keyword || '').trim() !== '') {
                            acc.push(idx);
                        }
                        return acc;
                    }, []);
                    if (!activeIndices.length) {
                        showTpToast('Tidak ada keyword aktif untuk dicek.', true);
                        return;
                    }

                    const chunkSize = 15;
                    const chunks = [];
                    for (let i = 0; i < activeIndices.length; i += chunkSize) {
                        chunks.push(activeIndices.slice(i, i + chunkSize));
                    }

                    btn.disabled = true;
                    let totalChecked = 0;
                    let totalFound = 0;
                    try {
                        for (let c = 0; c < chunks.length; c++) {
                            btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Mengecek ${totalChecked}/${activeIndices.length}...`;
                            const isLast = c === chunks.length - 1;
                            const r = await fetch(`/dashboard/clients/${encodeURIComponent(tpClientId)}/tracker/${encodeURIComponent(tpServiceId)}/check-serp`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': tpCsrf, 'Accept': 'application/json' },
                                body: JSON.stringify({
                                    target_domain: dom,
                                    active_month: tpMonthIdx + 1,
                                    tracker_data: tpData,
                                    indices: chunks[c],
                                    skip_history: !isLast,
                                    total_checked: totalChecked + chunks[c].length,
                                    total_found: totalFound
                                })
                            });
                            const res = await r.json().catch(() => ({}));
                            if (!r.ok || !res.ok) {
                                showTpToast(res.message || 'Gagal cek ranking Serper.', true);
                                return;
                            }
                            totalChecked += (res.checked || 0);
                            totalFound += (res.found || 0);
                            tpData = res.tracker_data || tpData;
                            if (Array.isArray(res.history)) tpHistory = res.history;
                            renderWorkspace();
                        }
                        showTpToast(`${totalChecked} keyword dicek (${totalFound} ditemukan di Top 100 Google)!`);
                    } catch (e) {
                        showTpToast('Gagal menghubungi server.', true);
                    } finally {
                        const b = document.getElementById('btnCheckSerp');
                        if (b) { b.disabled = false; b.innerHTML = '<i class="fa-solid fa-magnifying-glass-chart" style="color:var(--lime-solid);"></i> Cek Ranking (Serper)'; }
                    }
                }

                function saveTrackerPage() {
                    const btn = document.getElementById('tpSaveBtn');
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
                    fetch(`/dashboard/clients/${encodeURIComponent(tpClientId)}/tracker/${encodeURIComponent(tpServiceId)}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': tpCsrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ tracker_data: tpData })
                    })
                        .then(r => r.json())
                        .then(res => {
                            if (res.ok) {
                                if (Array.isArray(res.history)) tpHistory = res.history;
                                document.getElementById('tpMetaStatus').textContent = '• Tersimpan barusan oleh ' + (res.updated_by || 'Tim');
                                showTpToast('Progress tracker berhasil disimpan!');
                            } else {
                                showTpToast(res.message || 'Gagal menyimpan tracker.', true);
                            }
                        })
                        .catch(() => showTpToast('Koneksi gagal saat menyimpan.', true))
                        .finally(() => {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Simpan Progress';
                        });
                }

                let tpHistory = @json($history ?? []);

                function openHistoryModal() {
                    renderHistoryList();
                    document.getElementById('tpHistoryModal')?.classList.add('open');
                }
                function closeHistoryModal() {
                    document.getElementById('tpHistoryModal')?.classList.remove('open');
                }
                function renderHistoryList() {
                    const box = document.getElementById('tpHistoryList');
                    if (!box) return;
                    if (!tpHistory || !tpHistory.length) {
                        box.innerHTML = '<div style="text-align:center;padding:24px;font-size:0.78rem;color:var(--text-muted);">Belum ada riwayat perubahan tercatat.</div>';
                        return;
                    }
                    box.innerHTML = tpHistory.map(item => {
                        const actor = esc(item.actor || 'Tim HVM');
                        const initial = esc((item.actor || 'T').trim().charAt(0).toUpperCase());
                        const ava = item.photo
                            ? `<img src="${esc(item.photo)}" alt="${actor}" class="tp-hist-ava">`
                            : `<div class="tp-hist-init">${initial}</div>`;
                        return `
                                                                                                                                                <div class="tp-hist-item">
                                                                                                                                                    ${ava}
                                                                                                                                                    <div class="tp-hist-meta">
                                                                                                                                                        <div class="tp-hist-actor">${actor}</div>
                                                                                                                                                        <div class="tp-hist-act">${esc(item.action || 'Update')}</div>
                                                                                                                                                    </div>
                                                                                                                                                    <div class="tp-hist-time">${esc(item.label || item.timestamp || '')}</div>
                                                                                                                                                </div>
                                                                                                                                            `;
                    }).join('');
                }

                function openPublicLinkModal() {
                    document.getElementById('publicLinkModal').classList.add('open');
                    if (!document.getElementById('pubLinkUrlInput').value.trim()) {
                        managePublicLink('ensure');
                    }
                }
                function closePublicLinkModal() {
                    document.getElementById('publicLinkModal').classList.remove('open');
                }
                async function managePublicLink(action, extra = {}) {
                    try {
                        const res = await fetch({!! json_encode(route('clients.tracker.public_link', [$client->client_id, $serviceId], false)) !!}, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tpCsrf },
                            body: JSON.stringify(Object.assign({ action }, extra))
                        });
                        const rawText = await res.text();
                        let json = {};
                        try { json = JSON.parse(rawText); } catch (_) { }
                        if (!res.ok || !json.ok) {
                            const errMsg = json.message || ('Gagal memproses link report (HTTP ' + res.status + ').');
                            document.getElementById('pubLinkStatusText').textContent = errMsg;
                            return showTpToast(errMsg, true);
                        }
                        document.getElementById('pubLinkUrlInput').value = json.url || '';
                        document.getElementById('pubLinkOpenBtn').href = json.url || '#';
                        document.getElementById('pubLinkStatusText').textContent = json.is_active ? 'Link Aktif — Bisa diakses klien' : 'Link Nonaktif';
                        document.getElementById('pubLinkToggleBtn').textContent = json.is_active ? 'Nonaktifkan' : 'Aktifkan';
                        document.getElementById('pubLinkViewsText').textContent = 'Total dibuka: ' + (json.view_count || 0) + 'x';
                        if (json.expires_at !== undefined) document.getElementById('pubLinkExpires').value = json.expires_at || '';
                        const pinBadge = document.getElementById('pubLinkPinBadge');
                        const clearBtn = document.getElementById('pubLinkClearPinBtn');
                        if (pinBadge) pinBadge.textContent = json.has_pin ? '(PIN Aktif)' : '';
                        if (clearBtn) clearBtn.style.display = json.has_pin ? 'inline-flex' : 'none';
                        const agChkEl = document.getElementById('pubLinkAgreementEnabled');
                        const agModeEl = document.getElementById('pubLinkAgreementMode');
                        if (agChkEl && json.agreement_mode) {
                            agChkEl.checked = json.agreement_mode !== 'none';
                            togglePubLinkAgreementWrap();
                        }
                        if (agModeEl && json.agreement_mode && json.agreement_mode !== 'none') agModeEl.value = json.agreement_mode;
                        const agStatEl = document.getElementById('pubLinkAgreementStatus');
                        if (agStatEl && json.agreement_status) {
                            if (json.agreement_status === 'approved') {
                                const dt = (json.agreement_approved_at || '').slice(0, 10);
                                agStatEl.innerHTML = '<span style="color:#4ade80;font-weight:700;"><i class="fa-solid fa-circle-check"></i> Disetujui oleh ' + (json.agreement_signed_by || 'Klien') + (dt ? ' (' + dt + ')' : '') + '</span>'
                                    + '<button type="button" class="tp-btn" style="padding:3px 8px;font-size:0.68rem;color:#f59e0b;" onclick="if(confirm(\'Reset status persetujuan agar klien bisa menyetujui ulang?\')) managePublicLink(\'configure\', { reset_agreement: true })">Reset Persetujuan</button>';
                            } else {
                                agStatEl.innerHTML = '<span>Status Agreement: Menunggu persetujuan klien</span>';
                            }
                        }
                        if (action === 'configure') {
                            document.getElementById('pubLinkPin').value = '';
                            showTpToast('Pengaturan keamanan & agreement disimpan.');
                        } else if (action === 'regenerate') {
                            showTpToast('Link report baru berhasil dibuat.');
                        }
                    } catch (e) {
                        document.getElementById('pubLinkStatusText').textContent = 'Gagal terhubung ke server.';
                        showTpToast('Gagal terhubung ke server.', true);
                    }
                }
                function togglePubLinkAgreementWrap() {
                    const on = !!document.getElementById('pubLinkAgreementEnabled')?.checked;
                    const wrap = document.getElementById('pubLinkAgModeWrap');
                    if (wrap) wrap.style.display = on ? 'block' : 'none';
                }
                function savePublicLinkSecurity() {
                    const agOn = !!document.getElementById('pubLinkAgreementEnabled')?.checked;
                    managePublicLink('configure', {
                        expires_at: document.getElementById('pubLinkExpires').value,
                        pin: document.getElementById('pubLinkPin').value,
                        agreement_mode: agOn ? (document.getElementById('pubLinkAgreementMode')?.value || 'praktis') : 'none'
                    });
                }
                function copyPublicLink() {
                    const inp = document.getElementById('pubLinkUrlInput');
                    if (!inp || !inp.value) return;
                    navigator.clipboard.writeText(inp.value).then(() => showTpToast('Link report disalin!')).catch(() => {
                        inp.select();
                        document.execCommand('copy');
                        showTpToast('Link report disalin!');
                    });
                }
                async function runPageSpeedCheck() {
                    let url = (tpData.meta && tpData.meta.live_url) ? tpData.meta.live_url.trim() : '';
                    if (!url) return showTpToast('Isi URL Live Website terlebih dahulu!', true);
                    if (!/^https?:\/\//i.test(url)) url = 'https://' + url;
                    const btn = document.getElementById('tpPsBtn');
                    const metaEl = document.getElementById('tpPsMeta');
                    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengecek...'; }
                    if (metaEl) metaEl.textContent = 'Mengukur PageSpeed & audit website...';

                    const applyScores = (data, msg) => {
                        if (!tpData.meta) tpData.meta = {};
                        if (data.ps_desktop !== null && data.ps_desktop !== undefined) { tpData.meta.ps_desktop = data.ps_desktop; const el = document.getElementById('psDeskInp'); if (el) el.value = data.ps_desktop; }
                        if (data.ps_mobile !== null && data.ps_mobile !== undefined) { tpData.meta.ps_mobile = data.ps_mobile; const el = document.getElementById('psMobInp'); if (el) el.value = data.ps_mobile; }
                        if (data.ps_accessibility !== null && data.ps_accessibility !== undefined) { tpData.meta.ps_accessibility = data.ps_accessibility; const el = document.getElementById('psAccInp'); if (el) el.value = data.ps_accessibility; }
                        if (data.ps_best_practices !== null && data.ps_best_practices !== undefined) { tpData.meta.ps_best_practices = data.ps_best_practices; const el = document.getElementById('psBpInp'); if (el) el.value = data.ps_best_practices; }
                        if (data.ps_seo !== null && data.ps_seo !== undefined) { tpData.meta.ps_seo = data.ps_seo; const el = document.getElementById('psSeoInp'); if (el) el.value = data.ps_seo; }
                        tpData.meta.ps_checked_at = data.ps_checked_at || new Date().toISOString().slice(0, 16).replace('T', ' ');
                        if (metaEl) metaEl.textContent = 'Terakhir dicek: ' + tpData.meta.ps_checked_at;
                        showTpToast(msg || 'Skor PageSpeed diperbarui! Klik Simpan Progress.');
                    };

                    try {
                        // 1. Coba Google PageSpeed Insights langsung dari browser (melewati limit shared IP server)
                        let browserOk = false;
                        try {
                            const basePs = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=' + encodeURIComponent(url);
                            const dRes = await fetch(basePs + '&strategy=desktop&category=performance&category=accessibility&category=best-practices&category=seo');
                            if (dRes.ok) {
                                const dj = await dRes.json();
                                const cats = dj?.lighthouseResult?.categories || {};
                                const sc = k => cats[k]?.score != null ? Math.round(cats[k].score * 100) : null;
                                let mobScore = null;
                                try {
                                    const mRes = await fetch(basePs + '&strategy=mobile&category=performance');
                                    if (mRes.ok) {
                                        const mj = await mRes.json();
                                        if (mj?.lighthouseResult?.categories?.performance?.score != null) {
                                            mobScore = Math.round(mj.lighthouseResult.categories.performance.score * 100);
                                        }
                                    }
                                } catch (_) { }
                                if (sc('performance') !== null) {
                                    applyScores({
                                        ps_desktop: sc('performance'),
                                        ps_mobile: mobScore,
                                        ps_accessibility: sc('accessibility'),
                                        ps_best_practices: sc('best-practices'),
                                        ps_seo: sc('seo'),
                                    }, 'Skor Google PageSpeed Insights berhasil diambil! Klik Simpan Progress.');
                                    browserOk = true;
                                }
                            }
                        } catch (_) { }

                        if (browserOk) return;

                        // 2. Fallback ke backend (Google API Key jika ada, atau Built-in Live Site Auditor bebas 429)
                        const res = await fetch({!! json_encode(route('clients.tracker.pagespeed', [$client->client_id, $serviceId], false)) !!}, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tpCsrf },
                            body: JSON.stringify({ url })
                        });
                        const raw = await res.text();
                        let json = {};
                        try { json = JSON.parse(raw); } catch (_) { }
                        if (!res.ok || !json.ok) {
                            if (metaEl) metaEl.textContent = json.message || 'Gagal cek PageSpeed.';
                            return showTpToast(json.message || 'Gagal cek PageSpeed.', true);
                        }
                        applyScores(json, json.message);
                    } catch (e) {
                        if (metaEl) metaEl.textContent = 'Koneksi gagal saat mengecek PageSpeed.';
                        showTpToast('Koneksi gagal saat mengecek PageSpeed.', true);
                    } finally {
                        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-bolt"></i> Auto Cek PageSpeed'; }
                    }
                }

                renderWorkspace();
            </script>
    @endpush