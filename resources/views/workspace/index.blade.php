@extends('layouts.app')

@section('title', 'Workspace | HVM Digital')

@push('styles')
<style>
.ws-head { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:16px; }
.ws-head h1 { font-size:1.5rem; font-weight:800; color:var(--text); margin:0; letter-spacing:-0.3px; }
.ws-head p { font-size:0.78rem; color:var(--text-muted); margin-top:4px; }

.cd-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 15px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.76rem; font-weight:700; text-decoration:none; cursor:pointer; font-family:inherit; transition:0.16s; }
.cd-btn:hover { border-color:var(--lime-solid); }
.cd-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

.ws-bar {
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:18px;
    padding:12px 14px; box-shadow:var(--card-shadow); display:flex; align-items:center;
    justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:16px;
}
.ws-pills { display:flex; gap:6px; flex-wrap:wrap; }
.ws-filter-pill {
    padding:7px 14px; border-radius:999px; border:1px solid var(--card-border);
    background:var(--pill-bg); color:var(--text-muted); font-size:0.74rem; font-weight:700;
    text-decoration:none; transition:0.15s;
}
.ws-filter-pill.active { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }
.ws-search { position:relative; flex:1; min-width:200px; max-width:320px; }
.ws-search i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:0.75rem; }
.ws-search input {
    width:100%; padding:8px 12px 8px 32px; border-radius:999px; border:1px solid var(--card-border);
    background:var(--pill-bg); color:var(--text); font-size:0.78rem; outline:none; font-family:inherit;
}
.ws-search input:focus { border-color:var(--lime-solid); }

.ws-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
.ws-card {
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px;
    padding:18px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:12px;
    text-decoration:none; color:var(--text); transition:transform 0.18s, border-color 0.18s, box-shadow 0.18s;
}
.ws-card:hover { transform:translateY(-2px); border-color:var(--lime-solid); box-shadow:0 14px 32px rgba(0,0,0,0.18); }
.ws-card-top { display:flex; align-items:center; gap:12px; min-width:0; }
.ws-logo {
    width:46px; height:46px; border-radius:14px; background:var(--pill-bg); border:1px solid var(--card-border);
    display:flex; align-items:center; justify-content:center; font-size:1rem; font-weight:800;
    color:var(--lime-solid); overflow:hidden; flex-shrink:0;
}
html[data-theme="light"] .ws-logo { color:#0f172a; }
.ws-logo img { width:100%; height:100%; object-fit:cover; }
.ws-name { font-size:0.96rem; font-weight:800; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ws-sub { font-size:0.72rem; color:var(--text-muted); margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ws-desc { font-size:0.76rem; color:var(--text-muted); line-height:1.45; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; min-height:2.2em; }
.ws-prog { height:4px; background:var(--divider); border-radius:999px; overflow:hidden; }
.ws-prog-fill { height:100%; background:var(--lime-solid); border-radius:999px; }
.ws-meta { display:flex; align-items:center; justify-content:space-between; gap:8px; font-size:0.71rem; color:var(--text-muted); padding-top:8px; border-top:1px solid var(--divider); flex-wrap:wrap; }
.cd-pill { display:inline-flex; align-items:center; gap:4px; padding:3px 9px; border-radius:999px; font-size:0.66rem; font-weight:800; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); }
.cd-pill.lime { background:rgba(161,255,90,0.16); border-color:rgba(161,255,90,0.35); color:#a1ff5a; }
html[data-theme="light"] .cd-pill.lime { background:#ecfccb; border-color:#bef264; color:#365314; }

.ws-modal { position:fixed; inset:0; background:rgba(0,0,0,0.62); backdrop-filter:blur(6px); z-index:2000; display:none; align-items:center; justify-content:center; padding:16px; }
.ws-modal.open { display:flex; }
.ws-modal-box { width:100%; max-width:500px; background:var(--card-solid, #151821); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:0 24px 60px rgba(0,0,0,0.45); }
html[data-theme="light"] .ws-modal-box { background:#ffffff; }
.ws-inp { width:100%; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); border-radius:10px; padding:9px 11px; font-size:0.8rem; font-family:inherit; margin-top:5px; }
.ws-inp:focus { outline:none; border-color:var(--lime-solid); }
.ws-lbl { font-size:0.68rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }

@media (max-width:1024px) { .ws-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
@media (max-width:680px) {
    .ws-grid { grid-template-columns:minmax(0, 1fr); }
    .ws-search { max-width:100%; width:100%; }
}
</style>
@endpush

@section('content')
@if(session('popup'))
    <div style="margin-bottom:12px;padding:11px 16px;border-radius:14px;background:rgba(34,197,94,0.12);border:1px solid rgba(34,197,94,0.35);color:#22c55e;font-size:0.78rem;font-weight:700;">
        <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('popup') }}
    </div>
@endif

<div class="ws-head">
    <div>
        <h1>Workspace</h1>
        <p>Ruang kerja kolaborasi tim: Tasks, Mapping, Docs, HVM Cloud, &amp; AI Notulen.</p>
    </div>
    <button type="button" class="cd-btn prim" onclick="document.getElementById('wsCreateModal').classList.add('open')">
        <i class="fa-solid fa-plus"></i> Buat Workspace
    </button>
</div>

<div class="ws-bar">
    <div class="ws-pills">
        @foreach(['all' => 'Semua', 'client' => 'Client Workspace', 'internal' => 'Internal', 'archived' => 'Arsip'] as $fk => $fl)
            <a href="{{ route('workspace.index', ['type' => $fk, 'q' => $search]) }}" class="ws-filter-pill {{ $filterType === $fk ? 'active' : '' }}">{{ $fl }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('workspace.index') }}" class="ws-search">
        <input type="hidden" name="type" value="{{ $filterType }}">
        <i class="fa-solid fa-search"></i>
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari workspace...">
    </form>
</div>

@if($workspaces->count())
    <div class="ws-grid">
        @foreach($workspaces as $ws)
            @php
                $totalT = (int) ($ws->tasks_count ?? 0);
                $doneT = (int) ($ws->done_tasks_count ?? 0);
                $pct = $totalT > 0 ? (int) round(($doneT / $totalT) * 100) : 0;
                $init = strtoupper(mb_substr($ws->name, 0, 2));
            @endphp
            <a href="{{ route('workspace.show', $ws->id) }}" class="ws-card">
                <div class="ws-card-top">
                    <div class="ws-logo">
                        @if($ws->client && !empty($ws->client->logo_path))
                            <img src="{{ $ws->client->logo_path }}" alt="{{ $init }}">
                        @else
                            <i class="fa-solid {{ $ws->type === 'client' ? 'fa-briefcase' : 'fa-cubes' }}"></i>
                        @endif
                    </div>
                    <div style="min-width:0;flex:1;">
                        <div class="ws-name">{{ $ws->name }}</div>
                        <div class="ws-sub">
                            {{ $ws->type === 'client' ? ($ws->client->company_name ?? 'Client Workspace') : 'Internal HVM' }}
                        </div>
                    </div>
                    <span class="cd-pill {{ $ws->type === 'client' ? 'lime' : '' }}">{{ $ws->type === 'client' ? 'Client' : 'Internal' }}</span>
                </div>

                <div class="ws-desc">{{ $ws->description ?: 'Ruang kolaborasi tasks, mapping, dokumen, & integrasi cloud.' }}</div>

                <div>
                    <div style="display:flex;justify-content:space-between;font-size:0.68rem;color:var(--text-muted);margin-bottom:5px;font-weight:700;">
                        <span>Progress Task</span>
                        <span>{{ $doneT }}/{{ $totalT }} ({{ $pct }}%)</span>
                    </div>
                    <div class="ws-prog"><div class="ws-prog-fill" style="width:{{ $pct }}%;"></div></div>
                </div>

                <div class="ws-meta">
                    <span><i class="fa-solid fa-diagram-project"></i> {{ $ws->maps_count ?? 0 }} Map</span>
                    <span><i class="fa-solid fa-file-lines"></i> {{ $ws->docs_count ?? 0 }} Docs</span>
                    <span><i class="fa-regular fa-clock"></i> {{ $ws->updated_at ? $ws->updated_at->diffForHumans() : '-' }}</span>
                </div>
            </a>
        @endforeach
    </div>
@else
    <div style="background:var(--card-bg);border:1px solid var(--card-border);border-radius:20px;padding:42px 20px;text-align:center;color:var(--text-muted);">
        <i class="fa-solid fa-cubes" style="font-size:2rem;opacity:0.45;margin-bottom:10px;display:block;"></i>
        <div style="font-size:0.9rem;font-weight:700;color:var(--text);">Belum ada Workspace</div>
        <div style="font-size:0.76rem;margin-top:4px;">Klik <strong>Buat Workspace</strong> untuk memulai kolaborasi proyek atau operasional tim.</div>
    </div>
@endif

{{-- MODAL: CREATE WORKSPACE --}}
<div class="ws-modal" id="wsCreateModal" onclick="if(event.target===this) this.classList.remove('open')">
    <div class="ws-modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div style="font-size:1rem;font-weight:800;color:var(--text);">Buat Workspace Baru</div>
            <button type="button" onclick="document.getElementById('wsCreateModal').classList.remove('open')" style="background:none;border:none;color:var(--text-muted);font-size:1.3rem;cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="{{ route('workspace.store') }}" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div>
                <div class="ws-lbl">Nama Workspace</div>
                <input type="text" name="name" class="ws-inp" placeholder="Contoh: Website Redesign PT ABC" required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                    <div class="ws-lbl">Tipe</div>
                    <select name="type" id="wsCreateType" class="ws-inp" onchange="document.getElementById('wsCreateClientWrap').style.display = this.value === 'client' ? '' : 'none'">
                        <option value="client">Client Workspace</option>
                        <option value="internal">Internal Workspace</option>
                    </select>
                </div>
                <div id="wsCreateClientWrap">
                    <div class="ws-lbl">Hubungkan Client</div>
                    <select name="client_id" class="ws-inp">
                        <option value="">-- Pilih Client --</option>
                        @foreach($clientsData as $cl)
                            <option value="{{ $cl->client_id }}">{{ $cl->company_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <div class="ws-lbl">Folder HVM Cloud (Opsional)</div>
                <select name="cloud_folder_id" class="ws-inp">
                    <option value="">-- Semua / Default --</option>
                    @foreach($cloudFolders as $cf)
                        <option value="{{ $cf->id }}">{{ $cf->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <div class="ws-lbl">Deskripsi Singkat</div>
                <textarea name="description" class="ws-inp" rows="2" placeholder="Tujuan atau ruang lingkup workspace..."></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:4px;">
                <button type="button" class="cd-btn" onclick="document.getElementById('wsCreateModal').classList.remove('open')">Batal</button>
                <button type="submit" class="cd-btn prim"><i class="fa-solid fa-check"></i> Buat Workspace</button>
            </div>
        </form>
    </div>
</div>
@endsection
