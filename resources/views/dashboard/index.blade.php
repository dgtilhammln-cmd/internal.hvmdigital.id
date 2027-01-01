@extends('layouts.app')

@section('title', 'HVM Dashboard')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .dash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--divider);
            flex-wrap: wrap;
        }

        .dash-header h1 {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--text);
        }

        .dash-header p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 3px;
        }

        .dash-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .dash-select {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
            border-radius: 12px;
            padding: 8px 28px 8px 12px;
            font-size: 0.8rem;
            font-weight: 700;
            font-family: inherit;
            outline: none;
            cursor: pointer;
            -webkit-appearance: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23888'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
        }

        .dash-select option {
            background: var(--card-solid);
            color: var(--text);
        }

        .sensor-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            color: var(--text-muted);
            border-radius: 12px;
            padding: 8px 13px;
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .sensor-btn.active {
            background: rgba(255, 90, 90, 0.14);
            border-color: rgba(255, 90, 90, 0.35);
            color: var(--neon-red);
        }

        body.sensor-on .sensor-val {
            filter: blur(7px);
            user-select: none;
        }

        /* PLANNER DECK: KALENDER + PETA + DOKUMENTASI */
        .planner-deck {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 22px;
            padding: 18px;
            box-shadow: var(--card-shadow);
            margin-bottom: 18px;
        }

        .planner-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--divider);
        }

        .p-tabs {
            display: flex;
            gap: 4px;
            background: var(--pill-bg);
            padding: 4px;
            border-radius: 12px;
            flex-wrap: wrap;
        }

        .p-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 9px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .p-tab.active {
            background: var(--lime-solid);
            color: var(--lime-ink);
            font-weight: 800;
        }

        .p-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .split-bar {
            display: flex;
            gap: 4px;
            background: var(--pill-bg);
            padding: 4px;
            border-radius: 10px;
        }

        .split-btn {
            border: none;
            background: transparent;
            color: var(--text-muted);
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .split-btn.active {
            background: var(--card-solid);
            color: var(--text);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .btn-add-meet {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--lime-solid);
            color: var(--lime-ink);
            border: none;
            border-radius: 999px;
            padding: 8px 15px;
            font-size: 0.76rem;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
        }

        .panels-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 14px;
            align-items: stretch;
        }

        .panels-grid.split-2 {
            grid-template-columns: 1fr 1fr;
        }

        .panels-grid.split-3 {
            grid-template-columns: 1.15fr 1fr 1fr;
        }

        .p-panel {
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 18px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .p-subbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .cal-title {
            font-size: 0.96rem;
            font-weight: 900;
            color: var(--text);
            text-transform: uppercase;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .cal-nav {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .cal-btn {
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: var(--text);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .cal-btn.active {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: var(--lime-solid);
        }

        .cal-legend {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 10px;
        }

        .leg-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 4px;
        }

        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }

        .cal-dow {
            text-align: center;
            font-size: 0.62rem;
            font-weight: 800;
            color: var(--text-muted);
            padding: 4px 0;
            text-transform: uppercase;
        }

        .cal-cell {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 10px;
            min-height: 58px;
            padding: 6px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: border-color 0.15s;
        }

        .cal-cell:hover {
            border-color: var(--lime-solid);
        }

        .cal-cell.today {
            border-color: var(--lime-solid);
            box-shadow: inset 0 0 0 1px var(--lime-solid);
        }

        .cal-cell.other {
            opacity: 0.35;
        }

        .cal-day-num {
            font-size: 0.74rem;
            font-weight: 800;
            color: var(--text);
        }

        .cal-dots {
            display: flex;
            gap: 3px;
            flex-wrap: wrap;
            margin-top: 4px;
        }

        .c-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }

        .c-dot.meet {
            background: #a1ff5a;
        }

        .c-dot.hol {
            background: #ff5a5a;
        }

        .c-dot.exp {
            background: #ffb900;
        }

        .map-box {
            width: 100%;
            height: 340px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--card-border);
        }

        .map-box.dark-tiles .leaflet-tile-pane {
            filter: invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%);
        }

        .leaflet-control-attribution {
            display: none !important;
        }

        .gal-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            max-height: 340px;
            overflow-y: auto;
        }

        .gal-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 10px;
            font-size: 0.76rem;
        }

        .gal-img {
            width: 100%;
            height: 110px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 6px;
        }

        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.78);
            backdrop-filter: blur(6px);
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-box {
            background: var(--card-solid);
            border: 1px solid var(--card-border);
            border-radius: 22px;
            width: 100%;
            max-width: 620px;
            max-height: 92vh;
            overflow-y: auto;
            padding: 24px;
        }

        .m-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--divider);
        }

        .f-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .f-grp {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-bottom: 10px;
        }

        .f-grp.full {
            grid-column: span 2;
        }

        .f-grp label {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .f-inp {
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 12px;
            padding: 9px 12px;
            color: var(--text);
            font-size: 0.84rem;
            font-family: inherit;
            outline: none;
            width: 100%;
        }

        .chip-row {
            display: flex;
            gap: 8px 6px;
            flex-wrap: wrap;
        }

        .chip-opt {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 11px;
            border-radius: 999px;
            border: 1px solid var(--card-border);
            background: var(--pill-bg);
            color: var(--text-muted);
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            line-height: 1.2;
        }

        .chip-opt.active {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: var(--lime-solid);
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
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media(max-width:1100px) {

            .panels-grid.split-2,
            .panels-grid.split-3 {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width:768px) {
            .f-grid {
                grid-template-columns: 1fr;
            }

            .f-grp.full {
                grid-column: span 1;
            }

            .gal-grid {
                grid-template-columns: 1fr;
            }

            .split-bar {
                display: none;
            }
        }

        /* 3-Card Top Deck (Restored Previous Layout, Proportional) */
        .targets-deck {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 18px;
        }

        .target-premium-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
            min-width: 0;
            position: relative;
        }

        .tp-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
        }

        .tp-label {
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .tp-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 0.66rem;
            font-weight: 800;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
            white-space: nowrap;
        }

        .tp-badge.warn {
            color: var(--neon-orange);
            border-color: rgba(255, 159, 67, 0.3);
        }

        .tp-badge.info {
            color: #60a5fa;
            border-color: rgba(96, 165, 250, 0.3);
        }

        .tp-badge.good {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: transparent;
        }

        .tp-amount-row {
            display: flex;
            align-items: baseline;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .tp-achieved {
            font-size: 1.75rem;
            font-weight: 900;
            color: var(--text);
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .tp-separator {
            font-size: 1.1rem;
            color: var(--text-dim);
        }

        .tp-goal {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .tp-unit {
            font-size: 0.78rem;
            font-weight: 700;
            margin-left: 2px;
            color: var(--text-muted);
        }

        /* 3-Level Track (Restored) */
        .tp-track-wrap {
            margin: 4px 0 18px;
        }

        .tp-track {
            position: relative;
            height: 8px;
            border-radius: 999px;
            background: var(--pill-bg);
            overflow: visible;
        }

        .tp-zone {
            position: absolute;
            top: 0;
            height: 100%;
            opacity: 0.16;
        }

        .zone-red {
            background: #ff5a5a;
            border-radius: 999px 0 0 999px;
        }

        .zone-yellow {
            background: #ff9f43;
        }

        .zone-green {
            background: #a1ff5a;
            border-radius: 0 999px 999px 0;
        }

        .tp-fill {
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #a1ff5a, #4efdc4);
            transition: width 0.6s ease;
        }

        .tp-thumb {
            position: absolute;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ffffff;
            border: 3px solid #a1ff5a;
            box-shadow: 0 0 10px rgba(161, 255, 90, 0.5);
            transition: left 0.6s ease;
        }

        .tp-milestones {
            position: relative;
            height: 30px;
            margin-top: 8px;
        }

        .tp-milestone {
            position: absolute;
            top: 0;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .tp-milestone[style*="left:0%"] {
            transform: translateX(0);
            align-items: flex-start;
        }

        .tp-milestone[style*="left:100%"] {
            transform: translateX(-100%);
            align-items: flex-end;
        }

        .ms-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--text-dim);
            margin-bottom: 3px;
        }

        .ms-dot.ms-done {
            background: #a1ff5a;
            box-shadow: 0 0 6px #a1ff5a;
        }

        .ms-label {
            font-size: 0.64rem;
            font-weight: 800;
            color: var(--text-muted);
            display: block;
            line-height: 1.1;
        }

        .ms-tag {
            font-size: 0.55rem;
            color: var(--text-dim);
            display: block;
            white-space: nowrap;
        }

        .tp-footer {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid var(--divider);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .tp-stat-label {
            display: block;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.5px;
        }

        .tp-stat-val {
            display: block;
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--text);
            margin-top: 2px;
        }

        .tp-msg {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            background: var(--pill-bg);
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }

        /* Middle Deal Split */
        .deal-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            margin: 10px 0 18px;
        }

        .deal-big {
            font-size: 1.75rem;
            font-weight: 900;
            color: var(--text);
            line-height: 1.1;
        }

        .deal-sub {
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-top: 5px;
        }

        /* Bottom Grid: Meeting Terdekat + Layanan + Transaksi */
        .dash-bottom-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .panel-box {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 18px;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--divider);
        }

        .panel-title {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .panel-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 9px 11px;
            border-radius: 12px;
            background: var(--pill-bg);
        }

        .pr-main {
            min-width: 0;
            flex: 1;
        }

        .pr-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pr-sub {
            font-size: 0.67rem;
            color: var(--text-muted);
        }

        .pr-pill {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.11), rgba(255, 255, 255, 0.04));
            border: 1px solid var(--card-border);
            color: var(--text);
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        html[data-theme="light"] .pr-pill {
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            border-color: rgba(17, 24, 39, 0.09);
            color: #1f2937;
        }

        .panel-head .panel-title i {
            color: var(--lime-solid);
        }

        .panel-head .pr-pill,
        html[data-theme="light"] .panel-head .pr-pill {
            background: var(--lime-solid);
            border-color: transparent;
            color: var(--lime-ink);
            font-weight: 800;
        }

        @media (max-width: 1200px) {

            .targets-deck,
            .dash-bottom-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .dash-header h1 {
                font-size: 1.32rem;
            }

            .dash-controls {
                width: 100%;
            }

            .dash-select {
                flex: 1;
            }

            .targets-deck,
            .dash-bottom-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .target-premium-card,
            .panel-box {
                padding: 16px;
            }

            .tp-achieved,
            .deal-big {
                font-size: 1.5rem;
            }
        }

        /* HERO WALLET / REVENUE SECTION (Image 1 Exact Match, Dual Theme) */
        .hero-wallet {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 26px;
            padding: 22px 24px;
            box-shadow: var(--card-shadow);
            margin-bottom: 18px;
        }

        .hw-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .hw-user {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .hw-ava-wrap {
            position: relative;
            width: 44px;
            height: 44px;
            flex-shrink: 0;
        }

        .hw-ava {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: var(--text);
            font-size: 0.9rem;
        }

        .hw-ava img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .hw-dot {
            position: absolute;
            top: 1px;
            right: 1px;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #b8f83b;
            border: 2px solid var(--card-solid);
        }

        .hw-welcome {
            font-size: 0.76rem;
            color: var(--text-muted);
            font-weight: 500;
            line-height: 1.2;
        }

        .hw-name {
            font-size: 0.96rem;
            color: var(--text);
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .hw-icons {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .hw-ico-btn {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            cursor: pointer;
            position: relative;
        }

        .hw-ico-btn:hover {
            border-color: var(--lime-solid);
        }

        .hw-bal-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }

        .hw-bal-lbl {
            font-size: 0.88rem;
            color: var(--text-muted);
            font-weight: 600;
        }

        .hw-pct-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .hw-pct-pill.up {
            background: rgba(184, 248, 59, 0.16);
            color: var(--neon-main);
        }

        .hw-pct-pill.down {
            background: rgba(255, 90, 90, 0.16);
            color: var(--neon-red);
        }

        .hw-amount {
            font-size: clamp(2rem, 5.2vw, 3.1rem);
            font-weight: 600;
            color: var(--text);
            letter-spacing: -1.5px;
            line-height: 1.1;
            margin-bottom: 20px;
            font-variant-numeric: tabular-nums;
        }

        .hw-pct-pill.mid {
            background: rgba(255, 185, 0, 0.18);
            color: #ffb900;
        }

        .hw-amount-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 20px;
        }

        .hw-amount-row .hw-amount {
            margin-bottom: 0;
            font-size: clamp(1.85rem, 5.2vw, 3.1rem);
        }

        .hw-eye-btn {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            cursor: pointer;
            flex-shrink: 0;
        }

        .hw-eye-btn:hover {
            color: var(--text);
            border-color: var(--lime-solid);
        }

        .hw-amount .hw-dec {
            color: var(--text-dim);
            font-weight: 500;
        }

        .hw-shortcuts {
            display: flex;
            flex-wrap: nowrap;
            gap: 10px;
            width: 100%;
        }

        .hw-tile {
            flex: 1 1 0;
            min-width: 0;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 18px;
            padding: 16px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 9px;
            text-decoration: none;
            color: var(--text);
            transition: transform 0.18s ease, border-color 0.18s ease;
        }

        .hw-tile:hover {
            transform: translateY(-2px);
            border-color: var(--lime-solid);
        }

        .hw-tile i {
            font-size: 1.25rem;
            color: var(--neon-main);
        }

        .hw-tile span {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-soft);
        }

        .tab-short {
            display: none;
        }

        @media (max-width: 768px) {
            .mobile-app-bar {
                display: none !important;
            }

            .main-content {
                padding-top: calc(14px + env(safe-area-inset-top, 0px)) !important;
            }

            .hero-wallet {
                padding: 18px 16px;
                border-radius: 22px;
            }

            .planner-deck {
                padding: 12px;
                border-radius: 18px;
            }

            .planner-top {
                flex-wrap: nowrap !important;
                gap: 6px !important;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }

            .p-tabs {
                flex: 1;
                min-width: 0;
                flex-wrap: nowrap !important;
                overflow-x: auto;
                scrollbar-width: none;
                gap: 2px !important;
                padding: 3px;
                border-radius: 10px;
            }

            .p-tabs::-webkit-scrollbar {
                display: none;
            }

            .p-tab {
                padding: 6px 9px !important;
                font-size: 0.7rem !important;
                white-space: nowrap;
                flex-shrink: 0;
                gap: 4px !important;
            }

            .tab-full {
                display: none;
            }

            .tab-short {
                display: inline;
            }

            .btn-add-meet {
                padding: 6px 10px !important;
                font-size: 0.7rem !important;
                white-space: nowrap;
                flex-shrink: 0;
                min-height: 30px !important;
            }

            .hw-shortcuts {
                gap: 8px;
            }

            .hw-tile {
                padding: 13px 6px;
                border-radius: 15px;
                gap: 7px;
            }

            .hw-tile i {
                font-size: 1.12rem;
            }

            .hw-tile span {
                font-size: 0.72rem;
            }
        }

        .mob-teams-sec {
            display: none;
            margin-bottom: 16px;
        }

        .pw-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 18px;
            padding: 11px 14px;
            margin-bottom: 14px;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
            gap: 9px;
            overflow: hidden;
            max-height: 220px;
            opacity: 1;
            transform: translateY(0) scale(1);
            transition: max-height 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.3s ease,
                transform 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                margin-bottom 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                padding-top 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                padding-bottom 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                border-width 0.3s ease;
        }

        .pw-card.is-hidden {
            max-height: 0;
            opacity: 0;
            transform: translateY(-8px) scale(0.97);
            margin-bottom: 0;
            padding-top: 0;
            padding-bottom: 0;
            border-width: 0;
            pointer-events: none;
        }

        .pw-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .pw-loc {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--text);
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pw-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .pw-weather {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            padding: 4px 9px;
            border-radius: 999px;
        }

        .pw-close {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: 1px solid var(--card-border);
            background: var(--pill-bg);
            color: var(--text-muted);
            font-size: 0.78rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .pw-prayers {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 5px;
        }

        .pw-p-item {
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 11px;
            padding: 5px 4px;
            text-align: center;
            transition: 0.2s;
        }

        .pw-p-item.active {
            border-color: var(--lime-solid);
            background: rgba(184, 248, 59, 0.14);
        }

        /* Swipeable Top Widget Carousel (Prayer + Meeting Terdekat) */
        .pw-deck {
            position: relative;
            margin-bottom: 14px;
        }

        .pw-track {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .pw-track::-webkit-scrollbar {
            display: none;
        }

        .pw-track>.pw-card {
            flex: 0 0 100%;
            width: 100%;
            min-width: 100%;
            margin-bottom: 0;
            scroll-snap-align: start;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 9px;
        }

        .pw-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 7px 10px;
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        .pw-foot-left {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pw-foot-left i {
            color: var(--lime-solid);
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .pw-foot-cd {
            font-variant-numeric: tabular-nums;
            font-weight: 800;
            color: var(--lime-solid);
        }

        .pw-foot-acts {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }

        .pw-adzan-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 999px;
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: var(--text-muted);
            font-size: 0.65rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            transition: 0.15s;
        }

        .pw-adzan-btn.on {
            border-color: var(--lime-solid);
            background: rgba(184, 248, 59, 0.14);
            color: var(--text);
        }

        /* Fullscreen Adzan Overlay — Minimalist Montserrat */
        .adzan-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 28px;
            background: radial-gradient(circle at 50% 34%, rgba(184, 248, 59, 0.14), rgba(10, 14, 18, 0.97) 58%);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            color: #f8fafc;
            text-align: center;
            font-family: 'Montserrat', sans-serif;
        }

        .adzan-overlay *:not(i) {
            font-family: 'Montserrat', sans-serif;
        }

        .adzan-overlay.show {
            display: flex;
            animation: adzanFadeIn 0.35s ease;
        }

        @keyframes adzanFadeIn {
            from { opacity: 0; transform: scale(1.015); }
            to { opacity: 1; transform: scale(1); }
        }

        @keyframes adzanPulse {
            0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(184, 248, 59, 0.32), 0 0 0 18px rgba(184, 248, 59, 0.05); }
            50% { transform: scale(1.04); box-shadow: 0 0 0 14px rgba(184, 248, 59, 0.08), 0 0 0 32px rgba(184, 248, 59, 0); }
        }

        .adzan-box {
            max-width: 340px;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        .adzan-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.04);
            color: rgba(248, 250, 252, 0.78);
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .adzan-pill-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #b8f83b;
            box-shadow: 0 0 8px rgba(184, 248, 59, 0.85);
        }

        .adzan-ico {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            background: rgba(184, 248, 59, 0.1);
            border: 1.5px solid rgba(184, 248, 59, 0.85);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.85rem;
            color: #b8f83b;
            animation: adzanPulse 2.4s ease-in-out infinite;
            margin-bottom: 12px;
        }

        .adzan-title {
            font-size: 1.35rem;
            font-weight: 600;
            letter-spacing: -0.015em;
            line-height: 1.25;
            color: #ffffff;
        }

        .adzan-time {
            font-size: 3.1rem;
            font-weight: 700;
            color: #b8f83b;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
            line-height: 1.05;
        }

        .adzan-sub {
            font-size: 0.78rem;
            font-weight: 400;
            color: rgba(248, 250, 252, 0.62);
            line-height: 1.6;
            max-width: 280px;
            margin-top: 2px;
        }

        /* Slide-to-Close Pill (iOS-style minimalist) */
        .adzan-slide {
            position: relative;
            margin-top: 26px;
            width: 226px;
            height: 46px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.06);
            padding: 4px;
            display: flex;
            align-items: center;
            overflow: hidden;
            user-select: none;
            -webkit-user-select: none;
            touch-action: none;
            box-sizing: border-box;
        }

        .adzan-slide-fill {
            position: absolute;
            inset: 0 auto 0 0;
            width: 0;
            border-radius: 999px;
            background: linear-gradient(90deg, rgba(184, 248, 59, 0.18), rgba(184, 248, 59, 0.32));
            pointer-events: none;
        }

        .adzan-slide-label {
            position: relative;
            z-index: 1;
            width: 100%;
            text-align: center;
            padding-left: 26px;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            color: rgba(248, 250, 252, 0.62);
            pointer-events: none;
            transition: opacity 0.15s;
            background: linear-gradient(90deg, rgba(248,250,252,0.45) 0%, #ffffff 50%, rgba(248,250,252,0.45) 100%);
            background-size: 200% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: adzanShimmer 2.6s linear infinite;
        }

        @keyframes adzanShimmer {
            0% { background-position: 120% 0; }
            100% { background-position: -120% 0; }
        }

        .adzan-slide-thumb {
            position: absolute;
            left: 4px;
            top: 4px;
            z-index: 2;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #b8f83b;
            color: #0a0e12;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: grab;
            box-shadow: 0 4px 14px rgba(184, 248, 59, 0.38);
            transform: translateX(0);
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .adzan-slide-thumb:active {
            cursor: grabbing;
        }

        .adzan-slide.dragging .adzan-slide-thumb {
            transition: none;
        }

        .pw-dots {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 7px;
        }

        .pw-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            border: none;
            padding: 0;
            background: var(--card-border);
            cursor: pointer;
            transition: width 0.2s, background 0.2s;
        }

        .pw-dot.active {
            width: 18px;
            background: var(--lime-solid);
        }

        .pw-meet-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 8px 11px;
            min-width: 0;
        }

        .pw-meet-info {
            min-width: 0;
            flex: 1;
        }

        .pw-meet-title {
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pw-meet-meta {
            font-size: 0.68rem;
            color: var(--text-muted);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pw-meet-acts {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }

        .pw-act-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 9px;
            border-radius: 999px;
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: var(--text);
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            transition: 0.15s;
        }

        .pw-act-pill:hover {
            border-color: var(--lime-solid);
        }

        .pw-act-pill.prim {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: transparent;
            font-weight: 800;
        }

        @media (max-width: 520px) {
            .pw-meet-body {
                flex-direction: column;
                align-items: stretch;
                gap: 7px;
            }

            .pw-meet-acts {
                justify-content: flex-end;
            }
        }

        .pw-p-name {
            font-size: 0.56rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.3px;
        }

        .pw-p-time {
            font-size: 0.74rem;
            font-weight: 800;
            color: var(--text);
            margin-top: 1px;
            font-variant-numeric: tabular-nums;
        }

        .pw-p-item.active .pw-p-name,
        .pw-p-item.active .pw-p-time {
            color: var(--neon-main);
        }

        html[data-theme="light"] .pw-p-item.active .pw-p-name,
        html[data-theme="light"] .pw-p-item.active .pw-p-time {
            color: #3f6212;
        }

        @media (max-width: 768px) {
            .mob-teams-sec {
                display: block;
            }

            .mob-teams-title {
                font-size: 0.96rem;
                font-weight: 600;
                color: var(--text);
                margin-bottom: 12px;
                padding-left: 2px;
            }

            .mob-teams-row {
                display: flex;
                gap: 14px;
                overflow-x: auto;
                scrollbar-width: none;
                padding-bottom: 4px;
            }

            .mob-teams-row::-webkit-scrollbar {
                display: none;
            }

            .mob-team-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 7px;
                text-decoration: none;
                flex-shrink: 0;
                width: 60px;
            }

            .mob-team-ava {
                width: 58px;
                height: 58px;
                border-radius: 50%;
                overflow: hidden;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                color: var(--text);
                font-size: 0.95rem;
            }

            .mob-team-ava.add {
                background: rgba(184, 248, 59, 0.16);
                border-color: rgba(184, 248, 59, 0.28);
                color: var(--neon-main);
                font-size: 1.25rem;
            }

            .mob-team-ava img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                filter: grayscale(100%) contrast(1.06);
            }

            .mob-team-name {
                font-size: 0.72rem;
                font-weight: 500;
                color: var(--text-muted);
                text-align: center;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                width: 100%;
            }
        }

        /* DASHBOARD SKELETON SHIMMER (DESKTOP & MOBILE) */
        .main-content {
            position: relative;
        }

        .dash-skeleton {
            position: absolute;
            inset: 0;
            z-index: 40;
            background: var(--bg-main);
            padding: inherit;
            display: flex;
            flex-direction: column;
            gap: 14px;
            opacity: 1;
            transition: opacity 0.35s cubic-bezier(0.22, 1, 0.36, 1);
            overflow: hidden;
        }

        .dash-skeleton.fade-out {
            opacity: 0;
            pointer-events: none;
        }

        .sk-block {
            background: linear-gradient(90deg, var(--pill-bg) 25%, rgba(255, 255, 255, 0.08) 50%, var(--pill-bg) 75%);
            background-size: 200% 100%;
            animation: skShimmer 1.35s infinite linear;
            border-radius: 16px;
        }

        html[data-theme="light"] .sk-block {
            background: linear-gradient(90deg, #e5e7eb 25%, #f3f4f6 50%, #e5e7eb 75%);
            background-size: 200% 100%;
        }

        @keyframes skShimmer {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }

        .sk-hero {
            height: 158px;
            border-radius: 22px;
        }

        .sk-pw {
            height: 78px;
            border-radius: 18px;
        }

        .sk-mob-teams {
            display: none;
            gap: 12px;
        }

        .sk-mob-ava {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .sk-planner {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 14px;
        }

        .sk-planner-box {
            height: 320px;
            border-radius: 22px;
        }

        .sk-bottom-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .sk-bot-box {
            height: 190px;
            border-radius: 20px;
        }

        @media (max-width: 768px) {
            .sk-hero {
                height: 186px;
                border-radius: 22px;
            }

            .sk-mob-teams {
                display: flex;
            }

            .sk-planner {
                grid-template-columns: 1fr;
            }

            .sk-planner-box:last-child {
                display: none;
            }

            .sk-planner-box {
                height: 280px;
            }

            .sk-bottom-3 {
                grid-template-columns: 1fr;
            }

            .sk-bot-box {
                height: 130px;
            }
        }
    </style>
@endpush

@section('content')
    <!-- SMOOTH LAYOUT SKELETON (DESKTOP & MOBILE) -->
    <div class="dash-skeleton" id="dashSkeleton" aria-hidden="true">
        <div class="sk-block sk-hero"></div>
        <div class="sk-block sk-pw"></div>
        <div class="sk-mob-teams">
            @for($s = 0; $s < 5; $s++)
                <div class="sk-block sk-mob-ava"></div>
            @endfor
        </div>
        <div class="sk-planner">
            <div class="sk-block sk-planner-box"></div>
            <div class="sk-block sk-planner-box"></div>
        </div>
        <div class="sk-bottom-3">
            <div class="sk-block sk-bot-box"></div>
            <div class="sk-block sk-bot-box"></div>
            <div class="sk-block sk-bot-box"></div>
        </div>
    </div>

    <!-- HERO WALLET / REVENUE CARD -->
    <div class="hero-wallet">
        <div class="hw-top">
            <div class="hw-user">
                <div class="hw-ava-wrap">
                    <div class="hw-ava">
                        @if(!empty($userPhoto))
                            <img src="{{ asset('uploads/teams/' . $userPhoto) }}" alt="{{ $userName }}"
                                onerror="this.style.display='none';this.parentElement.textContent='{{ strtoupper(substr($userName, 0, 2)) }}'">
                        @else
                            {{ strtoupper(substr($userName, 0, 2)) }}
                        @endif
                    </div>
                    <span class="hw-dot"></span>
                </div>
                @php
                    $hr = (int) now()->format('H');
                    $greetWord = ($hr >= 4 && $hr < 11) ? 'Pagi' : (($hr >= 11 && $hr < 15) ? 'Siang' : (($hr >= 15 && $hr < 18) ? 'Sore' : 'Malam'));
                @endphp
                <div style="min-width:0;">
                    <div class="hw-welcome" id="hwGreeting">Semangat {{ $greetWord }},</div>
                    <div class="hw-name">{{ $userName }}</div>
                </div>
            </div>
            <div class="hw-icons">
                <button type="button" class="hw-ico-btn" onclick="toggleTheme()" title="Ganti Tema Light / Dark">
                    <i class="fa-solid fa-sun theme-icon"></i>
                </button>
                <button type="button" class="hw-ico-btn"
                    onclick="document.getElementById('periodModal').classList.add('active')"
                    title="Filter Periode &amp; Sensor">
                    <i class="fa-solid fa-sliders"></i>
                </button>
                @if($isSuper)
                <button type="button" class="hw-ico-btn"
                    onclick="document.getElementById('notifModal').classList.add('active')" title="Notifikasi">
                    <i class="fa-solid fa-bell"></i>
                </button>
                @endif
            </div>
        </div>

        @php
            $visitCls = $meetingsDone < 3 ? 'down' : ($meetingsDone <= 8 ? 'mid' : 'up');
        @endphp
        <div class="hw-bal-head">
            <span class="hw-bal-lbl">Total Revenue ({{ $monthLabel }} {{ $selectedYear }})</span>
            <span class="hw-pct-pill {{ $visitCls }} sensor-val" id="visitPill">
                <i class="fa-solid fa-location-dot"></i>
                {{ $meetingsDone }}/{{ $meetingTarget }} Visit
            </span>
        </div>

        <div class="hw-amount-row">
            <div class="hw-amount sensor-val">
                @if($isSuper)
                    Rp {{ number_format($achieved, 0, ',', '.') }}<span class="hw-dec">.00</span>
                @else
                    Rp ••••••••
                @endif
            </div>
            <button type="button" class="hw-eye-btn" onclick="toggleSensor()" title="Sembunyikan / Tampilkan">
                <i class="fa-solid fa-eye-slash" id="heroEyeIcon"></i>
            </button>
        </div>

        @php
            $dashCan = fn(string $k): bool => in_array($k, $hvmAllowedPages ?? [], true);
        @endphp
        <div class="hw-shortcuts">
            @if($dashCan('payment'))
                <a href="{{ route('payment.index', ['view' => 'income']) }}" class="hw-tile">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                    <span>Cash In</span>
                </a>
                <a href="{{ route('payment.index', ['view' => 'expense']) }}" class="hw-tile">
                    <i class="fa-solid fa-arrow-trend-down"></i>
                    <span>Cash Out</span>
                </a>
            @else
                @if($dashCan('prospects'))
                    <a href="{{ route('prospects.index') }}" class="hw-tile">
                        <i class="fa-solid fa-binoculars"></i>
                        <span>Prospects</span>
                    </a>
                @endif
                @if($dashCan('teams'))
                    <a href="{{ route('teams.index') }}" class="hw-tile">
                        <i class="fa-solid fa-user-friends"></i>
                        <span>Teams</span>
                    </a>
                @endif
            @endif
            @if($dashCan('clients'))
                <a href="{{ route('clients.index') }}" class="hw-tile">
                    <i class="fa-solid fa-users"></i>
                    <span>Clients</span>
                </a>
            @endif
            @if($dashCan('performance'))
                <a href="{{ route('performance.index') }}" class="hw-tile">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Performa</span>
                </a>
            @elseif($dashCan('cloud'))
                <a href="{{ route('cloud.index') }}" class="hw-tile">
                    <i class="fa-solid fa-cloud"></i>
                    <span>Cloud</span>
                </a>
            @endif
        </div>
    </div>

    <!-- MODAL FILTER PERIODE & SENSOR -->
    <div class="modal-overlay" id="periodModal" onclick="if(event.target===this) this.classList.remove('active')">
        <div class="modal-box" style="max-width:420px;">
            <div class="m-head">
                <h3>Filter Periode &amp; Privasi</h3>
                <button type="button" onclick="document.getElementById('periodModal').classList.remove('active')"
                    style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
            </div>
            <form method="GET" action="{{ route('dashboard') }}">
                <div class="f-grid">
                    <div class="f-grp"><label>Bulan</label>
                        <select name="m" class="f-inp">
                            @foreach($monthNames as $mk => $ml)
                                <option value="{{ $mk }}" @selected($mk === $selectedMonth)>{{ $ml }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="f-grp"><label>Tahun</label>
                        <select name="y" class="f-inp">
                            @for($y = (int) date('Y') + 1; $y >= 2024; $y--)
                                <option value="{{ $y }}" @selected($y === $selectedYear)>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div style="display:flex;gap:8px;margin-top:14px;">
                    @if($isSuper)
                        <button type="button" class="cal-btn" id="sensorBtn" onclick="toggleSensor()"
                            style="flex:1;padding:10px;"><i class="fa-solid fa-eye-slash"></i> <span
                                id="sensorLbl">Sensor</span></button>
                    @endif
                    <button type="submit" class="btn-add-meet"
                        style="flex:1;justify-content:center;padding:10px;">Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    @if($isSuper)
    <!-- MODAL NOTIFIKASI (iOS INTERACTIVE SHEET) -->
    <div class="modal-overlay" id="notifModal" onclick="if(event.target===this) this.classList.remove('active')">
        <div class="modal-box" style="max-width:480px;padding:18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div
                        style="width:36px;height:36px;border-radius:12px;background:rgba(184,248,59,0.14);color:var(--lime-solid);display:flex;align-items:center;justify-content:center;font-size:0.95rem;">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div>
                        <h3 style="margin:0;font-size:1rem;font-weight:800;color:var(--text);">Notifikasi Terbaru</h3>
                        <div style="font-size:0.7rem;color:var(--text-muted);">{{ count($notifications) }} aktivitas terkini
                        </div>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('notifModal').classList.remove('active')"
                    style="width:32px;height:32px;border-radius:50%;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text-muted);font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>
            </div>

            <div style="display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;margin-bottom:12px;padding-bottom:2px;"
                id="notifFilterPills">
                @foreach(['all' => 'Semua', 'in' => 'Pemasukan', 'out' => 'Pengeluaran', 'other' => 'Client & Tim'] as $fk => $fl)
                    <button type="button" onclick="filterNotifSheet('{{ $fk }}', this)"
                        style="padding:5px 12px;border-radius:999px;border:1px solid var(--card-border);background:{{ $fk === 'all' ? 'var(--lime-solid)' : 'var(--pill-bg)' }};color:{{ $fk === 'all' ? 'var(--lime-ink)' : 'var(--text-muted)' }};font-size:0.71rem;font-weight:700;cursor:pointer;white-space:nowrap;transition:0.15s;">{{ $fl }}</button>
                @endforeach
            </div>

            <div id="notifSheetList"
                style="display:flex;flex-direction:column;gap:8px;max-height:58dvh;overflow-y:auto;padding-right:2px;">
                @forelse($notifications as $nf)
                    @php
                        $nType = strtolower((string) ($nf->type ?? 'info'));
                        $nTitle = (string) ($nf->title ?: strtoupper($nType));
                        $nMsg = (string) ($nf->message ?? '');
                        $isIn = str_contains($nType, 'income') || str_contains(strtolower($nMsg), 'masuk');
                        $isOut = str_contains($nType, 'expense') || str_contains(strtolower($nMsg), 'keluar');
                        $isClient = str_contains($nType, 'client') || str_contains($nType, 'prospect');
                        $nCat = $isIn ? 'in' : ($isOut ? 'out' : 'other');
                        $nIco = $isIn ? 'fa-arrow-trend-up' : ($isOut ? 'fa-arrow-trend-down' : ($isClient ? 'fa-user-plus' : 'fa-bell'));
                        $nCol = $isIn ? '#22c55e' : ($isOut ? '#f87171' : ($isClient ? 'var(--lime-solid)' : '#38bdf8'));
                        $nBg = $isIn ? 'rgba(34,197,94,0.14)' : ($isOut ? 'rgba(248,113,113,0.14)' : ($isClient ? 'rgba(184,248,59,0.14)' : 'rgba(56,189,248,0.14)'));
                        $nHref = ($isIn || $isOut) ? ($dashCan('payment') ? route('payment.index') : '#') : ($isClient && $dashCan('clients') ? route('clients.index') : '#');
                        $nTime = !empty($nf->created_at) ? \Carbon\Carbon::parse($nf->created_at)->diffForHumans() : 'Baru saja';
                    @endphp
                    <a href="{{ $nHref }}" @if($nHref === '#') onclick="event.preventDefault()" @endif class="notif-sheet-item"
                        data-cat="{{ $nCat }}"
                        style="display:flex;align-items:flex-start;gap:11px;padding:11px 12px;border-radius:16px;background:var(--pill-bg);border:1px solid var(--card-border);text-decoration:none;transition:transform 0.15s,border-color 0.15s;">
                        <div
                            style="width:36px;height:36px;border-radius:11px;background:{{ $nBg }};color:{{ $nCol }};display:flex;align-items:center;justify-content:center;font-size:0.86rem;flex-shrink:0;margin-top:1px;">
                            <i class="fa-solid {{ $nIco }}"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                <strong
                                    style="font-size:0.8rem;font-weight:800;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $nTitle }}</strong>
                                <span
                                    style="font-size:0.65rem;color:var(--text-muted);white-space:nowrap;flex-shrink:0;">{{ $nTime }}</span>
                            </div>
                            <div
                                style="font-size:0.75rem;color:var(--text-muted);margin-top:3px;line-height:1.4;word-break:break-word;">
                                {{ $nMsg }}</div>
                        </div>
                        @if($nHref !== '#')
                            <i class="fa-solid fa-chevron-right"
                                style="font-size:0.68rem;color:var(--text-muted);margin-top:10px;flex-shrink:0;"></i>
                        @endif
                    </a>
                @empty
                    <div style="text-align:center;color:var(--text-muted);padding:32px 16px;font-size:0.82rem;">
                        <i class="fa-regular fa-bell-slash"
                            style="font-size:1.6rem;margin-bottom:8px;display:block;opacity:0.5;"></i>
                        Belum ada notifikasi baru.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
    @endif
    <script>
        function filterNotifSheet(cat, btn) {
            document.querySelectorAll('#notifFilterPills button').forEach(b => {
                b.style.background = 'var(--pill-bg)';
                b.style.color = 'var(--text-muted)';
            });
            if (btn) {
                btn.style.background = 'var(--lime-solid)';
                btn.style.color = 'var(--lime-ink)';
            }
            document.querySelectorAll('#notifSheetList .notif-sheet-item').forEach(el => {
                el.style.display = (cat === 'all' || el.dataset.cat === cat) ? 'flex' : 'none';
            });
        }
        </script>

        @if(session('popup'))
            <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i>
                {{ session('popup') }}
            </div>
        @endif

        <!-- FULLSCREEN ADZAN OVERLAY -->
        <div class="adzan-overlay" id="adzanOverlay" role="dialog" aria-modal="true" aria-labelledby="adzanTitle">
            <div class="adzan-box">
                <div class="adzan-pill"><span class="adzan-pill-dot"></span><span id="adzanCityPill">JADWAL SHOLAT</span></div>
                <div class="adzan-ico">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2.5c1.8 2 4 3.4 4 6.2V11H8V8.7c0-2.8 2.2-4.2 4-6.2Z"/>
                        <path d="M4 21v-7a1 1 0 0 1 1-1h2v8"/>
                        <path d="M17 21v-8h2a1 1 0 0 1 1 1v7"/>
                        <path d="M7 11h10v10H7z"/>
                        <path d="M10.5 21v-4a1.5 1.5 0 0 1 3 0v4"/>
                        <path d="M2.5 21h19"/>
                        <circle cx="5.5" cy="9" r="0.6" fill="currentColor" stroke="none"/>
                        <circle cx="18.5" cy="9" r="0.6" fill="currentColor" stroke="none"/>
                        <path d="M5.5 9.6V13"/>
                        <path d="M18.5 9.6V13"/>
                    </svg>
                </div>
                <div class="adzan-title" id="adzanTitle">Waktunya Maghrib</div>
                <div class="adzan-time" id="adzanTime">17:48</div>
                <div class="adzan-sub" id="adzanSub">Telah masuk waktu sholat untuk wilayah Anda.<br>Mari sejenak beristirahat dan menunaikan ibadah.</div>
                <button type="button" id="adzanPlayRetryBtn" onclick="playAdzanAudioNow(true)" style="display:none;margin:0 auto 18px;padding:9px 18px;border-radius:999px;border:1px solid rgba(184,248,59,.45);background:rgba(184,248,59,.14);color:#d9f99d;font-size:0.75rem;font-weight:600;cursor:pointer;align-items:center;gap:7px;">
                    <i class="fa-solid fa-volume-high"></i><span>Ketuk untuk Putar Suara Adzan</span>
                </button>
                <div class="adzan-slide" id="adzanSlide" aria-label="Geser untuk menutup alarm adzan">
                    <div class="adzan-slide-fill" id="adzanSlideFill"></div>
                    <div class="adzan-slide-thumb" id="adzanSlideThumb" role="button" tabindex="0" aria-label="Geser ke kanan untuk tutup">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </div>
                    <span class="adzan-slide-label" id="adzanSlideLabel">Geser untuk tutup</span>
                </div>
            </div>
        </div>
        <audio id="adzanAudio" preload="auto" playsinline></audio>

        <!-- SWIPEABLE COMPACT WIDGET DECK: PRAYER + MEETING TERDEKAT -->
        <div class="pw-deck">
            <div class="pw-track" id="pwTrack" onscroll="onPwTrackScroll()">
                <!-- SLIDE 1: GPS WEATHER & PRAYER CARD -->
                <div class="pw-card" id="prayerWeatherCard">
                    <div class="pw-top">
                        <div class="pw-loc">
                            <i class="fa-solid fa-location-dot" style="color:var(--lime-solid);font-size:0.75rem;"></i>
                            <span id="pwCity">Mendeteksi lokasi...</span>
                            <span id="pwNextBadge" style="font-size:0.65rem;color:var(--text-muted);font-weight:600;"></span>
                        </div>
                        <div class="pw-right">
                            <span class="pw-weather" id="pwWeather"><i class="fa-solid fa-cloud-sun"></i> --°C</span>
                            <button type="button" class="pw-close" onclick="dismissPrayerCard()" aria-label="Tutup">&times;</button>
                        </div>
                    </div>
                    <div class="pw-prayers" id="pwPrayersRow">
                        @foreach(['Subuh', 'Dzuhur', 'Ashar', 'Maghrib', 'Isya'] as $pName)
                            <div class="pw-p-item" data-prayer="{{ $pName }}">
                                <div class="pw-p-name">{{ $pName }}</div>
                                <div class="pw-p-time">--:--</div>
                            </div>
                        @endforeach
                    </div>
                    <div class="pw-foot">
                        <div class="pw-foot-left">
                            <i class="fa-regular fa-clock"></i>
                            <span id="pwFootLabel">Menuju jadwal...</span>
                            <span class="pw-foot-cd" id="pwFootCd">--:--:--</span>
                        </div>
                        <div class="pw-foot-acts">
                            <button type="button" class="pw-adzan-btn" id="pwAdzanBtn" onclick="toggleAdzanAlarm()" title="Aktifkan/Matikan Alarm & Suara Adzan">
                                <i class="fa-solid fa-bell-slash" id="pwAdzanIco"></i>
                                <span id="pwAdzanLbl">Adzan Off</span>
                            </button>
                            <button type="button" class="pw-adzan-btn" onclick="triggerAdzanAlert('Maghrib', (pwTimings && pwTimings.Maghrib ? String(pwTimings.Maghrib).substring(0,5) : '17:48'), true)" title="Tes Fullscreen & Suara Adzan">
                                <i class="fa-solid fa-play"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SLIDE 2: MEETING TERDEKAT -->
                <div class="pw-card" id="nearestMeetingCard">
                    <div class="pw-top">
                        <div class="pw-loc">
                            <i class="fa-solid fa-calendar-check" style="color:var(--lime-solid);font-size:0.75rem;"></i>
                            <span>Meeting Terdekat</span>
                            <span id="pwMeetCountdown" style="font-size:0.65rem;color:var(--lime-solid);font-weight:700;"></span>
                        </div>
                        <div class="pw-right">
                            <button type="button" class="pw-act-pill" onclick="scrollPwSlide(0)" title="Kembali ke Jadwal Sholat"><i class="fa-solid fa-chevron-left"></i></button>
                        </div>
                    </div>
                    <div class="pw-meet-body" id="pwMeetBody">
                        <div class="pw-meet-info">
                            <div class="pw-meet-title">Memuat jadwal meeting...</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pw-dots">
                <button type="button" class="pw-dot active" onclick="scrollPwSlide(0)" aria-label="Jadwal Sholat"></button>
                <button type="button" class="pw-dot" onclick="scrollPwSlide(1)" aria-label="Meeting Terdekat"></button>
            </div>
        </div>

        <!-- MOBILE ONLY: TEAMS QUICK STRIP -->
        <div class="mob-teams-sec">
            <div class="mob-teams-title">Teams</div>
            <div class="mob-teams-row">
                <a href="{{ route('teams.index') }}" class="mob-team-item">
                    <div class="mob-team-ava add"><i class="fa-solid fa-plus"></i></div>
                    <span class="mob-team-name">Add new</span>
                </a>
                @foreach($teamsList as $tm)
                    @php $firstName = explode(' ', trim((string) $tm->name))[0]; @endphp
                    <button type="button" class="mob-team-item"
                        style="background:none;border:none;padding:0;cursor:pointer;font-family:inherit;"
                        onclick='openTeamIdCard(@json($tm))'>
                        <div class="mob-team-ava">
                            @if(!empty($tm->photo))
                                <img src="{{ asset('uploads/teams/' . $tm->photo) }}" alt="{{ $firstName }}"
                                    onerror="this.style.display='none';this.parentElement.textContent='{{ strtoupper(substr($firstName, 0, 2)) }}'">
                            @else
                                {{ strtoupper(substr($firstName, 0, 2)) }}
                            @endif
                        </div>
                        <span class="mob-team-name sensor-val">{{ $firstName }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- MODAL POPUP ID CARD TEAM -->
        <div class="modal-overlay" id="teamIdCardModal" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-box" style="max-width:400px;text-align:center;">
                <div class="m-head">
                    <h3 id="ticTitle">ID Card</h3>
                    <button type="button" onclick="document.getElementById('teamIdCardModal').classList.remove('active')"
                        style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>
                <div id="ticBody" style="padding:6px 0;"></div>
            </div>
        </div>

        <!-- PLANNER DECK: KALENDER + PETA KUNJUNGAN + DOKUMENTASI MEETING -->
        <div class="planner-deck">
            <div class="planner-top">
                <div class="p-tabs">
                    <button type="button" class="p-tab active" id="tabBtnCalendar" onclick="switchPlannerTab('calendar')"><i
                            class="fa-solid fa-calendar-days"></i> Kalender</button>
                    <button type="button" class="p-tab" id="tabBtnMap" onclick="switchPlannerTab('map')"><i
                            class="fa-solid fa-map-location-dot"></i> <span class="tab-full">Kunjungan</span><span
                            class="tab-short">Peta</span></button>
                    <button type="button" class="p-tab" id="tabBtnGallery" onclick="switchPlannerTab('gallery')"><i
                            class="fa-solid fa-images"></i> <span class="tab-full">Meeting</span><span
                            class="tab-short">Galeri</span></button>
                </div>
                <div class="p-controls">
                    <div class="split-bar">
                        <button type="button" class="split-btn active" id="btnSplit1" onclick="setSplitLayout(1)">Full</button>
                        <button type="button" class="split-btn" id="btnSplit2" onclick="setSplitLayout(2)">Split 2</button>
                        <button type="button" class="split-btn" id="btnSplit3" onclick="setSplitLayout(3)">Split 3</button>
                    </div>
                    <button type="button" class="btn-add-meet" onclick="openEventModal()"><i class="fa-solid fa-plus"></i> <span
                            class="tab-full">Buat Meeting</span><span class="tab-short">Meet</span></button>
                </div>
            </div>

            <div class="panels-grid" id="panelsGrid">
                <!-- PANEL 1: KALENDER -->
                <div class="p-panel" id="panelCalendar">
                    <div class="p-subbar">
                        <label style="position:relative;">
                            <span class="cal-title" id="calTitle">{{ strtoupper($monthLabel) }} {{ $selectedYear }} <i
                                    class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i></span>
                            <input type="month" id="monthPicker" value="{{ $selectedYear }}-{{ $selectedMonth }}"
                                onchange="jumpToMonth(this.value)" style="position:absolute;inset:0;opacity:0;cursor:pointer;">
                        </label>
                        <div class="cal-nav">
                            <button type="button" class="cal-btn" onclick="goToday()">TODAY</button>
                            <button type="button" class="cal-btn" onclick="navCal(-1)"><i
                                    class="fa-solid fa-chevron-left"></i></button>
                            <button type="button" class="cal-btn" onclick="navCal(1)"><i
                                    class="fa-solid fa-chevron-right"></i></button>
                            <button type="button" class="cal-btn active" id="modeMonth"
                                onclick="setCalMode('month', this)">Month</button>
                            <button type="button" class="cal-btn" id="modeWeek" onclick="setCalMode('week', this)">Week</button>
                            <button type="button" class="cal-btn" id="modeDay" onclick="setCalMode('day', this)">Day</button>
                        </div>
                    </div>
                    <div class="cal-legend">
                        <span><span class="leg-dot" style="background:#a1ff5a;"></span>Meeting</span>
                        <span><span class="leg-dot" style="background:#ff5a5a;"></span>Libur Hari Besar</span>
                        <span><span class="leg-dot" style="background:#ffb900;"></span>Expired</span>
                    </div>
                    <div id="calendarViewport"></div>
                </div>

                <!-- PANEL 2: PETA KUNJUNGAN -->
                <div class="p-panel" id="panelMap" style="display:none;">
                    <div class="p-subbar">
                        <strong style="font-size:0.86rem;color:var(--text);"><i class="fa-solid fa-map-location-dot"
                                style="margin-right:6px;"></i>Kunjungan (<span id="mapPeriodLabel">{{ $monthLabel }}
                                {{ $selectedYear }}</span>)</strong>
                        <div style="display:flex;gap:6px;">
                            <button type="button" class="cal-btn" id="btnMapTheme" onclick="toggleMapTheme()"><i
                                    class="fa-solid fa-moon"></i> Dark Map</button>
                            <button type="button" class="cal-btn active" onclick="loadMapMeetings()"><i
                                    class="fa-solid fa-rotate"></i> Refresh</button>
                        </div>
                    </div>
                    <div id="meetingMap" class="map-box"></div>
                </div>

                <!-- PANEL 3: DOKUMENTASI MEETING -->
                <div class="p-panel" id="panelGallery" style="display:none;">
                    <div class="p-subbar">
                        <strong style="font-size:0.86rem;color:var(--text);"><i class="fa-solid fa-images"
                                style="margin-right:6px;"></i>Meeting (<span id="galleryPeriodLabel">{{ $monthLabel }}
                                {{ $selectedYear }}</span>)</strong>
                        <button type="button" class="cal-btn active" onclick="loadGalleryVisits()"><i
                                class="fa-solid fa-rotate"></i> Refresh</button>
                    </div>
                    <div id="galleryGrid" class="gal-grid"></div>
                </div>
            </div>
        </div>

        <!-- BOTTOM PANELS -->
        <div class="dash-bottom-grid">
            <!-- 1. Meeting Terdekat -->
            <div class="panel-box">
                <div class="panel-head">
                    <div class="panel-title"><i class="fa-solid fa-calendar-day"></i> Meeting Terdekat</div>
                    <span class="pr-pill">14 Hari</span>
                </div>
                @forelse($upcomingMeetings as $mt)
                    <div class="panel-row">
                        <div class="pr-main">
                            <div class="pr-title">{{ $mt->title ?: ($mt->target_name ?? 'Meeting') }}</div>
                            <div class="pr-sub">{{ date('d M Y', strtotime($mt->event_date)) }} &bull;
                                {{ substr((string) ($mt->time_start ?? '00:00'), 0, 5) }} &bull; {{ $mt->meeting_mode ?? 'Online' }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="font-size:0.8rem;color:var(--text-muted);padding:16px 6px;text-align:center;">Tidak ada meeting
                        dalam 14 hari ke depan.</div>
                @endforelse
            </div>

            <!-- 2. Layanan Aktif -->
            <div class="panel-box">
                <div class="panel-head">
                    <div class="panel-title"><i class="fa-solid fa-layer-group"></i> Layanan Klien Aktif</div>
                    @if($dashCan('clients'))
                        <a href="{{ route('clients.index') }}" class="pr-pill" style="text-decoration:none;">Clients</a>
                    @endif
                </div>
                @foreach($services as $svc)
                    <div class="panel-row">
                        <div class="pr-main">
                            <div class="pr-title"><i class="fa-solid {{ $svc['icon'] }}"
                                    style="margin-right:6px;color:var(--neon-main);"></i>{{ $svc['label'] }}</div>
                        </div>
                        <span class="pr-pill">{{ $svc['count'] }} Klien</span>
                    </div>
                @endforeach
            </div>

            <!-- 3. Pemasukan Terbaru -->
            <div class="panel-box">
                <div class="panel-head">
                    <div class="panel-title"><i class="fa-solid fa-wallet"></i> Cash In Terbaru</div>
                    @if($dashCan('payment'))
                        <a href="{{ route('payment.index') }}" class="pr-pill" style="text-decoration:none;">Semua</a>
                    @endif
                </div>
                @forelse($recentPayments as $rp)
                    <div class="panel-row">
                        <div class="pr-main">
                            <div class="pr-title">{{ $rp->company_name ?: '-' }}</div>
                            <div class="pr-sub">{{ $rp->payment_date ? date('d M Y', strtotime($rp->payment_date)) : '-' }} &bull;
                                {{ $rp->payment_type ?: 'Payment' }}
                            </div>
                        </div>
                        <span
                            class="pr-pill sensor-val">{{ $isSuper ? '+ Rp ' . number_format((float) $rp->amount, 0, ',', '.') : '•••••' }}</span>
                    </div>
                @empty
                    <div style="font-size:0.8rem;color:var(--text-muted);padding:16px 6px;text-align:center;">Belum ada transaksi.
                    </div>
                @endforelse
            </div>
        </div>
        <!-- MODAL BUAT MEETING -->
        <div class="modal-overlay" id="eventModal" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-box">
                <div class="m-head">
                    <h3><i class="fa-solid fa-calendar-plus" style="color:var(--lime-solid);margin-right:8px;"></i>Buat Meeting
                    </h3>
                    <button type="button" onclick="document.getElementById('eventModal').classList.remove('active')"
                        style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>
                <form method="POST" action="{{ route('dashboard.events.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="f-grp">
                        <label>Jenis Meeting</label>
                        <div class="chip-row">
                            @foreach(['Prospek', 'Maintenance', 'After Sales', 'Internal', 'Presentasi'] as $idx => $mt)
                                <label style="cursor:pointer;">
                                    <input type="radio" name="meeting_type" value="{{ $mt }}" {{ $idx === 0 ? 'checked' : '' }}
                                        style="display:none;"
                                        onchange="this.closest('.chip-row').querySelectorAll('.chip-opt').forEach(c=>c.classList.remove('active'));this.nextElementSibling.classList.add('active')">
                                    <span class="chip-opt {{ $idx === 0 ? 'active' : '' }}">{{ $mt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="f-grp">
                        <label>Mode Meeting</label>
                        <div class="chip-row">
                            <label style="cursor:pointer;">
                                <input type="radio" name="meeting_mode" value="Online" checked style="display:none;"
                                    onchange="this.closest('.chip-row').querySelectorAll('.chip-opt').forEach(c=>c.classList.remove('active'));this.nextElementSibling.classList.add('active')">
                                <span class="chip-opt active"><i class="fa-solid fa-video"></i> Online</span>
                            </label>
                            <label style="cursor:pointer;">
                                <input type="radio" name="meeting_mode" value="Offline" style="display:none;"
                                    onchange="this.closest('.chip-row').querySelectorAll('.chip-opt').forEach(c=>c.classList.remove('active'));this.nextElementSibling.classList.add('active')">
                                <span class="chip-opt"><i class="fa-solid fa-location-dot"></i> Offline</span>
                            </label>
                        </div>
                    </div>
                    <div class="f-grp">
                        <label>Perusahaan</label>
                        <div class="chip-row" style="margin-bottom:6px;">
                            <button type="button" class="chip-opt active" id="mTargetClient"
                                onclick="switchMeetTarget('Client')">Clients</button>
                            <button type="button" class="chip-opt" id="mTargetProspect"
                                onclick="switchMeetTarget('Prospect')">Prospects</button>
                        </div>
                        <input type="hidden" name="target_type" id="m_target_type" value="Client">
                        <input type="hidden" name="target_id" id="m_target_id" value="">
                        <select name="target_name" id="m_company_sel" class="f-inp" onchange="onMeetCompanyChange(this)">
                            <option value="">-- Pilih Perusahaan --</option>
                        </select>
                    </div>
                    <div class="f-grid">
                        <div class="f-grp"><label>Tanggal *</label><input type="date" name="event_date" id="m_event_date"
                                class="f-inp" required></div>
                        <div class="f-grp"><label>Jam</label><input type="time" name="time_start" class="f-inp" value="10:00">
                        </div>
                        <div class="f-grp"><label>Nama Lokasi / Link Meet</label><input type="text" name="location"
                                class="f-inp" placeholder="Graha Pena Surabaya / Google Meet"></div>
                        <div class="f-grp"><label>Koordinat (Opsional)</label><input type="text" name="coords" class="f-inp"
                                placeholder="-7.3164, 112.7342"></div>
                    </div>
                    <div class="f-grp">
                        <label>Tim yang Hadir</label>
                        <div class="chip-row">
                            @foreach($teamsList as $tm)
                                <label style="cursor:pointer;">
                                    <input type="checkbox" name="teams_involved[]" value="{{ $tm->name }}" style="display:none;"
                                        onchange="this.nextElementSibling.classList.toggle('active', this.checked)">
                                    <span class="chip-opt">{{ $tm->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="f-grp">
                        <label>Foto Dokumentasi Meeting (Opsional &bull; Support HEIC &amp; HD Auto-Optimize)</label>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
                            <button type="button" class="cal-btn active" onclick="document.getElementById('evPhotosInp').click()" style="padding:7px 12px;border-radius:10px;display:inline-flex;align-items:center;gap:6px;">
                                <i class="fa-solid fa-folder-open"></i> Pilih File / Galeri
                            </button>
                            <button type="button" class="cal-btn" onclick="openLiveCamera()" style="padding:7px 12px;border-radius:10px;display:inline-flex;align-items:center;gap:6px;border-color:var(--lime-solid);color:var(--text);">
                                <i class="fa-solid fa-camera" style="color:var(--lime-solid);"></i> Buka Kamera HD
                            </button>
                        </div>
                        <input type="file" id="evPhotosInp" name="event_photos[]" accept="image/*,.heic,.heif" multiple style="display:none;" onchange="handleEventPhotoSelect(this.files)">
                        <input type="file" id="evCameraFallbackInp" accept="image/*" capture="environment" style="display:none;" onchange="handleEventPhotoSelect(this.files)">
                        <div id="evCameraBox" style="display:none;margin-bottom:10px;background:#000;border-radius:12px;overflow:hidden;border:1px solid var(--card-border);">
                            <video id="evCameraVideo" autoplay playsinline style="width:100%;max-height:240px;object-fit:cover;display:block;"></video>
                            <div style="display:flex;justify-content:center;gap:8px;padding:8px;background:var(--card-bg);">
                                <button type="button" class="btn-add-meet" onclick="snapLiveCamera()" style="padding:7px 14px;font-size:0.74rem;"><i class="fa-solid fa-camera"></i> Ambil Foto HD</button>
                                <button type="button" class="cal-btn" onclick="closeLiveCamera()" style="padding:7px 12px;font-size:0.74rem;">Tutup</button>
                            </div>
                        </div>
                        <div id="evPhotosStatus" style="font-size:0.7rem;color:var(--text-muted);margin-bottom:4px;"></div>
                        <div id="evPhotosPreview" style="display:flex;gap:8px;flex-wrap:wrap;"></div>
                    </div>
                    <button type="submit" class="btn-add-meet"
                        style="width:100%;justify-content:center;padding:12px;margin-top:6px;"><i class="fa-solid fa-check"></i>
                        Simpan Meeting</button>
                </form>
            </div>
        </div>

        <!-- MODAL QUICK UPLOAD & CAMERA HD (MEETING TERDEKAT) -->
        <div class="modal-overlay" id="quickMediaModal" onclick="if(event.target===this) closeQuickMediaModal()">
            <div class="modal-box" style="max-width:440px;width:94%;padding:18px 20px;">
                <div class="m-head" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding-bottom:10px;margin-bottom:12px;border-bottom:1px solid var(--divider);">
                    <div>
                        <h3 style="font-size:0.96rem;font-weight:800;margin:0;">Dokumentasi Meeting</h3>
                        <div id="qmSubTitle" style="font-size:0.7rem;color:var(--text-muted);margin-top:2px;"></div>
                    </div>
                    <button type="button" onclick="closeQuickMediaModal()" style="background:var(--pill-bg);border:1px solid var(--card-border);width:30px;height:30px;border-radius:50%;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>
                <input type="hidden" id="qmEventId">
                <div style="display:flex;gap:8px;margin-bottom:10px;">
                    <button type="button" class="cal-btn active" style="flex:1;justify-content:center;padding:8px;border-radius:12px;display:inline-flex;align-items:center;gap:6px;" onclick="document.getElementById('qmFileInp').click()">
                        <i class="fa-solid fa-images"></i> Pilih Foto / HEIC
                    </button>
                    <button type="button" class="btn-add-meet" style="flex:1;justify-content:center;padding:8px;border-radius:12px;" onclick="openQuickCamera()">
                        <i class="fa-solid fa-camera"></i> Kamera HD
                    </button>
                </div>
                <input type="file" id="qmFileInp" accept="image/*,.heic,.heif" multiple style="display:none;" onchange="handleQuickMediaFiles(this.files)">
                <input type="file" id="qmCamFallback" accept="image/*" capture="environment" style="display:none;" onchange="handleQuickMediaFiles(this.files)">
                <div id="qmCamBox" style="display:none;position:relative;background:#000;border-radius:16px;overflow:hidden;border:1px solid var(--card-border);margin-bottom:10px;">
                    <video id="qmCamVideo" autoplay playsinline style="width:100%;max-height:260px;object-fit:cover;display:block;"></video>
                    <div style="position:absolute;bottom:10px;left:0;right:0;display:flex;justify-content:center;align-items:center;gap:14px;">
                        <button type="button" onclick="snapQuickCamera()" aria-label="Ambil Foto" style="width:52px;height:52px;border-radius:50%;border:3px solid #fff;background:var(--lime-solid);box-shadow:0 6px 20px rgba(0,0,0,0.45);cursor:pointer;display:flex;align-items:center;justify-content:center;color:#111;font-size:1.1rem;">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                        <button type="button" onclick="closeQuickCamera()" style="padding:7px 12px;border-radius:999px;border:none;background:rgba(15,15,20,0.78);color:#fff;font-size:0.72rem;font-weight:700;cursor:pointer;">Tutup</button>
                    </div>
                </div>
                <div id="qmStatus" style="font-size:0.72rem;color:var(--text-muted);margin-bottom:6px;"></div>
                <div id="qmPreview" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;"></div>
                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="cal-btn" onclick="closeQuickMediaModal()" style="padding:8px 14px;border-radius:999px;">Batal</button>
                    <button type="button" id="qmSaveBtn" class="btn-add-meet" onclick="submitQuickMedia()" style="padding:8px 16px;border-radius:999px;"><i class="fa-solid fa-cloud-arrow-up"></i> Simpan Foto</button>
                </div>
            </div>
        </div>

        <!-- MODAL DETAIL HARIAN / MEETING -->
        <div class="modal-overlay" id="detailModal" onclick="if(event.target===this) this.classList.remove('active')">
            <div class="modal-box" style="max-width:520px;width:94%;padding:18px 20px;max-height:88vh;overflow-y:auto;">
                <div class="m-head" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid var(--divider);">
                    <h3 id="detailTitle" style="font-size:1rem;font-weight:800;margin:0;line-height:1.25;">Detail Jadwal</h3>
                    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                        <button type="button" id="detailAddBtn" class="btn-add-meet" style="padding:6px 12px;font-size:0.72rem;border-radius:999px;">
                            <i class="fa-solid fa-plus"></i> Buat
                        </button>
                        <button type="button" onclick="document.getElementById('detailModal').classList.remove('active')"
                            style="background:var(--pill-bg);border:1px solid var(--card-border);width:30px;height:30px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                    </div>
                </div>
                <div id="detailBody"></div>
            </div>
        </div>

@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
    <script>
        const calEvents = @json($calendarEvents);
        const expClients = @json($expiringClients);
        const mClients = @json($clientsList);
        const mProspects = @json($prospectsList);
        const csrfToken = '{{ csrf_token() }}';
        const selMonth = {{ (int) $selectedMonth }};
        const selYear = {{ (int) $selectedYear }};

        let curCalDate = new Date(selYear, selMonth - 1, 1);
        let curCalMode = 'month';
        let curSplit = 1;
        let curTab = 'calendar';
        let leafletMap = null;
        let mapDark = document.documentElement.getAttribute('data-theme') !== 'light';
        let tileLayer = null;

        function toggleSensor() {
            document.body.classList.toggle('sensor-on');
            const on = document.body.classList.contains('sensor-on');
            const btn = document.getElementById('sensorBtn');
            const lbl = document.getElementById('sensorLbl');
            const eye = document.getElementById('heroEyeIcon');
            if (btn) btn.classList.toggle('active', on);
            if (lbl) lbl.textContent = on ? 'Sensor: ON' : 'Sensor';
            if (eye) eye.className = on ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
        }

        function openTeamIdCard(tm) {
            document.getElementById('ticTitle').textContent = tm.name + ' (#' + tm.team_id + ')';
            const body = document.getElementById('ticBody');
            if (tm.id_card) {
                body.innerHTML = `<img src="/uploads/teams/${tm.id_card}" alt="ID Card" style="width:100%;max-height:66vh;object-fit:contain;border-radius:16px;box-shadow:0 12px 32px rgba(0,0,0,0.4);">`;
            } else {
                const ava = tm.photo
                    ? `<img src="/uploads/teams/${tm.photo}" style="width:76px;height:76px;border-radius:50%;object-fit:cover;margin:0 auto 10px;display:block;">`
                    : `<div style="width:76px;height:76px;border-radius:50%;background:var(--pill-bg);margin:0 auto 10px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.3rem;">${(tm.name || '??').substring(0, 2).toUpperCase()}</div>`;
                body.innerHTML = `${ava}
                        <div style="font-size:1rem;font-weight:800;color:var(--text);">${tm.name}</div>
                        <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:12px;">${tm.position || 'Team Member'} &bull; ${String(tm.role || '').toUpperCase()}</div>
                        <div style="font-size:0.74rem;color:var(--text-dim);margin-bottom:14px;">ID Card belum diupload.</div>
                        <a href="/dashboard/teams?q=${encodeURIComponent(tm.name)}" class="btn-add-meet" style="text-decoration:none;">Buka di Teams</a>`;
            }
            document.getElementById('teamIdCardModal').classList.add('active');
        }

        function switchPlannerTab(tab) {
            curTab = tab;
            document.getElementById('tabBtnCalendar').classList.toggle('active', tab === 'calendar');
            document.getElementById('tabBtnMap').classList.toggle('active', tab === 'map');
            document.getElementById('tabBtnGallery').classList.toggle('active', tab === 'gallery');
            if (curSplit === 1) {
                document.getElementById('panelCalendar').style.display = tab === 'calendar' ? 'flex' : 'none';
                document.getElementById('panelMap').style.display = tab === 'map' ? 'flex' : 'none';
                document.getElementById('panelGallery').style.display = tab === 'gallery' ? 'flex' : 'none';
            }
            if (tab === 'map' || curSplit >= 2) setTimeout(loadMapMeetings, 80);
            if (tab === 'gallery' || curSplit === 3) loadGalleryVisits();
        }

        function setSplitLayout(mode) {
            curSplit = mode;
            document.getElementById('btnSplit1').classList.toggle('active', mode === 1);
            document.getElementById('btnSplit2').classList.toggle('active', mode === 2);
            document.getElementById('btnSplit3').classList.toggle('active', mode === 3);
            const grid = document.getElementById('panelsGrid');
            grid.classList.remove('split-2', 'split-3');
            if (mode === 1) {
                switchPlannerTab(curTab);
            } else if (mode === 2) {
                grid.classList.add('split-2');
                document.getElementById('panelCalendar').style.display = 'flex';
                document.getElementById('panelMap').style.display = 'flex';
                document.getElementById('panelGallery').style.display = 'none';
                setTimeout(loadMapMeetings, 100);
            } else {
                grid.classList.add('split-3');
                document.getElementById('panelCalendar').style.display = 'flex';
                document.getElementById('panelMap').style.display = 'flex';
                document.getElementById('panelGallery').style.display = 'flex';
                setTimeout(loadMapMeetings, 100);
                loadGalleryVisits();
            }
        }

        const idMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        function fmtDate(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        function jumpToMonth(val) {
            if (!val) return;
            const [y, m] = val.split('-');
            curCalDate = new Date(parseInt(y), parseInt(m) - 1, 1);
            window.calHolidays = {};
        renderCalendar();
        fetch('/dashboard/holidays').then(r => r.json()).then(h => {
            window.calHolidays = h || {};
            renderCalendar();
        }).catch(() => {});
        if (window.innerWidth >= 1024) {
            setSplitLayout(3);
        }
        renderNearestMeetingCard();

        function scrollPwSlide(idx) {
            const tr = document.getElementById('pwTrack');
            if (!tr) return;
            tr.scrollTo({ left: idx * tr.clientWidth, behavior: 'smooth' });
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function onPwTrackScroll() {
            const tr = document.getElementById('pwTrack');
            if (!tr || !tr.clientWidth) return;
            const idx = Math.round(tr.scrollLeft / tr.clientWidth);
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function renderNearestMeetingCard() {
            const body = document.getElementById('pwMeetBody');
            const cd = document.getElementById('pwMeetCountdown');
            if (!body) return;
            const todayStr = fmtDate(new Date());
            const upcoming = calEvents
                .filter(e => e.event_date && e.event_date >= todayStr)
                .sort((a, b) => (a.event_date + (a.time_start || '')).localeCompare(b.event_date + (b.time_start || '')));
            const ev = upcoming[0] || calEvents[calEvents.length - 1] || null;
            if (!ev) {
                if (cd) cd.textContent = '';
                body.innerHTML = `<div class="pw-meet-info"><div class="pw-meet-title">Belum ada jadwal meeting</div><div class="pw-meet-meta">Buat jadwal meeting baru dari tombol di bawah</div></div>
                    <div class="pw-meet-acts"><button type="button" class="pw-act-pill prim" onclick="openEventModal()"><i class="fa-solid fa-plus"></i> Buat</button></div>`;
                return;
            }
            const diffDays = Math.round((new Date(ev.event_date + 'T00:00:00') - new Date(todayStr + 'T00:00:00')) / 86400000);
            if (cd) {
                cd.textContent = diffDays === 0 ? '• Hari Ini' : (diffDays === 1 ? '• Besok' : (diffDays > 1 ? `• H-${diffDays}` : '• Terakhir'));
            }
            const timeStr = (ev.time_start || '09:00').substring(0, 5);
            body.innerHTML = `
                <div class="pw-meet-info">
                    <div class="pw-meet-title">${escAttr(ev.title || 'Meeting')}</div>
                    <div class="pw-meet-meta">${escAttr(ev.event_date)} &bull; ${escAttr(timeStr)} &bull; ${escAttr(ev.meeting_mode || 'Online')}${ev.location ? ' &bull; ' + escAttr(ev.location) : ''}</div>
                </div>
                <div class="pw-meet-acts">
                    <button type="button" class="pw-act-pill prim" onclick="openDayDetail('${escAttr(ev.event_date)}')"><i class="fa-solid fa-eye"></i> View</button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, false)" title="Upload Foto"><i class="fa-solid fa-upload"></i></button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, true)" title="Buka Kamera HD"><i class="fa-solid fa-camera" style="color:var(--lime-solid);"></i></button>
                </div>
            `;
        }

        let qmFiles = [];
        let qmStream = null;

        function openQuickMediaModal(eventId, autoCam) {
            const ev = calEvents.find(x => String(x.id) === String(eventId));
            document.getElementById('qmEventId').value = eventId;
            document.getElementById('qmSubTitle').textContent = ev ? `${ev.title} (${ev.event_date})` : '';
            qmFiles = [];
            document.getElementById('qmPreview').innerHTML = '';
            document.getElementById('qmStatus').textContent = '';
            document.getElementById('quickMediaModal').classList.add('open');
            document.getElementById('quickMediaModal').classList.add('active');
            if (autoCam) openQuickCamera();
        }

        function closeQuickMediaModal() {
            closeQuickCamera();
            document.getElementById('quickMediaModal').classList.remove('active', 'open');
        }

        async function handleQuickMediaFiles(list) {
            if (!list || !list.length) return;
            document.getElementById('qmStatus').textContent = 'Mengoptimasi ke HD...';
            for (const f of Array.from(list)) {
                try { qmFiles.push(await optimizePhotoToHd(f)); } catch (e) { qmFiles.push(f); }
            }
            renderQuickMediaPreview();
        }

        function renderQuickMediaPreview() {
            document.getElementById('qmStatus').textContent = qmFiles.length ? `${qmFiles.length} foto HD siap diunggah.` : '';
            document.getElementById('qmPreview').innerHTML = qmFiles.map((f, i) => `
                <div style="position:relative;width:64px;height:64px;border-radius:10px;overflow:hidden;border:1px solid var(--card-border);">
                    <img src="${URL.createObjectURL(f)}" style="width:100%;height:100%;object-fit:cover;">
                    <button type="button" onclick="qmFiles.splice(${i},1);renderQuickMediaPreview();" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;border:none;background:rgba(0,0,0,0.75);color:#fff;font-size:11px;cursor:pointer;">&times;</button>
                </div>
            `).join('');
        }

        async function openQuickCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('qmCamFallback')?.click();
                return;
            }
            try {
                qmStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false });
                document.getElementById('qmCamVideo').srcObject = qmStream;
                document.getElementById('qmCamBox').style.display = 'block';
            } catch (e) {
                document.getElementById('qmCamFallback')?.click();
            }
        }

        function snapQuickCamera() {
            const vid = document.getElementById('qmCamVideo');
            if (!vid || !vid.videoWidth) return;
            const c = document.createElement('canvas');
            c.width = vid.videoWidth; c.height = vid.videoHeight;
            c.getContext('2d').drawImage(vid, 0, 0, c.width, c.height);
            c.toBlob(b => {
                if (b) {
                    qmFiles.push(new File([b], `cam_${Date.now()}.jpg`, { type: 'image/jpeg' }));
                    renderQuickMediaPreview();
                }
                closeQuickCamera();
            }, 'image/jpeg', 0.94);
        }

        function closeQuickCamera() {
            if (qmStream) { qmStream.getTracks().forEach(t => t.stop()); qmStream = null; }
            const box = document.getElementById('qmCamBox');
            if (box) box.style.display = 'none';
        }

        async function submitQuickMedia() {
            const id = document.getElementById('qmEventId').value;
            if (!id || !qmFiles.length) { alert('Pilih atau ambil minimal 1 foto terlebih dahulu.'); return; }
            const btn = document.getElementById('qmSaveBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah...';
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('redirect_to', 'back');
            qmFiles.forEach(f => fd.append('event_photos[]', f));
            const r = await fetch(`/dashboard/events/${id}/update`, { method: 'POST', body: fd });
            if (r.ok) location.reload();
            else {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Simpan Foto';
                alert('Gagal mengunggah foto.');
            }
        }
        }
        function goToday() { curCalDate = new Date(); renderCalendar(); }
        function navCal(dir) {
            if (curCalMode === 'month') curCalDate.setMonth(curCalDate.getMonth() + dir);
            else if (curCalMode === 'week') curCalDate.setDate(curCalDate.getDate() + dir * 7);
            else curCalDate.setDate(curCalDate.getDate() + dir);
            window.calHolidays = {};
        renderCalendar();
        fetch('/dashboard/holidays').then(r => r.json()).then(h => {
            window.calHolidays = h || {};
            renderCalendar();
        }).catch(() => {});
        if (window.innerWidth >= 1024) {
            setSplitLayout(3);
        }
        renderNearestMeetingCard();

        function scrollPwSlide(idx) {
            const tr = document.getElementById('pwTrack');
            if (!tr) return;
            tr.scrollTo({ left: idx * tr.clientWidth, behavior: 'smooth' });
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function onPwTrackScroll() {
            const tr = document.getElementById('pwTrack');
            if (!tr || !tr.clientWidth) return;
            const idx = Math.round(tr.scrollLeft / tr.clientWidth);
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function renderNearestMeetingCard() {
            const body = document.getElementById('pwMeetBody');
            const cd = document.getElementById('pwMeetCountdown');
            if (!body) return;
            const todayStr = fmtDate(new Date());
            const upcoming = calEvents
                .filter(e => e.event_date && e.event_date >= todayStr)
                .sort((a, b) => (a.event_date + (a.time_start || '')).localeCompare(b.event_date + (b.time_start || '')));
            const ev = upcoming[0] || calEvents[calEvents.length - 1] || null;
            if (!ev) {
                if (cd) cd.textContent = '';
                body.innerHTML = `<div class="pw-meet-info"><div class="pw-meet-title">Belum ada jadwal meeting</div><div class="pw-meet-meta">Buat jadwal meeting baru dari tombol di bawah</div></div>
                    <div class="pw-meet-acts"><button type="button" class="pw-act-pill prim" onclick="openEventModal()"><i class="fa-solid fa-plus"></i> Buat</button></div>`;
                return;
            }
            const diffDays = Math.round((new Date(ev.event_date + 'T00:00:00') - new Date(todayStr + 'T00:00:00')) / 86400000);
            if (cd) {
                cd.textContent = diffDays === 0 ? '• Hari Ini' : (diffDays === 1 ? '• Besok' : (diffDays > 1 ? `• H-${diffDays}` : '• Terakhir'));
            }
            const timeStr = (ev.time_start || '09:00').substring(0, 5);
            body.innerHTML = `
                <div class="pw-meet-info">
                    <div class="pw-meet-title">${escAttr(ev.title || 'Meeting')}</div>
                    <div class="pw-meet-meta">${escAttr(ev.event_date)} &bull; ${escAttr(timeStr)} &bull; ${escAttr(ev.meeting_mode || 'Online')}${ev.location ? ' &bull; ' + escAttr(ev.location) : ''}</div>
                </div>
                <div class="pw-meet-acts">
                    <button type="button" class="pw-act-pill prim" onclick="openDayDetail('${escAttr(ev.event_date)}')"><i class="fa-solid fa-eye"></i> View</button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, false)" title="Upload Foto"><i class="fa-solid fa-upload"></i></button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, true)" title="Buka Kamera HD"><i class="fa-solid fa-camera" style="color:var(--lime-solid);"></i></button>
                </div>
            `;
        }

        let qmFiles = [];
        let qmStream = null;

        function openQuickMediaModal(eventId, autoCam) {
            const ev = calEvents.find(x => String(x.id) === String(eventId));
            document.getElementById('qmEventId').value = eventId;
            document.getElementById('qmSubTitle').textContent = ev ? `${ev.title} (${ev.event_date})` : '';
            qmFiles = [];
            document.getElementById('qmPreview').innerHTML = '';
            document.getElementById('qmStatus').textContent = '';
            document.getElementById('quickMediaModal').classList.add('open');
            document.getElementById('quickMediaModal').classList.add('active');
            if (autoCam) openQuickCamera();
        }

        function closeQuickMediaModal() {
            closeQuickCamera();
            document.getElementById('quickMediaModal').classList.remove('active', 'open');
        }

        async function handleQuickMediaFiles(list) {
            if (!list || !list.length) return;
            document.getElementById('qmStatus').textContent = 'Mengoptimasi ke HD...';
            for (const f of Array.from(list)) {
                try { qmFiles.push(await optimizePhotoToHd(f)); } catch (e) { qmFiles.push(f); }
            }
            renderQuickMediaPreview();
        }

        function renderQuickMediaPreview() {
            document.getElementById('qmStatus').textContent = qmFiles.length ? `${qmFiles.length} foto HD siap diunggah.` : '';
            document.getElementById('qmPreview').innerHTML = qmFiles.map((f, i) => `
                <div style="position:relative;width:64px;height:64px;border-radius:10px;overflow:hidden;border:1px solid var(--card-border);">
                    <img src="${URL.createObjectURL(f)}" style="width:100%;height:100%;object-fit:cover;">
                    <button type="button" onclick="qmFiles.splice(${i},1);renderQuickMediaPreview();" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;border:none;background:rgba(0,0,0,0.75);color:#fff;font-size:11px;cursor:pointer;">&times;</button>
                </div>
            `).join('');
        }

        async function openQuickCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('qmCamFallback')?.click();
                return;
            }
            try {
                qmStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false });
                document.getElementById('qmCamVideo').srcObject = qmStream;
                document.getElementById('qmCamBox').style.display = 'block';
            } catch (e) {
                document.getElementById('qmCamFallback')?.click();
            }
        }

        function snapQuickCamera() {
            const vid = document.getElementById('qmCamVideo');
            if (!vid || !vid.videoWidth) return;
            const c = document.createElement('canvas');
            c.width = vid.videoWidth; c.height = vid.videoHeight;
            c.getContext('2d').drawImage(vid, 0, 0, c.width, c.height);
            c.toBlob(b => {
                if (b) {
                    qmFiles.push(new File([b], `cam_${Date.now()}.jpg`, { type: 'image/jpeg' }));
                    renderQuickMediaPreview();
                }
                closeQuickCamera();
            }, 'image/jpeg', 0.94);
        }

        function closeQuickCamera() {
            if (qmStream) { qmStream.getTracks().forEach(t => t.stop()); qmStream = null; }
            const box = document.getElementById('qmCamBox');
            if (box) box.style.display = 'none';
        }

        async function submitQuickMedia() {
            const id = document.getElementById('qmEventId').value;
            if (!id || !qmFiles.length) { alert('Pilih atau ambil minimal 1 foto terlebih dahulu.'); return; }
            const btn = document.getElementById('qmSaveBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah...';
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('redirect_to', 'back');
            qmFiles.forEach(f => fd.append('event_photos[]', f));
            const r = await fetch(`/dashboard/events/${id}/update`, { method: 'POST', body: fd });
            if (r.ok) location.reload();
            else {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Simpan Foto';
                alert('Gagal mengunggah foto.');
            }
        }
        }
        function setCalMode(m, btn) {
            curCalMode = m;
            document.querySelectorAll('#modeMonth,#modeWeek,#modeDay').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            window.calHolidays = {};
        renderCalendar();
        fetch('/dashboard/holidays').then(r => r.json()).then(h => {
            window.calHolidays = h || {};
            renderCalendar();
        }).catch(() => {});
        if (window.innerWidth >= 1024) {
            setSplitLayout(3);
        }
        renderNearestMeetingCard();

        function scrollPwSlide(idx) {
            const tr = document.getElementById('pwTrack');
            if (!tr) return;
            tr.scrollTo({ left: idx * tr.clientWidth, behavior: 'smooth' });
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function onPwTrackScroll() {
            const tr = document.getElementById('pwTrack');
            if (!tr || !tr.clientWidth) return;
            const idx = Math.round(tr.scrollLeft / tr.clientWidth);
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function renderNearestMeetingCard() {
            const body = document.getElementById('pwMeetBody');
            const cd = document.getElementById('pwMeetCountdown');
            if (!body) return;
            const todayStr = fmtDate(new Date());
            const upcoming = calEvents
                .filter(e => e.event_date && e.event_date >= todayStr)
                .sort((a, b) => (a.event_date + (a.time_start || '')).localeCompare(b.event_date + (b.time_start || '')));
            const ev = upcoming[0] || calEvents[calEvents.length - 1] || null;
            if (!ev) {
                if (cd) cd.textContent = '';
                body.innerHTML = `<div class="pw-meet-info"><div class="pw-meet-title">Belum ada jadwal meeting</div><div class="pw-meet-meta">Buat jadwal meeting baru dari tombol di bawah</div></div>
                    <div class="pw-meet-acts"><button type="button" class="pw-act-pill prim" onclick="openEventModal()"><i class="fa-solid fa-plus"></i> Buat</button></div>`;
                return;
            }
            const diffDays = Math.round((new Date(ev.event_date + 'T00:00:00') - new Date(todayStr + 'T00:00:00')) / 86400000);
            if (cd) {
                cd.textContent = diffDays === 0 ? '• Hari Ini' : (diffDays === 1 ? '• Besok' : (diffDays > 1 ? `• H-${diffDays}` : '• Terakhir'));
            }
            const timeStr = (ev.time_start || '09:00').substring(0, 5);
            body.innerHTML = `
                <div class="pw-meet-info">
                    <div class="pw-meet-title">${escAttr(ev.title || 'Meeting')}</div>
                    <div class="pw-meet-meta">${escAttr(ev.event_date)} &bull; ${escAttr(timeStr)} &bull; ${escAttr(ev.meeting_mode || 'Online')}${ev.location ? ' &bull; ' + escAttr(ev.location) : ''}</div>
                </div>
                <div class="pw-meet-acts">
                    <button type="button" class="pw-act-pill prim" onclick="openDayDetail('${escAttr(ev.event_date)}')"><i class="fa-solid fa-eye"></i> View</button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, false)" title="Upload Foto"><i class="fa-solid fa-upload"></i></button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, true)" title="Buka Kamera HD"><i class="fa-solid fa-camera" style="color:var(--lime-solid);"></i></button>
                </div>
            `;
        }

        let qmFiles = [];
        let qmStream = null;

        function openQuickMediaModal(eventId, autoCam) {
            const ev = calEvents.find(x => String(x.id) === String(eventId));
            document.getElementById('qmEventId').value = eventId;
            document.getElementById('qmSubTitle').textContent = ev ? `${ev.title} (${ev.event_date})` : '';
            qmFiles = [];
            document.getElementById('qmPreview').innerHTML = '';
            document.getElementById('qmStatus').textContent = '';
            document.getElementById('quickMediaModal').classList.add('open');
            document.getElementById('quickMediaModal').classList.add('active');
            if (autoCam) openQuickCamera();
        }

        function closeQuickMediaModal() {
            closeQuickCamera();
            document.getElementById('quickMediaModal').classList.remove('active', 'open');
        }

        async function handleQuickMediaFiles(list) {
            if (!list || !list.length) return;
            document.getElementById('qmStatus').textContent = 'Mengoptimasi ke HD...';
            for (const f of Array.from(list)) {
                try { qmFiles.push(await optimizePhotoToHd(f)); } catch (e) { qmFiles.push(f); }
            }
            renderQuickMediaPreview();
        }

        function renderQuickMediaPreview() {
            document.getElementById('qmStatus').textContent = qmFiles.length ? `${qmFiles.length} foto HD siap diunggah.` : '';
            document.getElementById('qmPreview').innerHTML = qmFiles.map((f, i) => `
                <div style="position:relative;width:64px;height:64px;border-radius:10px;overflow:hidden;border:1px solid var(--card-border);">
                    <img src="${URL.createObjectURL(f)}" style="width:100%;height:100%;object-fit:cover;">
                    <button type="button" onclick="qmFiles.splice(${i},1);renderQuickMediaPreview();" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;border:none;background:rgba(0,0,0,0.75);color:#fff;font-size:11px;cursor:pointer;">&times;</button>
                </div>
            `).join('');
        }

        async function openQuickCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('qmCamFallback')?.click();
                return;
            }
            try {
                qmStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false });
                document.getElementById('qmCamVideo').srcObject = qmStream;
                document.getElementById('qmCamBox').style.display = 'block';
            } catch (e) {
                document.getElementById('qmCamFallback')?.click();
            }
        }

        function snapQuickCamera() {
            const vid = document.getElementById('qmCamVideo');
            if (!vid || !vid.videoWidth) return;
            const c = document.createElement('canvas');
            c.width = vid.videoWidth; c.height = vid.videoHeight;
            c.getContext('2d').drawImage(vid, 0, 0, c.width, c.height);
            c.toBlob(b => {
                if (b) {
                    qmFiles.push(new File([b], `cam_${Date.now()}.jpg`, { type: 'image/jpeg' }));
                    renderQuickMediaPreview();
                }
                closeQuickCamera();
            }, 'image/jpeg', 0.94);
        }

        function closeQuickCamera() {
            if (qmStream) { qmStream.getTracks().forEach(t => t.stop()); qmStream = null; }
            const box = document.getElementById('qmCamBox');
            if (box) box.style.display = 'none';
        }

        async function submitQuickMedia() {
            const id = document.getElementById('qmEventId').value;
            if (!id || !qmFiles.length) { alert('Pilih atau ambil minimal 1 foto terlebih dahulu.'); return; }
            const btn = document.getElementById('qmSaveBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah...';
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('redirect_to', 'back');
            qmFiles.forEach(f => fd.append('event_photos[]', f));
            const r = await fetch(`/dashboard/events/${id}/update`, { method: 'POST', body: fd });
            if (r.ok) location.reload();
            else {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Simpan Foto';
                alert('Gagal mengunggah foto.');
            }
        }
        }

        function syncSidePanelsToCal() {
            const y = curCalDate.getFullYear();
            const m = curCalDate.getMonth();
            const lbl = `${idMonths[m]} ${y}`;
            const mp = document.getElementById('mapPeriodLabel');
            const gp = document.getElementById('galleryPeriodLabel');
            const pk = document.getElementById('monthPicker');
            if (mp) mp.textContent = lbl;
            if (gp) gp.textContent = lbl;
            if (pk) pk.value = `${y}-${String(m + 1).padStart(2, '0')}`;
            const pMap = document.getElementById('panelMap');
            const pGal = document.getElementById('panelGallery');
            if (pMap && pMap.style.display !== 'none') loadMapMeetings();
            if (pGal && pGal.style.display !== 'none') loadGalleryVisits();
        }

        function renderCalendar() {
            const vp = document.getElementById('calendarViewport');
            const y = curCalDate.getFullYear();
            const m = curCalDate.getMonth();
            document.getElementById('calTitle').innerHTML = `${idMonths[m].toUpperCase()} ${y} <i class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i>`;
            syncSidePanelsToCal();
            const todayStr = fmtDate(new Date());

            const getDots = (ds) => {
                const evs = calEvents.filter(e => e.event_date === ds);
                const exps = expClients.filter(c => c.contract_end === ds);
                const hol = (window.calHolidays || {})[ds];
                let html = '';
                if (hol) html += `<span class="c-dot hol" style="${hol.is_cuti ? 'background:#fbbf24;' : ''}" title="${escAttr(hol.name)}"></span>`;
                evs.forEach(e => html += `<span class="c-dot ${e.color === 'red' ? 'hol' : 'meet'}" title="${escAttr(e.title)}"></span>`);
                exps.forEach(c => html += `<span class="c-dot exp" title="Expired: ${escAttr(c.company_name)}"></span>`);
                return html;
            };

            if (curCalMode === 'day') {
                const ds = fmtDate(curCalDate);
                const evs = calEvents.filter(e => e.event_date === ds);
                const exps = expClients.filter(c => c.contract_end === ds);
                vp.innerHTML = `<div style="padding:8px 0;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                    <strong>${ds}</strong>
                                    <button type="button" class="btn-add-meet" onclick="openEventModal('${ds}')">+ Tambah di Tanggal Ini</button>
                                </div>
                                ${evs.map(e => `<div class="gal-card" style="margin-bottom:8px;"><strong>${e.title}</strong><div style="color:var(--text-muted);">${(e.time_start || '').substring(0, 5)} • ${e.meeting_mode || ''} ${e.location || ''}</div></div>`).join('') || '<div style="color:var(--text-muted);font-size:0.8rem;">Tidak ada meeting.</div>'}
                                ${exps.map(c => `<div class="gal-card" style="border-left:3px solid #ffb900;margin-top:6px;">Kontrak Berakhir: <strong>${c.company_name}</strong></div>`).join('')}
                            </div>`;
                return;
            }

            const dows = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            let html = '<div class="cal-grid">' + dows.map(d => `<div class="cal-dow">${d}</div>`).join('');

            if (curCalMode === 'week') {
                const start = new Date(curCalDate);
                start.setDate(start.getDate() - start.getDay());
                for (let i = 0; i < 7; i++) {
                    const d = new Date(start); d.setDate(start.getDate() + i);
                    const ds = fmtDate(d);
                    const hol = (window.calHolidays || {})[ds];
                    const holStyle = hol ? (hol.is_cuti ? 'color:#fbbf24;' : 'color:#f87171;') : (d.getDay() === 0 ? 'color:#f87171;' : '');
                    const holTitle = hol ? ` title="${escAttr((hol.is_cuti ? 'Cuti Bersama: ' : 'Libur Nasional: ') + hol.name)}"` : '';
                    html += `<div class="cal-cell ${ds === todayStr ? 'today' : ''}"${holTitle} onclick="openDayDetail('${ds}')"><span class="cal-day-num" style="${holStyle}">${d.getDate()}</span><div class="cal-dots">${getDots(ds)}</div></div>`;
                }
                vp.innerHTML = html + '</div>';
                return;
            }

            const firstDay = new Date(y, m, 1).getDay();
            const daysInMonth = new Date(y, m + 1, 0).getDate();
            for (let i = 0; i < firstDay; i++) html += `<div class="cal-cell other"></div>`;
            for (let day = 1; day <= daysInMonth; day++) {
                const ds = `${y}-${String(m + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                const hol = (window.calHolidays || {})[ds];
                const isSun = new Date(y, m, day).getDay() === 0;
                const holStyle = hol ? (hol.is_cuti ? 'color:#fbbf24;' : 'color:#f87171;') : (isSun ? 'color:#f87171;' : '');
                const holTitle = hol ? ` title="${escAttr((hol.is_cuti ? 'Cuti Bersama: ' : 'Libur Nasional: ') + hol.name)}"` : '';
                html += `<div class="cal-cell ${ds === todayStr ? 'today' : ''}"${holTitle} onclick="openDayDetail('${ds}')"><span class="cal-day-num" style="${holStyle}">${day}</span><div class="cal-dots">${getDots(ds)}</div></div>`;
            }
            vp.innerHTML = html + '</div>';
        }

        function toggleEventEditMode(evId, on) {
            const viewEl = document.getElementById('ev_view_' + evId);
            const editEl = document.getElementById('ev_edit_' + evId);
            if (viewEl) viewEl.style.display = on ? 'none' : 'block';
            if (editEl) editEl.style.display = on ? 'block' : 'none';
        }

        function escAttr(s) {
            return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[m]));
        }

        function openDayDetail(ds) {
            const evs = calEvents.filter(e => e.event_date === ds);
            const exps = expClients.filter(c => c.contract_end === ds);
            document.getElementById('detailTitle').textContent = 'Jadwal ' + ds;
            const addBtn = document.getElementById('detailAddBtn');
            if (addBtn) {
                addBtn.onclick = () => {
                    document.getElementById('detailModal').classList.remove('active');
                    openEventModal(ds);
                };
            }
            let html = '';
            const hol = (window.calHolidays || {})[ds];
            if (hol) {
                const bg = hol.is_cuti ? 'rgba(251,191,36,0.12)' : 'rgba(248,113,113,0.12)';
                const bd = hol.is_cuti ? 'rgba(251,191,36,0.35)' : 'rgba(248,113,113,0.35)';
                const cl = hol.is_cuti ? '#f59e0b' : '#ef4444';
                const lbl = hol.is_cuti ? 'Cuti Bersama' : 'Libur Nasional';
                html += `<div style="padding:10px 14px;border-radius:12px;background:${bg};border:1px solid ${bd};margin-bottom:10px;display:flex;align-items:center;gap:10px;"><span style="width:10px;height:10px;border-radius:50%;background:${cl};flex-shrink:0;"></span><div><div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:${cl};">${lbl}</div><div style="font-size:13px;font-weight:700;">${escAttr(hol.name)}</div></div></div>`;
            }
            if (evs.length) {
                html += evs.map(e => {
                    let imgs = [];
                    try { imgs = JSON.parse(e.photos || '[]'); } catch (err) { }
                    const photosHtml = imgs.length
                        ? `<div style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0;">${imgs.map(src => `<a href="${escAttr(src)}" target="_blank" style="display:block;"><img src="${escAttr(src)}" class="heic-aware" onerror="this.style.display='none'" style="width:82px;height:64px;object-fit:cover;border-radius:10px;border:1px solid var(--card-border);" alt="foto"></a>`).join('')}</div>`
                        : '';
                    const keepInputs = imgs.map(src => `
                        <label style="display:inline-flex;align-items:center;gap:5px;padding:4px 8px;border-radius:8px;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.68rem;cursor:pointer;">
                            <input type="checkbox" name="keep_photos[]" value="${escAttr(src)}" checked> Simpan Foto
                        </label>
                    `).join('');
                    const teamChips = e.teams_involved
                        ? `<div style="font-size:0.7rem;color:var(--text-muted);margin-bottom:6px;"><i class="fa-solid fa-users" style="margin-right:4px;color:var(--lime-solid);"></i>${escAttr(e.teams_involved)}</div>`
                        : '';
                    return `
                        <div class="gal-card" style="margin-bottom:10px;padding:13px 14px;border-radius:16px;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                                <div style="min-width:0;flex:1;">
                                    <div style="font-size:0.88rem;font-weight:800;color:var(--text);line-height:1.3;word-break:break-word;">${escAttr(e.title)}</div>
                                    <div style="color:var(--text-muted);font-size:0.72rem;margin-top:3px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                        <span><i class="fa-regular fa-clock"></i> ${(e.time_start || '09:00').substring(0, 5)}</span>
                                        <span>&bull; ${escAttr(e.meeting_mode || 'Online')}</span>
                                        ${e.location ? `<span>&bull; ${escAttr(e.location)}</span>` : ''}
                                    </div>
                                </div>
                                <div style="display:flex;gap:6px;flex-shrink:0;">
                                    <button type="button" class="cal-btn" onclick="toggleEventEditMode(${e.id}, true)" style="padding:5px 10px;font-size:0.7rem;border-radius:999px;"><i class="fa-solid fa-pen"></i> Edit</button>
                                    <form method="POST" action="/dashboard/events/${e.id}" onsubmit="return confirm('Hapus meeting ini?')" style="margin:0;">
                                        <input type="hidden" name="_token" value="${csrfToken}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="cal-btn" style="padding:5px 10px;font-size:0.7rem;border-radius:999px;color:var(--neon-red);">Hapus</button>
                                    </form>
                                </div>
                            </div>

                            <div id="ev_view_${e.id}" style="margin-top:8px;">
                                ${teamChips}
                                ${photosHtml}
                                <textarea id="log_${e.id}" class="f-inp" rows="2" style="font-size:0.76rem;" placeholder="Catatan / Log hasil meeting...">${escAttr(e.log_hasil || '')}</textarea>
                                <div style="display:flex;justify-content:flex-end;margin-top:6px;">
                                    <button type="button" class="cal-btn active" style="padding:6px 12px;font-size:0.72rem;border-radius:999px;" onclick="saveMeetingLog(${e.id})"><i class="fa-solid fa-check"></i> Simpan Log</button>
                                </div>
                            </div>

                            <form id="ev_edit_${e.id}" method="POST" action="/dashboard/events/${e.id}/update" enctype="multipart/form-data" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed var(--divider);">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                                    <div style="grid-column:1/-1;">
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Judul Meeting</label>
                                        <input type="text" name="title" class="f-inp" value="${escAttr(e.title)}" required style="padding:7px 10px;font-size:0.76rem;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Tanggal</label>
                                        <input type="date" name="event_date" class="f-inp" value="${escAttr(e.event_date)}" required style="padding:7px 10px;font-size:0.76rem;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Jam</label>
                                        <input type="time" name="time_start" class="f-inp" value="${escAttr((e.time_start || '09:00').substring(0, 5))}" style="padding:7px 10px;font-size:0.76rem;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Mode</label>
                                        <select name="meeting_mode" class="f-inp" style="padding:7px 10px;font-size:0.76rem;">
                                            <option value="Online" ${e.meeting_mode === 'Online' ? 'selected' : ''}>Online</option>
                                            <option value="Offline" ${e.meeting_mode === 'Offline' ? 'selected' : ''}>Offline</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Lokasi / Link</label>
                                        <input type="text" name="location" class="f-inp" value="${escAttr(e.location || '')}" style="padding:7px 10px;font-size:0.76rem;">
                                    </div>
                                    <div style="grid-column:1/-1;">
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">PIC Tim (pisahkan koma)</label>
                                        <input type="text" name="teams_involved" class="f-inp" value="${escAttr(e.teams_involved || '')}" style="padding:7px 10px;font-size:0.76rem;">
                                    </div>
                                    <div style="grid-column:1/-1;">
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Log Hasil</label>
                                        <textarea name="log_hasil" class="f-inp" rows="2" style="padding:7px 10px;font-size:0.76rem;">${escAttr(e.log_hasil || '')}</textarea>
                                    </div>
                                    ${imgs.length ? `<div style="grid-column:1/-1;display:flex;gap:6px;flex-wrap:wrap;">${keepInputs}</div>` : ''}
                                    <div style="grid-column:1/-1;">
                                        <label style="font-size:0.65rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Tambah Foto / Kamera (Support HEIC)</label>
                                        <input type="file" name="event_photos[]" accept="image/*,.heic,.heif" capture="environment" multiple class="f-inp" style="padding:6px 8px;font-size:0.74rem;">
                                    </div>
                                </div>
                                <div style="display:flex;justify-content:flex-end;gap:6px;">
                                    <button type="button" class="cal-btn" onclick="toggleEventEditMode(${e.id}, false)" style="padding:6px 12px;font-size:0.72rem;border-radius:999px;">Batal</button>
                                    <button type="submit" class="btn-add-meet" style="padding:6px 14px;font-size:0.72rem;border-radius:999px;"><i class="fa-solid fa-save"></i> Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    `;
                }).join('');
            }
            if (exps.length) {
                html += exps.map(c => `<div class="gal-card" style="border-left:4px solid #ffb900;margin-bottom:8px;padding:10px 12px;font-size:0.78rem;">Kontrak Berakhir: <strong>${escAttr(c.company_name)}</strong></div>`).join('');
            }
            if (!evs.length && !exps.length) {
                html += '<div style="text-align:center;color:var(--text-muted);padding:20px;font-size:0.8rem;">Belum ada jadwal pada tanggal ini.</div>';
            }
            const detailBody = document.getElementById('detailBody');
            detailBody.innerHTML = html;
            hydrateHeicImages(detailBody);
            document.getElementById('detailModal').classList.add('active');
        }

        function saveMeetingLog(id) {
            const val = document.getElementById('log_' + id).value;
            fetch('/dashboard/events/log', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ event_id: id, log_hasil: val })
            }).then(r => r.json()).then(res => {
                if (res.ok) alert('Log hasil meeting disimpan!');
            });
        }

        function applyMapTiles() {
            if (!leafletMap) return;
            if (!tileLayer) {
                tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19
                }).addTo(leafletMap);
            }
            const mapEl = document.getElementById('meetingMap');
            if (mapEl) mapEl.classList.toggle('dark-tiles', mapDark);
            document.getElementById('btnMapTheme').innerHTML = mapDark ? '<i class="fa-solid fa-moon"></i> Dark Map' : '<i class="fa-solid fa-sun"></i> Light Map';
        }

        function toggleMapTheme() {
            mapDark = !mapDark;
            applyMapTiles();
        }

        function loadMapMeetings() {
            if (!leafletMap) {
                leafletMap = L.map('meetingMap', { attributionControl: false }).setView([-7.2575, 112.7521], 11);
                applyMapTiles();
                leafletMap.on('popupopen', e => {
                    const el = e.popup?.getElement();
                    if (el) hydrateHeicImages(el);
                });
            } else {
                leafletMap.invalidateSize();
            }
            const calM = curCalDate.getMonth() + 1;
            const calY = curCalDate.getFullYear();
            fetch(`/dashboard/events/map?m=${calM}&y=${calY}`)
                .then(r => r.json())
                .then(rows => {
                    leafletMap.eachLayer(l => { if (l instanceof L.Marker) leafletMap.removeLayer(l); });
                    const bounds = [];
                    const popOpts = { maxWidth: 220, minWidth: 185, autoPanPaddingTopLeft: [46, 16], autoPanPaddingBottomRight: [16, 16] };
                    rows.forEach(ev => {
                        let imgs = [];
                        try { imgs = JSON.parse(ev.photos || '[]'); } catch (err) { }
                        const imgThumb = imgs.length
                            ? `<img src="${imgs[0]}" class="heic-aware" onerror="this.style.display='none'" style="width:100%;height:88px;object-fit:cover;border-radius:8px;margin-bottom:7px;display:block;" alt="foto">`
                            : '';
                        const popupHtml = `<div style="color:#111;font-family:Montserrat,sans-serif;width:195px;max-width:100%;">
                                ${imgThumb}
                                <div style="font-weight:800;font-size:0.78rem;line-height:1.3;margin-bottom:3px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${ev.title || 'Meeting'}</div>
                                <div style="font-size:0.69rem;color:#555;margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${ev.event_date}${ev.location ? ' • ' + ev.location : ''}</div>
                                <button type="button" onclick="openDayDetail('${ev.event_date}')" style="width:100%;justify-content:center;background:#b8f83b;color:#111;border:none;border-radius:8px;padding:6px 10px;font-size:0.7rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:5px;"><i class="fa-solid fa-eye"></i> View Lengkap</button>
                            </div>`;
                        if (ev.lat && ev.lng) {
                            L.marker([ev.lat, ev.lng]).addTo(leafletMap).bindPopup(popupHtml, popOpts);
                            bounds.push([ev.lat, ev.lng]);
                        } else if (ev.location) {
                            fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(ev.location)}`)
                                .then(r => r.json())
                                .then(geo => {
                                    if (geo && geo[0]) {
                                        const lat = parseFloat(geo[0].lat), lng = parseFloat(geo[0].lon);
                                        L.marker([lat, lng]).addTo(leafletMap).bindPopup(popupHtml, popOpts);
                                        fetch('/dashboard/events/coords', {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                                            body: JSON.stringify({ event_id: ev.id, lat, lng })
                                        });
                                    }
                                }).catch(() => { });
                        }
                    });
                    if (bounds.length) leafletMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
                });
        }

        function loadGalleryVisits() {
            const grid = document.getElementById('galleryGrid');
            grid.innerHTML = '<div style="grid-column:1/-1;color:var(--text-muted);font-size:0.8rem;">Memuat dokumentasi...</div>';
            const calM = curCalDate.getMonth() + 1;
            const calY = curCalDate.getFullYear();
            fetch(`/dashboard/events/map?m=${calM}&y=${calY}&gallery=1`)
                .then(r => r.json())
                .then(rows => {
                    if (!rows.length) {
                        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;color:var(--text-muted);padding:30px;">Belum ada data meeting pada periode ini.</div>';
                        return;
                    }
                    grid.innerHTML = rows.map(ev => {
                        let imgs = [];
                        try { imgs = JSON.parse(ev.photos || '[]'); } catch (e) { }
                        return `<div class="gal-card" style="cursor:pointer;" onclick="openDayDetail('${ev.event_date}')">
                                        ${imgs.length ? `<img src="${imgs[0]}" class="gal-img heic-aware" onerror="this.style.display='none'" alt="doc">` : ''}
                                        <strong style="color:var(--text);">${ev.title}</strong>
                                        <div style="color:var(--text-muted);font-size:0.72rem;margin-top:2px;">${ev.event_date} • ${ev.meeting_mode || ''} ${ev.location || ''}</div>
                                        ${ev.log_hasil ? `<div style="margin-top:6px;color:var(--text);">${ev.log_hasil}</div>` : ''}
                                    </div>`;
                    }).join('');
                    hydrateHeicImages(grid);
                });
        }

        const heicBlobCache = new Map();
        async function hydrateHeicImages(rootEl) {
            if (!rootEl) return;
            const imgs = rootEl.querySelectorAll('img');
            for (const img of imgs) {
                let rawSrc = img.getAttribute('src') || '';
                if (rawSrc.startsWith('/uploads/visits/')) {
                    rawSrc = '/dashboard/visits-media/' + rawSrc.split('/').pop();
                    img.src = rawSrc;
                    img.style.display = '';
                }
                if (!/\.heic(\?|$)|\.heif(\?|$)/i.test(rawSrc) || typeof heic2any !== 'function') continue;
                try {
                    if (heicBlobCache.has(rawSrc)) {
                        img.src = heicBlobCache.get(rawSrc);
                        img.style.display = '';
                        continue;
                    }
                    const res = await fetch(rawSrc);
                    if (!res.ok) continue;
                    const blob = await res.blob();
                    const conv = await heic2any({ blob, toType: 'image/jpeg', quality: 0.9 });
                    const outBlob = Array.isArray(conv) ? conv[0] : conv;
                    const objUrl = URL.createObjectURL(outBlob);
                    heicBlobCache.set(rawSrc, objUrl);
                    img.src = objUrl;
                    img.style.display = '';
                } catch (err) { }
            }
        }

        let selectedPhotoFiles = [];
        let liveCameraStream = null;

        async function optimizePhotoToHd(file) {
            let workBlob = file;
            const isHeic = /\.heic$|\.heif$/i.test(file.name) || /heic|heif/i.test(file.type || '');
            if (isHeic && typeof heic2any === 'function') {
                const conv = await heic2any({ blob: file, toType: 'image/jpeg', quality: 0.92 });
                workBlob = Array.isArray(conv) ? conv[0] : conv;
            }
            return new Promise((resolve) => {
                const url = URL.createObjectURL(workBlob);
                const im = new Image();
                im.onload = () => {
                    const maxDim = 2560;
                    let w = im.naturalWidth, h = im.naturalHeight;
                    if (w > maxDim || h > maxDim) {
                        const r = Math.min(maxDim / w, maxDim / h);
                        w = Math.round(w * r); h = Math.round(h * r);
                    }
                    const c = document.createElement('canvas');
                    c.width = w; c.height = h;
                    c.getContext('2d').drawImage(im, 0, 0, w, h);
                    URL.revokeObjectURL(url);
                    c.toBlob(b => {
                        const cleanName = file.name.replace(/\.(heic|heif|png|webp|jpeg|jpg)$/i, '') + '.jpg';
                        resolve(new File([b || workBlob], cleanName, { type: 'image/jpeg' }));
                    }, 'image/jpeg', 0.92);
                };
                im.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
                im.src = url;
            });
        }

        async function handleEventPhotoSelect(fileList) {
            if (!fileList || !fileList.length) return;
            const statusEl = document.getElementById('evPhotosStatus');
            if (statusEl) statusEl.textContent = 'Memproses foto ke HD...';
            for (const f of Array.from(fileList)) {
                try {
                    const hd = await optimizePhotoToHd(f);
                    selectedPhotoFiles.push(hd);
                } catch (e) {
                    selectedPhotoFiles.push(f);
                }
            }
            syncEventPhotosInput();
            if (statusEl) statusEl.textContent = `${selectedPhotoFiles.length} foto siap diunggah (HD).`;
        }

        function syncEventPhotosInput() {
            const inp = document.getElementById('evPhotosInp');
            const prev = document.getElementById('evPhotosPreview');
            const dt = new DataTransfer();
            selectedPhotoFiles.forEach(f => dt.items.add(f));
            if (inp) inp.files = dt.files;
            if (prev) {
                prev.innerHTML = selectedPhotoFiles.map((f, idx) => {
                    const u = URL.createObjectURL(f);
                    return `<div style="position:relative;width:64px;height:64px;border-radius:10px;overflow:hidden;border:1px solid var(--card-border);">
                        <img src="${u}" style="width:100%;height:100%;object-fit:cover;">
                        <button type="button" onclick="selectedPhotoFiles.splice(${idx},1);syncEventPhotosInput();" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;border:none;background:rgba(0,0,0,0.75);color:#fff;font-size:11px;cursor:pointer;line-height:1;">&times;</button>
                    </div>`;
                }).join('');
            }
        }

        async function openLiveCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('evCameraFallbackInp')?.click();
                return;
            }
            try {
                liveCameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false
                });
                const vid = document.getElementById('evCameraVideo');
                vid.srcObject = liveCameraStream;
                document.getElementById('evCameraBox').style.display = 'block';
            } catch (e) {
                document.getElementById('evCameraFallbackInp')?.click();
            }
        }

        function snapLiveCamera() {
            const vid = document.getElementById('evCameraVideo');
            if (!vid || !vid.videoWidth) return;
            const c = document.createElement('canvas');
            c.width = vid.videoWidth;
            c.height = vid.videoHeight;
            c.getContext('2d').drawImage(vid, 0, 0, c.width, c.height);
            c.toBlob(b => {
                if (b) {
                    const f = new File([b], `camera_${Date.now()}.jpg`, { type: 'image/jpeg' });
                    selectedPhotoFiles.push(f);
                    syncEventPhotosInput();
                    const st = document.getElementById('evPhotosStatus');
                    if (st) st.textContent = `${selectedPhotoFiles.length} foto siap diunggah (HD ${c.width}x${c.height}).`;
                }
                closeLiveCamera();
            }, 'image/jpeg', 0.94);
        }

        function closeLiveCamera() {
            if (liveCameraStream) {
                liveCameraStream.getTracks().forEach(t => t.stop());
                liveCameraStream = null;
            }
            const box = document.getElementById('evCameraBox');
            if (box) box.style.display = 'none';
        }

        function switchMeetTarget(type) {
            document.getElementById('mTargetClient').classList.toggle('active', type === 'Client');
            document.getElementById('mTargetProspect').classList.toggle('active', type === 'Prospect');
            document.getElementById('m_target_type').value = type;
            const sel = document.getElementById('m_company_sel');
            const arr = type === 'Client' ? mClients : mProspects;
            sel.innerHTML = `<option value="">-- Pilih ${type} --</option>` + arr.map(x => `<option value="${x.company_name}" data-id="${type === 'Client' ? x.client_id : x.id}">${x.company_name}</option>`).join('');
        }

        function onMeetCompanyChange(sel) {
            const opt = sel.options[sel.selectedIndex];
            document.getElementById('m_target_id').value = opt ? (opt.getAttribute('data-id') || '') : '';
        }

        function openEventModal(dateStr = '') {
            document.getElementById('m_event_date').value = dateStr || fmtDate(new Date());
            switchMeetTarget('Client');
            document.getElementById('eventModal').classList.add('active');
        }

        window.calHolidays = {};
        renderCalendar();
        fetch('/dashboard/holidays').then(r => r.json()).then(h => {
            window.calHolidays = h || {};
            renderCalendar();
        }).catch(() => {});
        if (window.innerWidth >= 1024) {
            setSplitLayout(3);
        }
        renderNearestMeetingCard();

        function scrollPwSlide(idx) {
            const tr = document.getElementById('pwTrack');
            if (!tr) return;
            tr.scrollTo({ left: idx * tr.clientWidth, behavior: 'smooth' });
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function onPwTrackScroll() {
            const tr = document.getElementById('pwTrack');
            if (!tr || !tr.clientWidth) return;
            const idx = Math.round(tr.scrollLeft / tr.clientWidth);
            document.querySelectorAll('.pw-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        }

        function renderNearestMeetingCard() {
            const body = document.getElementById('pwMeetBody');
            const cd = document.getElementById('pwMeetCountdown');
            if (!body) return;
            const todayStr = fmtDate(new Date());
            const upcoming = calEvents
                .filter(e => e.event_date && e.event_date >= todayStr)
                .sort((a, b) => (a.event_date + (a.time_start || '')).localeCompare(b.event_date + (b.time_start || '')));
            const ev = upcoming[0] || calEvents[calEvents.length - 1] || null;
            if (!ev) {
                if (cd) cd.textContent = '';
                body.innerHTML = `<div class="pw-meet-info"><div class="pw-meet-title">Belum ada jadwal meeting</div><div class="pw-meet-meta">Buat jadwal meeting baru dari tombol di bawah</div></div>
                    <div class="pw-meet-acts"><button type="button" class="pw-act-pill prim" onclick="openEventModal()"><i class="fa-solid fa-plus"></i> Buat</button></div>`;
                return;
            }
            const diffDays = Math.round((new Date(ev.event_date + 'T00:00:00') - new Date(todayStr + 'T00:00:00')) / 86400000);
            if (cd) {
                cd.textContent = diffDays === 0 ? '• Hari Ini' : (diffDays === 1 ? '• Besok' : (diffDays > 1 ? `• H-${diffDays}` : '• Terakhir'));
            }
            const timeStr = (ev.time_start || '09:00').substring(0, 5);
            body.innerHTML = `
                <div class="pw-meet-info">
                    <div class="pw-meet-title">${escAttr(ev.title || 'Meeting')}</div>
                    <div class="pw-meet-meta">${escAttr(ev.event_date)} &bull; ${escAttr(timeStr)} &bull; ${escAttr(ev.meeting_mode || 'Online')}${ev.location ? ' &bull; ' + escAttr(ev.location) : ''}</div>
                </div>
                <div class="pw-meet-acts">
                    <button type="button" class="pw-act-pill prim" onclick="openDayDetail('${escAttr(ev.event_date)}')"><i class="fa-solid fa-eye"></i> View</button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, false)" title="Upload Foto"><i class="fa-solid fa-upload"></i></button>
                    <button type="button" class="pw-act-pill" onclick="openQuickMediaModal(${ev.id}, true)" title="Buka Kamera HD"><i class="fa-solid fa-camera" style="color:var(--lime-solid);"></i></button>
                </div>
            `;
        }

        let qmFiles = [];
        let qmStream = null;

        function openQuickMediaModal(eventId, autoCam) {
            const ev = calEvents.find(x => String(x.id) === String(eventId));
            document.getElementById('qmEventId').value = eventId;
            document.getElementById('qmSubTitle').textContent = ev ? `${ev.title} (${ev.event_date})` : '';
            qmFiles = [];
            document.getElementById('qmPreview').innerHTML = '';
            document.getElementById('qmStatus').textContent = '';
            document.getElementById('quickMediaModal').classList.add('open');
            document.getElementById('quickMediaModal').classList.add('active');
            if (autoCam) openQuickCamera();
        }

        function closeQuickMediaModal() {
            closeQuickCamera();
            document.getElementById('quickMediaModal').classList.remove('active', 'open');
        }

        async function handleQuickMediaFiles(list) {
            if (!list || !list.length) return;
            document.getElementById('qmStatus').textContent = 'Mengoptimasi ke HD...';
            for (const f of Array.from(list)) {
                try { qmFiles.push(await optimizePhotoToHd(f)); } catch (e) { qmFiles.push(f); }
            }
            renderQuickMediaPreview();
        }

        function renderQuickMediaPreview() {
            document.getElementById('qmStatus').textContent = qmFiles.length ? `${qmFiles.length} foto HD siap diunggah.` : '';
            document.getElementById('qmPreview').innerHTML = qmFiles.map((f, i) => `
                <div style="position:relative;width:64px;height:64px;border-radius:10px;overflow:hidden;border:1px solid var(--card-border);">
                    <img src="${URL.createObjectURL(f)}" style="width:100%;height:100%;object-fit:cover;">
                    <button type="button" onclick="qmFiles.splice(${i},1);renderQuickMediaPreview();" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;border:none;background:rgba(0,0,0,0.75);color:#fff;font-size:11px;cursor:pointer;">&times;</button>
                </div>
            `).join('');
        }

        async function openQuickCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('qmCamFallback')?.click();
                return;
            }
            try {
                qmStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false });
                document.getElementById('qmCamVideo').srcObject = qmStream;
                document.getElementById('qmCamBox').style.display = 'block';
            } catch (e) {
                document.getElementById('qmCamFallback')?.click();
            }
        }

        function snapQuickCamera() {
            const vid = document.getElementById('qmCamVideo');
            if (!vid || !vid.videoWidth) return;
            const c = document.createElement('canvas');
            c.width = vid.videoWidth; c.height = vid.videoHeight;
            c.getContext('2d').drawImage(vid, 0, 0, c.width, c.height);
            c.toBlob(b => {
                if (b) {
                    qmFiles.push(new File([b], `cam_${Date.now()}.jpg`, { type: 'image/jpeg' }));
                    renderQuickMediaPreview();
                }
                closeQuickCamera();
            }, 'image/jpeg', 0.94);
        }

        function closeQuickCamera() {
            if (qmStream) { qmStream.getTracks().forEach(t => t.stop()); qmStream = null; }
            const box = document.getElementById('qmCamBox');
            if (box) box.style.display = 'none';
        }

        async function submitQuickMedia() {
            const id = document.getElementById('qmEventId').value;
            if (!id || !qmFiles.length) { alert('Pilih atau ambil minimal 1 foto terlebih dahulu.'); return; }
            const btn = document.getElementById('qmSaveBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah...';
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('redirect_to', 'back');
            qmFiles.forEach(f => fd.append('event_photos[]', f));
            const r = await fetch(`/dashboard/events/${id}/update`, { method: 'POST', body: fd });
            if (r.ok) location.reload();
            else {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Simpan Foto';
                alert('Gagal mengunggah foto.');
            }
        }
        setTimeout(() => { const t = document.getElementById('toastMsg'); if (t) t.style.display = 'none'; }, 3200);

        // Dynamic local greeting (Semangat Pagi / Siang / Sore / Malam)
        (function initGreeting() {
            const h = new Date().getHours();
            const w = (h >= 4 && h < 11) ? 'Pagi' : (h >= 11 && h < 15) ? 'Siang' : (h >= 15 && h < 18) ? 'Sore' : 'Malam';
            const el = document.getElementById('hwGreeting');
            if (el) el.textContent = 'Semangat ' + w + ',';
        })();

        // GPS Location, Weather, Prayer Schedule & Adzan Alarm (Fullscreen + Audio + Notification)
        let pwTimings = null;
        let pwDismissedPrayer = null;
        const ADZAN_URL_REG = 'https://raw.githubusercontent.com/AalianKhan/adhans/master/adhan.mp3';
        const ADZAN_URL_FAJR = 'https://raw.githubusercontent.com/AalianKhan/adhans/master/adhan_fajr.mp3';
        const ADZAN_URL_FALLBACK = 'https://archive.org/download/KoleksiAdzan/Adzan-Masjid-Al-Harom-Makkah.MP3';

        function isAdzanEnabled() {
            try { return localStorage.getItem('hvm_adzan_enabled') === '1'; } catch (e) { return false; }
        }

        function syncAdzanBtn() {
            const on = isAdzanEnabled();
            const btn = document.getElementById('pwAdzanBtn');
            const ico = document.getElementById('pwAdzanIco');
            const lbl = document.getElementById('pwAdzanLbl');
            if (btn) btn.classList.toggle('on', on);
            if (ico) ico.className = on ? 'fa-solid fa-bell' : 'fa-solid fa-bell-slash';
            if (lbl) lbl.textContent = on ? 'Adzan On' : 'Adzan Off';
        }

        let adzanAudioUnlocked = false;
        let adzanCurrentPrayer = 'Maghrib';

        function unlockAdzanAudioOnce() {
            if (adzanAudioUnlocked || !isAdzanEnabled()) return;
            const aud = document.getElementById('adzanAudio');
            if (!aud) return;
            try {
                if (!aud.src) aud.src = ADZAN_URL_REG;
                aud.volume = 0.001;
                aud.muted = true;
                const p = aud.play();
                if (p && typeof p.then === 'function') {
                    p.then(() => {
                        aud.pause();
                        aud.currentTime = 0;
                        aud.muted = false;
                        aud.volume = 1;
                        adzanAudioUnlocked = true;
                    }).catch(() => {
                        aud.muted = false;
                        aud.volume = 1;
                    });
                } else {
                    aud.muted = false;
                    aud.volume = 1;
                    adzanAudioUnlocked = true;
                }
            } catch (e) {
                aud.muted = false;
                aud.volume = 1;
            }
        }
        ['pointerdown', 'touchstart', 'click', 'keydown'].forEach(evName => {
            document.addEventListener(evName, unlockAdzanAudioOnce, { passive: true });
        });

        function playAdzanAudioNow(fromUserClick = false) {
            const aud = document.getElementById('adzanAudio');
            const retryBtn = document.getElementById('adzanPlayRetryBtn');
            if (!aud) return;
            try {
                const primarySrc = (adzanCurrentPrayer === 'Subuh') ? ADZAN_URL_FAJR : ADZAN_URL_REG;
                if (retryBtn) retryBtn.style.display = 'none';
                aud.muted = false;
                aud.volume = 1;
                aud.onerror = () => {
                    if (aud.src !== ADZAN_URL_FALLBACK) {
                        aud.onerror = null;
                        aud.src = ADZAN_URL_FALLBACK;
                        aud.load();
                        aud.play().catch(() => {
                            if (retryBtn) retryBtn.style.display = 'inline-flex';
                        });
                    } else if (retryBtn) {
                        retryBtn.style.display = 'inline-flex';
                    }
                };
                if (fromUserClick || !aud.src || (aud.src !== primarySrc && aud.src !== ADZAN_URL_FALLBACK)) {
                    aud.src = primarySrc;
                    aud.load();
                }
                aud.currentTime = 0;
                const p = aud.play();
                if (p && typeof p.then === 'function') {
                    p.then(() => {
                        adzanAudioUnlocked = true;
                        if (retryBtn) retryBtn.style.display = 'none';
                    }).catch(() => {
                        if (retryBtn) retryBtn.style.display = 'inline-flex';
                    });
                }
            } catch (e) {
                if (retryBtn) retryBtn.style.display = 'inline-flex';
            }
        }

        function showAdzanReminderNotification(remMin, prayerName, timeStr) {
            const title = `Pengingat: ${remMin} menit lagi ${prayerName}`;
            const body = `Waktu sholat ${prayerName} masuk pukul ${timeStr}. Bersiap-siap menunaikan ibadah.`;
            if ('Notification' in window && Notification.permission === 'granted') {
                const opts = {
                    body,
                    icon: '/uploads/icon.png',
                    badge: '/uploads/icon.png',
                    tag: `hvm-adzan-pre-${prayerName}-${remMin}`,
                    renotify: true,
                    vibrate: [180, 90, 180],
                    data: { url: '/dashboard' },
                };
                if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.ready.then(reg => reg.showNotification(title, opts)).catch(() => {
                        try { new Notification(title, opts); } catch (e) {}
                    });
                } else {
                    try { new Notification(title, opts); } catch (e) {}
                }
            }
            let toast = document.getElementById('hvmAdzanPreToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'hvmAdzanPreToast';
                toast.style.cssText = 'position:fixed;top:16px;right:16px;z-index:99998;max-width:320px;background:#0f172a;color:#f8fafc;border:1px solid rgba(184,248,59,.45);border-radius:14px;padding:12px 15px;box-shadow:0 12px 32px rgba(0,0,0,.28);font-size:0.78rem;line-height:1.45;cursor:pointer;transition:opacity .25s ease;';
                toast.onclick = () => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 250); };
                document.body.appendChild(toast);
            }
            toast.innerHTML = `<div style="font-weight:600;color:#b8f83b;margin-bottom:2px;">${title}</div><div style="color:#cbd5e1;font-size:0.72rem;">${body}</div>`;
            toast.style.opacity = '1';
            clearTimeout(toast._t);
            toast._t = setTimeout(() => { if (toast) { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 250); } }, 12000);
        }

        async function toggleAdzanAlarm() {
            const nextState = !isAdzanEnabled();
            try { localStorage.setItem('hvm_adzan_enabled', nextState ? '1' : '0'); } catch (e) {}
            syncAdzanBtn();

            if (nextState) {
                if ('Notification' in window) {
                    if (Notification.permission === 'default') {
                        try { await Notification.requestPermission(); } catch (e) {}
                    } else if (Notification.permission === 'denied') {
                        alert('Izin notifikasi di browser sedang diblokir. Aktifkan izin notifikasi untuk internal.hvmdigital.id di pengaturan browser/HP agar pengingat 10 & 5 menit tampil.');
                    }
                }
                adzanAudioUnlocked = false;
                unlockAdzanAudioOnce();
            }
        }

        function showAdzanNotification(prayerName, timeStr) {
            if (!('Notification' in window) || Notification.permission !== 'granted') return;
            const title = `Waktunya ${prayerName} (${timeStr})`;
            const body = `Telah masuk waktu sholat ${prayerName}` + (document.getElementById('pwCity')?.textContent ? ` untuk wilayah ${document.getElementById('pwCity').textContent}.` : '.');
            const opts = {
                body,
                icon: '/uploads/icon.png',
                badge: '/uploads/icon.png',
                tag: 'hvm-adzan-' + prayerName,
                renotify: true,
                requireInteraction: true,
                vibrate: [300, 150, 300, 150, 300],
                data: { url: '/dashboard?adzan=' + encodeURIComponent(prayerName) },
            };
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.ready.then(reg => reg.showNotification(title, opts)).catch(() => {
                    try { new Notification(title, opts); } catch (e) {}
                });
            } else {
                try { new Notification(title, opts); } catch (e) {}
            }
        }

        function triggerAdzanAlert(prayerName, timeStr, isManualTest = false) {
            const ov = document.getElementById('adzanOverlay');
            const tEl = document.getElementById('adzanTitle');
            const tmEl = document.getElementById('adzanTime');
            const subEl = document.getElementById('adzanSub');
            const city = (document.getElementById('pwCity')?.textContent || '').trim();
            const cityPill = document.getElementById('adzanCityPill');
            if (cityPill) cityPill.textContent = 'JADWAL SHOLAT';
            if (tEl) tEl.textContent = 'Waktunya ' + prayerName;
            if (tmEl) tmEl.textContent = timeStr || '--:--';
            if (subEl) {
                subEl.innerHTML = (isManualTest ? 'Mode tes alarm adzan aktif. ' : '')
                    + `Telah masuk waktu sholat ${prayerName}`
                    + (city && city !== 'Mendeteksi lokasi...' ? ` untuk wilayah <strong>${city}</strong>.` : '.')
                    + '<br>Mari sejenak beristirahat dan menunaikan ibadah.';
            }
            if (ov) ov.classList.add('show');
            adzanCurrentPrayer = prayerName || 'Maghrib';
            playAdzanAudioNow(isManualTest);
            if (!isManualTest) {
                showAdzanNotification(prayerName, timeStr);
            } else if ('Notification' in window && Notification.permission === 'granted') {
                showAdzanNotification(prayerName, timeStr);
            }
        }

        function resetAdzanSlider() {
            const track = document.getElementById('adzanSlide');
            const thumb = document.getElementById('adzanSlideThumb');
            const fill = document.getElementById('adzanSlideFill');
            const lbl = document.getElementById('adzanSlideLabel');
            if (track) track.classList.remove('dragging');
            if (thumb) thumb.style.transform = 'translateX(0px)';
            if (fill) fill.style.width = '0px';
            if (lbl) lbl.style.opacity = '1';
        }

        function stopAdzanAlert() {
            const ov = document.getElementById('adzanOverlay');
            if (ov) ov.classList.remove('show');
            const aud = document.getElementById('adzanAudio');
            if (aud) {
                try { aud.pause(); aud.currentTime = 0; } catch (e) {}
            }
            setTimeout(resetAdzanSlider, 220);
        }

        (function initAdzanSlider() {
            const track = document.getElementById('adzanSlide');
            const thumb = document.getElementById('adzanSlideThumb');
            const fill = document.getElementById('adzanSlideFill');
            const lbl = document.getElementById('adzanSlideLabel');
            if (!track || !thumb) return;

            let dragging = false;
            let startX = 0;
            let maxX = 0;
            let currentX = 0;

            const calcMax = () => Math.max(1, track.clientWidth - thumb.offsetWidth - 8);

            const onStart = (clientX) => {
                dragging = true;
                startX = clientX;
                currentX = 0;
                maxX = calcMax();
                track.classList.add('dragging');
            };

            const onMove = (clientX) => {
                if (!dragging) return;
                currentX = Math.max(0, Math.min(maxX, clientX - startX));
                thumb.style.transform = `translateX(${currentX}px)`;
                if (fill) fill.style.width = (currentX + thumb.offsetWidth + 4) + 'px';
                if (lbl) lbl.style.opacity = String(Math.max(0, 1 - (currentX / (maxX * 0.75))));
            };

            const onEnd = () => {
                if (!dragging) return;
                dragging = false;
                track.classList.remove('dragging');
                if (currentX >= maxX * 0.76) {
                    thumb.style.transform = `translateX(${maxX}px)`;
                    if (fill) fill.style.width = '100%';
                    if (navigator.vibrate) { try { navigator.vibrate(30); } catch (e) {} }
                    setTimeout(stopAdzanAlert, 120);
                } else {
                    resetAdzanSlider();
                }
            };

            thumb.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                try { thumb.setPointerCapture(e.pointerId); } catch (_) {}
                onStart(e.clientX);
            });
            thumb.addEventListener('pointermove', (e) => onMove(e.clientX));
            thumb.addEventListener('pointerup', onEnd);
            thumb.addEventListener('pointercancel', onEnd);
            thumb.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); stopAdzanAlert(); }
            });
        })();

        function dismissPrayerCard() {
            const card = document.getElementById('prayerWeatherCard');
            if (card) card.classList.add('is-hidden');
            pwDismissedPrayer = getCurrentPrayerSlot().current || 'dismissed';
        }

        function getCurrentPrayerSlot() {
            if (!pwTimings) return { current: null, next: null };
            const now = new Date();
            const curMin = now.getHours() * 60 + now.getMinutes();
            const order = [
                { key: 'Subuh', t: pwTimings.Fajr },
                { key: 'Dzuhur', t: pwTimings.Dhuhr },
                { key: 'Ashar', t: pwTimings.Asr },
                { key: 'Maghrib', t: pwTimings.Maghrib },
                { key: 'Isya', t: pwTimings.Isha }
            ];
            let current = null, next = order[0];
            for (const p of order) {
                const [hh, mm] = String(p.t || '00:00').split(':').map(Number);
                const pMin = hh * 60 + mm;
                if (curMin >= pMin) current = p.key;
                if (curMin < pMin && next === order[0] && p !== order[0]) { next = p; break; }
            }
            for (const p of order) {
                const [hh, mm] = String(p.t || '00:00').split(':').map(Number);
                if (curMin < hh * 60 + mm) { next = p; break; }
            }
            return { current, next };
        }

        function updatePrayerHighlight() {
            if (!pwTimings) return;
            const slot = getCurrentPrayerSlot();
            const card = document.getElementById('prayerWeatherCard');
            const now = new Date();
            const hhmm = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
            const map = { Subuh: pwTimings.Fajr, Dzuhur: pwTimings.Dhuhr, Ashar: pwTimings.Asr, Maghrib: pwTimings.Maghrib, Isya: pwTimings.Isha };

            let hitNow = null;
            Object.entries(map).forEach(([name, tm]) => {
                const clean = String(tm || '--:--').substring(0, 5);
                if (clean === hhmm) hitNow = name;
                const item = document.querySelector(`.pw-p-item[data-prayer="${name}"]`);
                if (item) {
                    item.querySelector('.pw-p-time').textContent = clean;
                    item.classList.toggle('active', slot.next && slot.next.key === name);
                }
            });

                if (hitNow && pwDismissedPrayer !== hitNow && card && card.classList.contains('is-hidden')) {
                    pwDismissedPrayer = null;
                    card.classList.remove('is-hidden');
                }

                const nb = document.getElementById('pwNextBadge');
                const fLbl = document.getElementById('pwFootLabel');
                const fCd = document.getElementById('pwFootCd');
                if (slot.next) {
                    if (hitNow) {
                        if (nb) nb.textContent = '• Masuk ' + hitNow;
                        if (fLbl) fLbl.textContent = 'Waktunya ' + hitNow;
                        if (fCd) fCd.textContent = hhmm;

                        if (isAdzanEnabled()) {
                            const todayKey = now.toISOString().slice(0, 10);
                            const fireKey = todayKey + ':' + hitNow;
                            let lastFired = '';
                            try { lastFired = localStorage.getItem('hvm_adzan_last') || ''; } catch (e) {}
                            if (lastFired !== fireKey) {
                                try { localStorage.setItem('hvm_adzan_last', fireKey); } catch (e) {}
                                triggerAdzanAlert(hitNow, hhmm, false);
                            }
                        }
                    } else {
                        const [nh, nm] = String(slot.next.t || '00:00').substring(0, 5).split(':').map(Number);
                        const target = new Date(now);
                        target.setHours(nh, nm, 0, 0);
                        if (target <= now) target.setDate(target.getDate() + 1);
                        const diffSec = Math.max(0, Math.floor((target - now) / 1000));
                        const hh = String(Math.floor(diffSec / 3600)).padStart(2, '0');
                        const mm = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
                        const ss = String(diffSec % 60).padStart(2, '0');
                        const cdTxt = hh + ':' + mm + ':' + ss;
                        if (nb) {
                            nb.style.fontVariantNumeric = 'tabular-nums';
                            nb.textContent = '• ' + slot.next.key;
                        }
                        if (fLbl) fLbl.textContent = 'Menuju ' + slot.next.key;
                        if (fCd) fCd.textContent = cdTxt;

                        if (isAdzanEnabled()) {
                            let preMin = null;
                            if (diffSec <= 600 && diffSec > 540) preMin = 10;
                            else if (diffSec <= 300 && diffSec > 240) preMin = 5;
                            if (preMin !== null) {
                                const todayKey = now.toISOString().slice(0, 10);
                                const preKey = `hvm_adzan_pre_${todayKey}:${slot.next.key}:${preMin}`;
                                let lastPre = '';
                                try { lastPre = localStorage.getItem(preKey) || ''; } catch (e) {}
                                if (!lastPre) {
                                    try { localStorage.setItem(preKey, '1'); } catch (e) {}
                                    const pTime = String(slot.next.t || '--:--').substring(0, 5);
                                    showAdzanReminderNotification(preMin, slot.next.key, pTime);
                                }
                            }
                        }
                    }
                }
            }

            async function loadLocationWeatherPrayer(lat, lon) {
                const todayKey = new Date().toISOString().slice(0, 10);
                const cacheKey = 'hvm_pw_cache_v1';
                try {
                    const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
                    if (cached && cached.date === todayKey && (Date.now() - cached.ts) < 1800000) {
                        if (cached.city) document.getElementById('pwCity').textContent = cached.city;
                        if (cached.weatherHtml) document.getElementById('pwWeather').innerHTML = cached.weatherHtml;
                        if (cached.timings) {
                            pwTimings = cached.timings;
                            updatePrayerHighlight();
                            return;
                        }
                    }
                } catch (e) {}

                try {
                    const [geoRes, wxRes, prRes] = await Promise.allSettled([
                        fetch(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lon}&localityLanguage=id`).then(r => r.json()),
                        fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,weather_code`).then(r => r.json()),
                        fetch(`https://api.aladhan.com/v1/timings?latitude=${lat}&longitude=${lon}&method=20`).then(r => r.json())
                    ]);

                    let cityVal = null, weatherHtml = null;
                    if (geoRes.status === 'fulfilled' && geoRes.value) {
                        const g = geoRes.value;
                        cityVal = g.city || g.locality || g.principalSubdivision || 'Lokasi Terdeteksi';
                        document.getElementById('pwCity').textContent = cityVal;
                    }
                    if (wxRes.status === 'fulfilled' && wxRes.value && wxRes.value.current) {
                        const c = wxRes.value.current;
                        const temp = Math.round(c.temperature_2m);
                        const code = c.weather_code;
                        const desc = code <= 1 ? 'Cerah' : (code <= 3 ? 'Berawan' : (code >= 51 ? 'Hujan' : 'Mendung'));
                        const ico = code <= 1 ? 'fa-sun' : (code >= 51 ? 'fa-cloud-rain' : 'fa-cloud-sun');
                        weatherHtml = `<i class="fa-solid ${ico}"></i> ${temp}°C • ${desc}`;
                        document.getElementById('pwWeather').innerHTML = weatherHtml;
                    }
                    if (prRes.status === 'fulfilled' && prRes.value && prRes.value.data && prRes.value.data.timings) {
                        pwTimings = prRes.value.data.timings;
                        updatePrayerHighlight();
                    }
                    try {
                        localStorage.setItem(cacheKey, JSON.stringify({
                            date: todayKey,
                            ts: Date.now(),
                            city: cityVal,
                            weatherHtml: weatherHtml,
                            timings: pwTimings
                        }));
                    } catch (e) {}
                } catch (e) { }
            }

            (function hideDashSkeleton() {
                const sk = document.getElementById('dashSkeleton');
                if (!sk) return;
                const dismiss = () => {
                    setTimeout(() => {
                        sk.classList.add('fade-out');
                        setTimeout(() => { sk.style.display = 'none'; }, 380);
                    }, 220);
                };
                if (document.readyState === 'complete') dismiss();
                else window.addEventListener('load', dismiss, { once: true });
                setTimeout(() => {
                    if (sk.style.display !== 'none') {
                        sk.classList.add('fade-out');
                        setTimeout(() => { sk.style.display = 'none'; }, 380);
                    }
                }, 1400);
            })();

            (function initGpsCard() {
                syncAdzanBtn();
                try {
                    const adzParam = new URLSearchParams(window.location.search).get('adzan');
                    if (adzParam) {
                        const now = new Date();
                        const hm = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
                        triggerAdzanAlert(adzParam, hm, false);
                    }
                } catch (e) {}
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        pos => loadLocationWeatherPrayer(pos.coords.latitude, pos.coords.longitude),
                        () => loadLocationWeatherPrayer(-7.2575, 112.7521),
                        { timeout: 6000, maximumAge: 300000 }
                    );
                } else {
                    loadLocationWeatherPrayer(-7.2575, 112.7521);
                }
                setInterval(updatePrayerHighlight, 1000);
            })();
    </script>
@endpush