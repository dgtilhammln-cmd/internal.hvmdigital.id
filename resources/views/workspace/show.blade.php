@extends('layouts.app')

@section('title', $workspace->name . ' | Workspace HVM')

@push('styles')
<style>
/* Exact /clients/{id}/detail Design Tokens */
.cd-crumb { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:14px; font-size:0.76rem; color:var(--text-muted); }
.cd-crumb a { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); text-decoration:none; font-weight:700; transition:0.15s; }
.cd-crumb a:hover { border-color:var(--lime-solid); }

.cd-hero { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:var(--card-shadow); display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px; min-width:0; max-width:100%; }
.cd-hero-left { display:flex; align-items:center; gap:14px; min-width:0; flex:1; }
.cd-logo { width:56px; height:56px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:1.15rem; font-weight:800; color:var(--lime-solid); overflow:hidden; flex-shrink:0; }
html[data-theme="light"] .cd-logo { color:#0f172a; }
.cd-logo img { width:100%; height:100%; object-fit:cover; }
.cd-title { font-size:1.25rem; font-weight:800; color:var(--text); line-height:1.2; word-break:break-word; }
.cd-sub { font-size:0.76rem; color:var(--text-muted); margin-top:4px; display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.cd-acts { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }

.cd-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.75rem; font-weight:700; text-decoration:none; cursor:pointer; font-family:inherit; transition:0.16s; }
.cd-btn:hover { border-color:var(--lime-solid); }
.cd-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }
.cd-btn.danger { color:#f87171; border-color:rgba(248,113,113,0.35); }

.cd-tabs { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding:4px; background:var(--card-bg); border:1px solid var(--card-border); border-radius:16px; margin-bottom:16px; }
.cd-tabs::-webkit-scrollbar { display:none; }
.cd-tab { padding:8px 14px; border-radius:12px; border:none; background:transparent; color:var(--text-muted); font-size:0.76rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; display:inline-flex; align-items:center; gap:6px; transition:0.15s; }
.cd-tab.active { background:var(--lime-solid); color:var(--lime-ink); font-weight:800; }
.cd-pane { display:none; }
.cd-pane.active { display:block; }

.cd-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:18px; box-shadow:var(--card-shadow); min-width:0; max-width:100%; margin-bottom:14px; }
.cd-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:0.68rem; font-weight:800; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); }
.cd-pill.lime { background:rgba(161,255,90,0.16); border-color:rgba(161,255,90,0.35); color:#a1ff5a; }
html[data-theme="light"] .cd-pill.lime { background:#ecfccb; border-color:#bef264; color:#365314; }
.cd-pill.red { background:rgba(248,113,113,0.15); border-color:rgba(248,113,113,0.35); color:#f87171; }
.cd-pill.amber { background:rgba(245,158,11,0.15); border-color:rgba(245,158,11,0.35); color:#fbbf24; }
html[data-theme="light"] .cd-pill.amber { background:#fef3c7; border-color:#fde68a; color:#92400e; }

.cd-kv-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; min-width:0; }
.cd-kv { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:12px 14px; min-width:0; }
.cd-kv-lbl { display:inline-flex; align-items:center; gap:6px; font-size:0.62rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.cd-kv-ico { width:13px; height:13px; color:var(--lime-solid); flex-shrink:0; }
html[data-theme="light"] .cd-kv-ico { color:#475569; }
.cd-kv-val { font-size:1.05rem; font-weight:800; color:var(--text); margin-top:5px; }

.cd-edit-only { display:none; }
#cdPageWrap.is-editing .cd-edit-only { display:block; }
#cdPageWrap.is-editing .cd-edit-flex { display:flex; }
#cdPageWrap.is-editing .cd-view-only { display:none !important; }
.cd-edit-banner { display:none; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-radius:14px; background:rgba(161,255,90,0.1); border:1px solid rgba(161,255,90,0.35); color:var(--text); font-size:0.75rem; font-weight:600; margin-bottom:12px; }
#cdPageWrap.is-editing .cd-edit-banner { display:flex; }
.cd-inp { width:100%; background:var(--card-bg); border:1px solid var(--card-border); color:var(--text); border-radius:9px; padding:8px 10px; font-size:0.78rem; font-family:inherit; font-weight:500; margin-top:5px; }
.cd-inp:focus { outline:none; border-color:var(--lime-solid); }

/* Kanban & Task Cards */
.ws-kanban { display:grid; grid-template-columns:repeat(5, minmax(220px, 1fr)); gap:12px; overflow-x:auto; padding-bottom:6px; }
.ws-col { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:16px; padding:10px; min-height:260px; display:flex; flex-direction:column; gap:8px; }
.ws-col-head { display:flex; align-items:center; justify-content:space-between; font-size:0.74rem; font-weight:800; color:var(--text); padding:2px 4px 6px; border-bottom:1px solid var(--divider); }
.ws-task-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:13px; padding:11px; cursor:pointer; transition:border-color 0.15s, transform 0.15s; display:flex; flex-direction:column; gap:7px; }
.ws-task-card:hover { border-color:var(--lime-solid); transform:translateY(-1px); }
.ws-task-title { font-size:0.8rem; font-weight:700; color:var(--text); line-height:1.35; }
.ws-task-foot { display:flex; align-items:center; justify-content:space-between; gap:6px; font-size:0.68rem; color:var(--text-muted); }
.ws-avatar-sm { width:22px; height:22px; border-radius:50%; object-fit:cover; background:var(--pill-bg); border:1px solid var(--card-border); display:inline-flex; align-items:center; justify-content:center; font-size:0.6rem; font-weight:800; color:var(--text); }

/* Mapping Canvas */
.ws-map-wrap { display:grid; grid-template-columns:1fr 290px; gap:12px; }
.ws-canvas-box {
    position:relative; height:520px; border-radius:18px; border:1px solid var(--card-border);
    background-color:var(--pill-bg);
    background-image:radial-gradient(rgba(148,163,184,0.22) 1px, transparent 1px);
    background-size:20px 20px; overflow:auto; touch-action:none;
}
.ws-canvas-inner { position:relative; width:1400px; height:900px; transform-origin:0 0; }
.ws-canvas-svg { position:absolute; inset:0; width:100%; height:100%; pointer-events:none; }
.ws-node {
    position:absolute; min-width:150px; max-width:230px; padding:10px 13px; border-radius:14px;
    background:var(--card-bg); border:2px solid var(--card-border); box-shadow:0 8px 22px rgba(0,0,0,0.18);
    cursor:grab; user-select:none; transition:box-shadow 0.15s;
}
.ws-node.selected { border-color:var(--lime-solid) !important; box-shadow:0 0 0 3px rgba(161,255,90,0.25); }
.ws-node-title { font-size:0.78rem; font-weight:700; color:var(--text); word-break:break-word; }
.ws-node-badges { display:flex; gap:4px; flex-wrap:wrap; margin-top:5px; }

/* Modals */
.ws-modal { position:fixed; inset:0; background:rgba(0,0,0,0.62); backdrop-filter:blur(6px); z-index:2000; display:none; align-items:center; justify-content:center; padding:14px; }
.ws-modal.open { display:flex; }
.ws-modal-box { width:100%; max-width:600px; max-height:90vh; overflow-y:auto; background:var(--card-solid, #151821); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:0 24px 60px rgba(0,0,0,0.45); }
html[data-theme="light"] .ws-modal-box { background:#ffffff; }

@media (max-width:1024px) {
    .cd-kv-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    .ws-map-wrap { grid-template-columns:1fr; }
}
@media (max-width:768px) {
    .cd-hero { padding:14px; border-radius:18px; }
    .cd-logo { width:44px; height:44px; }
    .cd-title { font-size:1.05rem; }
    .cd-card { padding:14px; border-radius:18px; }
    .cd-kv-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    .cd-acts { width:100%; }
    .cd-acts .cd-btn { flex:1; justify-content:center; padding:8px 10px; font-size:0.72rem; }
    .ws-canvas-box { height:400px; }
}
</style>
@endpush

@section('content')
@php
    $totalTasks = $workspace->tasks->count();
    $doneTasks = $workspace->tasks->where('status', 'done')->count();
    $pct = $totalTasks > 0 ? (int) round(($doneTasks / $totalTasks) * 100) : 0;
    $statusCols = [
        'backlog'     => 'Backlog',
        'todo'        => 'To Do',
        'in_progress' => 'In Progress',
        'review'      => 'Review',
        'done'        => 'Done',
    ];
@endphp

@if(session('popup'))
    <div style="margin-bottom:12px;padding:11px 16px;border-radius:14px;background:rgba(34,197,94,0.12);border:1px solid rgba(34,197,94,0.35);color:#22c55e;font-size:0.78rem;font-weight:700;">
        <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('popup') }}
    </div>
@endif

<div id="cdPageWrap">
<div class="cd-crumb">
    <a href="{{ route('workspace.index') }}"><i class="fa-solid fa-arrow-left"></i> Workspace</a>
    <span>/</span>
    <span>{{ $workspace->name }}</span>
</div>

<form method="POST" action="{{ route('workspace.update', $workspace->id) }}">
    @csrf
    @method('PUT')
    <div class="cd-edit-banner">
        <span><i class="fa-solid fa-pen" style="margin-right:6px;"></i>Mode Edit Workspace Aktif</span>
        <div style="display:flex;gap:8px;">
            <button type="button" class="cd-btn" onclick="document.getElementById('cdPageWrap').classList.remove('is-editing')">Batal</button>
            <button type="submit" class="cd-btn prim"><i class="fa-solid fa-save"></i> Simpan</button>
        </div>
    </div>

    <div class="cd-hero">
        <div class="cd-hero-left">
            <div class="cd-logo">
                @if($workspace->client && !empty($workspace->client->logo_path))
                    <img src="{{ $workspace->client->logo_path }}" alt="{{ $workspace->name }}">
                @else
                    <i class="fa-solid {{ $workspace->type === 'client' ? 'fa-briefcase' : 'fa-cubes' }}"></i>
                @endif
            </div>
            <div style="min-width:0;flex:1;">
                <div class="cd-view-only">
                    <div class="cd-title">{{ $workspace->name }}</div>
                    <div class="cd-sub">
                        <span class="cd-pill {{ $workspace->type === 'client' ? 'lime' : '' }}">{{ $workspace->type === 'client' ? ($workspace->client->company_name ?? 'Client Workspace') : 'Internal Workspace' }}</span>
                        <span class="cd-pill">{{ ucfirst($workspace->status) }}</span>
                        <span>&bull; {{ $doneTasks }}/{{ $totalTasks }} Task ({{ $pct }}%)</span>
                    </div>
                </div>
                <div class="cd-edit-only">
                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">
                        <input type="text" name="name" class="cd-inp" value="{{ $workspace->name }}" required>
                        <select name="status" class="cd-inp">
                            <option value="active" @selected($workspace->status === 'active')>Active</option>
                            <option value="archived" @selected($workspace->status === 'archived')>Archived</option>
                        </select>
                        <select name="type" class="cd-inp">
                            <option value="client" @selected($workspace->type === 'client')>Client Workspace</option>
                            <option value="internal" @selected($workspace->type === 'internal')>Internal Workspace</option>
                        </select>
                        <select name="client_id" class="cd-inp">
                            <option value="">-- Client (Opsional) --</option>
                            @foreach($clientsData as $cl)
                                <option value="{{ $cl->client_id }}" @selected($workspace->client_id === $cl->client_id)>{{ $cl->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="text" name="description" class="cd-inp" value="{{ $workspace->description }}" placeholder="Deskripsi workspace...">
                </div>
            </div>
        </div>
        <div class="cd-acts cd-view-only">
            @if($workspace->client)
                <a href="{{ route('clients.detail', $workspace->client->client_id) }}" class="cd-btn"><i class="fa-solid fa-building"></i> Profil Client</a>
            @endif
            <button type="button" class="cd-btn prim" onclick="document.getElementById('cdPageWrap').classList.add('is-editing')"><i class="fa-solid fa-pen"></i> Edit</button>
        </div>
    </div>
</form>
</div>

<div class="cd-tabs">
    <button type="button" class="cd-tab active" onclick="switchWsTab('overview', this)"><i class="fa-solid fa-grid-2"></i> Overview</button>
    <button type="button" class="cd-tab" onclick="switchWsTab('tasks', this)"><i class="fa-solid fa-list-check"></i> Tasks (<span id="wsTabTaskCount">{{ $totalTasks }}</span>)</button>
    <button type="button" class="cd-tab" onclick="switchWsTab('mapping', this)"><i class="fa-solid fa-diagram-project"></i> Mapping (<span id="wsTabMapCount">{{ $workspace->maps->count() }}</span>)</button>
    <button type="button" class="cd-tab" onclick="switchWsTab('docs', this)"><i class="fa-solid fa-file-lines"></i> Docs (<span id="wsTabDocCount">{{ $workspace->docs->count() }}</span>)</button>
    <button type="button" class="cd-tab" onclick="switchWsTab('cloud', this)"><i class="fa-solid fa-cloud"></i> HVM Cloud ({{ $workspaceCloudFiles->count() }})</button>
    <button type="button" class="cd-tab" onclick="switchWsTab('notulen', this)"><i class="fa-solid fa-microphone-lines"></i> AI Notulen ({{ $notulens->count() }})</button>
</div>

{{-- TAB 1: OVERVIEW --}}
<div id="ws_overview" class="cd-pane active">
    <div class="cd-kv-grid" style="margin-bottom:14px;">
        <div class="cd-kv">
            <div class="cd-kv-lbl"><i class="fa-solid fa-list-check cd-kv-ico"></i> Total Tasks</div>
            <div class="cd-kv-val" id="ovTotalTasks">{{ $totalTasks }}</div>
        </div>
        <div class="cd-kv">
            <div class="cd-kv-lbl"><i class="fa-solid fa-circle-check cd-kv-ico"></i> Selesai</div>
            <div class="cd-kv-val" id="ovDoneTasks">{{ $doneTasks }} ({{ $pct }}%)</div>
        </div>
        <div class="cd-kv">
            <div class="cd-kv-lbl"><i class="fa-solid fa-diagram-project cd-kv-ico"></i> Mapping Canvas</div>
            <div class="cd-kv-val" id="ovTotalMaps">{{ $workspace->maps->count() }}</div>
        </div>
        <div class="cd-kv">
            <div class="cd-kv-lbl"><i class="fa-solid fa-file-lines cd-kv-ico"></i> Docs &amp; Brief</div>
            <div class="cd-kv-val" id="ovTotalDocs">{{ $workspace->docs->count() }}</div>
        </div>
    </div>

    <div class="cd-card">
        <div style="font-size:0.86rem;font-weight:800;color:var(--text);margin-bottom:10px;"><i class="fa-solid fa-clock-rotate-left" style="color:var(--lime-solid);margin-right:6px;"></i>Aktivitas Terbaru</div>
        <div id="wsActivityList" style="display:flex;flex-direction:column;gap:8px;">
            @forelse($workspace->activities as $act)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 12px;border-radius:12px;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.75rem;">
                    <span><strong style="color:var(--text);">{{ $act->actor_name }}</strong> &mdash; {{ $act->summary }}</span>
                    <span style="font-size:0.68rem;color:var(--text-muted);white-space:nowrap;">{{ $act->created_at ? $act->created_at->diffForHumans() : '' }}</span>
                </div>
            @empty
                <div style="font-size:0.76rem;color:var(--text-muted);">Belum ada aktivitas.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- TAB 2: TASKS --}}
<div id="ws_tasks" class="cd-pane">
    <div class="cd-card" style="padding:12px 16px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" class="cd-btn prim" id="btnViewKanban" onclick="setTaskView('kanban')"><i class="fa-solid fa-columns"></i> Kanban</button>
                <button type="button" class="cd-btn" id="btnViewList" onclick="setTaskView('list')"><i class="fa-solid fa-list"></i> List</button>
            </div>
            <button type="button" class="cd-btn prim" onclick="openTaskModal()"><i class="fa-solid fa-plus"></i> Tambah Task</button>
        </div>
    </div>

    <div id="wsKanbanWrap" class="ws-kanban"></div>
    <div id="wsListWrap" class="cd-card" style="display:none;overflow-x:auto;"></div>
</div>

{{-- TAB 3: MAPPING --}}
<div id="ws_mapping" class="cd-pane">
    <div class="cd-card" style="padding:12px 16px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <select id="wsMapSelect" class="cd-inp" style="margin:0;width:auto;min-width:190px;" onchange="loadSelectedMap()"></select>
                <button type="button" class="cd-btn" onclick="openNewMapModal()"><i class="fa-solid fa-plus"></i> Map Baru</button>
                @if(count($seoKeywords))
                    <button type="button" class="cd-btn" onclick="pullSeoKeywordsToMap()" title="Tarik keyword SEO dari Service Tracker"><i class="fa-solid fa-magnifying-glass-chart" style="color:var(--lime-solid);"></i> Tarik {{ count($seoKeywords) }} Keyword SEO</button>
                @endif
            </div>
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <button type="button" class="cd-btn" onclick="addMapNode()"><i class="fa-solid fa-plus"></i> Node</button>
                <button type="button" class="cd-btn" id="btnConnectMode" onclick="toggleConnectMode()"><i class="fa-solid fa-link"></i> Hubungkan</button>
                <button type="button" class="cd-btn" onclick="exportMapPng()"><i class="fa-solid fa-download"></i> PNG</button>
                <button type="button" class="cd-btn prim" onclick="saveCurrentMap()"><i class="fa-solid fa-save"></i> Simpan Map</button>
            </div>
        </div>
    </div>

    <div class="ws-map-wrap">
        <div class="ws-canvas-box" id="wsCanvasBox">
            <div class="ws-canvas-inner" id="wsCanvasInner">
                <svg class="ws-canvas-svg" id="wsCanvasSvg"></svg>
                <div id="wsCanvasNodes"></div>
            </div>
        </div>

        <div class="cd-card" style="margin-bottom:0;" id="wsNodeInspector">
            <div style="font-size:0.84rem;font-weight:800;color:var(--text);margin-bottom:10px;"><i class="fa-solid fa-sliders" style="color:var(--lime-solid);margin-right:6px;"></i>Inspector Node</div>
            <div id="wsNodeInspectorEmpty" style="font-size:0.75rem;color:var(--text-muted);">Klik salah satu node di canvas untuk mengedit label, catatan, file HVM Cloud, atau menjadikannya Task.</div>
            <div id="wsNodeInspectorBody" style="display:none;flex-direction:column;gap:10px;">
                <div>
                    <div class="cd-kv-lbl">Label Node</div>
                    <input type="text" id="niLabel" class="cd-inp" oninput="updateSelectedNode()">
                </div>
                <div>
                    <div class="cd-kv-lbl">Warna</div>
                    <select id="niColor" class="cd-inp" onchange="updateSelectedNode()">
                        <option value="#a1ff5a">Lime HVM</option>
                        <option value="#38bdf8">Biru</option>
                        <option value="#a855f7">Ungu</option>
                        <option value="#f97316">Oranye</option>
                        <option value="#f87171">Merah</option>
                        <option value="#64748b">Abu-abu</option>
                    </select>
                </div>
                <div>
                    <div class="cd-kv-lbl">Lampiran File HVM Cloud</div>
                    <select id="niCloud" class="cd-inp" onchange="updateSelectedNode()">
                        <option value="">-- Tanpa File --</option>
                        @foreach($allCloudFiles as $cf)
                            <option value="{{ $cf->id }}">{{ $cf->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div class="cd-kv-lbl">Catatan Node</div>
                    <textarea id="niNotes" class="cd-inp" rows="3" oninput="updateSelectedNode()"></textarea>
                </div>
                <button type="button" class="cd-btn prim" style="justify-content:center;" onclick="convertSelectedNodeToTask()">
                    <i class="fa-solid fa-list-check"></i> Jadikan Task (1 Klik)
                </button>
                <button type="button" class="cd-btn danger" style="justify-content:center;" onclick="deleteSelectedNode()">
                    <i class="fa-solid fa-trash"></i> Hapus Node
                </button>
            </div>
        </div>
    </div>
</div>

{{-- TAB 4: DOCS / NOTES --}}
<div id="ws_docs" class="cd-pane">
    <div class="cd-card" style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div style="font-size:0.84rem;font-weight:800;color:var(--text);">Dokumen, Brief &amp; SOP</div>
        <button type="button" class="cd-btn prim" onclick="openDocModal()"><i class="fa-solid fa-plus"></i> Buat Dokumen</button>
    </div>
    <div id="wsDocsGrid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;"></div>
</div>

{{-- TAB 5: HVM CLOUD FILES --}}
<div id="ws_cloud" class="cd-pane">
    <div class="cd-card" style="padding:14px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="font-size:0.86rem;font-weight:800;color:var(--text);">File Terhubung ke HVM Cloud</div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Preview, unduh, atau lampirkan file langsung ke Task &amp; Mapping tanpa duplikasi.</div>
        </div>
        <a href="{{ route('cloud.index') }}" target="_blank" class="cd-btn prim"><i class="fa-solid fa-cloud-arrow-up"></i> Buka HVM Cloud</a>
    </div>
    <div class="cd-card">
        @if($workspaceCloudFiles->count())
            <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">
                @foreach($workspaceCloudFiles as $cf)
                    <div class="cd-kv" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                        <div style="min-width:0;">
                            <div style="font-size:0.78rem;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $cf->name }}</div>
                            <div style="font-size:0.68rem;color:var(--text-muted);">{{ strtoupper((string) ($cf->type ?? 'FILE')) }}</div>
                        </div>
                        <a href="{{ route('cloud.file', $cf->id) }}" target="_blank" class="cd-btn" style="padding:6px 10px;"><i class="fa-solid fa-eye"></i></a>
                    </div>
                @endforeach
            </div>
        @else
            <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:0.78rem;">Belum ada file di folder HVM Cloud workspace ini.</div>
        @endif
    </div>
</div>

{{-- TAB 6: AI NOTULEN --}}
<div id="ws_notulen" class="cd-pane">
    <div class="cd-card" style="padding:14px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="font-size:0.86rem;font-weight:800;color:var(--text);">Integrasi AI Notulen</div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Ubah hasil meeting menjadi Task Board, Mind Map, atau Dokumen Workspace dalam 1 klik.</div>
        </div>
        <a href="{{ route('ai.meeting.index') }}" target="_blank" class="cd-btn prim"><i class="fa-solid fa-microphone-lines"></i> Buka AI Meeting</a>
    </div>
    @forelse($notulens as $nt)
        <div class="cd-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                <div style="min-width:0;flex:1;">
                    <div style="font-size:0.9rem;font-weight:800;color:var(--text);">{{ $nt->title ?: ('Meeting #' . $nt->id) }}</div>
                    <div style="font-size:0.72rem;color:var(--text-muted);margin-top:3px;">
                        {{ $nt->client_name ?: 'Internal / Umum' }} &bull; {{ $nt->created_at ?? '-' }}
                    </div>
                    <div style="font-size:0.76rem;color:var(--text-soft);margin-top:8px;line-height:1.45;">
                        {{ \Illuminate\Support\Str::limit(strip_tags((string) ($nt->notulen ?? '')), 220) }}
                    </div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button type="button" class="cd-btn prim" onclick="notulenToTasks({{ $nt->id }}, this)"><i class="fa-solid fa-list-check"></i> Generate Tasks</button>
                    <button type="button" class="cd-btn" onclick="notulenToMap({{ $nt->id }}, this)"><i class="fa-solid fa-diagram-project"></i> Generate Mapping</button>
                    <button type="button" class="cd-btn" onclick="notulenToDoc({{ $nt->id }}, this)"><i class="fa-solid fa-file-lines"></i> Simpan ke Docs</button>
                </div>
            </div>
        </div>
    @empty
        <div class="cd-card" style="text-align:center;color:var(--text-muted);padding:28px;font-size:0.78rem;">Belum ada riwayat AI Notulen untuk client/workspace ini.</div>
    @endforelse
</div>

{{-- MODAL: TASK DETAIL / CREATE --}}
<div class="ws-modal" id="wsTaskModal" onclick="if(event.target===this) closeModal('wsTaskModal')">
    <div class="ws-modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <div style="font-size:1rem;font-weight:800;color:var(--text);" id="tmTitleHead">Tambah Task</div>
            <button type="button" onclick="closeModal('wsTaskModal')" style="background:none;border:none;color:var(--text-muted);font-size:1.3rem;cursor:pointer;">&times;</button>
        </div>
        <input type="hidden" id="tmId">
        <div style="display:flex;flex-direction:column;gap:10px;">
            <div>
                <div class="cd-kv-lbl">Judul Task</div>
                <input type="text" id="tmTitle" class="cd-inp" placeholder="Apa yang perlu dikerjakan?">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div>
                    <div class="cd-kv-lbl">Status</div>
                    <select id="tmStatus" class="cd-inp">
                        @foreach($statusCols as $sk => $sl)
                            <option value="{{ $sk }}">{{ $sl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div class="cd-kv-lbl">Priority</div>
                    <select id="tmPriority" class="cd-inp">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div>
                    <div class="cd-kv-lbl">Assignee (Team)</div>
                    <select id="tmAssignee" class="cd-inp">
                        <option value="">-- Belum Ditentukan --</option>
                        @foreach($teams as $tm)
                            <option value="{{ $tm->team_id }}">{{ $tm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div class="cd-kv-lbl">Deadline</div>
                    <input type="date" id="tmDue" class="cd-inp">
                </div>
            </div>
            <div>
                <div class="cd-kv-lbl">Label Layanan</div>
                <input type="text" id="tmService" class="cd-inp" placeholder="SEO, Web Dev, Sosmed, Ads...">
            </div>
            <div>
                <div class="cd-kv-lbl">Deskripsi</div>
                <textarea id="tmDesc" class="cd-inp" rows="2"></textarea>
            </div>
            <div>
                <div class="cd-kv-lbl">Lampiran File HVM Cloud (Ctrl/Cmd+Click untuk multi)</div>
                <select id="tmCloudFiles" class="cd-inp" multiple style="min-height:74px;">
                    @foreach($allCloudFiles as $cf)
                        <option value="{{ $cf->id }}">{{ $cf->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:6px;flex-wrap:wrap;">
                <button type="button" class="cd-btn danger" id="tmDeleteBtn" style="display:none;" onclick="deleteCurrentTask()"><i class="fa-solid fa-trash"></i> Hapus</button>
                <div style="display:flex;gap:8px;margin-left:auto;">
                    <button type="button" class="cd-btn" onclick="closeModal('wsTaskModal')">Batal</button>
                    <button type="button" class="cd-btn prim" onclick="saveTaskForm()"><i class="fa-solid fa-save"></i> Simpan Task</button>
                </div>
            </div>
        </div>
        <div id="tmCommentsSection" style="display:none;margin-top:16px;padding-top:14px;border-top:1px solid var(--divider);">
            <div class="cd-kv-lbl" style="margin-bottom:8px;">Komentar Tim</div>
            <div id="tmCommentsList" style="display:flex;flex-direction:column;gap:6px;max-height:160px;overflow-y:auto;margin-bottom:8px;"></div>
            <div style="display:flex;gap:6px;">
                <input type="text" id="tmCommentInput" class="cd-inp" style="margin:0;flex:1;" placeholder="Tulis komentar...">
                <button type="button" class="cd-btn prim" onclick="postTaskComment()">Kirim</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: NEW MAP --}}
<div class="ws-modal" id="wsNewMapModal" onclick="if(event.target===this) closeModal('wsNewMapModal')">
    <div class="ws-modal-box" style="max-width:420px;">
        <div style="font-size:1rem;font-weight:800;color:var(--text);margin-bottom:12px;">Buat Mapping Baru</div>
        <div class="cd-kv-lbl">Judul Map</div>
        <input type="text" id="nmTitle" class="cd-inp" placeholder="Contoh: Sitemap Website v1">
        <div class="cd-kv-lbl" style="margin-top:10px;">Jenis Mapping</div>
        <select id="nmType" class="cd-inp">
            <option value="mindmap">Mind Map / Brainstorming</option>
            <option value="sitemap">Website Sitemap</option>
            <option value="seo_cluster">SEO Topic Cluster</option>
            <option value="funnel">Marketing Funnel</option>
            <option value="flowchart">SOP Flowchart</option>
        </select>
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
            <button type="button" class="cd-btn" onclick="closeModal('wsNewMapModal')">Batal</button>
            <button type="button" class="cd-btn prim" onclick="createNewMap()">Buat Map</button>
        </div>
    </div>
</div>

{{-- MODAL: DOC EDITOR --}}
<div class="ws-modal" id="wsDocModal" onclick="if(event.target===this) closeModal('wsDocModal')">
    <div class="ws-modal-box">
        <div style="font-size:1rem;font-weight:800;color:var(--text);margin-bottom:12px;" id="dmHead">Buat Dokumen</div>
        <input type="hidden" id="dmId">
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px;">
            <div>
                <div class="cd-kv-lbl">Judul Dokumen</div>
                <input type="text" id="dmTitle" class="cd-inp" placeholder="Judul brief / SOP...">
            </div>
            <div>
                <div class="cd-kv-lbl">Kategori</div>
                <select id="dmCategory" class="cd-inp">
                    <option value="brief">Brief</option>
                    <option value="sop">SOP</option>
                    <option value="copywriting">Copywriting</option>
                    <option value="meeting_summary">Ringkasan Meeting</option>
                    <option value="other">Lainnya</option>
                </select>
            </div>
        </div>
        <div style="margin-top:10px;">
            <div class="cd-kv-lbl">Isi Dokumen</div>
            <textarea id="dmContent" class="cd-inp" rows="9" placeholder="Tulis catatan, brief, atau SOP di sini..."></textarea>
        </div>
        <div style="display:flex;justify-content:space-between;gap:8px;margin-top:14px;">
            <button type="button" class="cd-btn danger" id="dmDeleteBtn" style="display:none;" onclick="deleteCurrentDoc()"><i class="fa-solid fa-trash"></i> Hapus</button>
            <div style="display:flex;gap:8px;margin-left:auto;">
                <button type="button" class="cd-btn" onclick="closeModal('wsDocModal')">Batal</button>
                <button type="button" class="cd-btn prim" onclick="saveDocForm()"><i class="fa-solid fa-save"></i> Simpan Dokumen</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const WS_ID = {{ $workspace->id }};
const WS_CSRF = '{{ csrf_token() }}';
const STATUS_COLS = @json($statusCols);
const TEAMS_MAP = @json($teamsMap);
const SEO_KEYWORDS = @json($seoKeywords);

let WS_TASKS = @json($workspace->tasks);
let WS_MAPS = @json($workspace->maps);
let WS_DOCS = @json($workspace->docs);
let taskViewMode = 'kanban';
let activeMapId = WS_MAPS.length ? WS_MAPS[0].id : null;
let selectedNodeId = null;
let connectMode = false;
let connectFromId = null;

function escH(s){ return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
function closeModal(id){ document.getElementById(id)?.classList.remove('open'); }
function switchWsTab(tab, btn){
    document.querySelectorAll('.cd-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.cd-pane').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.getElementById('ws_' + tab)?.classList.add('active');
    if (tab === 'mapping') renderMapSelectAndCanvas();
}
function updateCounts(){
    const total = WS_TASKS.length;
    const done = WS_TASKS.filter(t => t.status === 'done').length;
    const pct = total ? Math.round((done / total) * 100) : 0;
    document.getElementById('wsTabTaskCount').textContent = total;
    document.getElementById('wsTabMapCount').textContent = WS_MAPS.length;
    document.getElementById('wsTabDocCount').textContent = WS_DOCS.length;
    document.getElementById('ovTotalTasks').textContent = total;
    document.getElementById('ovDoneTasks').textContent = `${done} (${pct}%)`;
    document.getElementById('ovTotalMaps').textContent = WS_MAPS.length;
    document.getElementById('ovTotalDocs').textContent = WS_DOCS.length;
}

/* ===== TASKS ===== */
function setTaskView(m){
    taskViewMode = m;
    document.getElementById('btnViewKanban').classList.toggle('prim', m === 'kanban');
    document.getElementById('btnViewList').classList.toggle('prim', m === 'list');
    document.getElementById('wsKanbanWrap').style.display = m === 'kanban' ? 'grid' : 'none';
    document.getElementById('wsListWrap').style.display = m === 'list' ? 'block' : 'none';
    renderTasks();
}
function prioBadge(p){
    if (p === 'urgent' || p === 'high') return `<span class="cd-pill red">${escH(p)}</span>`;
    if (p === 'medium') return `<span class="cd-pill amber">${escH(p)}</span>`;
    return `<span class="cd-pill">${escH(p || 'low')}</span>`;
}
function renderTasks(){
    updateCounts();
    const kanban = document.getElementById('wsKanbanWrap');
    const listWrap = document.getElementById('wsListWrap');
    if (kanban) {
        kanban.innerHTML = Object.entries(STATUS_COLS).map(([sk, sl]) => {
            const items = WS_TASKS.filter(t => t.status === sk);
            return `<div class="ws-col">
                <div class="ws-col-head"><span>${escH(sl)}</span><span class="cd-pill">${items.length}</span></div>
                ${items.map(t => {
                    const tm = TEAMS_MAP[t.assignee_team_id] || null;
                    const av = tm ? (tm.photo ? `<img src="/uploads/teams/${escH(tm.photo)}" class="ws-avatar-sm">` : `<span class="ws-avatar-sm">${escH((tm.name||'T').slice(0,2).toUpperCase())}</span>`) : '';
                    return `<div class="ws-task-card" onclick="openTaskModal(${t.id})">
                        <div class="ws-task-title">${escH(t.title)}</div>
                        <div style="display:flex;gap:4px;flex-wrap:wrap;">${prioBadge(t.priority)}${t.service_label ? `<span class="cd-pill">${escH(t.service_label)}</span>` : ''}</div>
                        <div class="ws-task-foot">
                            <span>${t.due_date ? escH(t.due_date) : '-'}</span>
                            <span>${av}</span>
                        </div>
                    </div>`;
                }).join('')}
            </div>`;
        }).join('');
    }
    if (listWrap) {
        listWrap.innerHTML = WS_TASKS.length ? `<table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
            <thead><tr style="text-align:left;color:var(--text-muted);border-bottom:1px solid var(--divider);">
                <th style="padding:8px;">Task</th><th style="padding:8px;">Status</th><th style="padding:8px;">Priority</th><th style="padding:8px;">Assignee</th><th style="padding:8px;">Deadline</th>
            </tr></thead>
            <tbody>${WS_TASKS.map(t => {
                const tm = TEAMS_MAP[t.assignee_team_id];
                return `<tr style="border-bottom:1px solid var(--divider);cursor:pointer;" onclick="openTaskModal(${t.id})">
                    <td style="padding:9px 8px;font-weight:700;">${escH(t.title)}</td>
                    <td style="padding:9px 8px;"><span class="cd-pill">${escH(STATUS_COLS[t.status] || t.status)}</span></td>
                    <td style="padding:9px 8px;">${prioBadge(t.priority)}</td>
                    <td style="padding:9px 8px;">${escH(tm ? tm.name : '-')}</td>
                    <td style="padding:9px 8px;">${escH(t.due_date || '-')}</td>
                </tr>`;
            }).join('')}</tbody>
        </table>` : '<div style="text-align:center;padding:24px;color:var(--text-muted);">Belum ada task.</div>';
    }
}
function openTaskModal(taskId = null){
    const t = taskId ? WS_TASKS.find(x => x.id === taskId) : null;
    document.getElementById('tmId').value = t ? t.id : '';
    document.getElementById('tmTitleHead').textContent = t ? 'Detail & Edit Task' : 'Tambah Task Baru';
    document.getElementById('tmTitle').value = t ? t.title : '';
    document.getElementById('tmStatus').value = t ? t.status : 'todo';
    document.getElementById('tmPriority').value = t ? t.priority : 'medium';
    document.getElementById('tmAssignee').value = t ? (t.assignee_team_id || '') : '';
    document.getElementById('tmDue').value = t ? (t.due_date || '') : '';
    document.getElementById('tmService').value = t ? (t.service_label || '') : '';
    document.getElementById('tmDesc').value = t ? (t.description || '') : '';
    const selCf = document.getElementById('tmCloudFiles');
    const chosen = (t && Array.isArray(t.cloud_file_ids)) ? t.cloud_file_ids.map(String) : [];
    Array.from(selCf.options).forEach(o => o.selected = chosen.includes(o.value));
    document.getElementById('tmDeleteBtn').style.display = t ? 'inline-flex' : 'none';
    const cSec = document.getElementById('tmCommentsSection');
    if (t) {
        cSec.style.display = 'block';
        renderComments(t.comments || []);
    } else {
        cSec.style.display = 'none';
    }
    document.getElementById('wsTaskModal').classList.add('open');
}
function renderComments(comments){
    const box = document.getElementById('tmCommentsList');
    box.innerHTML = comments.length ? comments.map(c => `<div style="padding:7px 10px;border-radius:10px;background:var(--pill-bg);font-size:0.74rem;"><strong>${escH(c.author_name)}</strong>: ${escH(c.body)}</div>`).join('') : '<div style="font-size:0.72rem;color:var(--text-muted);">Belum ada komentar.</div>';
}
async function saveTaskForm(){
    const id = document.getElementById('tmId').value;
    const payload = {
        title: document.getElementById('tmTitle').value.trim(),
        status: document.getElementById('tmStatus').value,
        priority: document.getElementById('tmPriority').value,
        assignee_team_id: document.getElementById('tmAssignee').value,
        due_date: document.getElementById('tmDue').value,
        service_label: document.getElementById('tmService').value,
        description: document.getElementById('tmDesc').value,
        cloud_file_ids: Array.from(document.getElementById('tmCloudFiles').selectedOptions).map(o => parseInt(o.value, 10))
    };
    if (!payload.title) return alert('Judul task wajib diisi.');
    const url = id ? `/dashboard/workspace/${WS_ID}/tasks/${id}` : `/dashboard/workspace/${WS_ID}/tasks`;
    const r = await fetch(url, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'}, body:JSON.stringify(payload) });
    const res = await r.json();
    if (!res.ok) return alert(res.message || 'Gagal menyimpan task');
    if (id) WS_TASKS = WS_TASKS.map(x => x.id === res.task.id ? res.task : x);
    else WS_TASKS.unshift(res.task);
    closeModal('wsTaskModal');
    renderTasks();
}
async function deleteCurrentTask(){
    const id = document.getElementById('tmId').value;
    if (!id || !confirm('Hapus task ini?')) return;
    await fetch(`/dashboard/workspace/${WS_ID}/tasks/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'} });
    WS_TASKS = WS_TASKS.filter(x => String(x.id) !== String(id));
    closeModal('wsTaskModal');
    renderTasks();
}
async function postTaskComment(){
    const id = document.getElementById('tmId').value;
    const inp = document.getElementById('tmCommentInput');
    const body = inp.value.trim();
    if (!id || !body) return;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/tasks/${id}/comments`, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'}, body:JSON.stringify({body}) });
    const res = await r.json();
    if (res.ok) {
        inp.value = '';
        const t = WS_TASKS.find(x => String(x.id) === String(id));
        if (t) { t.comments = t.comments || []; t.comments.push(res.comment); renderComments(t.comments); }
    }
}

/* ===== MAPPING CANVAS ===== */
function getActiveMap(){ return WS_MAPS.find(m => String(m.id) === String(activeMapId)) || null; }
function renderMapSelectAndCanvas(){
    const sel = document.getElementById('wsMapSelect');
    sel.innerHTML = WS_MAPS.length ? WS_MAPS.map(m => `<option value="${m.id}" ${String(m.id)===String(activeMapId)?'selected':''}>${escH(m.title)} (${escH(m.map_type)})</option>`).join('') : '<option value="">Belum ada Map</option>';
    renderCanvas();
}
function loadSelectedMap(){
    activeMapId = document.getElementById('wsMapSelect').value;
    selectedNodeId = null;
    renderCanvas();
}
function renderCanvas(){
    const map = getActiveMap();
    const nodesBox = document.getElementById('wsCanvasNodes');
    const svg = document.getElementById('wsCanvasSvg');
    if (!map) {
        nodesBox.innerHTML = '<div style="padding:40px;color:var(--text-muted);font-size:0.82rem;">Klik <strong>Map Baru</strong> atau generate dari AI Notulen untuk membuat Mapping.</div>';
        svg.innerHTML = '';
        document.getElementById('wsNodeInspectorEmpty').style.display = 'block';
        document.getElementById('wsNodeInspectorBody').style.display = 'none';
        return;
    }
    const nodes = map.nodes_json || [];
    const edges = map.edges_json || [];
    nodesBox.innerHTML = nodes.map(n => `
        <div class="ws-node ${n.id === selectedNodeId ? 'selected' : ''}" data-nid="${escH(n.id)}"
             style="left:${Number(n.x||40)}px;top:${Number(n.y||40)}px;border-color:${escH(n.color||'var(--card-border)')};"
             onmousedown="startDragNode(event, '${escH(n.id)}')" ontouchstart="startDragNode(event, '${escH(n.id)}')">
            <div class="ws-node-title">${escH(n.label)}</div>
            <div class="ws-node-badges">
                ${n.linked_task_id ? '<span class="cd-pill lime">Task</span>' : ''}
                ${n.cloud_file_id ? '<span class="cd-pill">Cloud</span>' : ''}
            </div>
        </div>
    `).join('');

    svg.innerHTML = edges.map(e => {
        const a = nodes.find(n => n.id === e.from);
        const b = nodes.find(n => n.id === e.to);
        if (!a || !b) return '';
        const x1 = Number(a.x||0) + 85, y1 = Number(a.y||0) + 24;
        const x2 = Number(b.x||0) + 85, y2 = Number(b.y||0) + 24;
        const cx = (x1 + x2) / 2;
        return `<path d="M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}" stroke="rgba(161,255,90,0.65)" stroke-width="2.2" fill="none"/>`;
    }).join('');

    const selNode = nodes.find(n => n.id === selectedNodeId);
    document.getElementById('wsNodeInspectorEmpty').style.display = selNode ? 'none' : 'block';
    document.getElementById('wsNodeInspectorBody').style.display = selNode ? 'flex' : 'none';
    if (selNode) {
        document.getElementById('niLabel').value = selNode.label || '';
        document.getElementById('niColor').value = selNode.color || '#a1ff5a';
        document.getElementById('niCloud').value = selNode.cloud_file_id || '';
        document.getElementById('niNotes').value = selNode.notes || '';
    }
}
function startDragNode(ev, nid){
    ev.stopPropagation();
    if (connectMode) {
        if (!connectFromId) { connectFromId = nid; selectedNodeId = nid; renderCanvas(); return; }
        if (connectFromId !== nid) {
            const map = getActiveMap();
            map.edges_json = map.edges_json || [];
            if (!map.edges_json.some(e => e.from === connectFromId && e.to === nid)) {
                map.edges_json.push({ from: connectFromId, to: nid });
            }
        }
        connectFromId = null; connectMode = false;
        document.getElementById('btnConnectMode').classList.remove('prim');
        selectedNodeId = nid; renderCanvas(); return;
    }
    selectedNodeId = nid;
    renderCanvas();
    const map = getActiveMap();
    const node = (map?.nodes_json || []).find(n => n.id === nid);
    if (!node) return;
    const pt = ev.touches ? ev.touches[0] : ev;
    const sx = pt.clientX, sy = pt.clientY, ox = Number(node.x||0), oy = Number(node.y||0);
    const onMove = (me) => {
        const mp = me.touches ? me.touches[0] : me;
        node.x = Math.max(10, ox + (mp.clientX - sx));
        node.y = Math.max(10, oy + (mp.clientY - sy));
        const el = document.querySelector(`.ws-node[data-nid="${nid}"]`);
        if (el) { el.style.left = node.x + 'px'; el.style.top = node.y + 'px'; }
        const svg = document.getElementById('wsCanvasSvg');
        const nodes = map.nodes_json || [];
        svg.innerHTML = (map.edges_json || []).map(e => {
            const a = nodes.find(n => n.id === e.from), b = nodes.find(n => n.id === e.to);
            if (!a || !b) return '';
            const x1 = Number(a.x||0)+85, y1 = Number(a.y||0)+24, x2 = Number(b.x||0)+85, y2 = Number(b.y||0)+24, cx = (x1+x2)/2;
            return `<path d="M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}" stroke="rgba(161,255,90,0.65)" stroke-width="2.2" fill="none"/>`;
        }).join('');
    };
    const onUp = () => {
        document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp);
        document.removeEventListener('touchmove', onMove); document.removeEventListener('touchend', onUp);
    };
    document.addEventListener('mousemove', onMove); document.addEventListener('mouseup', onUp);
    document.addEventListener('touchmove', onMove, {passive:false}); document.addEventListener('touchend', onUp);
}
function toggleConnectMode(){
    connectMode = !connectMode; connectFromId = null;
    document.getElementById('btnConnectMode').classList.toggle('prim', connectMode);
}
function addMapNode(){
    const map = getActiveMap();
    if (!map) return openNewMapModal();
    const id = 'n_' + Date.now();
    map.nodes_json = map.nodes_json || [];
    map.nodes_json.push({ id, label: 'Node Baru', x: 120 + (map.nodes_json.length * 30) % 420, y: 120 + (map.nodes_json.length * 25) % 260, color: '#38bdf8', notes: '', cloud_file_id: null, linked_task_id: null });
    if (selectedNodeId) { map.edges_json = map.edges_json || []; map.edges_json.push({ from: selectedNodeId, to: id }); }
    selectedNodeId = id;
    renderCanvas();
}
function updateSelectedNode(){
    const map = getActiveMap();
    const n = (map?.nodes_json || []).find(x => x.id === selectedNodeId);
    if (!n) return;
    n.label = document.getElementById('niLabel').value;
    n.color = document.getElementById('niColor').value;
    n.cloud_file_id = document.getElementById('niCloud').value ? parseInt(document.getElementById('niCloud').value, 10) : null;
    n.notes = document.getElementById('niNotes').value;
    const el = document.querySelector(`.ws-node[data-nid="${n.id}"]`);
    if (el) { el.style.borderColor = n.color; el.querySelector('.ws-node-title').textContent = n.label; }
}
function deleteSelectedNode(){
    const map = getActiveMap();
    if (!map || !selectedNodeId) return;
    map.nodes_json = (map.nodes_json || []).filter(n => n.id !== selectedNodeId);
    map.edges_json = (map.edges_json || []).filter(e => e.from !== selectedNodeId && e.to !== selectedNodeId);
    selectedNodeId = null;
    renderCanvas();
}
function openNewMapModal(){ document.getElementById('wsNewMapModal').classList.add('open'); }
async function createNewMap(){
    const title = document.getElementById('nmTitle').value.trim() || 'Mapping Baru';
    const map_type = document.getElementById('nmType').value;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/maps`, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'}, body:JSON.stringify({title, map_type}) });
    const res = await r.json();
    if (res.ok) { WS_MAPS.unshift(res.map); activeMapId = res.map.id; closeModal('wsNewMapModal'); updateCounts(); renderMapSelectAndCanvas(); }
}
async function saveCurrentMap(){
    const map = getActiveMap(); if (!map) return;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/maps/${map.id}`, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'}, body:JSON.stringify({title:map.title, nodes_json:map.nodes_json, edges_json:map.edges_json}) });
    const res = await r.json();
    if (res.ok) alert('Mapping berhasil disimpan!');
}
async function convertSelectedNodeToTask(){
    const map = getActiveMap();
    const n = (map?.nodes_json || []).find(x => x.id === selectedNodeId);
    if (!map || !n) return;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/maps/${map.id}/node-to-task`, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'}, body:JSON.stringify({node_id:n.id, title:n.label, notes:n.notes, cloud_file_id:n.cloud_file_id}) });
    const res = await r.json();
    if (res.ok) {
        n.linked_task_id = res.task.id;
        WS_TASKS.unshift(res.task);
        renderTasks();
        renderCanvas();
        alert(`Node "${n.label}" berhasil dijadikan Task!`);
    }
}
function pullSeoKeywordsToMap(){
    const map = getActiveMap();
    if (!map) return alert('Buat Map terlebih dahulu.');
    map.nodes_json = map.nodes_json || [];
    map.edges_json = map.edges_json || [];
    const root = map.nodes_json[0] || null;
    SEO_KEYWORDS.slice(0, 12).forEach((kw, idx) => {
        const nid = 'kw_' + Date.now() + '_' + idx;
        map.nodes_json.push({ id: nid, label: kw, x: 60 + ((idx % 4) * 230), y: 260 + (Math.floor(idx / 4) * 95), color: '#a855f7', notes: 'Keyword SEO', cloud_file_id: null, linked_task_id: null });
        if (root) map.edges_json.push({ from: root.id, to: nid });
    });
    renderCanvas();
}
function exportMapPng(){
    const map = getActiveMap(); if (!map) return;
    const c = document.createElement('canvas'); c.width = 1400; c.height = 900;
    const ctx = c.getContext('2d');
    ctx.fillStyle = '#0f1117'; ctx.fillRect(0, 0, 1400, 900);
    const nodes = map.nodes_json || [], edges = map.edges_json || [];
    ctx.strokeStyle = '#a1ff5a'; ctx.lineWidth = 2;
    edges.forEach(e => {
        const a = nodes.find(n => n.id === e.from), b = nodes.find(n => n.id === e.to);
        if (!a || !b) return;
        ctx.beginPath(); ctx.moveTo(Number(a.x||0)+85, Number(a.y||0)+24); ctx.lineTo(Number(b.x||0)+85, Number(b.y||0)+24); ctx.stroke();
    });
    nodes.forEach(n => {
        const x = Number(n.x||0), y = Number(n.y||0);
        ctx.fillStyle = '#181b23'; ctx.strokeStyle = n.color || '#a1ff5a'; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.roundRect(x, y, 180, 48, 12); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#ffffff'; ctx.font = 'bold 13px sans-serif';
        ctx.fillText(String(n.label||'').slice(0, 24), x + 12, y + 29);
    });
    const a = document.createElement('a'); a.download = (map.title || 'mapping') + '.png'; a.href = c.toDataURL('image/png'); a.click();
}

/* ===== DOCS ===== */
function renderDocs(){
    updateCounts();
    const g = document.getElementById('wsDocsGrid');
    g.innerHTML = WS_DOCS.length ? WS_DOCS.map(d => `
        <div class="cd-card" style="margin-bottom:0;cursor:pointer;" onclick="openDocModal(${d.id})">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                <strong style="font-size:0.88rem;color:var(--text);">${escH(d.title)}</strong>
                <span class="cd-pill">${escH(d.category)}</span>
            </div>
            <div style="font-size:0.75rem;color:var(--text-muted);line-height:1.45;white-space:pre-line;max-height:70px;overflow:hidden;">${escH(d.content || '-')}</div>
        </div>
    `).join('') : '<div class="cd-card" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">Belum ada dokumen.</div>';
}
function openDocModal(docId = null){
    const d = docId ? WS_DOCS.find(x => x.id === docId) : null;
    document.getElementById('dmId').value = d ? d.id : '';
    document.getElementById('dmHead').textContent = d ? 'Edit Dokumen' : 'Buat Dokumen Baru';
    document.getElementById('dmTitle').value = d ? d.title : '';
    document.getElementById('dmCategory').value = d ? d.category : 'brief';
    document.getElementById('dmContent').value = d ? (d.content || '') : '';
    document.getElementById('dmDeleteBtn').style.display = d ? 'inline-flex' : 'none';
    document.getElementById('wsDocModal').classList.add('open');
}
async function saveDocForm(){
    const id = document.getElementById('dmId').value;
    const payload = { title: document.getElementById('dmTitle').value.trim(), category: document.getElementById('dmCategory').value, content: document.getElementById('dmContent').value };
    if (!payload.title) return alert('Judul dokumen wajib diisi.');
    const url = id ? `/dashboard/workspace/${WS_ID}/docs/${id}` : `/dashboard/workspace/${WS_ID}/docs`;
    const r = await fetch(url, { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'}, body:JSON.stringify(payload) });
    const res = await r.json();
    if (!res.ok) return alert(res.message || 'Gagal menyimpan');
    if (id) WS_DOCS = WS_DOCS.map(x => x.id === res.doc.id ? res.doc : x);
    else WS_DOCS.unshift(res.doc);
    closeModal('wsDocModal');
    renderDocs();
}
async function deleteCurrentDoc(){
    const id = document.getElementById('dmId').value;
    if (!id || !confirm('Hapus dokumen ini?')) return;
    await fetch(`/dashboard/workspace/${WS_ID}/docs/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'} });
    WS_DOCS = WS_DOCS.filter(x => String(x.id) !== String(id));
    closeModal('wsDocModal');
    renderDocs();
}

/* ===== AI NOTULEN SYNC ===== */
async function notulenToTasks(nid, btn){
    btn.disabled = true;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/notulen/${nid}/generate-tasks`, { method:'POST', headers:{'X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'} });
    const res = await r.json();
    btn.disabled = false;
    if (res.ok) { WS_TASKS = [...res.tasks, ...WS_TASKS]; renderTasks(); alert(`${res.count} task berhasil dibuat dari AI Notulen!`); }
}
async function notulenToMap(nid, btn){
    btn.disabled = true;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/notulen/${nid}/generate-map`, { method:'POST', headers:{'X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'} });
    const res = await r.json();
    btn.disabled = false;
    if (res.ok) { WS_MAPS.unshift(res.map); activeMapId = res.map.id; updateCounts(); alert(`Mapping "${res.map.title}" berhasil dibuat!`); }
}
async function notulenToDoc(nid, btn){
    btn.disabled = true;
    const r = await fetch(`/dashboard/workspace/${WS_ID}/notulen/${nid}/import-doc`, { method:'POST', headers:{'X-CSRF-TOKEN':WS_CSRF,'Accept':'application/json'} });
    const res = await r.json();
    btn.disabled = false;
    if (res.ok) { WS_DOCS.unshift(res.doc); renderDocs(); alert(`Dokumen "${res.doc.title}" berhasil disimpan!`); }
}

renderTasks();
renderDocs();
renderMapSelectAndCanvas();
</script>
@endpush
