@extends('layouts.app')

@section('title', $insight->title . ' — AI Meeting')

@push('styles')
<style>
.nt-top-nav { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.nt-back { display:inline-flex; align-items:center; gap:7px; color:var(--text-muted); font-size:0.82rem; font-weight:700; text-decoration:none; }
.nt-back:hover { color:var(--text); }
.nt-top-meta { display:flex; align-items:center; gap:8px; font-size:0.74rem; color:var(--text-muted); }
.nt-pill { padding:4px 10px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); font-size:0.7rem; font-weight:700; color:var(--text); }
.nt-pill.done { background:rgba(161,255,90,0.14); color:var(--neon-main); border-color:rgba(161,255,90,0.28); }
.nt-pill.score { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; }

.nt-header { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:16px; }
.nt-header h1 { font-size:1.55rem; font-weight:700; color:var(--text); line-height:1.2; letter-spacing:-0.3px; }
.nt-header-sub { font-size:0.78rem; color:var(--text-muted); margin-top:4px; }

.nt-meta-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px 18px; box-shadow:var(--card-shadow); display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:16px; }
.nt-meta-lbl { font-size:0.62rem; font-weight:800; text-transform:uppercase; letter-spacing:0.8px; color:var(--text-muted); margin-bottom:4px; }
.nt-meta-val { font-size:0.82rem; font-weight:700; color:var(--text); display:flex; align-items:center; gap:6px; word-break:break-word; }

.nt-actions { display:flex; align-items:center; gap:8px; margin-bottom:16px; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
.nt-actions::-webkit-scrollbar { display:none; }
.nt-act-btn { display:inline-flex; align-items:center; gap:6px; background:var(--card-bg); border:1px solid var(--card-border); color:var(--text); border-radius:12px; padding:8px 13px; font-size:0.76rem; font-weight:700; cursor:pointer; font-family:inherit; white-space:nowrap; box-shadow:var(--card-shadow); }
.nt-act-btn:hover { border-color:var(--lime-solid); }
.nt-act-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

.nt-tabs { display:flex; gap:4px; border-bottom:1px solid var(--divider); margin-bottom:16px; overflow-x:auto; scrollbar-width:none; }
.nt-tabs::-webkit-scrollbar { display:none; }
.nt-tab { background:transparent; border:none; border-bottom:2px solid transparent; padding:10px 14px; color:var(--text-muted); font-size:0.8rem; font-weight:700; cursor:pointer; white-space:nowrap; display:inline-flex; align-items:center; gap:6px; font-family:inherit; }
.nt-tab.active { color:var(--text); border-bottom-color:var(--lime-solid); }

.nt-content-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px 22px; box-shadow:var(--card-shadow); }
.nt-pane { display:none; }
.nt-pane.active { display:block; }
.nt-sec-title { font-size:1.05rem; font-weight:800; color:var(--text); margin-bottom:10px; display:flex; align-items:center; gap:8px; }
.nt-body-text { font-size:0.88rem; color:var(--text); line-height:1.7; white-space:pre-line; }
.nt-divider { height:1px; background:var(--divider); margin:18px 0; }

.nt-tx-area { width:100%; background:var(--input-bg); border:1px solid var(--input-border); border-radius:14px; padding:12px 14px; color:var(--text); font-size:0.84rem; line-height:1.65; font-family:inherit; outline:none; resize:vertical; }
.nt-tx-area:focus { border-color:var(--lime-solid); }

@media (max-width:768px) {
    .nt-header h1 { font-size:1.25rem; }
    .nt-meta-card { grid-template-columns:1fr 1fr; gap:12px; padding:14px; border-radius:18px; }
    .nt-content-card { padding:16px; border-radius:18px; }
    .nt-body-text { font-size:0.84rem; }
}
@media print { .sidebar,.nt-top-nav,.nt-actions,.nt-tabs,.bottom-nav-wrap{display:none!important;} .main-content{margin-left:0!important;width:100%!important;} .nt-pane{display:block!important;margin-bottom:18px;} }
</style>
@endpush

@section('content')
@php
    $modeLabel = $insight->mode === 'meet_tab' ? 'Online Meeting' : ($insight->mode === 'upload' ? 'Upload Audio' : 'Mic Offline');
    $targetName = $insight->client_name ?: ($insight->prospect_name ?: 'Internal / Umum');
    $picName = $insight->client_pic ?: ($insight->prospect_pic ?: ($insight->created_by ?: 'Tim HVM'));
@endphp

<div class="nt-top-nav">
    <a href="{{ route('ai.meeting.index') }}" class="nt-back"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    <div class="nt-top-meta">
        <span><i class="fa-regular fa-calendar"></i> {{ \Carbon\Carbon::parse($insight->created_at)->format('d M Y, H:i') }}</span>
        <span class="nt-pill">{{ $modeLabel }}</span>
    </div>
</div>

<div class="nt-header">
    <div>
        <h1>{{ $insight->title }}</h1>
        <div class="nt-header-sub">{{ $modeLabel }} &bull; {{ $targetName }} &bull; {{ \Carbon\Carbon::parse($insight->created_at)->format('d M Y H:i') }}</div>
    </div>
    <div style="display:flex;gap:6px;flex-shrink:0;align-items:center;">
        @if($insight->deal_score !== null)
            <span class="nt-pill score">Deal {{ $insight->deal_score }}%</span>
        @endif
        <span class="nt-pill done">Selesai</span>
    </div>
</div>

<div class="nt-meta-card">
    <div>
        <div class="nt-meta-lbl">Dibuat</div>
        <div class="nt-meta-val">{{ \Carbon\Carbon::parse($insight->created_at)->format('d M Y, H:i') }}</div>
    </div>
    <div>
        <div class="nt-meta-lbl">Diperbarui</div>
        <div class="nt-meta-val">{{ \Carbon\Carbon::parse($insight->updated_at)->format('d M Y, H:i') }}</div>
    </div>
    <div>
        <div class="nt-meta-lbl">Sumber / Target</div>
        <div class="nt-meta-val">
            <i class="fa-solid {{ $insight->mode === 'meet_tab' ? 'fa-video' : 'fa-microphone' }}" style="color:var(--neon-sec);"></i>
            {{ $targetName }}
        </div>
    </div>
    <div>
        <div class="nt-meta-lbl">PIC / Pembicara</div>
        <div class="nt-meta-val"><i class="fa-solid fa-users" style="color:var(--text-muted);"></i> {{ $picName }}</div>
    </div>
    <div>
        <div class="nt-meta-lbl">Dicatat Oleh</div>
        <div class="nt-meta-val">{{ $insight->created_by ?: 'Tim HVM' }}</div>
    </div>
    <div>
        <div class="nt-meta-lbl">AI Status</div>
        <div class="nt-meta-val"><i class="fa-solid fa-circle-check" style="color:var(--neon-main);"></i> Completed</div>
    </div>
</div>

<div class="nt-actions">
    <button type="button" class="nt-act-btn" onclick="copyFullInsight()"><i class="fa-regular fa-copy"></i> Salin</button>
    <button type="button" class="nt-act-btn" onclick="exportTxt()"><i class="fa-solid fa-download"></i> Export</button>
    <button type="button" class="nt-act-btn" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
    <button type="button" class="nt-act-btn prim" id="btnReanalyze" onclick="reanalyzeMeeting()"><i class="fa-solid fa-wand-magic-sparkles"></i> Analisa Ulang GLM</button>
</div>

<div class="nt-tabs">
    <button type="button" class="nt-tab active" onclick="switchNtTab('summary', this)"><i class="fa-regular fa-file-lines"></i> Summary &amp; Notulen</button>
    <button type="button" class="nt-tab" onclick="switchNtTab('character', this)"><i class="fa-solid fa-user-check"></i> Karakter PIC</button>
    <button type="button" class="nt-tab" onclick="switchNtTab('company', this)"><i class="fa-solid fa-building"></i> Perusahaan</button>
    <button type="button" class="nt-tab" onclick="switchNtTab('battlecard', this)"><i class="fa-solid fa-chess-knight"></i> Battlecard</button>
    <button type="button" class="nt-tab" onclick="switchNtTab('transcript', this)"><i class="fa-solid fa-align-left"></i> Full Transcript</button>
</div>

<div class="nt-content-card">
    <div id="nt_summary" class="nt-pane active">
        <div class="nt-sec-title"><i class="fa-solid fa-list-check" style="color:var(--lime-solid);"></i> Summary &amp; Action Items</div>
        <div class="nt-body-text" id="txt_notulen">{{ $insight->notulen ?: '-' }}</div>
    </div>

    <div id="nt_character" class="nt-pane">
        <div class="nt-sec-title"><i class="fa-solid fa-user-tie" style="color:var(--neon-sec);"></i> Analisis Karakter PIC</div>
        <div class="nt-body-text" id="txt_char">{{ $insight->character_analysis ?: '-' }}</div>
    </div>

    <div id="nt_company" class="nt-pane">
        <div class="nt-sec-title"><i class="fa-solid fa-building-circle-check" style="color:var(--lime-solid);"></i> Analisis Perusahaan &amp; Peluang</div>
        <div class="nt-body-text" id="txt_comp">{{ $insight->company_analysis ?: '-' }}</div>
    </div>

    <div id="nt_battlecard" class="nt-pane">
        <div class="nt-sec-title"><i class="fa-solid fa-chess" style="color:var(--neon-orange);"></i> Pitching Battlecard</div>
        <div class="nt-body-text" id="txt_battle">{{ $insight->pitching_battlecard ?: '-' }}</div>
    </div>

    <div id="nt_transcript" class="nt-pane">
        <div class="nt-sec-title"><i class="fa-solid fa-microphone-lines" style="color:var(--neon-sec);"></i> Full Transcript</div>
        <textarea id="editTranscript" class="nt-tx-area" rows="10">{{ $insight->transcript }}</textarea>
        <div style="margin-top:10px;display:flex;justify-content:flex-end;">
            <button type="button" class="nt-act-btn prim" onclick="reanalyzeMeeting()"><i class="fa-solid fa-rotate"></i> Simpan &amp; Analisa Ulang</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

function switchNtTab(name, btn) {
    document.querySelectorAll('.nt-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.nt-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('nt_' + name).classList.add('active');
}

function buildPlainReport() {
    return [
        @json($insight->title),
        '====================================',
        'SUMMARY & NOTULEN:\n' + document.getElementById('txt_notulen').textContent,
        '\nKARAKTER PIC:\n' + document.getElementById('txt_char').textContent,
        '\nANALISIS PERUSAHAAN:\n' + document.getElementById('txt_comp').textContent,
        '\nPITCHING BATTLECARD:\n' + document.getElementById('txt_battle').textContent,
    ].join('\n');
}

function copyFullInsight() {
    navigator.clipboard.writeText(buildPlainReport()).then(() => alert('Notulen & analisis berhasil disalin!'));
}

function exportTxt() {
    const blob = new Blob([buildPlainReport()], { type: 'text/plain;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'notulen_meeting_{{ $insight->id }}.txt';
    a.click();
}

async function reanalyzeMeeting() {
    const tx = document.getElementById('editTranscript').value.trim();
    if (!tx) { alert('Transkrip kosong.'); return; }
    const btn = document.getElementById('btnReanalyze');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    try {
        const res = await fetch(@json(route('ai.meeting.analyze')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                id: {{ $insight->id }},
                title: @json($insight->title),
                client_id: @json($insight->client_id),
                prospect_id: @json($insight->prospect_id),
                mode: @json($insight->mode),
                transcript: tx
            })
        });
        const d = await res.json();
        if (d.ok && d.insight) {
            document.getElementById('txt_notulen').textContent = d.insight.notulen || '-';
            document.getElementById('txt_char').textContent = d.insight.character_analysis || '-';
            document.getElementById('txt_comp').textContent = d.insight.company_analysis || '-';
            document.getElementById('txt_battle').textContent = d.insight.pitching_battlecard || '-';
            alert('Analisa GLM diperbarui!');
        } else {
            alert(d.message || 'Gagal menganalisa.');
        }
    } catch (e) {
        alert('Koneksi gagal.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Analisa Ulang GLM';
    }
}
</script>
@endpush
