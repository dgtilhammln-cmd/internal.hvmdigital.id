@extends('layouts.app')

@section('title', 'AI Meeting — HVM Digital')

@push('styles')
<style>
.ai-top-bar { display:flex; align-items:center; gap:8px; margin-bottom:14px; }
.ai-search-wrap { flex:1; position:relative; min-width:0; }
.ai-search-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:0.78rem; pointer-events:none; }
.ai-search { width:100%; background:var(--card-bg); border:1px solid var(--card-border); border-radius:12px; padding:9px 12px 9px 33px; color:var(--text); font-size:0.8rem; font-family:inherit; outline:none; }
.ai-search:focus { border-color:var(--lime-solid); }
.btn-prim { display:inline-flex; align-items:center; gap:6px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:9px 15px; font-size:0.76rem; font-weight:800; cursor:pointer; font-family:inherit; text-decoration:none; white-space:nowrap; }
.btn-sec { display:inline-flex; align-items:center; gap:6px; background:var(--card-bg); color:var(--text); border:1px solid var(--card-border); border-radius:999px; padding:8px 13px; font-size:0.75rem; font-weight:700; cursor:pointer; font-family:inherit; text-decoration:none; white-space:nowrap; }

.ai-alert { background:rgba(255,159,67,0.12); border:1px solid rgba(255,159,67,0.3); color:var(--text); padding:10px 14px; border-radius:14px; font-size:0.76rem; margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }

.ai-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
.ai-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:10px; min-width:0; }
.ai-card-top { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; }
.ai-title { font-size:0.92rem; font-weight:800; color:var(--text); line-height:1.25; }
.ai-sub { font-size:0.7rem; color:var(--text-muted); margin-top:2px; }
.score-pill { padding:4px 9px; border-radius:999px; font-size:0.68rem; font-weight:800; background:var(--lime-solid); color:var(--lime-ink); flex-shrink:0; }
.ai-preview { font-size:0.76rem; color:var(--text-muted); line-height:1.45; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; white-space:pre-line; }
.ai-foot { display:flex; gap:8px; margin-top:auto; padding-top:10px; border-top:1px solid var(--divider); }
.ai-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:5px; padding:8px 10px; border-radius:12px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); font-size:0.74rem; font-weight:700; cursor:pointer; font-family:inherit; }
.ai-btn.del { flex:0 0 38px; color:var(--neon-red); }

/* MODAL STUDIO */
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:14px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:24px; width:100%; max-width:760px; max-height:92vh; display:flex; flex-direction:column; overflow:hidden; }
.m-head { display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid var(--divider); }
.m-head h3 { font-size:1rem; font-weight:800; color:var(--text); }
.m-body { padding:16px 20px; overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:12px; }

.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 12px; color:var(--text); font-size:0.82rem; font-family:inherit; outline:none; width:100%; }
.f-inp:focus { border-color:var(--lime-solid); }
.f-lbl { font-size:0.64rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.5px; margin-bottom:4px; display:block; }

.mode-pills { display:grid; grid-template-columns:repeat(3,1fr); gap:6px; }
.mode-pill { padding:9px 8px; border-radius:12px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text-muted); font-size:0.72rem; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:5px; font-family:inherit; }
.mode-pill.active { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

.rec-bar { display:flex; align-items:center; justify-content:space-between; gap:10px; background:var(--pill-bg); border:1px solid var(--card-border); border-radius:16px; padding:10px 14px; }
.rec-timer { font-size:1.05rem; font-weight:800; font-variant-numeric:tabular-nums; color:var(--text); display:flex; align-items:center; gap:8px; }
.rec-dot { width:9px; height:9px; border-radius:50%; background:var(--text-dim); }
.rec-dot.live { background:#ff4d4f; box-shadow:0 0 0 4px rgba(255,77,79,0.22); animation:pulseRec 1.2s infinite; }
@keyframes pulseRec { 0%,100%{opacity:1} 50%{opacity:0.4} }

.res-tabs { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
.res-tabs::-webkit-scrollbar { display:none; }
.res-tab { padding:7px 12px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text-muted); font-size:0.72rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; }
.res-tab.active { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }
.res-pane { display:none; background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:12px 14px; font-size:0.8rem; color:var(--text); line-height:1.55; white-space:pre-line; min-height:110px; }
.res-pane.active { display:block; }

@media (max-width:1024px) { .ai-grid { grid-template-columns:repeat(2,1fr); } }
@media (max-width:768px) {
    .ai-grid { grid-template-columns:1fr; gap:10px; }
    .mode-pills { grid-template-columns:repeat(3,1fr); }
}
</style>
@endpush

@section('content')
<div class="ai-top-bar">
    <form method="GET" action="{{ route('ai.meeting.index') }}" class="ai-search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="q" class="ai-search" placeholder="Cari notulen, client, prospek..." value="{{ $search }}">
    </form>
    <button type="button" class="btn-prim" onclick="openStudioModal()">
        <i class="fa-solid fa-microphone-lines"></i> Rekam / AI
    </button>
</div>

@if(!$hasAiKey || !$hasSttKey)
<div class="ai-alert">
    <span><i class="fa-solid fa-triangle-exclamation" style="color:var(--neon-orange)"></i> {{ !$hasAiKey ? 'AI Key (GLM)' : '' }} {{ (!$hasAiKey && !$hasSttKey) ? '&' : '' }} {{ !$hasSttKey ? 'Whisper Key' : '' }} belum diisi.</span>
    <a href="{{ route('settings.index', ['tab' => 'ai']) }}" class="btn-sec" style="padding:5px 11px;font-size:0.72rem;">Atur di Settings</a>
</div>
@endif

<div class="ai-grid">
    @forelse($insights as $it)
        <div class="ai-card" id="insightCard_{{ $it->id }}">
            <div class="ai-card-top">
                <div style="min-width:0;">
                    <div class="ai-title">{{ $it->title }}</div>
                    <div class="ai-sub">
                        {{ $it->client_name ?: ($it->prospect_name ?: 'Internal') }}
                        &bull; {{ strtoupper($it->mode) }}
                        &bull; {{ \Carbon\Carbon::parse($it->created_at)->format('d M Y H:i') }}
                    </div>
                </div>
                @if($it->deal_score !== null)
                    <span class="score-pill">{{ $it->deal_score }}%</span>
                @endif
            </div>
            <div class="ai-preview">{{ $it->notulen ?: $it->transcript }}</div>
            <div class="ai-foot">
                <a href="{{ route('ai.meeting.show', $it->id) }}" class="ai-btn" style="text-decoration:none;"><i class="fa-solid fa-eye"></i> Lihat Detail</a>
                <button type="button" class="ai-btn del" onclick="deleteInsight({{ $it->id }})"><i class="fa-solid fa-trash"></i></button>
            </div>
        </div>
    @empty
        <div style="grid-column:1/-1;text-align:center;padding:42px 16px;color:var(--text-muted);font-size:0.84rem;">
            Belum ada rekaman / analisa meeting. Ketuk <strong>Rekam / AI</strong> untuk mulai.
        </div>
    @endforelse
</div>

<!-- STUDIO MODAL -->
<div class="modal-overlay" id="aiStudioModal" onclick="if(event.target===this && !isRecording) closeStudioModal()">
    <div class="modal-box">
        <div class="m-head">
            <h3 id="studioTitle">AI Meeting Studio</h3>
            <button type="button" onclick="if(!isRecording) closeStudioModal()" style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <div class="m-body">
            <input type="hidden" id="st_id" value="">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div>
                    <label class="f-lbl">Judul Meeting</label>
                    <input type="text" id="st_title" class="f-inp" placeholder="Contoh: Discovery PT ABC">
                </div>
                <div>
                    <label class="f-lbl">Target Client / Prospek</label>
                    <select id="st_target" class="f-inp">
                        <option value="">-- Umum / Internal --</option>
                        <optgroup label="Clients">
                            @foreach($clients as $c)
                                <option value="client:{{ $c->client_id }}" @selected($clientId === $c->client_id)>{{ $c->company_name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Prospects">
                            @foreach($prospects as $p)
                                <option value="prospect:{{ $p->id }}" @selected($prospectId === (string)$p->id)>{{ $p->company_name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
            </div>

            <div class="mode-pills" id="modePills">
                <button type="button" class="mode-pill active" onclick="setRecMode('mic', this)"><i class="fa-solid fa-microphone"></i> Mic</button>
                <button type="button" class="mode-pill" onclick="setRecMode('meet_tab', this)"><i class="fa-solid fa-video"></i> Google Meet</button>
                <button type="button" class="mode-pill" onclick="setRecMode('upload', this)"><i class="fa-solid fa-upload"></i> Upload</button>
            </div>

            <div id="recBarWrap" class="rec-bar">
                <div class="rec-timer">
                    <span class="rec-dot" id="recDot"></span>
                    <span id="recClock">00:00</span>
                    <span id="recStatus" style="font-size:0.72rem;font-weight:600;color:var(--text-muted);">Siap</span>
                </div>
                <div style="display:flex;gap:6px;">
                    <button type="button" id="btnStartRec" class="btn-prim" onclick="startRecording()"><i class="fa-solid fa-circle-dot"></i> Mulai</button>
                    <button type="button" id="btnStopRec" class="btn-sec" style="display:none;color:var(--neon-red);border-color:var(--neon-red);" onclick="stopRecording()"><i class="fa-solid fa-stop"></i> Stop</button>
                </div>
            </div>

            <div id="uploadWrap" style="display:none;">
                <input type="file" id="uploadAudioInput" class="f-inp" accept="audio/*,video/*" onchange="handleFileUpload(this)">
            </div>

            <div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                    <label class="f-lbl" style="margin:0;">Transkrip Suara (Live / Edit)</label>
                    <button type="button" id="btnAnalyze" class="btn-prim" style="padding:5px 12px;font-size:0.72rem;" onclick="runAnalyze(false)"><i class="fa-solid fa-wand-magic-sparkles"></i> Analisa GLM</button>
                </div>
                <textarea id="st_transcript" class="f-inp" rows="4" placeholder="Transkrip otomatis muncul di sini saat rekaman berjalan..."></textarea>
            </div>

            <div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;gap:8px;">
                    <div class="res-tabs">
                        <button type="button" class="res-tab active" onclick="switchResTab('notulen', this)">Notulen</button>
                        <button type="button" class="res-tab" onclick="switchResTab('char', this)">Karakter PIC</button>
                        <button type="button" class="res-tab" onclick="switchResTab('comp', this)">Perusahaan</button>
                        <button type="button" class="res-tab" onclick="switchResTab('battle', this)">Battlecard</button>
                    </div>
                    <span id="st_score_badge" class="score-pill" style="display:none;">0%</span>
                </div>
                <div id="pane_notulen" class="res-pane active">-</div>
                <div id="pane_char" class="res-pane">-</div>
                <div id="pane_comp" class="res-pane">-</div>
                <div id="pane_battle" class="res-pane">-</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
let recMode = 'mic';
let isRecording = false;
let mediaRecorder = null;
let activeStreams = [];
let wakeLock = null;
let secElapsed = 0;
let timerInterval = null;
let liveAnalyzeTick = 0;
let audioCtx = null;

function openStudioModal() {
    document.getElementById('st_id').value = '';
    document.getElementById('st_title').value = '';
    document.getElementById('st_transcript').value = '';
    setPanes({ notulen:'-', character_analysis:'-', company_analysis:'-', pitching_battlecard:'-', deal_score:null });
    document.getElementById('studioTitle').textContent = 'AI Meeting Studio';
    document.getElementById('aiStudioModal').classList.add('active');
}
function closeStudioModal() {
    document.getElementById('aiStudioModal').classList.remove('active');
}
function viewInsight(it) {
    document.getElementById('st_id').value = it.id || '';
    document.getElementById('st_title').value = it.title || '';
    document.getElementById('st_transcript').value = it.transcript || '';
    if (it.client_id) document.getElementById('st_target').value = 'client:' + it.client_id;
    else if (it.prospect_id) document.getElementById('st_target').value = 'prospect:' + it.prospect_id;
    else document.getElementById('st_target').value = '';
    setPanes(it);
    document.getElementById('studioTitle').textContent = it.title || 'Detail Insight';
    document.getElementById('aiStudioModal').classList.add('active');
}
function setPanes(it) {
    document.getElementById('pane_notulen').textContent = it.notulen || '-';
    document.getElementById('pane_char').textContent = it.character_analysis || '-';
    document.getElementById('pane_comp').textContent = it.company_analysis || '-';
    document.getElementById('pane_battle').textContent = it.pitching_battlecard || '-';
    const sb = document.getElementById('st_score_badge');
    if (it.deal_score !== null && it.deal_score !== undefined) {
        sb.textContent = 'Deal ' + it.deal_score + '%';
        sb.style.display = 'inline-block';
    } else {
        sb.style.display = 'none';
    }
}
function switchResTab(key, btn) {
    document.querySelectorAll('.res-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.res-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pane_' + key).classList.add('active');
}
function setRecMode(mode, btn) {
    if (isRecording) return;
    recMode = mode;
    document.querySelectorAll('.mode-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('recBarWrap').style.display = mode === 'upload' ? 'none' : 'flex';
    document.getElementById('uploadWrap').style.display = mode === 'upload' ? 'block' : 'none';
    document.getElementById('recStatus').textContent = mode === 'meet_tab' ? 'Pilih Tab Meet + Share Audio' : 'Siap';
}

async function startRecording() {
    if (isRecording) return;
    try {
        activeStreams = [];
        let recordStream;
        if (recMode === 'meet_tab') {
            const tabStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
            const micStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            activeStreams.push(tabStream, micStream);
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const dest = audioCtx.createMediaStreamDestination();
            if (tabStream.getAudioTracks().length) {
                audioCtx.createMediaStreamSource(new MediaStream(tabStream.getAudioTracks())).connect(dest);
            }
            if (micStream.getAudioTracks().length) {
                audioCtx.createMediaStreamSource(micStream).connect(dest);
            }
            recordStream = dest.stream;
        } else {
            const micStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            activeStreams.push(micStream);
            recordStream = micStream;
        }

        if ('wakeLock' in navigator) {
            try { wakeLock = await navigator.wakeLock.request('screen'); } catch(e) {}
        }

        const mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : (MediaRecorder.isTypeSupported('audio/mp4') ? 'audio/mp4' : '');
        mediaRecorder = mime ? new MediaRecorder(recordStream, { mimeType: mime, audioBitsPerSecond: 40000 }) : new MediaRecorder(recordStream);

        mediaRecorder.ondataavailable = async (e) => {
            if (e.data && e.data.size > 1500) {
                await sendAudioChunk(e.data, mime.includes('mp4') ? 'mp4' : 'webm');
            }
        };
        mediaRecorder.start(25000); // Chunk tiap 25 detik untuk live transkrip

        isRecording = true;
        secElapsed = 0;
        liveAnalyzeTick = 0;
        document.getElementById('recDot').classList.add('live');
        document.getElementById('recStatus').textContent = 'Merekam Live...';
        document.getElementById('btnStartRec').style.display = 'none';
        document.getElementById('btnStopRec').style.display = 'inline-flex';

        timerInterval = setInterval(() => {
            secElapsed++;
            liveAnalyzeTick++;
            const mm = String(Math.floor(secElapsed / 60)).padStart(2, '0');
            const ss = String(secElapsed % 60).padStart(2, '0');
            document.getElementById('recClock').textContent = mm + ':' + ss;
            if (liveAnalyzeTick >= 90 && document.getElementById('st_transcript').value.trim().length > 40) {
                liveAnalyzeTick = 0;
                runAnalyze(true);
            }
        }, 1000);
    } catch (err) {
        alert('Izin mic / tab audio ditolak atau tidak tersedia: ' + err.message);
    }
}

function stopRecording() {
    if (!isRecording) return;
    isRecording = false;
    clearInterval(timerInterval);
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        mediaRecorder.stop();
    }
    activeStreams.forEach(s => s.getTracks().forEach(t => t.stop()));
    if (audioCtx) { audioCtx.close().catch(()=>{}); audioCtx = null; }
    if (wakeLock) { wakeLock.release().catch(()=>{}); wakeLock = null; }
    document.getElementById('recDot').classList.remove('live');
    document.getElementById('recStatus').textContent = 'Selesai';
    document.getElementById('btnStartRec').style.display = 'inline-flex';
    document.getElementById('btnStopRec').style.display = 'none';
}

async function sendAudioChunk(blob, ext) {
    const fd = new FormData();
    fd.append('audio', blob, 'chunk.' + ext);
    document.getElementById('recStatus').textContent = 'Transkrip...';
    try {
        const res = await fetch(@json(route('ai.meeting.transcribe')), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd
        });
        const d = await res.json();
        if (d.ok && d.text) {
            const ta = document.getElementById('st_transcript');
            ta.value = (ta.value ? ta.value + ' ' : '') + d.text;
            ta.scrollTop = ta.scrollHeight;
            document.getElementById('recStatus').textContent = isRecording ? 'Merekam Live...' : 'Selesai';
        } else if (!d.ok) {
            document.getElementById('recStatus').textContent = d.message || 'Gagal STT';
        }
    } catch (e) {
        document.getElementById('recStatus').textContent = 'Error koneksi STT';
    }
}

async function handleFileUpload(input) {
    if (!input.files || !input.files.length) return;
    const file = input.files[0];
    const ext = (file.name.split('.').pop() || 'mp3').toLowerCase();
    await sendAudioChunk(file, ext);
}

async function runAnalyze(isLive) {
    const transcript = document.getElementById('st_transcript').value.trim();
    if (!transcript) { if (!isLive) alert('Transkrip masih kosong.'); return; }
    const btn = document.getElementById('btnAnalyze');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Analisa...';

    const target = document.getElementById('st_target').value;
    let clientId = null, prospectId = null;
    if (target.startsWith('client:')) clientId = target.split(':')[1];
    if (target.startsWith('prospect:')) prospectId = target.split(':')[1];

    try {
        const res = await fetch(@json(route('ai.meeting.analyze')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                id: document.getElementById('st_id').value || null,
                title: document.getElementById('st_title').value.trim() || 'Meeting AI ' + new Date().toLocaleDateString('id-ID'),
                client_id: clientId,
                prospect_id: prospectId,
                mode: recMode,
                transcript: transcript
            })
        });
        const d = await res.json();
        if (d.ok && d.insight) {
            document.getElementById('st_id').value = d.insight.id;
            setPanes(d.insight);
            if (!isLive) {
                window.location.href = '/dashboard/ai-meeting/' + d.insight.id;
            }
        } else if (!isLive) {
            alert(d.message || 'Gagal menganalisa.');
        }
    } catch (e) {
        if (!isLive) alert('Koneksi ke server gagal.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Analisa GLM';
    }
}

async function deleteInsight(id) {
    if (!confirm('Hapus data analisa meeting ini?')) return;
    const res = await fetch('/dashboard/ai-meeting/' + id, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
    });
    if (res.ok) {
        const el = document.getElementById('insightCard_' + id);
        if (el) el.remove();
    }
}
</script>
@endpush
