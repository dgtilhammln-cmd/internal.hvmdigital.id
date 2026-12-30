@extends('layouts.app')

@section('title', ($data->company_name ?? 'Client Detail') . ' | HVM Digital')

@push('styles')
    <style>
        .cd-crumb {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
            font-size: 0.76rem;
            color: var(--text-muted);
        }

        .cd-crumb a {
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

        .cd-crumb a:hover {
            border-color: var(--lime-solid);
        }

        .cd-hero {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 22px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 16px;
            min-width: 0;
            max-width: 100%;
        }

        .cd-hero-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1;
        }

        .cd-logo {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text);
            overflow: hidden;
            flex-shrink: 0;
        }

        .cd-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cd-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text);
            line-height: 1.2;
            word-break: break-word;
        }

        .cd-sub {
            font-size: 0.76rem;
            color: var(--text-muted);
            margin-top: 4px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .cd-acts {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .cd-btn {
            display: inline-flex;
            align-items: center;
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
        }

        .cd-btn:hover {
            border-color: var(--lime-solid);
        }

        .cd-btn.prim {
            background: var(--lime-solid);
            color: var(--lime-ink);
            border-color: transparent;
            font-weight: 800;
        }

        .cd-tabs {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            scrollbar-width: none;
            padding: 4px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            margin-bottom: 16px;
        }

        .cd-tabs::-webkit-scrollbar {
            display: none;
        }

        .cd-tab {
            padding: 8px 14px;
            border-radius: 12px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.15s;
        }

        .cd-tab.active {
            background: var(--lime-solid);
            color: var(--lime-ink);
            font-weight: 800;
        }

        .cd-pane {
            display: none;
        }

        .cd-pane.active {
            display: block;
        }

        .cd-svc-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            min-width: 0;
            max-width: 100%;
        }

        .cd-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 18px;
            box-shadow: var(--card-shadow);
            min-width: 0;
            max-width: 100%;
        }

        .cd-svc-card {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 16px 18px;
            transition: border-color 0.18s;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
        }

        .cd-svc-card:hover {
            border-color: var(--card-border-h);
        }

        .svc-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .svc-head-l {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
        }

        .svc-ico {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            color: var(--text-muted);
            flex-shrink: 0;
        }

        .svc-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .svc-head-r {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .svc-pct {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--text);
            font-variant-numeric: tabular-nums;
        }

        .svc-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
        }

        .svc-dot.on {
            background: #22c55e;
        }

        .svc-dot.off {
            background: var(--text-dim);
        }

        .svc-prog {
            height: 3px;
            background: var(--divider);
            border-radius: 999px;
            overflow: hidden;
        }

        .svc-prog-fill {
            height: 100%;
            background: var(--lime-solid);
            border-radius: 999px;
        }

        .svc-meta-line {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 12px;
            font-size: 0.74rem;
            color: var(--text-muted);
        }

        .svc-meta-line span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .svc-kw-row {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }

        .svc-kw-chip {
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            font-size: 0.68rem;
            color: var(--text-soft);
        }

        .svc-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: auto;
            padding-top: 8px;
            border-top: 1px solid var(--divider);
        }

        .svc-acts {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .svc-link-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid var(--card-border);
            background: var(--pill-bg);
            color: var(--text);
            font-size: 0.73rem;
            font-weight: 700;
            text-decoration: none;
            transition: 0.15s;
        }

        .svc-link-btn:hover {
            border-color: var(--lime-solid);
        }

        .svc-link-btn.main {
            background: var(--text);
            color: var(--bg);
            border-color: transparent;
        }

        .cd-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 800;
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
        }

        .cd-pill.lime {
            background: rgba(161, 255, 90, 0.16);
            border-color: rgba(161, 255, 90, 0.35);
            color: #a1ff5a;
        }

        html[data-theme="light"] .cd-pill.lime {
            background: #ecfccb;
            border-color: #bef264;
            color: #365314;
        }

        .cd-pill.red {
            background: rgba(248, 113, 113, 0.15);
            border-color: rgba(248, 113, 113, 0.35);
            color: #f87171;
        }

        html[data-theme="light"] .cd-pill.red {
            background: #fee2e2;
            border-color: #fecaca;
            color: #991b1b;
        }

        .cd-kv-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            min-width: 0;
        }

        .cd-kv-grid.cols-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .cd-kv {
            background: var(--pill-bg);
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 11px 13px;
            min-width: 0;
            transition: border-color 0.16s;
            position: relative;
        }

        .cd-kv:hover {
            border-color: var(--lime-solid);
        }

        .cd-kv-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .cd-kv-lbl {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.4px;
        }

        .cd-kv-ico {
            width: 13px;
            height: 13px;
            color: var(--lime-solid);
            flex-shrink: 0;
            opacity: 0.9;
        }

        html[data-theme="light"] .cd-kv-ico {
            color: #475569;
        }

        .cd-kv-copy {
            font-size: 0.62rem;
            color: var(--text-muted);
            opacity: 0;
            transition: opacity 0.15s;
            cursor: pointer;
        }

        .cd-kv:hover .cd-kv-copy {
            opacity: 1;
        }

        .cd-kv-val {
            font-size: 0.76rem;
            font-weight: 500;
            color: var(--text);
            margin-top: 5px;
            line-height: 1.45;
            word-break: break-word;
        }

        .cd-kv-link {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-all;
            font-size: 0.74rem;
            font-weight: 500;
            color: var(--lime-solid);
            text-decoration: none;
        }

        html[data-theme="light"] .cd-kv-link {
            color: #0f172a;
        }

        .cd-kv-link:hover {
            text-decoration: underline;
        }

        /* In-Page Inline Edit Mode (No Popup) */
        .cd-edit-only {
            display: none;
        }

        #cdPageWrap.is-editing .cd-edit-only {
            display: block;
        }

        #cdPageWrap.is-editing .cd-edit-flex {
            display: flex;
        }

        #cdPageWrap.is-editing .cd-view-only {
            display: none !important;
        }

        .cd-edit-banner {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding: 10px 14px;
            border-radius: 14px;
            background: rgba(161, 255, 90, 0.1);
            border: 1px solid rgba(161, 255, 90, 0.35);
            color: var(--text);
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 12px;
        }

        #cdPageWrap.is-editing .cd-edit-banner {
            display: flex;
        }

        .cd-inp {
            width: 100%;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
            border-radius: 9px;
            padding: 7px 9px;
            font-size: 0.76rem;
            font-family: inherit;
            font-weight: 500;
            margin-top: 5px;
        }

        .cd-inp:focus {
            outline: none;
            border-color: var(--lime-solid);
        }

        .cd-hero-edit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
            margin-top: 8px;
        }

        .cd-table-wrap {
            overflow-x: auto;
            border: 1px solid var(--card-border);
            border-radius: 16px;
        }

        .cd-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }

        .cd-table th,
        .cd-table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid var(--divider);
        }

        .cd-table th {
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--text-muted);
            background: var(--pill-bg);
        }

        @media (max-width:1024px) {

            .cd-kv-grid,
            .cd-kv-grid.cols-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width:768px) {
            .cd-hero {
                padding: 14px;
                border-radius: 18px;
            }

            .cd-logo {
                width: 44px;
                height: 44px;
            }

            .cd-title {
                font-size: 1.05rem;
            }

            .cd-svc-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
            }

            .cd-svc-card {
                padding: 14px;
            }

            .svc-foot {
                flex-wrap: wrap;
            }

            .svc-acts {
                flex-wrap: wrap;
                width: 100%;
            }

            .cd-card {
                padding: 14px;
                border-radius: 18px;
            }

            .cd-kv-grid,
            .cd-kv-grid.cols-4 {
                grid-template-columns: minmax(0, 1fr);
            }

            .cd-hero-edit-grid {
                grid-template-columns: 1fr;
            }

            .cd-acts {
                width: 100%;
            }

            .cd-acts .cd-btn {
                flex: 1;
                justify-content: center;
                padding: 8px 10px;
                font-size: 0.72rem;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $init = strtoupper(substr($data->company_name ?: 'CL', 0, 2));
        $waClean = preg_replace('/[^0-9]/', '', (string) ($data->whatsapp ?? ''));
        if (str_starts_with($waClean, '0'))
            $waClean = '62' . substr($waClean, 1);
    @endphp

    <div class="cd-crumb">
        <a href="{{ route('clients.index') }}"><i class="fa-solid fa-arrow-left"></i> Clients</a>
        <span>/</span>
        <span>#{{ $data->client_id }} &bull; {{ $data->company_name }}</span>
    </div>

    <form id="cdPageWrap" method="POST" action="{{ route('clients.update', $data->client_id) }}"
        enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="redirect_to" value="detail">

        <div class="cd-hero">
            <div class="cd-hero-left">
                <div class="cd-logo">
                    @if(!empty($data->logo_path))
                        <img src="{{ $data->logo_path }}" alt="{{ $init }}">
                    @else
                        {{ $init }}
                    @endif
                </div>
                <div style="min-width:0;flex:1;">
                    <div class="cd-view-only">
                        <div class="cd-title">{{ $data->company_name }}</div>
                        <div class="cd-sub">
                            <span>#{{ $data->client_id }}</span>
                            @if(!empty($data->sector))<span>&bull; {{ $data->sector }}</span>@endif
                            @if(!empty($data->pic_team))
                                <span class="cd-pill" style="padding:3px 10px 3px 4px;cursor:pointer;"
                                    onclick="setInlineEdit(true)" title="PIC Tim HVM: {{ $data->pic_team }}">
                                    @if(!empty($picTeamPhoto))
                                        <img src="{{ $picTeamPhoto }}" alt="{{ $data->pic_team }}"
                                            style="width:20px;height:20px;border-radius:50%;object-fit:cover;border:1px solid var(--card-border);">
                                    @else
                                        <span
                                            style="width:20px;height:20px;border-radius:50%;background:var(--lime-solid);color:#09130a;font-size:0.62rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;">{{ strtoupper(substr($data->pic_team, 0, 1)) }}</span>
                                    @endif
                                    <span>{{ $data->pic_team }}</span>
                                </span>
                            @endif
                            <span
                                class="cd-pill {{ ($data->status ?? 'Active') === 'Active' ? 'lime' : '' }}">{{ $data->status ?? 'Active' }}</span>
                        </div>
                    </div>
                    <div class="cd-edit-only">
                        <div class="cd-hero-edit-grid">
                            <div><label class="cd-kv-lbl">Nama Perusahaan</label><input class="cd-inp" name="company_name"
                                    value="{{ $data->company_name }}" required></div>
                            <div><label class="cd-kv-lbl">Sektor / Industri</label><input class="cd-inp" name="sector"
                                    value="{{ $data->sector }}"></div>
                            <div><label class="cd-kv-lbl">Status</label>
                                <select class="cd-inp" name="status">
                                    @foreach(['Active', 'Paused', 'Completed', 'Inactive'] as $st)
                                        <option value="{{ $st }}" {{ ($data->status ?? 'Active') === $st ? 'selected' : '' }}>
                                            {{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="cd-kv-lbl">Logo Baru (Opsional)</label><input class="cd-inp" type="file"
                                    name="logo" accept="image/*"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="cd-acts">
                @if($waClean)
                    <a href="https://wa.me/{{ $waClean }}" target="_blank" class="cd-btn cd-view-only"><i
                            class="fa-brands fa-whatsapp" style="color:#22c55e;"></i> WhatsApp</a>
                @endif
                @if(!empty($data->email))
                    <button type="button" class="cd-btn cd-view-only" id="btnSendClientReminder" onclick="sendClientReminder('{{ $data->client_id }}')"><i
                            class="fa-regular fa-bell" style="color:var(--lime-solid);"></i> Reminder Email</button>
                @endif
                <button type="button" class="cd-btn prim cd-view-only" onclick="setInlineEdit(true)"><i
                        class="fa-solid fa-pen"></i> Edit Client</button>
                <button type="button" class="cd-btn cd-edit-only" onclick="setInlineEdit(false)">Batal</button>
                <button type="submit" class="cd-btn prim cd-edit-only"><i class="fa-solid fa-floppy-disk"></i>
                    Simpan</button>
            </div>
        </div>

        <div class="cd-edit-banner">
            <span><i class="fa-solid fa-pen-to-square" style="color:var(--lime-solid);"></i> Mode Edit Langsung Aktif
                &mdash; ubah field di tab <strong>Profile, PIC &amp; Analisa</strong>, <strong>Vault</strong>, atau
                <strong>Resources</strong> lalu klik <strong>Simpan</strong>.</span>
        </div>

        <div class="cd-tabs" id="cdTabsBar">
            <button type="button" class="cd-tab active" onclick="switchCdTab('services', this)"><i
                    class="fa-solid fa-layer-group"></i> Services &amp; Tracker ({{ count($services_data) }})</button>
            <button type="button" class="cd-tab" onclick="switchCdTab('info', this)"><i class="fa-solid fa-building"></i>
                Profile, PIC &amp; Analisa</button>
            <button type="button" class="cd-tab" onclick="switchCdTab('vault', this)"><i
                    class="fa-solid fa-shield-halved"></i> Vault</button>
            <button type="button" class="cd-tab" onclick="switchCdTab('resources', this)"><i class="fa-solid fa-link"></i>
                Resources</button>
            <button type="button" class="cd-tab" onclick="switchCdTab('legal', this)"><i
                    class="fa-solid fa-file-contract"></i> Dokumen ({{ count($legal_docs) }})</button>
            <button type="button" class="cd-tab" onclick="switchCdTab('meetings', this)"><i
                    class="fa-solid fa-calendar-check"></i> Meetings ({{ count($meetings) }})</button>
            @if($isSuper)
                <button type="button" class="cd-tab" onclick="switchCdTab('invoices', this)"><i
                        class="fa-solid fa-file-invoice"></i> Invoices ({{ count($invoices) }})</button>
                <button type="button" class="cd-tab" onclick="switchCdTab('history', this)"><i
                        class="fa-solid fa-clock-rotate-left"></i> Payment</button>
            @endif
        </div>

<!-- TAB: SERVICES & TRACKER -->
<div id="cd_services" class="cd-pane active">
    <div class="cd-view-only">
        <div style="display:flex;justify-content:flex-end;margin-bottom:10px;">
            <button type="button" class="cd-btn prim" onclick="setInlineEdit(true); addCdServiceRow();"><i class="fa-solid fa-plus"></i> Tambah Layanan</button>
        </div>
        @if(count($services_data))
            <div class="cd-svc-grid">
                @php
                    $socialMerged = false;
                    $socialPrimaryId = null;
                    $socialTypes = [];
                    foreach ($services_data as $sIdxTmp => $sTmp) {
                        $lowTmp = strtolower((string) ($sTmp['type'] ?? ''));
                        if (str_contains($lowTmp, 'social') || str_contains($lowTmp, 'content') || str_contains($lowTmp, 'sosmed')) {
                            $sidTmp = $sTmp['id'] ?? ('svc_' . $sIdxTmp);
                            $socialTypes[] = (string) ($sTmp['type'] ?? 'Social Media');
                            if ($socialPrimaryId === null && (str_contains($lowTmp, 'social') || str_contains($lowTmp, 'sosmed'))) {
                                $socialPrimaryId = $sidTmp;
                            }
                        }
                    }
                    if ($socialPrimaryId === null && count($socialTypes) > 0) {
                        foreach ($services_data as $sIdxTmp => $sTmp) {
                            $lowTmp = strtolower((string) ($sTmp['type'] ?? ''));
                            if (str_contains($lowTmp, 'social') || str_contains($lowTmp, 'content') || str_contains($lowTmp, 'sosmed')) {
                                $socialPrimaryId = $sTmp['id'] ?? ('svc_' . $sIdxTmp);
                                break;
                            }
                        }
                    }
                @endphp
                @foreach($services_data as $sIdx => $s)
                    @php
                        $svcId = $s['id'] ?? ('svc_' . $sIdx);
                        $svcType = $s['type'] ?? 'Service';
                        $svcLow = strtolower($svcType);
                        $isSocialBundle = str_contains($svcLow, 'social') || str_contains($svcLow, 'content') || str_contains($svcLow, 'sosmed');
                        if ($isSocialBundle && count($socialTypes) > 1) {
                            if ($socialMerged) {
                                continue;
                            }
                            $socialMerged = true;
                            $svcId = $socialPrimaryId ?: $svcId;
                            $svcType = implode(' & ', array_unique($socialTypes));
                        }
                        $svcIco = str_contains($svcLow, 'seo') ? 'fa-magnifying-glass-chart' : (str_contains($svcLow, 'web') ? 'fa-code' : (str_contains($svcLow, 'social') ? 'fa-hashtag' : (str_contains($svcLow, 'content') ? 'fa-clapperboard' : 'fa-layer-group')));
                        $trPct = (int) ($trackers_map[$svcId] ?? 0);
                        $kwRaw = trim((string) ($s['keywords'] ?? ''));
                        $notesRaw = trim((string) ($s['notes'] ?? ''));
                        $isSeo = str_contains($svcLow, 'seo');
                        $kwList = ($isSeo && ($kwRaw ?: $notesRaw)) ? array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $kwRaw ?: $notesRaw) ?: []))) : [];
                        $remDays = !empty($s['end']) ? (int) ceil((strtotime($s['end']) - time()) / 86400) : null;
                        $isActiveSvc = ($s['status'] ?? 'Active') === 'Active';
                        $startFmt = !empty($s['start']) ? date('d M Y', strtotime($s['start'])) : '-';
                        $endFmt = !empty($s['end']) ? date('d M Y', strtotime($s['end'])) : '-';
                    @endphp
                    <div class="cd-card cd-svc-card">
                        <div class="svc-head">
                            <div class="svc-head-l">
                                <div class="svc-ico"><i class="fa-solid {{ $svcIco }}"></i></div>
                                <div class="svc-name">{{ $svcType }}</div>
                            </div>
                            <div class="svc-head-r">
                                <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.7rem;font-weight:700;color:var(--text-muted);">
                                    <span class="svc-dot {{ $isActiveSvc ? 'on' : 'off' }}"></span> {{ $s['status'] ?? 'Active' }}
                                </span>
                                <span class="svc-pct">{{ $trPct }}%</span>
                            </div>
                        </div>

                        <div class="svc-prog"><div class="svc-prog-fill" style="width:{{ $trPct }}%;"></div></div>

                        <div class="svc-meta-line">
                            <span><i class="fa-regular fa-calendar"></i> {{ $startFmt }} &ndash; {{ $endFmt }}</span>
                            @if($remDays !== null)
                                <span style="color:{{ $remDays < 0 ? '#f87171' : 'var(--text-muted)' }};font-weight:600;">
                                    &bull; {{ $remDays < 0 ? 'Expired' : "Sisa {$remDays}h" }}
                                </span>
                            @endif
                            @if(!empty($s['price']))
                                @php $prDigits = preg_replace('/\D+/', '', (string) $s['price']); @endphp
                                <span>&bull; <strong style="color:var(--text);">Rp {{ $prDigits !== '' ? number_format((float) $prDigits, 0, ',', '.') : $s['price'] }}</strong></span>
                            @endif
                        </div>

                        @if(count($kwList))
                            <div class="svc-kw-row">
                                @foreach(array_slice($kwList, 0, 4) as $kw)
                                    <span class="svc-kw-chip">{{ $kw }}</span>
                                @endforeach
                                @if(count($kwList) > 4)
                                    <span class="svc-kw-chip">+{{ count($kwList) - 4 }} lainnya</span>
                                @endif
                            </div>
                        @elseif($kwRaw !== '')
                            <div style="font-size:0.74rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $kwRaw }}</div>
                        @endif

                        <div class="svc-foot">
                            <span style="font-size:0.7rem;color:var(--text-muted);">
                                {{ count($kwList) ? count($kwList) . ' Keyword' : ($notesRaw ? 'Ada catatan' : 'Siap dikelola') }}
                            </span>
                            <div class="svc-acts">
                                <a href="{{ route('clients.tracker.report', [$data->client_id, $svcId]) }}" target="_blank" class="svc-link-btn" title="Download Report">
                                    <i class="fa-solid fa-file-arrow-down"></i> Report
                                </a>
                                <a href="{{ route('clients.tracker.page', [$data->client_id, $svcId]) }}" class="svc-link-btn main">
                                    Tracker <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="cd-card" style="text-align:center;color:var(--text-muted);padding:32px;">Belum ada rincian layanan.</div>
        @endif
    </div>

    <div class="cd-edit-only">
        <div class="cd-card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <div>
                    <div style="font-size:0.9rem;font-weight:800;color:var(--text);">Kelola Layanan Client</div>
                    <div style="font-size:0.72rem;color:var(--text-muted);">Tambah, ubah, atau hapus layanan aktif lalu klik Simpan.</div>
                </div>
                <button type="button" class="cd-btn prim" onclick="addCdServiceRow()"><i class="fa-solid fa-plus"></i> Tambah Layanan</button>
            </div>
            <div id="cdServiceRows" style="display:flex;flex-direction:column;gap:10px;">
                @foreach($services_data as $sIdx => $s)
                    @php
                        $svcTypesList = ['Web Dev', 'SEO', 'Social Media', 'Ads / Performance', 'Design & Branding', 'Maintenance', 'Other'];
                        $curSvcType = $s['type'] ?? 'SEO';
                        if (strtolower(trim((string) $curSvcType)) === 'web development') {
                            $curSvcType = 'Web Dev';
                        }
                        $curSvcStatus = $s['status'] ?? 'Active';
                        $curSvcKw = $s['keywords'] ?? ($s['notes'] ?? '');
                    @endphp
                    <div class="cd-svc-edit-row" style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:12px;">
                        <input type="hidden" name="svc_id[]" value="{{ $s['id'] ?? '' }}">
                        <div class="cd-kv-grid">
                            <div>
                                <div class="cd-kv-lbl">Layanan</div>
                                <select name="svc_type[]" class="cd-inp">
                                    @foreach($svcTypesList as $stOpt)
                                        <option value="{{ $stOpt }}" @selected($curSvcType === $stOpt)>{{ $stOpt }}</option>
                                    @endforeach
                                    @if($curSvcType !== '' && !in_array($curSvcType, $svcTypesList, true))
                                        <option value="{{ $curSvcType }}" selected>{{ $curSvcType }}</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <div class="cd-kv-lbl">Status</div>
                                <select name="svc_status[]" class="cd-inp">
                                    <option value="Active" @selected($curSvcStatus === 'Active')>Active</option>
                                    <option value="Inactive" @selected($curSvcStatus === 'Inactive')>Inactive</option>
                                </select>
                            </div>
                            <div>
                                <div class="cd-kv-lbl">Nilai (Rp)</div>
                                @php $prInpDigits = preg_replace('/\D+/', '', (string) ($s['price'] ?? '')); @endphp
                                <input type="text" name="svc_price[]" class="cd-inp" value="{{ $prInpDigits !== '' ? number_format((float) $prInpDigits, 0, ',', '.') : ($s['price'] ?? '') }}" placeholder="5.000.000" oninput="const d=this.value.replace(/\D+/g,'');this.value=d?Number(d).toLocaleString('id-ID'):'';">
                            </div>
                            <div>
                                <div class="cd-kv-lbl">Mulai</div>
                                <input type="date" name="svc_start[]" class="cd-inp" value="{{ $s['start'] ?? '' }}">
                            </div>
                            <div>
                                <div class="cd-kv-lbl">Selesai</div>
                                <input type="date" name="svc_end[]" class="cd-inp" value="{{ $s['end'] ?? '' }}">
                            </div>
                            <div style="display:flex;align-items:flex-end;">
                                <button type="button" class="cd-btn" style="width:100%;justify-content:center;color:#f87171;border-color:rgba(248,113,113,0.35);" onclick="this.closest('.cd-svc-edit-row').remove()"><i class="fa-solid fa-trash"></i> Hapus</button>
                            </div>
                            <div style="grid-column:1 / -1;">
                                <div class="cd-kv-lbl">Keywords SEO / Target / Catatan (pisahkan dengan koma atau baris baru)</div>
                                <input type="text" name="svc_keywords[]" class="cd-inp" value="{{ $curSvcKw }}" placeholder="Contoh: keyword 1, keyword 2 atau catatan layanan...">
                                <input type="hidden" name="svc_notes[]" value="{{ $s['notes'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

        <!-- TAB: PROFILE -->
        <div id="cd_info" class="cd-pane">
            <div class="cd-card">
                <div class="cd-kv-grid">
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg> Nama PIC Klien</div>
                            <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->pic_name ?: '-' }} ({{ $data->pic_position ?: '-' }})
                        </div>
                        <div class="cd-edit-only cd-edit-flex" style="gap:6px;">
                            <input class="cd-inp" name="pic_name" value="{{ $data->pic_name }}" placeholder="Nama PIC">
                            <input class="cd-inp" name="pic_position" value="{{ $data->pic_position }}"
                                placeholder="Jabatan">
                        </div>
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg> PIC Tim HVM</div>
                            <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->pic_team ?: '-' }}</div>
                        <select class="cd-inp cd-edit-only" name="pic_team">
                            <option value="">-- Pilih PIC Tim --</option>
                            @foreach(($teams ?? []) as $tm)
                                <option value="{{ $tm }}" {{ $data->pic_team === $tm ? 'selected' : '' }}>{{ $tm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg> WhatsApp / Telepon</div>
                            <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->whatsapp ?: '-' }} / {{ $data->phone ?: '-' }}</div>
                        <div class="cd-edit-only cd-edit-flex" style="gap:6px;">
                            <input class="cd-inp" name="whatsapp" value="{{ $data->whatsapp }}" placeholder="WhatsApp">
                            <input class="cd-inp" name="phone" value="{{ $data->phone }}" placeholder="Telepon">
                        </div>
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="16" x="2" y="4" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg> Email</div>
                            <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->email ?: '-' }}</div>
                        <input class="cd-inp cd-edit-only" type="email" name="email" value="{{ $data->email }}"
                            placeholder="Email client">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg> Kota</div>
                            <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->city ?: '-' }}</div>
                        <input class="cd-inp cd-edit-only" name="city" value="{{ $data->city }}" placeholder="Kota">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="18" x="3" y="4" rx="2" />
                                    <line x1="16" x2="16" y1="2" y2="6" />
                                    <line x1="8" x2="8" y1="2" y2="6" />
                                    <line x1="3" x2="21" y1="10" y2="10" />
                                </svg> Periode Kontrak Global</div>
                            <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val">{{ $data->contract_start ?: '-' }} s/d {{ $data->contract_end ?: '-' }}</div>
                    </div>
                </div>
                <div class="cd-kv {{ empty($data->address) ? 'cd-edit-only' : '' }}" style="margin-top:10px;"
                    onclick="copyKvVal(this)">
                    <div class="cd-kv-head">
                        <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                <polyline points="9 22 9 12 15 12 15 22" />
                            </svg> Alamat Lengkap</div>
                        <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                    </div>
                    <div class="cd-kv-val cd-view-only">{{ $data->address ?: '-' }}</div>
                    <input class="cd-inp cd-edit-only" name="address" value="{{ $data->address }}"
                        placeholder="Alamat lengkap perusahaan">
                </div>
                <div class="cd-kv {{ empty($data->notes) ? 'cd-edit-only' : '' }}" style="margin-top:10px;"
                    onclick="copyKvVal(this)">
                    <div class="cd-kv-head">
                        <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" x2="8" y1="13" y2="13" />
                                <line x1="16" x2="8" y1="17" y2="17" />
                            </svg> Catatan Umum</div>
                        <i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                    </div>
                    <div class="cd-kv-val cd-view-only">{{ $data->notes ?: '-' }}</div>
                    <textarea class="cd-inp cd-edit-only" name="notes" rows="2"
                        placeholder="Catatan umum / akses">{{ $data->notes }}</textarea>
                </div>
                @php
                    $ccData = is_array($data->client_character) ? $data->client_character : (json_decode((string) ($data->client_character ?? '{}'), true) ?: []);
                    $twData = is_array($data->teamwork_notes) ? $data->teamwork_notes : (json_decode((string) ($data->teamwork_notes ?? '{}'), true) ?: []);
                    $ccFields = [
                        'gaya_komunikasi'       => ['lbl' => 'Gaya Komunikasi', 'ph' => 'Singkat/to-the-point, formal, santai, detail-oriented...'],
                        'kecepatan_respons'     => ['lbl' => 'Kecepatan & Jam Respons', 'ph' => 'Jam aktif balas chat, prefer kirim H-1...'],
                        'pengambilan_keputusan' => ['lbl' => 'Pengambilan Keputusan', 'ph' => 'Mandiri langsung approve atau koordinasi tim/atasan...'],
                        'poin_sensitif'         => ['lbl' => 'Poin Sensitif / Pantangan', 'ph' => 'Hal yang harus dihindari...'],
                        'preferensi_konten'     => ['lbl' => 'Preferensi Konten / Visual', 'ph' => 'Tone warna, gaya foto, CTA, hindari kesan AI...'],
                        'pola_pembayaran'       => ['lbl' => 'Pola Pembayaran & Administrasi', 'ph' => 'Jadwal bayar rutin, PPh 23, dokumen...'],
                    ];
                    $twFields = [
                        'kepatuhan_sla'       => ['lbl' => 'Kepatuhan SLA / Approval', 'ph' => 'Apakah materi sudah dikirim H-1 atau mepet hari-H...'],
                        'qc_internal'         => ['lbl' => 'Kontrol Kualitas (QC) Internal', 'ph' => 'Catatan typo, salah foto, elemen terlewat...'],
                        'koordinasi_lapangan' => ['lbl' => 'Koordinasi Lapangan / Visit', 'ph' => 'Ketepatan waktu visit & brief tim lapangan...'],
                        'pembagian_pic'       => ['lbl' => 'Pembagian Tugas (PIC)', 'ph' => 'PIC komunikasi, desain/video, upload/report...'],
                        'catatan_handover'    => ['lbl' => 'Catatan Handover / Tindak Lanjut', 'ph' => 'Hal menggantung agar tidak miss di pertemuan berikutnya...'],
                    ];
                    $hasCc = count(array_filter($ccData, fn($v) => trim((string) $v) !== '')) > 0;
                    $hasTw = count(array_filter($twData, fn($v) => trim((string) $v) !== '')) > 0;
                @endphp
                <div class="cd-kv" style="margin-top:10px;">
                    <input type="hidden" name="client_character_submitted" value="1">
                    <div class="cd-kv-head">
                        <div class="cd-kv-lbl"><i class="fa-solid fa-user-tag cd-kv-ico" style="color:#b8f83b;"></i> Karakter Klien</div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin-top:8px;">
                        @foreach($ccFields as $fk => $fm)
                            <div style="background:rgba(255,255,255,0.02);border:1px solid var(--card-border);border-radius:10px;padding:8px 10px;">
                                <div style="font-size:0.68rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;">{{ $fm['lbl'] }}</div>
                                <div class="cd-kv-val cd-view-only" style="font-size:0.78rem;white-space:pre-line;">{{ trim((string) ($ccData[$fk] ?? '')) ?: '-' }}</div>
                                <textarea class="cd-inp cd-edit-only" name="client_character[{{ $fk }}]" rows="2" placeholder="{{ $fm['ph'] }}" style="font-size:0.76rem;">{{ $ccData[$fk] ?? '' }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="cd-kv" style="margin-top:10px;">
                    <input type="hidden" name="teamwork_notes_submitted" value="1">
                    <div class="cd-kv-head">
                        <div class="cd-kv-lbl"><i class="fa-solid fa-people-group cd-kv-ico" style="color:#b8f83b;"></i> Evaluasi Teamwork &amp; Operasional (Internal Only)</div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin-top:8px;">
                        @foreach($twFields as $fk => $fm)
                            <div style="background:rgba(255,255,255,0.02);border:1px solid var(--card-border);border-radius:10px;padding:8px 10px;">
                                <div style="font-size:0.68rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;">{{ $fm['lbl'] }}</div>
                                <div class="cd-kv-val cd-view-only" style="font-size:0.78rem;white-space:pre-line;">{{ trim((string) ($twData[$fk] ?? '')) ?: '-' }}</div>
                                <textarea class="cd-inp cd-edit-only" name="teamwork_notes[{{ $fk }}]" rows="2" placeholder="{{ $fm['ph'] }}" style="font-size:0.76rem;">{{ $twData[$fk] ?? '' }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>
                @if($isSuper && isset($restrictedTeams) && $restrictedTeams->count())
                    <div class="cd-kv cd-edit-only" style="margin-top:10px;">
                        <input type="hidden" name="visible_teams_submitted" value="1">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg> Tampilkan Client Ini ke Akun Terbatas (BD)</div>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                            @foreach($restrictedTeams as $rt)
                                @php $hasVis = is_array($rt->allowed_clients) && in_array((string) $data->client_id, array_map('strval', $rt->allowed_clients), true); @endphp
                                <label
                                    style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:999px;border:1px solid var(--card-border);background:var(--card-bg);font-size:0.74rem;font-weight:600;cursor:pointer;">
                                    <input type="checkbox" name="visible_to_teams[]" value="{{ $rt->team_id }}" {{ $hasVis ? 'checked' : '' }} style="accent-color:#b8f83b;">
                                    <span>{{ $rt->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- TAB: VAULT -->
        <div id="cd_vault" class="cd-pane">
            <div class="cd-card">
                <div class="cd-kv-grid cols-4">
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10" />
                                    <line x1="2" x2="22" y1="12" y2="12" />
                                    <path
                                        d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                                </svg> Domain Registrar</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $credentials_data['domain_registrar'] ?? '-' }}</div><input
                            class="cd-inp cd-edit-only" name="vault_domain"
                            value="{{ $credentials_data['domain_registrar'] ?? '' }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <rect width="18" height="18" x="3" y="4" rx="2" />
                                    <line x1="3" x2="21" y1="10" y2="10" />
                                </svg> Domain Expiry</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $credentials_data['domain_expiry'] ?? '-' }}</div><input
                            class="cd-inp cd-edit-only" name="vault_expiry"
                            value="{{ $credentials_data['domain_expiry'] ?? '' }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <rect width="20" height="8" x="2" y="2" rx="2" />
                                    <rect width="20" height="8" x="2" y="14" rx="2" />
                                </svg> Server IP</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $credentials_data['server_ip'] ?? '-' }}</div><input
                            class="cd-inp cd-edit-only" name="vault_server"
                            value="{{ $credentials_data['server_ip'] ?? '' }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <rect width="18" height="11" x="3" y="11" rx="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg> cPanel Login</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $credentials_data['cpanel_login'] ?? '-' }}</div><input
                            class="cd-inp cd-edit-only" name="vault_cpanel"
                            value="{{ $credentials_data['cpanel_login'] ?? '' }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <path
                                        d="m21 2-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4" />
                                </svg> WP-Admin Login</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $credentials_data['wp_login'] ?? '-' }}</div><input
                            class="cd-inp cd-edit-only" name="vault_wp" value="{{ $credentials_data['wp_login'] ?? '' }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <rect width="20" height="20" x="2" y="2" rx="5" />
                                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                </svg> Instagram</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->cred_instagram ?: '-' }}</div><input
                            class="cd-inp cd-edit-only" name="cred_instagram" value="{{ $data->cred_instagram }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
                                </svg> TikTok</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->cred_tiktok ?: '-' }}</div><input
                            class="cd-inp cd-edit-only" name="cred_tiktok" value="{{ $data->cred_tiktok }}">
                    </div>
                    <div class="cd-kv" onclick="copyKvVal(this)">
                        <div class="cd-kv-head">
                            <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2">
                                    <path
                                        d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z" />
                                    <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" />
                                </svg> YouTube</div><i class="fa-regular fa-copy cd-kv-copy cd-view-only"></i>
                        </div>
                        <div class="cd-kv-val cd-view-only">{{ $data->cred_youtube ?: '-' }}</div><input
                            class="cd-inp cd-edit-only" name="cred_youtube" value="{{ $data->cred_youtube }}">
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB: RESOURCES -->
        <div id="cd_resources" class="cd-pane">
            <div class="cd-card">
                <div class="cd-kv-grid cols-4">
                    @foreach([
                            ['label' => 'Website', 'name' => 'link_website', 'url' => $data->link_website, 'svg' => '<circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>'],
                            ['label' => 'Content Planner', 'name' => 'link_planner', 'url' => $data->link_planner, 'svg' => '<rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>'],
                            ['label' => 'Desain / Figma', 'name' => 'link_design', 'url' => $data->link_design, 'svg' => '<path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/>'],
                            ['label' => 'Social Media', 'name' => 'link_social', 'url' => $data->link_social, 'svg' => '<path d="M18 8a3 3 0 1 0-2.83-4H15a3 3 0 0 0 .17 1L8.91 8.7a3 3 0 0 0-5.82 1.3 3 3 0 0 0 5.82 1.3l6.26 3.7A3 3 0 1 0 18 14a3 3 0 0 0-2.12.88l-6.1-3.6a3 3 0 0 0 0-2.56l6.1-3.6A3 3 0 0 0 18 8z"/>'],
                            ['label' => 'Google Drive', 'name' => 'link_drive', 'url' => $data->link_drive, 'svg' => '<path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/>'],
                            ['label' => 'Artikel / Blog', 'name' => 'link_artikel', 'url' => $data->link_artikel, 'svg' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/>'],
                            ['label' => 'Thumbnail', 'name' => 'link_thumbnail', 'url' => $data->link_thumbnail, 'svg' => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>'],
                            ['label' => 'Link Lainnya', 'name' => 'link_other', 'url' => $data->link_other, 'svg' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>'],
                        ] as $resItem)
                        <div class="cd-kv">
                            <div class="cd-kv-head">
                                <div class="cd-kv-lbl"><svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">{!! $resItem['svg'] !!}</svg> {{ $resItem['label'] }}</div>
                            </div>
                            <div class="cd-kv-val cd-view-only">
                                @if(!empty($resItem['url']))
                                    <a href="{{ $resItem['url'] }}" target="_blank" class="cd-kv-link"
                                        title="{{ $resItem['url'] }}">{{ $resItem['url'] }}</a>
                                @else
                                    <span style="color:var(--text-muted);">-</span>
                                @endif
                            </div>
                            <input class="cd-inp cd-edit-only" name="{{ $resItem['name'] }}" value="{{ $resItem['url'] }}"
                                placeholder="https://...">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- TAB: DOKUMEN -->
        <div id="cd_legal" class="cd-pane">
            <div class="cd-card">
                @if(count($legal_docs))
                    <div class="cd-kv-grid">
                        @foreach($legal_docs as $doc)
                            <div class="cd-kv" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                                <div style="min-width:0;">
                                    <div class="cd-kv-lbl">{{ $doc['type'] ?? 'Dokumen' }}</div>
                                    <div class="cd-kv-val">{{ $doc['name'] ?? '-' }}</div>
                                </div>
                                @if(!empty($doc['url']))
                                    <a href="{{ $doc['url'] }}" target="_blank" class="cd-btn"
                                        style="padding:6px 11px;font-size:0.72rem;"><i
                                            class="fa-solid fa-arrow-up-right-from-square"></i> Buka</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada dokumen legalitas.</div>
                @endif
            </div>
        </div>

        <!-- TAB: MEETINGS -->
        <div id="cd_meetings" class="cd-pane">
            <div class="cd-card">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                    <div>
                        <div style="font-size:0.9rem;font-weight:800;color:var(--text);">Riwayat &amp; Jadwal Meeting ({{ count($meetings) }})</div>
                        <div style="font-size:0.72rem;color:var(--text-muted);">Tersinkronisasi otomatis dengan Kalender Dashboard.</div>
                    </div>
                    <button type="button" class="cd-btn prim" onclick="document.getElementById('cdAddMeetBox').style.display = document.getElementById('cdAddMeetBox').style.display === 'none' ? 'block' : 'none'">
                        <i class="fa-solid fa-plus"></i> Tambah Meeting
                    </button>
                </div>

                <div id="cdAddMeetBox" style="display:none;background:var(--pill-bg);border:1px solid var(--card-border);border-radius:16px;padding:14px;margin-bottom:14px;">
                    <div style="font-size:0.8rem;font-weight:800;color:var(--text);margin-bottom:10px;">Jadwalkan Meeting Baru</div>
                    <div class="cd-kv-grid">
                        <div>
                            <div class="cd-kv-lbl">Judul Meeting</div>
                            <input type="text" id="cmNewTitle" class="cd-inp" value="Meeting {{ $data->company_name }}" placeholder="Judul meeting...">
                        </div>
                        <div>
                            <div class="cd-kv-lbl">Tanggal</div>
                            <input type="date" id="cmNewDate" class="cd-inp" value="{{ date('Y-m-d') }}">
                        </div>
                        <div>
                            <div class="cd-kv-lbl">Jam</div>
                            <input type="time" id="cmNewTime" class="cd-inp" value="10:00">
                        </div>
                        <div>
                            <div class="cd-kv-lbl">Mode</div>
                            <select id="cmNewMode" class="cd-inp">
                                <option value="Online">Online</option>
                                <option value="Offline">Offline</option>
                            </select>
                        </div>
                        <div>
                            <div class="cd-kv-lbl">Lokasi / Link Meet</div>
                            <input type="text" id="cmNewLoc" class="cd-inp" placeholder="Kantor / Google Meet...">
                        </div>
                        <div>
                            <div class="cd-kv-lbl">PIC Tim (pisahkan koma)</div>
                            <input type="text" id="cmNewTeams" class="cd-inp" value="{{ $data->pic_team }}" placeholder="Ilham Maulana, Evi...">
                        </div>
                        <div style="grid-column:1/-1;">
                            <div class="cd-kv-lbl">Foto Dokumentasi (Opsional &bull; Support HEIC)</div>
                            <input type="file" id="cmNewPhotos" class="cd-inp" accept="image/*,.heic,.heif" capture="environment" multiple>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:10px;">
                        <button type="button" class="cd-btn" onclick="document.getElementById('cdAddMeetBox').style.display='none'">Batal</button>
                        <button type="button" class="cd-btn prim" onclick="submitClientNewMeeting('{{ $data->client_id }}', '{{ addslashes($data->company_name) }}')"><i class="fa-solid fa-save"></i> Simpan Meeting</button>
                    </div>
                </div>

                @if(count($meetings))
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        @foreach($meetings as $m)
                            @php
                                $mPhotos = json_decode((string) ($m->photos ?? '[]'), true);
                                if (!is_array($mPhotos)) $mPhotos = [];
                            @endphp
                            <div class="cd-kv" style="padding:14px;">
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                                    <div style="min-width:0;flex:1;">
                                        <div style="font-size:0.9rem;font-weight:800;color:var(--text);">{{ $m->title ?? 'Meeting' }}</div>
                                        <div style="font-size:0.73rem;color:var(--text-muted);margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                            <span><i class="fa-regular fa-calendar"></i> {{ $m->event_date ?? '-' }}</span>
                                            <span><i class="fa-regular fa-clock"></i> {{ substr((string) ($m->time_start ?? '09:00'), 0, 5) }}</span>
                                            <span class="cd-pill">{{ $m->meeting_mode ?? 'Online' }}</span>
                                            @if(!empty($m->location))<span><i class="fa-solid fa-location-dot"></i> {{ $m->location }}</span>@endif
                                        </div>
                                    </div>
                                    <div style="display:flex;gap:6px;flex-shrink:0;">
                                        <button type="button" class="cd-btn" style="padding:6px 12px;font-size:0.72rem;" onclick="toggleClientMeetEdit({{ $m->id }})"><i class="fa-solid fa-pen"></i> Edit</button>
                                        <button type="button" class="cd-btn" style="padding:6px 12px;font-size:0.72rem;color:#f87171;border-color:rgba(248,113,113,0.35);" onclick="deleteClientMeeting({{ $m->id }})"><i class="fa-solid fa-trash"></i></button>
                                    </div>
                                </div>

                                <div id="cm_view_{{ $m->id }}" style="margin-top:8px;">
                                    @if(!empty($m->teams_involved))
                                        <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:6px;"><i class="fa-solid fa-users" style="color:var(--lime-solid);margin-right:4px;"></i> {{ $m->teams_involved }}</div>
                                    @endif
                                    @if(count($mPhotos))
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0;">
                                            @foreach($mPhotos as $mp)
                                                <a href="{{ $mp }}" target="_blank" style="display:block;">
                                                    <img src="{{ $mp }}" class="cd-heic-img" onerror="this.style.display='none'" style="width:86px;height:66px;object-fit:cover;border-radius:10px;border:1px solid var(--card-border);" alt="foto">
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if(!empty($m->log_hasil))
                                        <div style="font-size:0.76rem;color:var(--text);background:var(--card-bg);border:1px solid var(--card-border);border-radius:10px;padding:8px 11px;margin-top:6px;">{{ $m->log_hasil }}</div>
                                    @endif
                                </div>

                                <div id="cm_edit_{{ $m->id }}" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed var(--divider);">
                                    <div class="cd-kv-grid">
                                        <div>
                                            <div class="cd-kv-lbl">Judul</div>
                                            <input type="text" id="cm_title_{{ $m->id }}" class="cd-inp" value="{{ $m->title }}">
                                        </div>
                                        <div>
                                            <div class="cd-kv-lbl">Tanggal</div>
                                            <input type="date" id="cm_date_{{ $m->id }}" class="cd-inp" value="{{ $m->event_date }}">
                                        </div>
                                        <div>
                                            <div class="cd-kv-lbl">Jam</div>
                                            <input type="time" id="cm_time_{{ $m->id }}" class="cd-inp" value="{{ substr((string) ($m->time_start ?? '09:00'), 0, 5) }}">
                                        </div>
                                        <div>
                                            <div class="cd-kv-lbl">Mode</div>
                                            <select id="cm_mode_{{ $m->id }}" class="cd-inp">
                                                <option value="Online" @selected(($m->meeting_mode ?? '') === 'Online')>Online</option>
                                                <option value="Offline" @selected(($m->meeting_mode ?? '') === 'Offline')>Offline</option>
                                            </select>
                                        </div>
                                        <div>
                                            <div class="cd-kv-lbl">Lokasi / Link</div>
                                            <input type="text" id="cm_loc_{{ $m->id }}" class="cd-inp" value="{{ $m->location }}">
                                        </div>
                                        <div>
                                            <div class="cd-kv-lbl">PIC Tim</div>
                                            <input type="text" id="cm_teams_{{ $m->id }}" class="cd-inp" value="{{ $m->teams_involved ?? '' }}">
                                        </div>
                                        <div style="grid-column:1/-1;">
                                            <div class="cd-kv-lbl">Catatan / Log Hasil</div>
                                            <textarea id="cm_log_{{ $m->id }}" class="cd-inp" rows="2">{{ $m->log_hasil ?? '' }}</textarea>
                                        </div>
                                        <div style="grid-column:1/-1;">
                                            <div class="cd-kv-lbl">Tambah Foto Baru (Opsional)</div>
                                            <input type="file" id="cm_photos_{{ $m->id }}" class="cd-inp" accept="image/*,.heic,.heif" capture="environment" multiple>
                                        </div>
                                    </div>
                                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:10px;">
                                        <button type="button" class="cd-btn" onclick="toggleClientMeetEdit({{ $m->id }})">Batal</button>
                                        <button type="button" class="cd-btn prim" onclick="saveClientMeetEdit({{ $m->id }})"><i class="fa-solid fa-save"></i> Simpan</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada riwayat meeting.</div>
                @endif
            </div>
        </div>

        @if($isSuper)
            <!-- TAB: INVOICES -->
            <div id="cd_invoices" class="cd-pane">
                <div class="cd-card">
                    @if(count($invoices))
                        <div class="cd-table-wrap">
                            <table class="cd-table">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Layanan</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Layanan</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoices as $inv)
                                        <tr>
                                            <td><strong>{{ $inv['inv_no'] ?? '-' }}</strong></td>
                                            <td>{{ $inv['service_label'] ?? '-' }}</td>
                                            <td>{{ $inv['inv_date'] ?? '-' }}</td>
                                            <td><strong>Rp {{ number_format((float) ($inv['total'] ?? 0), 0, ',', '.') }}</strong></td>
                                            <td><span class="cd-pill">{{ $inv['status'] ?? '-' }}</span></td>
                                            <td><span
                                                    class="cd-pill {{ strtolower((string) ($inv['status'] ?? '')) === 'lunas' ? 'lime' : '' }}">{{ $inv['status'] ?? '-' }}</span>
                                            </td>
                                            <td>
                                                @if(!empty($inv['inv_no']))
                                                    <a href="{{ route('invoice.pdf', $inv['inv_no']) }}" target="_blank"
                                                        class="svc-link-btn"><i class="fas fa-file-invoice"></i> Lihat Invoice</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada invoice.</div>
                    @endif
                </div>
            </div>

            <!-- TAB: HISTORY -->
            <div id="cd_history" class="cd-pane">
                <div class="cd-card">
                    <div class="cd-kv-grid" style="margin-bottom:14px;">
                        <div class="cd-kv">
                            <div class="cd-kv-lbl">
                                <svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                Total Semua Pembayaran
                            </div>
                            <div class="cd-kv-val" style="font-size:1.1rem;font-weight:700;">Rp {{ number_format($total_all, 0, ',', '.') }}</div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl">
                                <svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                Dalam Periode Kontrak
                            </div>
                            <div class="cd-kv-val" style="font-size:1.1rem;font-weight:700;">Rp {{ number_format($period_total, 0, ',', '.') }}</div>
                        </div>
                        <div class="cd-kv">
                            <div class="cd-kv-lbl">
                                <svg class="cd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                Total Transaksi
                            </div>
                            <div class="cd-kv-val" style="font-size:1.1rem;font-weight:700;">{{ count($history) }} Transaksi</div>
                        </div>
                    </div>
                    @if(count($history))
                        <div class="cd-table-wrap">
                            <table class="cd-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Layanan</th>
                                        <th>Tipe</th>
                                        <th>Nominal</th>
                                    </tr>
                                </thead>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Layanan</th>
                                        <th>Tipe</th>
                                        <th>Nominal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($history as $h)
                                        @php $payId = ltrim((string) ($h['desc'] ?? ''), '#'); @endphp
                                        <tr>
                                            <td>{{ $h['date'] }}</td>
                                            <td>{{ $h['service'] }}</td>
                                            <td>{{ $h['type'] }} ({{ $h['desc'] }})</td>
                                            <td><strong>Rp {{ $h['amount'] }}</strong></td>
                                            <td>
                                                @if($payId !== '' && $payId !== 'Manual')
                                                    <a href="{{ route('payment.income.show', ['id' => $payId]) }}" class="svc-link-btn"><i
                                                            class="fas fa-receipt"></i> Lihat Pembayaran</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada riwayat pembayaran.</div>
                    @endif
                </div>
            </div>
        @endif
    </form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
<script>
function toggleClientMeetEdit(id) {
    const v = document.getElementById('cm_view_' + id);
    const e = document.getElementById('cm_edit_' + id);
    if (!e) return;
    const showEdit = e.style.display === 'none';
    e.style.display = showEdit ? 'block' : 'none';
    if (v) v.style.display = showEdit ? 'none' : 'block';
}

async function submitClientNewMeeting(clientId, companyName) {
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    fd.append('redirect_to', 'back');
    fd.append('target_type', 'Client');
    fd.append('target_id', clientId);
    fd.append('target_name', companyName);
    fd.append('event_title', document.getElementById('cmNewTitle')?.value || ('Meeting ' + companyName));
    fd.append('event_date', document.getElementById('cmNewDate')?.value || '');
    fd.append('time_start', document.getElementById('cmNewTime')?.value || '10:00');
    fd.append('meeting_mode', document.getElementById('cmNewMode')?.value || 'Online');
    fd.append('location', document.getElementById('cmNewLoc')?.value || '');
    const teamsRaw = (document.getElementById('cmNewTeams')?.value || '').split(',').map(s => s.trim()).filter(Boolean);
    teamsRaw.forEach(t => fd.append('teams_involved[]', t));
    const files = document.getElementById('cmNewPhotos')?.files || [];
    for (const f of files) fd.append('event_photos[]', f);
    const r = await fetch('/dashboard/events', { method: 'POST', body: fd });
    if (r.ok) location.reload();
    else alert('Gagal menyimpan meeting.');
}

async function saveClientMeetEdit(id) {
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    fd.append('redirect_to', 'back');
    fd.append('title', document.getElementById('cm_title_' + id)?.value || '');
    fd.append('event_date', document.getElementById('cm_date_' + id)?.value || '');
    fd.append('time_start', document.getElementById('cm_time_' + id)?.value || '09:00');
    fd.append('meeting_mode', document.getElementById('cm_mode_' + id)?.value || 'Online');
    fd.append('location', document.getElementById('cm_loc_' + id)?.value || '');
    fd.append('teams_involved', document.getElementById('cm_teams_' + id)?.value || '');
    fd.append('log_hasil', document.getElementById('cm_log_' + id)?.value || '');
    const files = document.getElementById('cm_photos_' + id)?.files || [];
    for (const f of files) fd.append('event_photos[]', f);
    const r = await fetch(`/dashboard/events/${id}/update`, { method: 'POST', body: fd });
    if (r.ok) location.reload();
    else alert('Gagal memperbarui meeting.');
}

async function deleteClientMeeting(id) {
    if (!confirm('Hapus riwayat meeting ini?')) return;
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    fd.append('_method', 'DELETE');
    const r = await fetch(`/dashboard/events/${id}`, { method: 'POST', body: fd });
    if (r.ok) location.reload();
}

(async function hydrateClientHeic() {
    for (const img of document.querySelectorAll('.cd-heic-img')) {
        let src = img.getAttribute('src') || '';
        if (src.startsWith('/uploads/visits/')) {
            src = '/dashboard/visits-media/' + src.split('/').pop();
            img.src = src;
            img.style.display = '';
        }
        if (!/\.heic(\?|$)|\.heif(\?|$)/i.test(src) || typeof heic2any !== 'function') continue;
        try {
            const res = await fetch(src);
            if (!res.ok) continue;
            const blob = await res.blob();
            const conv = await heic2any({ blob, toType: 'image/jpeg', quality: 0.9 });
            const out = Array.isArray(conv) ? conv[0] : conv;
            img.src = URL.createObjectURL(out);
            img.style.display = '';
        } catch (e) { }
    }
})();
</script>
<script>
function switchCdTab(name, btn) {
    document.querySelectorAll('.cd-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.cd-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('cd_' + name)?.classList.add('active');
    if (btn) btn.classList.add('active');
}
function setInlineEdit(on) {
    const wrap = document.getElementById('cdPageWrap');
    if (!wrap) return;
    wrap.classList.toggle('is-editing', !!on);
    if (on) {
        const activePane = document.querySelector('.cd-pane.active');
        if (activePane && !['cd_services', 'cd_info', 'cd_vault', 'cd_resources'].includes(activePane.id)) {
            const svcBtn = document.querySelectorAll('.cd-tab')[0];
            switchCdTab('services', svcBtn);
        }
    }
}
function addCdServiceRow() {
    const box = document.getElementById('cdServiceRows');
    if (!box) return;
    const row = document.createElement('div');
    row.className = 'cd-svc-edit-row';
    row.style.cssText = 'background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:12px;';
    const types = ['Web Dev', 'SEO', 'Social Media', 'Ads / Performance', 'Design & Branding', 'Maintenance', 'Other'];
    row.innerHTML = `
        <input type="hidden" name="svc_id[]" value="">
        <div class="cd-kv-grid">
            <div>
                <div class="cd-kv-lbl">Layanan</div>
                <select name="svc_type[]" class="cd-inp">${types.map(t => `<option value="${t}">${t}</option>`).join('')}</select>
            </div>
            <div>
                <div class="cd-kv-lbl">Status</div>
                <select name="svc_status[]" class="cd-inp"><option value="Active" selected>Active</option><option value="Inactive">Inactive</option></select>
            </div>
            <div>
                <div class="cd-kv-lbl">Nilai (Rp)</div>
                <input type="text" name="svc_price[]" class="cd-inp" placeholder="5.000.000" oninput="const d=this.value.replace(/\D+/g,'');this.value=d?Number(d).toLocaleString('id-ID'):'';">
            </div>
            <div>
                <div class="cd-kv-lbl">Mulai</div>
                <input type="date" name="svc_start[]" class="cd-inp">
            </div>
            <div>
                <div class="cd-kv-lbl">Selesai</div>
                <input type="date" name="svc_end[]" class="cd-inp">
            </div>
            <div style="display:flex;align-items:flex-end;">
                <button type="button" class="cd-btn" style="width:100%;justify-content:center;color:#f87171;border-color:rgba(248,113,113,0.35);" onclick="this.closest('.cd-svc-edit-row').remove()"><i class="fa-solid fa-trash"></i> Hapus</button>
            </div>
            <div style="grid-column:1 / -1;">
                <div class="cd-kv-lbl">Keywords SEO / Target / Catatan (pisahkan dengan koma atau baris baru)</div>
                <input type="text" name="svc_keywords[]" class="cd-inp" placeholder="Contoh: keyword 1, keyword 2 atau catatan layanan...">
                <input type="hidden" name="svc_notes[]" value="">
            </div>
        </div>
    `;
    box.appendChild(row);
}
function sendClientReminder(clientId) {
    const btn = document.getElementById('btnSendClientReminder');
    if (!btn || !confirm('Kirim email pengingat layanan ke client ini sekarang?')) return;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim...';
    fetch(`/dashboard/clients/${encodeURIComponent(clientId)}/send-reminder`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(res => alert(res.message || (res.ok ? 'Terkirim!' : 'Gagal mengirim.')))
    .catch(() => alert('Gagal menghubungi server.'))
    .finally(() => { btn.disabled = false; btn.innerHTML = orig; });
}

function copyKvVal(el) {
    if (document.getElementById('cdPageWrap')?.classList.contains('is-editing')) return;
    const valEl = el.querySelector('.cd-kv-val');
    const txt = (valEl?.textContent || '').trim();
    if (!txt || txt === '-') return;
    navigator.clipboard?.writeText(txt).then(() => {
        const ico = el.querySelector('.cd-kv-copy');
        if (!ico) return;
        ico.className = 'fa-solid fa-check cd-kv-copy cd-view-only';
        ico.style.opacity = '1';
        ico.style.color = '';
        setTimeout(() => {
            ico.className = 'fa-regular fa-copy cd-kv-copy cd-view-only';
            ico.style.opacity = '';
            ico.style.color = '';
        }, 1400);
    });
}
</script>
@endpush