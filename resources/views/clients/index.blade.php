@extends('layouts.app')

@section('title', 'Clients | HVM Digital')

    @push('styles')
        <style>
            .mod-head {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 14px;
                margin-bottom: 20px;
                flex-wrap: wrap;
            }

            .mod-head h1 {
                font-size: 1.6rem;
                font-weight: 700;
                color: var(--text);
                letter-spacing: -0.3px;
            }

            .mod-head p {
                font-size: 0.8rem;
                color: var(--text-muted);
                margin-top: 3px;
            }

            .btn-prim {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                background: var(--lime-solid);
                color: var(--lime-ink);
                border: none;
                border-radius: 999px;
                padding: 10px 18px;
                font-size: 0.8rem;
                font-weight: 800;
                cursor: pointer;
                font-family: inherit;
                text-decoration: none;
            }

            .btn-prim:hover {
                opacity: 0.92;
            }

            .kpi-4 {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
                margin-bottom: 14px;
            }

            .kpi-box {
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                border-radius: 16px;
                padding: 12px 14px;
                box-shadow: var(--card-shadow);
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .kpi-ico {
                width: 34px;
                height: 34px;
                border-radius: 10px;
                background: var(--lime-solid);
                color: var(--lime-ink);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 0.85rem;
                flex-shrink: 0;
            }

            .kpi-val {
                font-size: 1.15rem;
                font-weight: 800;
                color: var(--text);
                line-height: 1.1;
            }

            .kpi-lbl {
                font-size: 0.62rem;
                font-weight: 700;
                color: var(--text-muted);
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-top: 2px;
            }

            .ios-top-bar {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 12px;
            }

            .ios-search-wrap {
                flex: 1;
                position: relative;
                min-width: 0;
            }

            .ios-search-wrap i {
                position: absolute;
                left: 12px;
                top: 50%;
                transform: translateY(-50%);
                color: var(--text-muted);
                font-size: 0.8rem;
                pointer-events: none;
            }

            .ios-search {
                width: 100%;
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                border-radius: 12px;
                padding: 9px 12px 9px 33px;
                color: var(--text);
                font-size: 0.82rem;
                font-family: inherit;
                outline: none;
            }

            .ios-search:focus {
                border-color: var(--lime-solid);
            }

            .ios-btn-sec {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                color: var(--text);
                border-radius: 12px;
                padding: 9px 12px;
                font-size: 0.76rem;
                font-weight: 700;
                cursor: pointer;
                font-family: inherit;
                white-space: nowrap;
                flex-shrink: 0;
            }

            .ios-btn-sec.has-filter {
                border-color: var(--lime-solid);
                color: var(--neon-main);
            }

            .f-inp {
                background: var(--input-bg);
                border: 1px solid var(--input-border);
                border-radius: 12px;
                padding: 9px 13px;
                color: var(--text);
                font-size: 0.84rem;
                font-family: inherit;
                outline: none;
                width: 100%;
            }

            .f-inp:focus {
                border-color: var(--lime-solid);
            }

            .client-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 14px;
            }

            .lead-wrap {
                position: relative;
                min-width: 0;
                transition: transform 0.2s;
                display: flex;
                flex-direction: column;
            }

            .lead-wrap:hover {
                transform: translateY(-2px);
            }

            .lead-notch-btn {
                position: absolute;
                top: 2px;
                right: 2px;
                width: 42px;
                height: 42px;
                border-radius: 50%;
                border: 1px solid var(--card-border);
                background: var(--card-solid);
                color: var(--text);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.84rem;
                cursor: pointer;
                z-index: 4;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
                transition: transform 0.15s, border-color 0.15s;
            }

            .lead-notch-btn:hover {
                transform: scale(1.07);
                border-color: var(--lime-solid);
            }

            .lead-shell {
                display: flex;
                flex-direction: column;
                flex: 1;
                height: 100%;
                cursor: pointer;
                filter: drop-shadow(0 8px 22px rgba(0, 0, 0, 0.16));
            }

            .lead-tab-head {
                position: relative;
                width: calc(100% - 56px);
                background: var(--card-bg);
                border-radius: 24px 24px 0 0;
                padding: 16px 16px 6px;
                display: flex;
                align-items: center;
                gap: 10px;
                min-height: 60px;
            }

            .lead-tab-head::after {
                content: '';
                position: absolute;
                right: -24px;
                bottom: 0;
                width: 24px;
                height: 24px;
                background: radial-gradient(circle at 100% 0, transparent 24px, var(--card-bg) 24.5px);
                pointer-events: none;
            }

            .lead-body {
                background: var(--card-bg);
                border-radius: 0 24px 24px 24px;
                padding: 10px 18px 18px;
                display: flex;
                flex-direction: column;
                gap: 14px;
                min-width: 0;
                flex: 1;
                margin-top: -1px;
            }

            .lead-ava {
                width: 46px;
                height: 46px;
                border-radius: 50%;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                font-size: 0.9rem;
                color: var(--text);
                overflow: hidden;
                flex-shrink: 0;
            }

            .lead-ava img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .lead-title {
                font-size: 1.12rem;
                font-weight: 700;
                color: var(--text);
                line-height: 1.22;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .lead-sub {
                font-size: 0.75rem;
                color: var(--text-muted);
                margin-top: 3px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .lead-bottom {
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
                gap: 10px;
                margin-top: auto;
            }

            .lead-lbl {
                font-size: 0.62rem;
                font-weight: 700;
                color: var(--text-muted);
                margin-bottom: 5px;
            }

            .lead-pills {
                display: flex;
                gap: 5px;
                flex-wrap: nowrap;
                align-items: center;
                overflow: hidden;
            }

            .lead-pill {
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                color: var(--text);
                padding: 4px 9px;
                border-radius: 999px;
                font-size: 0.66rem;
                font-weight: 700;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 118px;
                text-decoration: none;
                display: inline-block;
            }

            .lead-pill-btn {
                width: 26px;
                height: 26px;
                border-radius: 50%;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                color: var(--text-muted);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.68rem;
                cursor: pointer;
                text-decoration: none;
                flex-shrink: 0;
            }

            .lead-pill-btn:hover {
                color: var(--text);
                border-color: var(--lime-solid);
            }

            .lead-pill-btn.del:hover {
                color: var(--neon-red);
                border-color: var(--neon-red);
            }

            .lead-meter {
                text-align: right;
                flex-shrink: 0;
            }

            .lead-meter-lbl {
                font-size: 0.66rem;
                font-weight: 700;
                color: var(--text);
                margin-bottom: 5px;
                white-space: nowrap;
            }

            .dot-meter {
                display: inline-flex;
                gap: 4px;
                justify-content: flex-end;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 999px;
                padding: 5px 8px;
            }

            .dot-m {
                width: 9px;
                height: 9px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.12);
            }

            html[data-theme="light"] .dot-m {
                background: rgba(17, 24, 39, 0.12);
            }

            .c-ava {
                width: 44px;
                height: 44px;
                border-radius: 14px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 900;
                font-size: 0.9rem;
                color: var(--text);
                overflow: hidden;
                flex-shrink: 0;
            }

            .c-ava img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .st-pill {
                padding: 4px 10px;
                border-radius: 999px;
                font-size: 0.65rem;
                font-weight: 800;
                flex-shrink: 0;
            }

            .st-active {
                background: var(--lime-solid);
                color: var(--lime-ink);
            }

            .st-other {
                background: rgba(255, 90, 90, 0.14);
                color: var(--neon-red);
            }

            .c-chip {
                background: var(--pill-bg);
                padding: 4px 10px;
                border-radius: 999px;
                font-weight: 600;
                font-size: 0.71rem;
            }

            .c-btn {
                flex: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                padding: 8px 10px;
                border-radius: 12px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                color: var(--text);
                font-size: 0.74rem;
                font-weight: 700;
                cursor: pointer;
                text-decoration: none;
                font-family: inherit;
            }

            .c-btn.del {
                flex: 0 0 38px;
                color: var(--neon-red);
            }

            /* MODAL */
            .modal-overlay {
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.75);
                backdrop-filter: blur(6px);
                z-index: 10000;
                display: none;
                align-items: center;
                justify-content: center;
                padding: 14px;
            }

            .modal-overlay.active {
                display: flex;
            }

            .modal-box {
                background: var(--card-solid);
                border: 1px solid var(--card-border);
                border-radius: 24px;
                width: 100%;
                max-width: 860px;
                max-height: 92vh;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }

            .m-head {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 18px 22px;
                border-bottom: 1px solid var(--divider);
                flex-shrink: 0;
            }

            .m-head-left {
                display: flex;
                align-items: center;
                gap: 12px;
                min-width: 0;
            }

            .m-head h3 {
                font-size: 1.05rem;
                font-weight: 700;
                color: var(--text);
            }

            .m-tabs {
                display: flex;
                gap: 6px;
                padding: 10px 22px;
                border-bottom: 1px solid var(--divider);
                overflow-x: auto;
                flex-shrink: 0;
                background: var(--pill-bg);
            }

            .m-tab {
                padding: 7px 13px;
                border-radius: 999px;
                font-size: 0.74rem;
                font-weight: 700;
                color: var(--text-muted);
                cursor: pointer;
                white-space: nowrap;
                border: 1px solid transparent;
                background: transparent;
                font-family: inherit;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .m-tab.active {
                background: var(--lime-solid);
                color: var(--lime-ink);
                font-weight: 800;
            }

            .m-body {
                padding: 20px 22px;
                overflow-y: auto;
                flex: 1;
            }

            .tab-pane {
                display: none;
            }

            .tab-pane.active {
                display: block;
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
            }

            .f-grp.full {
                grid-column: span 2;
            }

            .f-grp label {
                font-size: 0.65rem;
                font-weight: 800;
                text-transform: uppercase;
                color: var(--text-muted);
                letter-spacing: 0.4px;
            }

            .sec-title {
                font-size: 0.7rem;
                font-weight: 900;
                text-transform: uppercase;
                letter-spacing: 1.2px;
                color: var(--text-muted);
                margin: 16px 0 10px;
                padding-bottom: 6px;
                border-bottom: 1px solid var(--divider);
            }

            .svc-row {
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 14px;
                padding: 12px;
                margin-bottom: 10px;
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
            }

            .svc-row .full {
                grid-column: span 3;
            }

            .ms-card {
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-left: 4px solid var(--lime-solid);
                border-radius: 14px;
                padding: 14px;
                margin-bottom: 10px;
                cursor: pointer;
                transition: border-color 0.18s, background 0.18s;
            }

            .ms-card:hover {
                border-color: var(--card-border-h);
            }

            .ms-chev {
                font-size: 0.72rem;
                color: var(--text-muted);
                transition: transform 0.2s ease;
            }

            .ms-card.open .ms-chev {
                transform: rotate(180deg);
                color: var(--lime-solid);
            }

            .ms-detail-body {
                display: none;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px dashed var(--divider);
            }

            .ms-card.open .ms-detail-body {
                display: block;
            }

            .ms-detail-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                margin-bottom: 10px;
            }

            .ms-kv {
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                border-radius: 10px;
                padding: 8px 10px;
                min-width: 0;
            }

            .ms-kv-lbl {
                font-size: 0.62rem;
                font-weight: 800;
                text-transform: uppercase;
                color: var(--text-muted);
                letter-spacing: 0.4px;
            }

            .ms-kv-val {
                font-size: 0.78rem;
                font-weight: 700;
                color: var(--text);
                margin-top: 2px;
                word-break: break-word;
            }

            .st-kw-row {
                display: grid;
                grid-template-columns: 1.5fr 0.7fr 0.7fr 0.8fr auto;
                gap: 6px;
                align-items: center;
            }

            @media (max-width: 768px) {
                .ms-card {
                    padding: 12px;
                }

                .ms-detail-grid {
                    grid-template-columns: 1fr 1fr;
                    gap: 6px;
                }

                .st-kw-row {
                    grid-template-columns: 1fr 1fr;
                }

                .st-kw-row input:first-child {
                    grid-column: span 2;
                }
            }

            .doc-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 12px;
                padding: 10px 14px;
                margin-bottom: 8px;
            }

            .hist-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                background: var(--pill-bg);
                border: 1px solid var(--card-border);
                border-radius: 12px;
                padding: 10px 14px;
                margin-bottom: 8px;
                font-size: 0.82rem;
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
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            }

            @media(max-width:1180px) {
                .client-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }

            @media(max-width:768px) {
                .client-grid {
                    grid-template-columns: 1fr;
                }

                .kpi-4 {
                    grid-template-columns: repeat(4, 1fr) !important;
                    gap: 6px !important;
                    margin-bottom: 12px !important;
                }

                .kpi-4 .kpi-box {
                    flex-direction: column;
                    align-items: center;
                    text-align: center;
                    padding: 9px 4px !important;
                    border-radius: 14px !important;
                    gap: 2px !important;
                }

                .kpi-4 .kpi-ico {
                    display: none !important;
                }

                .kpi-4 .kpi-val {
                    font-size: 1rem !important;
                }

                .kpi-4 .kpi-lbl {
                    font-size: 0.55rem !important;
                    letter-spacing: 0.2px;
                }

                .f-grid,
                .svc-row {
                    grid-template-columns: 1fr;
                }

                .f-grp.full,
                .svc-row .full {
                    grid-column: span 1;
                }

                .modal-box {
                    max-height: 96vh;
                    border-radius: 18px;
                }
            }
        </style>
    @endpush

    @section('content')
        <div class="mod-head">
            <div>
                <h1>Clients Database</h1>
                <p>Manage partnership, contracts, service lifecycle, vault &amp; payment history.</p>
            </div>
        </div>

        @if(session('popup'))
            <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i>
                {{ session('popup') }}</div>
        @endif

        <!-- iOS Compact Top Search + Filter + Add Bar -->
        <form method="GET" action="{{ route('clients.index') }}" class="ios-top-bar">
            <div class="ios-search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="q" class="ios-search" placeholder="Cari client, PIC, kota..."
                    value="{{ $search }}">
            </div>
            <button type="button" class="ios-btn-sec" onclick="openAllTrackersModal()" title="Service Tracker">
                <i class="fa-solid fa-list-check"></i> <span style="display:inline;">Tracker</span>
            </button>
            <button type="button" class="ios-btn-sec {{ ($status !== '' || $picFilter !== '') ? 'has-filter' : '' }}"
                onclick="document.getElementById('clientFilterModal').classList.add('active')">
                <i class="fa-solid fa-sliders"></i> Filter
            </button>
            <button type="button" class="btn-prim" style="padding:9px 13px;border-radius:12px;"
                onclick="openClientModal()">
                <i class="fa-solid fa-plus"></i> Client
            </button>
        </form>

        <!-- Compact 4-Col Horizontal KPI Strip -->
        <div class="kpi-4">
            <div class="kpi-box">
                <div class="kpi-ico"><i class="fa-solid fa-users"></i></div>
                <div>
                    <div class="kpi-val">{{ $totalClients }}</div>
                    <div class="kpi-lbl">Total</div>
                </div>
            </div>
            <div class="kpi-box">
                <div class="kpi-ico"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <div class="kpi-val">{{ $activeClients }}</div>
                    <div class="kpi-lbl">Active</div>
                </div>
            </div>
            <div class="kpi-box">
                <div class="kpi-ico"><i class="fa-solid fa-hourglass-half"></i></div>
                <div>
                    <div class="kpi-val">{{ $expiringSoon }}</div>
                    <div class="kpi-lbl">Exp &le;30d</div>
                </div>
            </div>
            <div class="kpi-box">
                <div class="kpi-ico"><i class="fa-solid fa-pause"></i></div>
                <div>
                    <div class="kpi-val">{{ $suspendedClients }}</div>
                    <div class="kpi-lbl">Off</div>
                </div>
            </div>
        </div>

        <!-- MODAL FILTER CLIENTS -->
        <div class="modal-overlay" id="clientFilterModal"
            onclick="if(event.target===this) closeModal('clientFilterModal')">
            <div class="modal-box" style="max-width:420px;">
                <div class="m-head">
                    <h3>Filter Clients</h3>
                    <button type="button" onclick="closeModal('clientFilterModal')"
                        style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>
                <div class="m-body">
                    <form method="GET" action="{{ route('clients.index') }}">
                        <input type="hidden" name="q" value="{{ $search }}">
                        <div class="f-grp" style="margin-bottom:12px;">
                            <label>Status Klien</label>
                            <select name="status" class="f-inp">
                                <option value="">Semua Status</option>
                                @foreach(['Active', 'Inactive', 'Suspended', 'Expired'] as $st)
                                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f-grp" style="margin-bottom:16px;">
                            <label>PIC Internal (Teams)</label>
                            <select name="pic" class="f-inp">
                                <option value="">Semua PIC Tim</option>
                                @foreach($teams as $tm)
                                    <option value="{{ $tm->name }}" @selected($picFilter === $tm->name)>{{ $tm->name
                                        }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <a href="{{ route('clients.index') }}" class="c-btn" style="flex:1;">Reset</a>
                            <button type="submit" class="btn-prim"
                                style="flex:2;justify-content:center;">Terapkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="client-grid">
            @php $dotColors = ['#f87171', '#fb923c', '#facc15', '#a3e635', '#4ade80']; @endphp
            @forelse($clients as $c)
                        @php
                                            $waClean = preg_replace('/[^0-9]/', '', (string) $c->whatsapp);
                            if (str_starts_with($waClean, '0'))
                                $waClean = '62' . substr($waClean, 1);
                            $fmtUrl = fn($u) => $u ? (preg_match('~^https?://~i', $u) ? $u : 'https://' . $u) : '';
                            $hasExp = !empty($c->contract_end) && $c->contract_end !== '0000-00-00' &&
                                strtotime($c->contract_end) > 0;
                            $expSoon = $hasExp && strtotime($c->contract_end) <= strtotime('+30 days') &&
                                strtotime($c->contract_end) >= strtotime('-1 day');
                            $isAct = ($c->status ?: 'Active') === 'Active';
                            $dots = !$isAct ? 1 : ($expSoon ? 3 : 5);
                            $statusLbl = !$isAct ? ($c->status ?: 'Off') : ($expSoon ? '⏳ Expiring' : '🔥 Active');
                        @endphp
                        <div class="lead-wrap">
                            <a href="{{ route('clients.detail', $c->client_id) }}" class="lead-notch-btn" title="View Detail"
                                style="text-decoration:none;">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                            <div class="lead-shell" onclick="window.location='{{ route('clients.detail', $c->client_id) }}'">
                                <div class="lead-tab-head">
                                    <div class="lead-ava">
                                        @if(!empty($c->logo_path))
                                            <img src="{{ $c->logo_path }}" alt="{{ $c->company_name }}"
                                                onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                            <span
                                                style="display:none;width:100%;height:100%;align-items:center;justify-content:center;">{{
                                                strtoupper(substr((string) $c->company_name, 0, 2)) }}</span>
                                        @else
                                            {{ strtoupper(substr((string) $c->company_name, 0, 2)) }}
                                        @endif
                                    </div>
                                </div>
                                <div class="lead-body">
                                    <div style="min-width:0;">
                                        <div class="lead-title">{{ $c->company_name }}</div>
                                        <div class="lead-sub">
                                            {{ $c->pic_name ?: 'Tanpa PIC' }}{{ $c->pic_position ? ' (' . $c->pic_position . ')'
                : '' }}
                                            &bull; #{{ $c->display_id ?? $c->client_id }}</div>
                                    </div>

                                    <div class="lead-bottom" onclick="event.stopPropagation()">
                                        <div style="min-width:0;">
                                            <div class="lead-lbl">{{ $c->pic_team ? 'PIC: ' . $c->pic_team : 'Info & Aksi'
                                                }}</div>
                                            <div class="lead-pills">
                                                @if(!empty($c->city))<span class="lead-pill" title="{{ $c->city }}">{{
                                                \Illuminate\Support\Str::limit($c->city, 15) }}</span>@endif
                                                @if(!empty($c->service_type))<span class="lead-pill"
                                                    title="{{ $c->service_type }}">{{
                                                \Illuminate\Support\Str::limit($c->service_type, 13) }}</span>@endif
                                                @if($waClean)<a href="https://wa.me/{{ $waClean }}" target="_blank"
                                                    class="lead-pill-btn" title="WhatsApp"><i
                                                class="fa-brands fa-whatsapp"></i></a>@endif
                                                <button type="button" class="lead-pill-btn" title="Edit"
                                                    onclick="openClientModal('edit', '{{ $c->client_id }}')"><i
                                                        class="fa-solid fa-pen"></i></button>
                                                <form method="POST" action="{{ route('clients.destroy', $c->client_id) }}"
                                                    onsubmit="return confirm('Hapus client {{ addslashes((string) $c->company_name) }}?')"
                                                    style="display:contents;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="lead-pill-btn del" title="Hapus"><i
                                                        class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="lead-meter">
                                            <div class="lead-meter-lbl">{{ $statusLbl }}</div>
                                            <div class="dot-meter">
                                                @for($di = 0; $di < 5; $di++)
                                                    <span class="dot-m"
                                                        style="{{ $di < $dots ? 'background:' . $dotColors[$di] : '' }}"></span>
                                                @endfor
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
            @empty
                <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted);">Belum ada data
                    client.</div>
            @endforelse
        </div>

        <!-- FULL TABBED CLIENT MODAL -->
        <div class="modal-overlay" id="clientModal" onclick="if(event.target===this) closeModal('clientModal')">
            <div class="modal-box">
                <div class="m-head">
                    <div class="m-head-left">
                        <div class="c-ava" id="mLogoBox">??</div>
                        <div>
                            <h3 id="cmTitle">New Client</h3>
                            <div id="cmSub" style="font-size:0.72rem;color:var(--text-muted);"></div>
                        </div>
                    </div>
                    <button type="button" onclick="closeModal('clientModal')"
                        style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>

                <div class="m-tabs" id="modalTabs">
                    <button type="button" class="m-tab active" onclick="switchTab('info', this)"><i
                        class="fa-solid fa-user"></i> Profile</button>
                    <button type="button" class="m-tab" onclick="switchTab('services', this)"><i
                        class="fa-solid fa-layer-group"></i> Services</button>
                    <button type="button" class="m-tab" id="tabBtnLegal" onclick="switchTab('legal', this)"><i
                        class="fa-solid fa-file-contract"></i> Dokumen</button>
                    <button type="button" class="m-tab" id="tabBtnMeetings" onclick="switchTab('meetings', this)"><i
                        class="fa-solid fa-calendar-check"></i> Meetings</button>
                    @if($isSuper)
                        <button type="button" class="m-tab" id="tabBtnInvoices" onclick="switchTab('invoices', this)"><i
                            class="fa-solid fa-file-invoice"></i> Invoices</button>
                        <button type="button" class="m-tab" id="tabBtnHistory" onclick="switchTab('history', this)"><i
                            class="fa-solid fa-clock-rotate-left"></i> History</button>
                    @endif
                </div>

                <div class="m-body">
                    <form method="POST" id="clientForm" action="{{ route('clients.store') }}"
                        enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="_method" id="cmMethod" value="POST">

                        <!-- TAB PROFILE -->
                        <div id="tab_info" class="tab-pane active">
                            <div class="f-grid">
                                @if(!empty($prospectOpts))
                                    <div class="f-grp full" id="tarikProspekWrap">
                                        <label><i class="fa-solid fa-link"></i> Tarik Data dari Prospek (Status:
                                            Deal)</label>
                                        <select id="f_tarik_prospek" class="f-inp" onchange="tarikProspek(this.value)">
                                            <option value="">-- Pilih Prospek (Opsional) --</option>
                                            @foreach($prospectOpts as $p)
                                                <option value="{{ $p->id }}">{{ $p->company_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="f-grp"><label>Client ID</label><input type="text" id="cm_id" class="f-inp"
                                    readonly value="{{ $autoId }}"></div>
                                <div class="f-grp"><label>Status Klien</label>
                                    <select name="status" id="cm_status" class="f-inp">
                                        <option value="Active">Active</option>
                                        <option value="Inactive">Inactive</option>
                                        <option value="Suspended">Suspended</option>
                                        <option value="Expired">Expired</option>
                                    </select>
                                </div>
                                <div class="f-grp full"><label>Company Name *</label><input type="text"
                                    name="company_name" id="cm_company" class="f-inp" required></div>
                                <div class="f-grp"><label>Sector / Industri</label><input type="text" name="sector"
                                    id="cm_sector" class="f-inp"></div>
                                <div class="f-grp"><label>City</label><input type="text" name="city" id="cm_city"
                                    class="f-inp">
                                </div>
                                <div class="f-grp full"><label>Address</label><input type="text" name="address"
                                    id="cm_address" class="f-inp"></div>
                                <div class="f-grp"><label>PIC Name</label><input type="text" name="pic_name" id="cm_pic"
                                    class="f-inp">
                                </div>
                                <div class="f-grp"><label>PIC Position</label><input type="text" name="pic_position"
                                    id="cm_pos" class="f-inp"></div>
                                <div class="f-grp full"><label><i class="fa-solid fa-user-tie"></i> PIC Internal (Dari
                                    Teams)</label>
                                    <select name="pic_team" id="cm_pic_team" class="f-inp">
                                        <option value="">-- Pilih PIC Tim --</option>
                                        @foreach($teams as $tm)
                                            <option value="{{ $tm->name }}">
                                                {{ $tm->name }}{{ $tm->position ? ' (' . $tm->position . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="f-grp"><label>WhatsApp</label><input type="text" name="whatsapp" id="cm_wa"
                                    class="f-inp">
                                </div>
                                <div class="f-grp"><label>Phone</label><input type="text" name="phone" id="cm_phone"
                                    class="f-inp">
                                </div>
                                <div class="f-grp"><label>Email</label><input type="email" name="email" id="cm_email"
                                    class="f-inp">
                                </div>
                                <div class="f-grp" id="logoInputWrap"><label>Logo Perusahaan</label><input type="file"
                                    name="logo" class="f-inp" accept="image/*"></div>
                                <div class="f-grp full"><label>Ringkasan Layanan / Kontrak</label><input type="text"
                                    name="contract_type" id="cm_ctype" class="f-inp"
                                    placeholder="Otomatis terisi dari Services atau isi manual..."></div>
                                <div class="f-grp"><label>Mulai Kontrak</label><input type="date" name="contract_start"
                                    id="cm_start" class="f-inp"></div>
                                <div class="f-grp"><label>Akhir Kontrak</label><input type="date" name="contract_end"
                                    id="cm_end" class="f-inp"></div>
                            </div>
                        </div>

                        <!-- TAB SERVICES -->
                        <div id="tab_services" class="tab-pane">
                            <div
                                style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                                <div class="sec-title" style="margin:0;border:none;">SERVICE LIFECYCLE</div>
                                <button type="button" id="btnAddSvc" class="btn-prim"
                                    style="padding:7px 14px;font-size:0.74rem;" onclick="addServiceRow()"><i
                                        class="fa-solid fa-plus"></i> Tambah Layanan</button>
                            </div>
                            <div id="servicesViewContainer"></div>
                            <div id="servicesEditContainer">
                                <div id="serviceRows"></div>
                            </div>
                        </div>

                        <!-- Vault & Resources dipindahkan ke masing-masing Service Tracker -->

                        <!-- TAB LEGAL DOCS -->
                        <div id="tab_legal" class="tab-pane">
                            <div
                                style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                                <div class="sec-title" style="margin:0;border:none;">DOKUMEN LEGAL</div>
                                <button type="button" class="btn-prim" style="padding:7px 14px;font-size:0.74rem;"
                                    onclick="toggleAddDocForm()"><i class="fa-solid fa-plus"></i> Tambah
                                    Dokumen</button>
                            </div>
                            <div id="addDocForm"
                                style="display:none;background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:14px;margin-bottom:12px;">
                                <div class="f-grid">
                                    <div class="f-grp"><label>Tipe</label>
                                        <select id="ad_type" class="f-inp">
                                            <option value="MoU">MoU / Kontrak</option>
                                            <option value="Proposal">Proposal</option>
                                            <option value="Invoice">Invoice</option>
                                            <option value="Addendum">Addendum</option>
                                            <option value="Kwitansi">Kwitansi</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="f-grp"><label>Nama / Keterangan</label><input type="text" id="ad_name"
                                        class="f-inp" placeholder="Contoh: MoU 2026"></div>
                                    <div class="f-grp"><label>Upload File (PDF/DOC/IMG/ZIP)</label><input type="file"
                                        id="ad_file" class="f-inp"></div>
                                    <div class="f-grp"><label>Atau Link Dokumen</label><input type="text" id="ad_link"
                                        class="f-inp" placeholder="https://drive.google.com/..."></div>
                                </div>
                                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:10px;">
                                    <button type="button" class="c-btn" style="flex:0 0 auto;padding:7px 14px;"
                                        onclick="toggleAddDocForm()">Batal</button>
                                    <button type="button" class="btn-prim" style="padding:7px 14px;font-size:0.76rem;"
                                        onclick="submitAddDoc()">Simpan Dokumen</button>
                                </div>
                            </div>
                            <div id="legalDocsList"></div>
                        </div>

                        <!-- TAB MEETINGS -->
                        <div id="tab_meetings" class="tab-pane">
                            <div class="sec-title" style="margin-top:0;">RIWAYAT MEETING</div>
                            <div id="meetingsList"></div>
                        </div>

                        @if($isSuper)
                            <!-- TAB INVOICES -->
                            <div id="tab_invoices" class="tab-pane">
                                <div class="sec-title" style="margin-top:0;">DAFTAR INVOICE</div>
                                <div id="pInvoicesList"></div>
                            </div>

                            <!-- TAB HISTORY -->
                            <div id="tab_history" class="tab-pane">
                                <div class="f-grid" style="margin-bottom:14px;">
                                    <div
                                        style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:14px;">
                                        <div
                                            style="font-size:0.68rem;font-weight:800;color:var(--text-muted);text-transform:uppercase;">
                                            Total Semua Pembayaran</div>
                                        <div id="sumTotalAll"
                                            style="font-size:1.25rem;font-weight:900;color:var(--text);margin-top:4px;">Rp
                                            0</div>
                                    </div>
                                    <div
                                        style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:14px;">
                                        <div
                                            style="font-size:0.68rem;font-weight:800;color:var(--text-muted);text-transform:uppercase;">
                                            Dalam Periode Kontrak</div>
                                        <div id="sumPeriod"
                                            style="font-size:1.25rem;font-weight:900;color:var(--text);margin-top:4px;">Rp
                                            0</div>
                                    </div>
                                </div>
                                <div class="sec-title">BREAKDOWN PER LAYANAN</div>
                                <div id="breakdownList" style="margin-bottom:14px;"></div>
                                <div class="sec-title">RIWAYAT TRANSAKSI</div>
                                <div id="historyList"></div>
                            </div>
                        @endif

                        <div id="btnContainer"
                            style="margin-top:18px;padding-top:14px;border-top:1px solid var(--divider);display:flex;gap:10px;">
                            <button type="submit" class="btn-prim" style="flex:1;justify-content:center;"><i
                                class="fa-solid fa-floppy-disk"></i> Simpan Client</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL ALL SERVICE TRACKERS OVERVIEW -->
        <div class="modal-overlay" id="allTrackersModal"
            onclick="if(event.target===this) closeModal('allTrackersModal')">
            <div class="modal-box" style="max-width:780px;">
                <div class="m-head">
                    <div class="m-title-wrap">
                        <div class="m-logo" style="background:rgba(184,248,59,0.14);color:var(--lime-solid);"><i
                            class="fa-solid fa-list-check"></i></div>
                        <div>
                            <div style="font-size:1rem;font-weight:800;color:var(--text);">Service Tracker</div>
                            <div style="font-size:0.72rem;color:var(--text-muted);">Pantau progres pengerjaan SEO, Web
                                Dev &amp; layanan klien</div>
                        </div>
                    </div>
                    <button type="button" onclick="closeModal('allTrackersModal')"
                        style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
                </div>
                <div class="m-body" style="padding:14px 18px;">
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;align-items:center;">
                        <input type="text" id="atSearch" class="f-inp" placeholder="Cari klien atau layanan..."
                            style="flex:1;min-width:160px;" oninput="renderAllTrackers()">
                        <div style="display:flex;gap:5px;overflow-x:auto;scrollbar-width:none;" id="atFilterPills">
                            @foreach(['all' => 'Semua', 'seo' => 'SEO', 'web' => 'Web', 'social' => 'Sosmed/Content'] as $ak =>
                                $al)
                                    <button type="button" class="m-tab {{ $ak === 'all' ? 'active' : '' }}"
                                        style="padding:6px 12px;font-size:0.72rem;"
                                        onclick="setAtFilter('{{ $ak }}', this)">{{ $al }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div id="allTrackersList" style="display:flex;flex-direction:column;gap:8px;">
                        <div style="text-align:center;padding:28px;color:var(--text-muted);font-size:0.82rem;">Memuat
                            tracker...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL SERVICE TRACKER DETAIL (SEO / WEB / SOSMED) -->
        <div class="modal-overlay" id="serviceTrackerModal" style="z-index:10020;"
            onclick="if(event.target===this) closeModal('serviceTrackerModal')">
            <div class="modal-box" style="max-width:860px;">
                <div class="m-head" style="gap:8px;">
                    <div class="m-title-wrap" style="min-width:0;flex:1;">
                        <div class="m-logo" style="background:rgba(184,248,59,0.14);color:var(--lime-solid);"><i
                            class="fa-solid fa-chart-simple"></i></div>
                        <div style="min-width:0;">
                            <div id="stTitle"
                                style="font-size:0.98rem;font-weight:800;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Service
                                Tracker</div>
                            <div id="stSub"
                                style="font-size:0.72rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Memuat...</div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                        <a id="stReportBtn" href="#" target="_blank" class="c-btn"
                            style="padding:6px 11px;font-size:0.72rem;text-decoration:none;"><i
                                class="fa-solid fa-file-arrow-down"></i> <span class="hide-xs">Report</span></a>
                        <button type="button" onclick="closeModal('serviceTrackerModal')"
                            style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;line-height:1;">&times;</button>
                    </div>
                </div>
                <div
                    style="padding:8px 18px;border-bottom:1px solid var(--divider);display:flex;align-items:center;gap:10px;background:var(--pill-bg);">
                    <div style="flex:1;height:7px;background:var(--card-border);border-radius:999px;overflow:hidden;">
                        <div id="stProgBar"
                            style="height:100%;width:0%;background:var(--lime-solid);border-radius:999px;transition:width 0.25s ease;"></div>
                    </div>
                    <span id="stProgLbl"
                        style="font-size:0.74rem;font-weight:800;color:var(--lime-solid);min-width:42px;text-align:right;">0%</span>
                </div>
                <div class="m-body" id="stBody" style="padding:14px 18px;">
                    <div style="text-align:center;padding:30px;color:var(--text-muted);font-size:0.82rem;">Memuat data
                        tracker...</div>
                </div>
                <div
                    style="padding:12px 18px;border-top:1px solid var(--divider);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                    <span id="stMetaInfo" style="font-size:0.7rem;color:var(--text-muted);"></span>
                    <button type="button" id="stSaveBtn" class="btn-prim" style="padding:9px 18px;font-size:0.78rem;"
                        onclick="saveServiceTracker()">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Progress
                    </button>
                </div>
            </div>
        </div>
    @endsection

    @push('scripts')
        <script>
            const prosData = @json($prospectOpts);
            const csrfToken = '{{ csrf_token() }}';
            let currentClientId = null;

            function closeModal(id) { document.getElementById(id).classList.remove('active'); }

            function switchTab(name, btn) {
                document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
                document.querySelectorAll('.m-tab').forEach(b => b.classList.remove('active'));
                const pane = document.getElementById('tab_' + name);
                if (pane) pane.classList.add('active');
                if (btn) btn.classList.add('active');
            }

            function tarikProspek(id) {
                const p = prosData.find(x => String(x.id) === String(id));
                if (!p) return;
                document.getElementById('cm_company').value = p.company_name || '';
                document.getElementById('cm_pic').value = p.pic || '';
                document.getElementById('cm_pos').value = p.jabatan || '';
                document.getElementById('cm_wa').value = p.wa || '';
                document.getElementById('cm_city').value = p.alamat || '';
                const _cmWeb = document.getElementById('cm_web'); if (_cmWeb) _cmWeb.value = p.domain || '';
            }

            function escapeHtmlAttr(str) {
                return String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }

            function syncSeoKeywords(row) {
                if (!row) return;
                const typeSel = row.querySelector('select[name="svc_type[]"]');
                const hidden = row.querySelector('.svc-kw-hidden');
                const isSeo = typeSel && typeSel.value === 'SEO';

                if (isSeo) {
                    const inputs = Array.from(row.querySelectorAll('.seo-kw-inp'));
                    const vals = inputs.map(i => i.value.trim()).filter(Boolean);
                    if (hidden) hidden.value = vals.join(', ');
                    const badge = row.querySelector('.seo-kw-count');
                    if (badge) badge.textContent = vals.length + ' Keyword';
                    row.querySelectorAll('.seo-kw-num').forEach((el, idx) => { el.textContent = idx + 1; });
                } else {
                    const inp = row.querySelector('.nonseo-kw-inp');
                    if (hidden) hidden.value = inp ? inp.value.trim() : '';
                }
            }

            function addSeoKeywordInput(box, val = '', focusNew = false) {
                if (!box) return;
                const list = box.querySelector('.seo-kw-list');
                const item = document.createElement('div');
                item.className = 'seo-kw-item';
                item.style.cssText = 'display:flex;align-items:center;gap:6px;';
                item.innerHTML = `
                <span class="seo-kw-num" style="min-width:24px;height:24px;border-radius:999px;background:var(--pill-bg);border:1px solid var(--card-border);color:var(--text-muted);font-size:0.68rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
                <input type="text" class="f-inp seo-kw-inp" value="${escapeHtmlAttr(val)}" placeholder="Masukkan 1 keyword..." style="flex:1;min-width:0;" oninput="syncSeoKeywords(this.closest('.svc-row'))" onkeydown="if(event.key==='Enter'){event.preventDefault();addSeoKeywordInput(this.closest('.seo-kw-box'), '', true);}">
                <button type="button" class="c-btn del" style="padding:7px 10px;flex-shrink:0;" onclick="removeSeoKeywordRow(this)" title="Hapus Keyword">&times;</button>
            `;
                list.appendChild(item);
                const row = box.closest('.svc-row');
                syncSeoKeywords(row);
                if (focusNew) item.querySelector('.seo-kw-inp')?.focus();
            }

            function removeSeoKeywordRow(btn) {
                const box = btn.closest('.seo-kw-box');
                const row = btn.closest('.svc-row');
                const list = box?.querySelector('.seo-kw-list');
                btn.closest('.seo-kw-item')?.remove();
                if (list && list.children.length === 0) {
                    addSeoKeywordInput(box, '', false);
                } else {
                    syncSeoKeywords(row);
                }
            }

            function toggleServiceKeywordMode(sel) {
                const row = sel.closest('.svc-row');
                if (!row) return;
                const isSeo = sel.value === 'SEO';
                const seoBox = row.querySelector('.seo-kw-box');
                const nonSeoBox = row.querySelector('.nonseo-kw-box');
                if (seoBox) seoBox.style.display = isSeo ? 'block' : 'none';
                if (nonSeoBox) nonSeoBox.style.display = isSeo ? 'none' : 'block';
                syncSeoKeywords(row);
            }

            function addServiceRow(svc = {}) {
                const row = document.createElement('div');
                row.className = 'svc-row';
                const types = ['Web Development', 'Apps Development', 'SEO', 'Social Media', 'Ads / Performance', 'Design & Branding', 'Maintenance', 'Other'];
                const curType = svc.type || 'SEO';
                const rawKw = String(svc.keywords || svc.notes || '');
                const isSeo = curType === 'SEO';
                row.innerHTML = `
            <input type="hidden" name="svc_id[]" value="${escapeHtmlAttr(svc.id || '')}">
            <div class="f-grp"><label>Layanan</label>
                <select name="svc_type[]" class="f-inp" onchange="toggleServiceKeywordMode(this)">
                    ${types.map(t => `<option value="${t}" ${t === curType ? 'selected' : ''}>${t}</option>`).join('')}
                    ${!types.includes(curType) && curType ? `<option value="${curType}" selected>${curType}</option>` : ''}
                </select>
            </div>
            <div class="f-grp"><label>Status</label>
                <select name="svc_status[]" class="f-inp">
                    <option value="Active" ${(svc.status || 'Active') === 'Active' ? 'selected' : ''}>Active</option>
                    <option value="Inactive" ${svc.status === 'Inactive' ? 'selected' : ''}>Inactive</option>
                </select>
            </div>
            <div class="f-grp"><label>Nilai (Rp)</label><input type="text" name="svc_price[]" class="f-inp" value="${escapeHtmlAttr(svc.price || '')}" placeholder="5.000.000"></div>
            <div class="f-grp"><label>Mulai</label><input type="date" name="svc_start[]" class="f-inp" value="${escapeHtmlAttr(svc.start || '')}"></div>
            <div class="f-grp"><label>Selesai</label><input type="date" name="svc_end[]" class="f-inp" value="${escapeHtmlAttr(svc.end || '')}"></div>
            <div class="f-grp" style="justify-content:flex-end;"><label>&nbsp;</label><button type="button" class="c-btn del" style="width:100%;" onclick="this.closest('.svc-row').remove()"><i class="fa-solid fa-trash"></i> Hapus</button></div>
            <div class="f-grp full">
                <input type="hidden" name="svc_keywords[]" class="svc-kw-hidden" value="${escapeHtmlAttr(rawKw)}">
                <div class="seo-kw-box" style="display:${isSeo ? 'block' : 'none'};">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <label style="margin:0;">Keywords SEO</label>
                            <span class="seo-kw-count" style="padding:2px 9px;border-radius:999px;background:rgba(184,248,59,0.16);color:var(--lime-solid);font-size:0.68rem;font-weight:800;">0 Keyword</span>
                        </div>
                        <button type="button" class="c-btn" style="padding:5px 11px;font-size:0.72rem;" onclick="addSeoKeywordInput(this.closest('.seo-kw-box'), '', true)">
                            <i class="fa-solid fa-plus"></i> Tambah Keyword
                        </button>
                    </div>
                    <div class="seo-kw-list" style="display:flex;flex-direction:column;gap:6px;"></div>
                </div>
                <div class="nonseo-kw-box" style="display:${isSeo ? 'none' : 'block'};">
                    <label>Target / Deliverables / Catatan</label>
                    <input type="text" class="f-inp nonseo-kw-inp" value="${escapeHtmlAttr(rawKw)}" placeholder="Target / deliverables / catatan..." oninput="syncSeoKeywords(this.closest('.svc-row'))">
                </div>
            </div>
        `;
                document.getElementById('serviceRows').appendChild(row);
                const seoBox = row.querySelector('.seo-kw-box');
                const kwParts = rawKw.split(/[\n,]+/).map(s => s.trim()).filter(Boolean);
                if (kwParts.length) {
                    kwParts.forEach(k => addSeoKeywordInput(seoBox, k, false));
                } else {
                    addSeoKeywordInput(seoBox, '', false);
                }
                syncSeoKeywords(row);
            }

            function setFormReadonly(readonly) {
                document.querySelectorAll('#clientForm input:not([type="hidden"]), #clientForm select, #clientForm textarea').forEach(el => {
                    if (el.id === 'ad_type' || el.id === 'ad_name' || el.id === 'ad_file' || el.id === 'ad_link') return;
                    el.disabled = readonly;
                });
                document.getElementById('btnContainer').style.display = readonly ? 'none' : 'flex';
                document.getElementById('btnAddSvc').style.display = readonly ? 'none' : 'inline-flex';
                document.getElementById('servicesEditContainer').style.display = readonly ? 'none' : 'block';
                document.getElementById('servicesViewContainer').style.display = readonly ? 'block' : 'none';
                document.getElementById('logoInputWrap').style.display = readonly ? 'none' : 'flex';
            }

            function openClientModal(mode = 'add', id = null) {
                const form = document.getElementById('clientForm');
                form.reset();
                document.getElementById('serviceRows').innerHTML = '';
                document.getElementById('servicesViewContainer').innerHTML = '';
                switchTab('info', document.querySelector('.m-tab'));

                if (mode === 'add') {
                    currentClientId = null;
                    document.getElementById('cmTitle').textContent = 'Tambah Client Baru';
                    document.getElementById('cmSub').textContent = 'ID #{{ $autoId }}';
                    document.getElementById('cm_id').value = '{{ $autoId }}';
                    document.getElementById('mLogoBox').innerHTML = '??';
                    form.action = "{{ route('clients.store') }}";
                    document.getElementById('cmMethod').value = 'POST';
                    ['tabBtnLegal', 'tabBtnMeetings', 'tabBtnInvoices', 'tabBtnHistory'].forEach(tid => {
                        const el = document.getElementById(tid);
                        if (el) el.style.display = 'none';
                    });
                    const tw = document.getElementById('tarikProspekWrap');
                    if (tw) tw.style.display = 'flex';
                    setFormReadonly(false);
                    addServiceRow();
                    document.getElementById('clientModal').classList.add('active');
                    return;
                }

                currentClientId = id;
                ['tabBtnLegal', 'tabBtnMeetings', 'tabBtnInvoices', 'tabBtnHistory'].forEach(tid => {
                    const el = document.getElementById(tid);
                    if (el) el.style.display = 'inline-flex';
                });
                const tw = document.getElementById('tarikProspekWrap');
                if (tw) tw.style.display = 'none';

                setFormReadonly(mode === 'view');
                document.getElementById('cmTitle').textContent = 'Memuat...';
                document.getElementById('clientModal').classList.add('active');

                fetch('/dashboard/clients/' + id)
                    .then(r => r.json())
                    .then(res => {
                        const d = res.data || {};
                        const v = res.credentials_data || {};
                        const svcs = res.services_data || [];

                        document.getElementById('cmTitle').textContent = (mode === 'edit' ? 'Edit: ' : '') + (d.company_name || '');
                        document.getElementById('cmSub').textContent = '#' + (d.client_id || '') + (d.sector ? ' • ' + d.sector : '');
                        const init = (d.company_name || '??').substring(0, 2).toUpperCase();
                        document.getElementById('mLogoBox').innerHTML = d.logo_path ? `<img src="${d.logo_path}" alt="logo" onerror="this.parentElement.textContent='${init}'">` : init;

                        form.action = '/dashboard/clients/' + d.client_id;
                        document.getElementById('cmMethod').value = 'PUT';

                        const map = {
                            cm_id: d.client_id, cm_status: d.status || 'Active', cm_company: d.company_name,
                            cm_sector: d.sector, cm_city: d.city, cm_address: d.address, cm_pic: d.pic_name,
                            cm_pos: d.pic_position, cm_pic_team: d.pic_team, cm_wa: d.whatsapp, cm_phone: d.phone, cm_email: d.email,
                            cm_ctype: d.contract_type, cm_start: d.contract_start, cm_end: d.contract_end,
                            cm_planner: d.link_planner, cm_design: d.link_design, cm_web: d.link_website,
                            cm_social: d.link_social, cm_drive: d.link_drive, cm_artikel: d.link_artikel,
                            cm_thumbnail: d.link_thumbnail, cm_other: d.link_other,
                            cm_ig: d.cred_instagram, cm_tt: d.cred_tiktok, cm_yt: d.cred_youtube, cm_notes: d.notes,
                            v_domain: v.domain_registrar, v_expiry: v.domain_expiry, v_server: v.server_ip,
                            v_cpanel: v.cpanel_login, v_wp: v.wp_login
                        };
                        Object.entries(map).forEach(([elId, val]) => {
                            const el = document.getElementById(elId);
                            if (el) el.value = val || '';
                        });

                        const trMap = res.trackers_map || {};
                        document.getElementById('serviceRows').innerHTML = '';
                        if (svcs.length) {
                            svcs.forEach(s => addServiceRow(s));
                            const svcIconFor = (t) => {
                                const l = String(t || '').toLowerCase();
                                if (l.includes('seo')) return 'fa-magnifying-glass-chart';
                                if (l.includes('web')) return 'fa-code';
                                if (l.includes('social')) return 'fa-hashtag';
                                if (l.includes('ads')) return 'fa-bullseye';
                                if (l.includes('design') || l.includes('brand')) return 'fa-pen-nib';
                                if (l.includes('content')) return 'fa-clapperboard';
                                return 'fa-layer-group';
                            };
                            document.getElementById('servicesViewContainer').innerHTML = svcs.map((s, sIdx) => {
                                const svcId = s.id || ('svc_' + sIdx);
                                const trPct = Number(trMap[svcId] ?? 0);
                                const kwRaw = String(s.keywords || '').trim();
                                const notesRaw = String(s.notes || '').trim();
                                const combinedRaw = kwRaw || notesRaw;
                                const isSeoSvc = String(s.type || '').toLowerCase().includes('seo');
                                const kwList = (isSeoSvc && combinedRaw) ? combinedRaw.split(/[\n,]+/).map(k => k.trim()).filter(Boolean) : [];
                                const priceStr = s.price ? 'Rp ' + escapeHtmlAttr(s.price) : 'Belum diisi';

                                let remBadge = '';
                                if (s.end) {
                                    const diffDays = Math.ceil((new Date(s.end) - new Date()) / 86400000);
                                    if (!isNaN(diffDays)) {
                                        remBadge = diffDays < 0
                                            ? `<span style="padding:2px 8px;border-radius:999px;background:rgba(248,113,113,0.16);color:#f87171;font-size:0.65rem;font-weight:800;">Expired</span>`
                                            : `<span style="padding:2px 8px;border-radius:999px;background:rgba(184,248,59,0.14);color:var(--lime-solid);font-size:0.65rem;font-weight:800;">Sisa ${diffDays} hari</span>`;
                                    }
                                }

                                const kwDetailHtml = kwList.length
                                    ? `<div style="margin-bottom:8px;">
                                    <div class="ms-kv-lbl" style="margin-bottom:6px;">Keywords SEO (${kwList.length} Keyword)</div>
                                    <div style="display:flex;flex-wrap:wrap;gap:5px;">${kwList.map((k, idx) => `<span style="padding:4px 9px;border-radius:999px;background:var(--card-bg);border:1px solid var(--card-border);font-size:0.72rem;color:var(--text);">${idx + 1}. ${escapeHtmlAttr(k)}</span>`).join('')}</div>
                                   </div>`
                                    : (kwRaw ? `<div class="ms-kv" style="margin-bottom:8px;"><div class="ms-kv-lbl">Target / Deliverables</div><div class="ms-kv-val" style="font-weight:500;">${escapeHtmlAttr(kwRaw)}</div></div>` : '');

                                const notesDetailHtml = (notesRaw && notesRaw !== kwRaw)
                                    ? `<div class="ms-kv" style="margin-bottom:8px;"><div class="ms-kv-lbl">Catatan Layanan</div><div class="ms-kv-val" style="font-weight:500;">${escapeHtmlAttr(notesRaw)}</div></div>`
                                    : '';

                                const emptyDetailHint = (!kwDetailHtml && !notesDetailHtml && !s.price)
                                    ? `<div style="font-size:0.75rem;color:var(--text-muted);margin-bottom:8px;">Belum ada rincian nilai, keyword, atau catatan yang diinputkan untuk layanan ini.</div>`
                                    : '';

                                return `
                        <div class="ms-card ${sIdx === 0 ? 'open' : ''}" onclick="this.classList.toggle('open')">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                                    <i class="fa-solid ${svcIconFor(s.type)}" style="color:var(--lime-solid);font-size:0.86rem;flex-shrink:0;"></i>
                                    <strong style="color:var(--text);font-size:0.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtmlAttr(s.type || '-')}</strong>
                                </div>
                                <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                                    <span style="padding:2px 8px;border-radius:999px;background:rgba(184,248,59,0.14);color:var(--lime-solid);font-size:0.65rem;font-weight:800;">${trPct}%</span>
                                    <span class="st-pill ${s.status === 'Active' ? 'st-active' : 'st-other'}">${escapeHtmlAttr(s.status || 'Active')}</span>
                                    <i class="fa-solid fa-chevron-down ms-chev"></i>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:6px;font-size:0.75rem;color:var(--text-muted);">
                                <span><i class="fa-regular fa-calendar" style="margin-right:4px;"></i>${escapeHtmlAttr(s.start || '-')} s/d ${escapeHtmlAttr(s.end || '-')}</span>
                                ${remBadge}
                                ${s.price ? `<span style="padding:2px 8px;border-radius:999px;background:var(--card-bg);border:1px solid var(--card-border);font-size:0.65rem;font-weight:700;color:var(--text);">Rp ${escapeHtmlAttr(s.price)}</span>` : ''}
                                ${kwList.length ? `<span style="padding:2px 8px;border-radius:999px;background:rgba(184,248,59,0.16);color:var(--lime-solid);font-size:0.65rem;font-weight:800;">${kwList.length} Keyword</span>` : ''}
                            </div>
                            <div style="height:5px;background:var(--card-border);border-radius:999px;overflow:hidden;margin-top:8px;">
                                <div style="height:100%;width:${trPct}%;background:var(--lime-solid);border-radius:999px;"></div>
                            </div>
                            <div class="ms-detail-body" onclick="event.stopPropagation()">
                                <div class="ms-detail-grid">
                                    <div class="ms-kv"><div class="ms-kv-lbl">Nilai Layanan</div><div class="ms-kv-val">${priceStr}</div></div>
                                    <div class="ms-kv"><div class="ms-kv-lbl">Periode Kontrak</div><div class="ms-kv-val">${escapeHtmlAttr(s.start || '-')} s/d ${escapeHtmlAttr(s.end || '-')}</div></div>
                                </div>
                                ${kwDetailHtml}
                                ${notesDetailHtml}
                                ${emptyDetailHint}
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <button type="button" class="btn-prim" style="padding:7px 13px;font-size:0.74rem;" onclick="openServiceTracker(currentClientId, '${escapeHtmlAttr(svcId)}')">
                                        <i class="fa-solid fa-list-check"></i> Buka Tracker
                                    </button>
                                    <a href="/dashboard/clients/${encodeURIComponent(d.client_id)}/tracker/${encodeURIComponent(svcId)}/report" target="_blank" class="c-btn" style="padding:7px 12px;font-size:0.74rem;text-decoration:none;flex:0 0 auto;">
                                        <i class="fa-solid fa-file-arrow-down"></i> Report
                                    </a>
                                    <button type="button" class="c-btn" style="padding:7px 12px;font-size:0.74rem;flex:0 0 auto;" onclick="openClientModal('edit', currentClientId); setTimeout(()=>switchTab('services', document.querySelector('.m-tab[onclick*=\\'services\\']')), 120);">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                </div>
                            </div>
                        </div>`;
                            }).join('');
                        } else {
                            addServiceRow();
                            document.getElementById('servicesViewContainer').innerHTML = '<div style="color:var(--text-muted);font-size:0.82rem;">Belum ada rincian layanan.</div>';
                        }

                        if (mode === 'view') {
                            setFormReadonly(true);
                        }

                        renderLegalDocs(res.legal_docs || []);

                        const mt = res.meetings || [];
                        document.getElementById('meetingsList').innerHTML = mt.length
                            ? mt.map(m => `<div class="hist-item"><div><strong>${m.title || 'Meeting'}</strong><div style="font-size:0.72rem;color:var(--text-muted);">${m.meeting_mode || ''} ${m.location || ''}</div></div><span>${m.event_date || ''}</span></div>`).join('')
                            : '<div style="color:var(--text-muted);font-size:0.82rem;">Belum ada riwayat meeting.</div>';

                        const invEl = document.getElementById('pInvoicesList');
                        if (invEl) {
                            const invs = res.invoices || [];
                            invEl.innerHTML = invs.length
                                ? invs.map(i => `<div class="hist-item"><div><strong>${i.inv_no}</strong><div style="font-size:0.72rem;color:var(--text-muted);">${i.service_label || ''} • ${i.inv_date || ''}</div></div><div><strong>Rp ${Number(i.total || 0).toLocaleString('id-ID')}</strong> <span class="c-chip">${i.status}</span></div></div>`).join('')
                                : '<div style="color:var(--text-muted);font-size:0.82rem;">Belum ada invoice.</div>';
                        }
                        const sumAllEl = document.getElementById('sumTotalAll');
                        if (sumAllEl) {
                            sumAllEl.textContent = 'Rp ' + Number(res.total_all || 0).toLocaleString('id-ID');
                            document.getElementById('sumPeriod').textContent = 'Rp ' + Number(res.period_total || 0).toLocaleString('id-ID');
                            const bd = res.breakdown || {};
                            document.getElementById('breakdownList').innerHTML = Object.keys(bd).length
                                ? Object.entries(bd).map(([k, amt]) => `<div class="hist-item"><span>${k}</span><strong>Rp ${Number(amt).toLocaleString('id-ID')}</strong></div>`).join('')
                                : '<div style="color:var(--text-muted);font-size:0.82rem;">-</div>';
                            const hist = res.history || [];
                            document.getElementById('historyList').innerHTML = hist.length
                                ? hist.map(h => `<div class="hist-item"><div><strong>${h.service}</strong> <span style="font-size:0.72rem;color:var(--text-muted);">(${h.desc})</span><div style="font-size:0.72rem;color:var(--text-muted);">${h.date} • ${h.type}</div></div><strong>Rp ${h.amount}</strong></div>`).join('')
                                : '<div style="color:var(--text-muted);font-size:0.82rem;">Belum ada transaksi.</div>';
                        }
                    });
            }

            function renderLegalDocs(docs) {
                const el = document.getElementById('legalDocsList');
                if (!docs.length) {
                    el.innerHTML = '<div style="color:var(--text-muted);font-size:0.82rem;">Belum ada dokumen legal tersimpan.</div>';
                    return;
                }
                el.innerHTML = docs.map(d => {
                    const href = d.file || d.link || '#';
                    return `<div class="doc-item">
                <div><span class="c-chip">${d.type}</span> <strong style="margin-left:6px;font-size:0.84rem;">${d.name}</strong> <span style="font-size:0.72rem;color:var(--text-muted);margin-left:6px;">${d.date || ''}</span></div>
                <div style="display:flex;gap:6px;">
                    <a href="${href}" target="_blank" class="c-btn" style="flex:0 0 auto;padding:6px 12px;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka</a>
                    <button type="button" class="c-btn del" style="flex:0 0 auto;padding:6px 10px;" onclick="deleteLegalDoc('${d.id}')"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>`;
                }).join('');
            }

            function toggleAddDocForm() {
                const f = document.getElementById('addDocForm');
                f.style.display = f.style.display === 'none' ? 'block' : 'none';
            }

            function submitAddDoc() {
                if (!currentClientId) return;
                const fd = new FormData();
                fd.append('_token', csrfToken);
                fd.append('doc_type', document.getElementById('ad_type').value);
                fd.append('doc_name', document.getElementById('ad_name').value);
                fd.append('doc_link', document.getElementById('ad_link').value);
                const fileInput = document.getElementById('ad_file');
                if (fileInput.files.length) fd.append('doc_file', fileInput.files[0]);

                fetch('/dashboard/clients/' + currentClientId + '/legal-docs', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        if (!res.ok) { alert(res.msg || 'Gagal menyimpan dokumen'); return; }
                        toggleAddDocForm();
                        document.getElementById('ad_name').value = '';
                        document.getElementById('ad_link').value = '';
                        document.getElementById('ad_file').value = '';
                        fetch('/dashboard/clients/' + currentClientId).then(r => r.json()).then(d => renderLegalDocs(d.legal_docs || []));
                    });
            }

            function deleteLegalDoc(docId) {
                if (!currentClientId || !confirm('Hapus dokumen ini?')) return;
                fetch('/dashboard/clients/' + currentClientId + '/legal-docs/' + docId, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                }).then(() => fetch('/dashboard/clients/' + currentClientId).then(r => r.json()).then(d => renderLegalDocs(d.legal_docs || [])));
            }

            setTimeout(() => { const t = document.getElementById('toastMsg'); if (t) t.style.display = 'none'; }, 3200);

            // ===== ALL SERVICE TRACKERS OVERVIEW & INTERACTIVE TRACKER =====
            let atRows = [];
            let atFilter = 'all';

            function openAllTrackersModal() {
                document.getElementById('allTrackersModal').classList.add('active');
                document.getElementById('allTrackersList').innerHTML = '<div style="text-align:center;padding:28px;color:var(--text-muted);font-size:0.82rem;">Memuat tracker...</div>';
                fetch(@json(route('clients.trackers.summary')))
                    .then(r => r.json())
                    .then(res => {
                        atRows = res.rows || [];
                        renderAllTrackers();
                    })
                    .catch(() => {
                        document.getElementById('allTrackersList').innerHTML = '<div style="text-align:center;padding:24px;color:var(--neon-red);font-size:0.82rem;">Gagal memuat data tracker.</div>';
                    });
            }

            function setAtFilter(f, btn) {
                atFilter = f;
                document.querySelectorAll('#atFilterPills button').forEach(b => b.classList.remove('active'));
                if (btn) btn.classList.add('active');
                renderAllTrackers();
            }

            function renderAllTrackers() {
                const q = (document.getElementById('atSearch')?.value || '').trim().toLowerCase();
                const list = document.getElementById('allTrackersList');
                const filtered = atRows.filter(r => {
                    const t = String(r.service_type || '').toLowerCase();
                    if (atFilter === 'seo' && !t.includes('seo')) return false;
                    if (atFilter === 'web' && !t.includes('web')) return false;
                    if (atFilter === 'social' && !(t.includes('social') || t.includes('content') || t.includes('sosmed'))) return false;
                    if (q && !(`${r.company_name} ${r.service_type} ${r.pic_team}`.toLowerCase().includes(q))) return false;
                    return true;
                });

                if (!filtered.length) {
                    list.innerHTML = '<div style="text-align:center;padding:28px;color:var(--text-muted);font-size:0.82rem;">Tidak ada layanan ditemukan.</div>';
                    return;
                }

                list.innerHTML = filtered.map(r => `
                <div onclick="openServiceTracker('${escapeHtmlAttr(r.client_id)}', '${escapeHtmlAttr(r.service_id)}')"
                     style="cursor:pointer;background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:12px 14px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <div style="min-width:0;flex:1;">
                        <div style="font-size:0.84rem;font-weight:800;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtmlAttr(r.company_name)}</div>
                        <div style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">${escapeHtmlAttr(r.service_type)} &bull; ${escapeHtmlAttr(r.status)} ${r.pic_team && r.pic_team !== '-' ? '&bull; PIC: ' + escapeHtmlAttr(r.pic_team) : ''}</div>
                        <div style="height:5px;background:var(--card-border);border-radius:999px;overflow:hidden;margin-top:7px;">
                            <div style="height:100%;width:${r.progress_pct}%;background:var(--lime-solid);border-radius:999px;"></div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                        <span style="font-size:0.76rem;font-weight:800;color:var(--lime-solid);">${r.progress_pct}%</span>
                        <i class="fa-solid fa-chevron-right" style="font-size:0.7rem;color:var(--text-muted);"></i>
                    </div>
                </div>
            `).join('');
            }

            let stState = { clientId: null, serviceId: null, mode: 'seo', data: {}, activeMonthIdx: 0 };

            function openServiceTracker(clientId, serviceId) {
                window.location.href = `/dashboard/clients/${encodeURIComponent(clientId)}/tracker/${encodeURIComponent(serviceId)}/page`;
            }

            function updateTrackerProgressUI(pct) {
                document.getElementById('stProgBar').style.width = pct + '%';
                document.getElementById('stProgLbl').textContent = pct + '%';
            }

            function renderServiceTrackerBody() {
                const body = document.getElementById('stBody');
                if (stState.mode === 'seo' || stState.mode === 'social') {
                    const months = stState.data.months || [];
                    if (stState.activeMonthIdx >= months.length) stState.activeMonthIdx = 0;
                    const m = months[stState.activeMonthIdx] || { month: 1, label: 'Bulan 1', target_articles: 4, tasks: [], articles: [], report_url: '', notes: '' };
                    const kws = stState.data.keywords || [];

                    let kwHtml = '';
                    if (stState.mode === 'seo') {
                        kwHtml = `
                    <div style="margin-bottom:14px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                            <div class="sec-title" style="margin:0;border:none;padding:0;">KEYWORDS &amp; RANKING (${kws.length})</div>
                            <button type="button" class="c-btn" style="padding:4px 10px;font-size:0.7rem;flex:0 0 auto;" onclick="addTrackerKeyword()"><i class="fa-solid fa-plus"></i> Keyword</button>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:6px;">
                            ${kws.length ? kws.map((k, ki) => `
                                <div class="st-kw-row" style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:12px;padding:8px 10px;">
                                    <input type="text" class="f-inp" style="padding:6px 9px;font-size:0.75rem;" value="${escapeHtmlAttr(k.keyword || '')}" placeholder="Keyword" oninput="stState.data.keywords[${ki}].keyword=this.value">
                                    <input type="text" class="f-inp" style="padding:6px 8px;font-size:0.72rem;" value="${escapeHtmlAttr(k.start_pos || '')}" placeholder="Awal" oninput="stState.data.keywords[${ki}].start_pos=this.value">
                                    <input type="text" class="f-inp" style="padding:6px 8px;font-size:0.72rem;" value="${escapeHtmlAttr(k.current_pos || '')}" placeholder="Kini" oninput="stState.data.keywords[${ki}].current_pos=this.value">
                                    <select class="f-inp" style="padding:6px 6px;font-size:0.72rem;" onchange="stState.data.keywords[${ki}].status=this.value">
                                        ${['Proses','Naik','Page 1','Stabil'].map(st => `<option value="${st}" ${(k.status||'Proses')===st?'selected':''}>${st}</option>`).join('')}
                                    </select>
                                    <button type="button" class="c-btn del" style="padding:6px 8px;" onclick="stState.data.keywords.splice(${ki},1);renderServiceTrackerBody()">&times;</button>
                                </div>
                            `).join('') : '<div style="font-size:0.76rem;color:var(--text-muted);">Belum ada keyword. Tambah di sini atau di Services.</div>'}
                        </div>
                    </div>`;
                    }

                    const monthPills = months.map((mo, idx) => {
                        const active = idx === stState.activeMonthIdx;
                        const artDone = (mo.articles || []).length;
                        return `<button type="button" class="m-tab ${active ? 'active' : ''}" style="padding:6px 12px;font-size:0.72rem;flex-shrink:0;" onclick="stState.activeMonthIdx=${idx};renderServiceTrackerBody()">${escapeHtmlAttr(mo.label || ('Bulan '+(idx+1)))} ${artDone ? `(${artDone})` : ''}</button>`;
                    }).join('');

                    const artRows = (m.articles || []).map((a, ai) => `
                    <div style="background:var(--card-bg);border:1px solid var(--card-border);border-radius:12px;padding:9px 10px;display:flex;flex-direction:column;gap:6px;">
                        <div style="display:flex;gap:6px;align-items:center;">
                            <input type="text" class="f-inp" style="flex:1;padding:7px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(a.title || '')}" placeholder="Judul Artikel / Konten" oninput="stState.data.months[${stState.activeMonthIdx}].articles[${ai}].title=this.value">
                            <input type="date" class="f-inp" style="width:130px;padding:7px 8px;font-size:0.72rem;" value="${escapeHtmlAttr(a.date || '')}" onchange="stState.data.months[${stState.activeMonthIdx}].articles[${ai}].date=this.value">
                            <button type="button" class="c-btn del" style="padding:6px 9px;" onclick="stState.data.months[${stState.activeMonthIdx}].articles.splice(${ai},1);renderServiceTrackerBody()">&times;</button>
                        </div>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <input type="url" class="f-inp" style="flex:1;padding:7px 10px;font-size:0.74rem;" value="${escapeHtmlAttr(a.url || '')}" placeholder="https://..." oninput="stState.data.months[${stState.activeMonthIdx}].articles[${ai}].url=this.value">
                            <input type="text" class="f-inp" style="width:130px;padding:7px 9px;font-size:0.72rem;" value="${escapeHtmlAttr(a.keyword || '')}" placeholder="Keyword" oninput="stState.data.months[${stState.activeMonthIdx}].articles[${ai}].keyword=this.value">
                            ${a.url ? `<a href="${escapeHtmlAttr(a.url)}" target="_blank" class="c-btn" style="padding:7px 10px;flex:0 0 auto;" title="Buka Link"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>` : ''}
                        </div>
                    </div>
                `).join('');

                    body.innerHTML = `
                    ${kwHtml}
                    <div style="display:flex;align-items:center;gap:6px;overflow-x:auto;scrollbar-width:none;padding-bottom:8px;margin-bottom:10px;border-bottom:1px solid var(--divider);">
                        ${monthPills}
                        <button type="button" class="c-btn" style="padding:6px 11px;font-size:0.71rem;flex-shrink:0;" onclick="addTrackerRenewalMonth()"><i class="fa-solid fa-plus"></i> Renewal</button>
                    </div>
                    <div style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:12px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                            <strong style="font-size:0.88rem;color:var(--text);">${escapeHtmlAttr(m.label || '')}</strong>
                            <div style="display:flex;align-items:center;gap:6px;font-size:0.72rem;color:var(--text-muted);">
                                <span>Target Artikel/Konten:</span>
                                <input type="number" min="0" class="f-inp" style="width:62px;padding:4px 8px;font-size:0.76rem;text-align:center;" value="${Number(m.target_articles ?? 4)}" onchange="stState.data.months[${stState.activeMonthIdx}].target_articles=Number(this.value||0)">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:6px;margin-bottom:12px;">
                            ${(m.tasks || []).map((t, ti) => `
                                <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:10px;background:var(--card-bg);border:1px solid var(--card-border);font-size:0.75rem;cursor:pointer;">
                                    <input type="checkbox" ${t.done ? 'checked' : ''} style="accent-color:#b8f83b;width:15px;height:15px;" onchange="stState.data.months[${stState.activeMonthIdx}].tasks[${ti}].done=this.checked">
                                    <span style="color:var(--text);">${escapeHtmlAttr(t.label || '')}</span>
                                </label>
                            `).join('')}
                        </div>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                            <div class="ms-kv-lbl">Link Artikel / Konten (${(m.articles||[]).length} / ${Number(m.target_articles ?? 4)})</div>
                            <button type="button" class="btn-prim" style="padding:5px 11px;font-size:0.71rem;" onclick="addTrackerArticle()"><i class="fa-solid fa-plus"></i> Tambah Link</button>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:10px;">
                            ${artRows || '<div style="font-size:0.74rem;color:var(--text-muted);padding:6px 0;">Belum ada link artikel/konten di bulan ini.</div>'}
                        </div>
                        <div class="f-grid" style="gap:8px;">
                            <div class="f-grp"><label>Link Report (GSC / Looker)</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(m.report_url || '')}" placeholder="https://..." oninput="stState.data.months[${stState.activeMonthIdx}].report_url=this.value"></div>
                            <div class="f-grp"><label>Catatan Bulan Ini</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(m.notes || '')}" placeholder="Highlight progres..." oninput="stState.data.months[${stState.activeMonthIdx}].notes=this.value"></div>
                        </div>
                    </div>
                `;
                } else {
                    const meta = stState.data.meta || {};
                    const groups = stState.data.groups || [];
                    const metaHtml = stState.mode === 'web'
                        ? `<div class="f-grid" style="gap:8px;margin-bottom:12px;">
                        <div class="f-grp"><label>URL Live Website</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(meta.live_url || '')}" placeholder="https://..." oninput="stState.data.meta.live_url=this.value"></div>
                        <div class="f-grp"><label>GA4 Measurement ID</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(meta.ga4_id || '')}" placeholder="G-XXXXXXXXXX" oninput="stState.data.meta.ga4_id=this.value"></div>
                        <div class="f-grp"><label>GTM Container ID</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(meta.gtm_id || '')}" placeholder="GTM-XXXXXXX" oninput="stState.data.meta.gtm_id=this.value"></div>
                        <div class="f-grp"><label>Catatan Teknis</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(meta.notes || '')}" placeholder="Catatan..." oninput="stState.data.meta.notes=this.value"></div>
                       </div>`
                        : `<div class="f-grp" style="margin-bottom:12px;"><label>Catatan / Link</label><input type="text" class="f-inp" style="padding:8px 10px;font-size:0.76rem;" value="${escapeHtmlAttr(meta.notes || '')}" oninput="stState.data.meta.notes=this.value"></div>`;

                    body.innerHTML = metaHtml + groups.map((g, gi) => {
                        const doneCnt = (g.items || []).filter(i => i.done).length;
                        const totCnt = (g.items || []).length;
                        return `
                    <div style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:12px;margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
                            <strong style="font-size:0.84rem;color:var(--text);">${escapeHtmlAttr(g.title || 'Checklist')}</strong>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span style="font-size:0.7rem;font-weight:800;color:var(--lime-solid);">${doneCnt}/${totCnt}</span>
                                <button type="button" class="c-btn" style="padding:4px 9px;font-size:0.68rem;flex:0 0 auto;" onclick="addChecklistGroupItem(${gi})"><i class="fa-solid fa-plus"></i> Item</button>
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:6px;">
                            ${(g.items || []).map((it, ii) => `
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:8px 10px;border-radius:10px;background:var(--card-bg);border:1px solid var(--card-border);">
                                    <label style="display:flex;align-items:center;gap:8px;font-size:0.75rem;color:var(--text);cursor:pointer;flex:1;min-width:0;">
                                        <input type="checkbox" ${it.done ? 'checked' : ''} style="accent-color:#b8f83b;width:15px;height:15px;flex-shrink:0;" onchange="stState.data.groups[${gi}].items[${ii}].done=this.checked;renderServiceTrackerBody()">
                                        <span style="${it.done ? 'text-decoration:line-through;opacity:0.7;' : ''}">${escapeHtmlAttr(it.label || '')}</span>
                                    </label>
                                    <button type="button" onclick="stState.data.groups[${gi}].items.splice(${ii},1);renderServiceTrackerBody()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.85rem;">&times;</button>
                                </div>
                            `).join('')}
                        </div>
                    </div>`;
                    }).join('');
                }
            }

            function addTrackerKeyword() {
                if (!stState.data.keywords) stState.data.keywords = [];
                stState.data.keywords.push({ keyword: '', start_pos: '', current_pos: '', target_pos: 'Page 1', status: 'Proses' });
                renderServiceTrackerBody();
            }
            function addTrackerArticle() {
                const m = stState.data.months[stState.activeMonthIdx];
                if (!m.articles) m.articles = [];
                m.articles.push({ title: '', url: '', keyword: '', date: new Date().toISOString().slice(0,10) });
                renderServiceTrackerBody();
            }
            function addTrackerRenewalMonth() {
                const nextNum = (stState.data.months || []).length + 1;
                const tplTasks = (stState.data.months?.[0]?.tasks || []).map(t => ({ label: t.label, done: false }));
                stState.data.months.push({
                    month: nextNum,
                    label: 'Bulan ' + nextNum + (nextNum > 12 ? ' (Renewal)' : ''),
                    target_articles: stState.mode === 'social' ? 12 : 4,
                    tasks: tplTasks,
                    articles: [],
                    report_url: '',
                    notes: ''
                });
                stState.activeMonthIdx = stState.data.months.length - 1;
                renderServiceTrackerBody();
            }
            function addChecklistGroupItem(gi) {
                const lbl = prompt('Nama item / halaman baru:');
                if (!lbl || !lbl.trim()) return;
                stState.data.groups[gi].items.push({ label: lbl.trim(), done: false });
                renderServiceTrackerBody();
            }
            function saveServiceTracker() {
                const btn = document.getElementById('stSaveBtn');
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
                fetch(`/dashboard/clients/${encodeURIComponent(stState.clientId)}/tracker/${encodeURIComponent(stState.serviceId)}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ tracker_data: stState.data })
                })
                    .then(r => r.json())
                    .then(res => {
                        if (res.ok) {
                            updateTrackerProgressUI(res.progress_pct || 0);
                            document.getElementById('stMetaInfo').textContent = 'Tersimpan barusan oleh ' + (res.updated_by || 'Tim');
                            if (currentClientId === stState.clientId) {
                                openClientModal('view', currentClientId);
                            }
                            if (document.getElementById('allTrackersModal').classList.contains('active')) {
                                openAllTrackersModal();
                            }
                        }
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Simpan Progress';
                    });
            }
        </script>
    @endpush