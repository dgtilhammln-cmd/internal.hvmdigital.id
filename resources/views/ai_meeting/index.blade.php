@extends('layouts.app')

@section('title', 'AI Meeting — HVM Digital')

@push('styles')
<style>
.ai-top-bar { display:flex; align-items:center; gap:8px; margin-bottom:14px; }
.ai-search-wrap { flex:1; position:relative; min-width:0; }
.ai-search-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:0.78rem; pointer-events:none; }
.ai-search { width:100%; background:var(--card-bg); border:1px solid var(--card-border); border-radius:12px; padding:9px 12px 9px 33px; color:var(--text); font-size:0.8rem; font-family:inherit; outline:none; }
.ai-search:focus { border-color:var(--lime-solid); }
.btn-prim { display:inline-flex; align-items:center; justify-content:center; gap:6px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:9px 15px; font-size:0.76rem; font-weight:800; cursor:pointer; font-family:inherit; text-decoration:none; white-space:nowrap; }
.btn-sec { display:inline-flex; align-items:center; justify-content:center; gap:6px; background:var(--card-bg); color:var(--text); border:1px solid var(--card-border); border-radius:999px; padding:8px 13px; font-size:0.75rem; font-weight:700; cursor:pointer; font-family:inherit; text-decoration:none; white-space:nowrap; }

.ai-alert { background:rgba(255,159,67,0.12); border:1px solid rgba(255,159,67,0.3); color:var(--text); padding:10px 14px; border-radius:14px; font-size:0.76rem; margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }

.ai-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
.ai-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:10px; min-width:0; }
.ai-card-top { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; }
.ai-title { font-size:0.92rem; font-weight:800; color:var(--text); line-height:1.25; }
.ai-sub { font-size:0.7rem; color:var(--text-muted); margin-top:2px; }
.score-pill { padding:4px 9px; border-radius:999px; font-size:0.68rem; font-weight:800; background:var(--lime-solid); color:var(--lime-ink); flex-shrink:0; }
.ai-preview { font-size:0.76rem; color:var(--text-muted); line-height:1.45; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; white-space:pre-line; }
.ai-foot { display:flex; gap:8px; margin-top:auto; padding-top:10px; border-top:1px solid var(--divider); }
.ai-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:5px; padding:8px 10px; border-radius:12px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); font-size:0.74rem; font-weight:700; cursor:pointer; font-family:inherit; text-decoration:none; }
.ai-btn.del { flex:0 0 38px; color:var(--neon-red); }

/* FULL-PAGE SPACIOUS STUDIO */
.studio-panel { display:none; flex-direction:column; gap:12px; min-height:calc(100dvh - 56px); }
.studio-panel.active { display:flex; }
.studio-head { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-shrink:0; }
.studio-card { flex:1; background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px 18px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:12px; min-height:0; }

.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:10px 12px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; width:100%; }
.f-inp:focus { border-color:var(--lime-solid); }
.f-lbl { font-size:0.64rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.5px; margin-bottom:4px; display:block; }

.mode-pills { display:grid; grid-template-columns:repeat(3,1fr); gap:6px; }
.mode-pill { padding:9px 8px; border-radius:12px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text-muted); font-size:0.74rem; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:5px; font-family:inherit; }
.mode-pill.active { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

.rec-bar { display:flex; align-items:center; justify-content:space-between; gap:10px; background:var(--pill-bg); border:1px solid var(--card-border); border-radius:16px; padding:10px 14px; }
.rec-timer { font-size:1.1rem; font-weight:800; font-variant-numeric:tabular-nums; color:var(--text); display:flex; align-items:center; gap:8px; min-width:0; }
.rec-dot { width:10px; height:10px; border-radius:50%; background:var(--text-dim); flex-shrink:0; }
.rec-dot.live { background:#ff4d4f; box-shadow:0 0 0 4px rgba(255,77,79,0.22); animation:pulseRec 1.2s infinite; }
@keyframes pulseRec { 0%,100%{opacity:1} 50%{opacity:0.4} }
.rec-status-txt { font-size:0.74rem; font-weight:600; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

.rec-err-banner { display:none; padding:9px 12px; border-radius:12px; background:rgba(248,113,113,0.14); border:1px solid rgba(248,113,113,0.3); color:#fca5a5; font-size:0.74rem; line-height:1.4; }
.tx-wrap { flex:1; display:flex; flex-direction:column; min-height:260px; }
.tx-large { flex:1; height:100%; min-height:260px; font-size:0.92rem !important; line-height:1.65; resize:none; }

@media (max-width:1024px) { .ai-grid { grid-template-columns:repeat(2,1fr); } }
@media (max-width:768px) {
    .ai-grid { grid-template-columns:1fr; gap:10px; }
    .studio-meta-grid { grid-template-columns:1fr !important; }
    .studio-panel { min-height:calc(100dvh - 155px); }
    .tx-wrap, .tx-large { min-height:220px; }
}
</style>
@endpush

@section('content')
<div id="aiListView">
    <div class="ai-top-bar">
        <form method="GET" action="{{ route('ai.meeting.index') }}" class="ai-search-wrap">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" class="ai-search" placeholder="Cari notulen, client, prospek..." value="{{ $search }}">
        </form>
        <button type="button" class="btn-prim" onclick="openStudio()">
            <i class="fa-solid fa-microphone-lines"></i> Rekam / AI
        </button>
    </div>

    @if(!$hasAiKey || !$hasSttKey)
    <div class="ai-alert">
        <span><i class="fa-solid fa-triangle-exclamation" style="color:var(--neon-orange)"></i> {{ !$hasAiKey ? 'AI Key' : '' }} {{ (!$hasAiKey && !$hasSttKey) ? '&' : '' }} {{ !$hasSttKey ? 'Whisper Key' : '' }} belum diisi.</span>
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
                    <a href="{{ route('ai.meeting.show', $it->id) }}" class="ai-btn"><i class="fa-solid fa-eye"></i> Lihat Detail</a>
                    <button type="button" class="ai-btn del" onclick="deleteInsight({{ $it->id }})"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>
        @empty
            <div style="grid-column:1/-1;text-align:center;padding:42px 16px;color:var(--text-muted);font-size:0.84rem;">
                Belum ada rekaman / analisa meeting. Ketuk <strong>Rekam / AI</strong> untuk mulai.
            </div>
        @endforelse
    </div>
</div>

<!-- SPACIOUS FULL-PAGE AI RECORDING STUDIO -->
<div id="aiStudioPanel" class="studio-panel">
    <div class="studio-head">
        <button type="button" class="btn-sec" onclick="closeStudio()"><i class="fa-solid fa-arrow-left"></i> Kembali</button>
        <button type="button" id="btnAnalyze" class="btn-prim" onclick="runAnalyze()"><i class="fa-solid fa-wand-magic-sparkles"></i> Analisa &amp; Simpan</button>
    </div>

    <div class="studio-card">
        <input type="hidden" id="st_id" value="">
        <div class="studio-meta-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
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

        <div class="mode-pills">
            <button type="button" class="mode-pill active" onclick="setRecMode('mic', this)"><i class="fa-solid fa-microphone"></i> Mic</button>
            <button type="button" class="mode-pill" onclick="setRecMode('meet_tab', this)"><i class="fa-solid fa-video"></i> Google Meet</button>
            <button type="button" class="mode-pill" onclick="setRecMode('upload', this)"><i class="fa-solid fa-upload"></i> Upload</button>
        </div>

        <div id="recBarWrap" class="rec-bar">
            <div class="rec-timer">
                <span class="rec-dot" id="recDot"></span>
                <span id="recClock">00:00</span>
                <span id="recStatus" class="rec-status-txt">Siap rekam</span>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <button type="button" id="btnStartRec" class="btn-prim" onclick="startRecording()"><i class="fa-solid fa-circle-dot"></i> Mulai</button>
                <button type="button" id="btnStopRec" class="btn-sec" style="display:none;color:var(--neon-red);border-color:var(--neon-red);" onclick="stopRecording()"><i class="fa-solid fa-stop"></i> Stop</button>
                <a id="btnDlAudio" href="#" download="meeting-recording.webm" class="btn-sec" style="display:none;"><i class="fa-solid fa-download"></i> Audio</a>
            </div>
        </div>

        <div id="uploadWrap" style="display:none;">
            <input type="file" id="uploadAudioInput" class="f-inp" accept="audio/*,video/*" onchange="handleFileUpload(this)">
        </div>

        <div id="recErrBanner" class="rec-err-banner"></div>

        <div class="tx-wrap">
            <label class="f-lbl">Transkrip Suara (Live &amp; Bisa Diedit)</label>
            <textarea id="st_transcript" class="f-inp tx-large" placeholder="Transkrip suara otomatis muncul di sini saat rekaman berjalan..."></textarea>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const hasWhisperKey = @json((bool)($hasWhisperKey ?? false));
let recMode = 'mic';
let isRecording = false;
let mediaRecorder = null;
let speechRec = null;
let liveFinalText = '';
let activeStreams = [];
let localAudioChunks = [];
let wakeLock = null;
let secElapsed = 0;
let timerInterval = null;
let audioCtx = null;

function openStudio() {
    document.getElementById('st_id').value = '';
    document.getElementById('st_title').value = '';
    document.getElementById('st_transcript').value = '';
    showRecError('');
    document.getElementById('aiListView').style.display = 'none';
    document.getElementById('aiStudioPanel').classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function closeStudio() {
    if (isRecording) {
        if (!confirm('Hentikan rekaman dan kembali?')) return;
        stopRecording();
    }
    document.getElementById('aiStudioPanel').classList.remove('active');
    document.getElementById('aiListView').style.display = 'block';
}

function showRecError(msg) {
    const el = document.getElementById('recErrBanner');
    if (!el) return;
    if (!msg) {
        el.style.display = 'none';
        el.textContent = '';
    } else {
        el.style.display = 'block';
        el.textContent = msg;
    }
}

function setRecMode(mode, btn) {
    if (isRecording) return;
    recMode = mode;
    document.querySelectorAll('.mode-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('recBarWrap').style.display = mode === 'upload' ? 'none' : 'flex';
    document.getElementById('uploadWrap').style.display = mode === 'upload' ? 'block' : 'none';
    document.getElementById('recStatus').textContent = mode === 'meet_tab' ? 'Pilih Tab Meet + Audio' : 'Siap rekam';
    showRecError('');
}

function buildCleanAudioStream(rawStreams) {
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    const dest = audioCtx.createMediaStreamDestination();
    const highpass = audioCtx.createBiquadFilter();
    highpass.type = 'highpass';
    highpass.frequency.value = 100;

    const clarity = audioCtx.createBiquadFilter();
    clarity.type = 'peaking';
    clarity.frequency.value = 2800;
    clarity.Q.value = 1.0;
    clarity.gain.value = 4;

    const comp = audioCtx.createDynamicsCompressor();
    comp.threshold.value = -24;
    comp.knee.value = 18;
    comp.ratio.value = 4;
    comp.attack.value = 0.005;
    comp.release.value = 0.2;

    highpass.connect(clarity);
    clarity.connect(comp);
    comp.connect(dest);

    rawStreams.forEach(st => {
        if (st.getAudioTracks().length) {
            audioCtx.createMediaStreamSource(new MediaStream(st.getAudioTracks())).connect(highpass);
        }
    });
    return dest.stream;
}

async function startRecording() {
    if (isRecording) return;
    showRecError('');
    try {
        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        const startBrowserSpeech = () => {
            if (!SpeechRec) return false;
            const ta = document.getElementById('st_transcript');
            liveFinalText = ta.value ? ta.value.trimEnd() + ' ' : '';
            speechRec = new SpeechRec();
            speechRec.lang = 'id-ID';
            speechRec.continuous = true;
            speechRec.interimResults = true;
            speechRec.onresult = (ev) => {
                let interim = '';
                for (let i = ev.resultIndex; i < ev.results.length; i++) {
                    const seg = ev.results[i][0].transcript;
                    if (ev.results[i].isFinal) {
                        liveFinalText += seg.trim() + ' ';
                    } else {
                        interim += seg;
                    }
                }
                ta.value = (liveFinalText + interim).trimStart();
                ta.scrollTop = ta.scrollHeight;
            };
            speechRec.onerror = (ev) => {
                if (ev.error === 'not-allowed') {
                    showRecError('Izin mikrofon ditolak oleh browser.');
                    stopRecording();
                }
            };
            speechRec.onend = () => {
                if (isRecording && speechRec) {
                    try { speechRec.start(); } catch(e) {}
                }
            };
            speechRec.start();
            return true;
        };

        if (recMode === 'mic' && SpeechRec) {
            if ('wakeLock' in navigator) {
                try { wakeLock = await navigator.wakeLock.request('screen'); } catch(e) {}
            }
            startBrowserSpeech();

            isRecording = true;
            secElapsed = 0;
            document.getElementById('recDot').classList.add('live');
            document.getElementById('recStatus').textContent = 'Live • Noise Reducer';
            document.getElementById('btnStartRec').style.display = 'none';
            document.getElementById('btnStopRec').style.display = 'inline-flex';
            timerInterval = setInterval(() => {
                secElapsed++;
                const mm = String(Math.floor(secElapsed / 60)).padStart(2, '0');
                const ss = String(secElapsed % 60).padStart(2, '0');
                document.getElementById('recClock').textContent = mm + ':' + ss;
            }, 1000);
            return;
        }

        activeStreams = [];
        localAudioChunks = [];
        document.getElementById('btnDlAudio').style.display = 'none';
        const audioConstraints = { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 };
        let recordStream;
        if (recMode === 'meet_tab') {
            const tabStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
            const micStream = await navigator.mediaDevices.getUserMedia({ audio: audioConstraints });
            activeStreams.push(tabStream, micStream);
            recordStream = buildCleanAudioStream([tabStream, micStream]);
        } else {
            const micStream = await navigator.mediaDevices.getUserMedia({ audio: audioConstraints });
            activeStreams.push(micStream);
            recordStream = buildCleanAudioStream([micStream]);
        }

        if ('wakeLock' in navigator) {
            try { wakeLock = await navigator.wakeLock.request('screen'); } catch(e) {}
        }

        if (!hasWhisperKey && SpeechRec) {
            startBrowserSpeech();
        }

        const mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : (MediaRecorder.isTypeSupported('audio/mp4') ? 'audio/mp4' : '');
        const ext = mime.includes('mp4') ? 'mp4' : 'webm';

        const startSegmentRecorder = () => {
            let segChunks = [];
            mediaRecorder = mime ? new MediaRecorder(recordStream, { mimeType: mime, audioBitsPerSecond: 40000 }) : new MediaRecorder(recordStream);
            mediaRecorder.ondataavailable = (e) => {
                if (e.data && e.data.size > 0) {
                    segChunks.push(e.data);
                    localAudioChunks.push(e.data);
                }
            };
            mediaRecorder.onstop = async () => {
                if (segChunks.length) {
                    const segBlob = new Blob(segChunks, { type: mime || 'audio/webm' });
                    if (hasWhisperKey && segBlob.size > 2000) {
                        await sendAudioChunk(segBlob, ext);
                    }
                }
                if (isRecording) {
                    startSegmentRecorder();
                } else if (localAudioChunks.length) {
                    const fullBlob = new Blob(localAudioChunks, { type: mime || 'audio/webm' });
                    const dl = document.getElementById('btnDlAudio');
                    dl.href = URL.createObjectURL(fullBlob);
                    dl.download = 'meeting-' + Date.now() + '.' + ext;
                    dl.style.display = 'inline-flex';
                }
            };
            mediaRecorder.start();
        };

        startSegmentRecorder();

        isRecording = true;
        secElapsed = 0;
        document.getElementById('recDot').classList.add('live');
        document.getElementById('recStatus').textContent = hasWhisperKey ? 'Live • Whisper' : 'Live • Gratis (Noise Reducer)';
        document.getElementById('btnStartRec').style.display = 'none';
        document.getElementById('btnStopRec').style.display = 'inline-flex';

        timerInterval = setInterval(() => {
            secElapsed++;
            const mm = String(Math.floor(secElapsed / 60)).padStart(2, '0');
            const ss = String(secElapsed % 60).padStart(2, '0');
            document.getElementById('recClock').textContent = mm + ':' + ss;
            if (hasWhisperKey && secElapsed > 0 && secElapsed % 12 === 0 && mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
            }
        }, 1000);
    } catch (err) {
        showRecError('Izin mic / tab audio ditolak atau tidak tersedia: ' + err.message);
    }
}

function stopRecording() {
    if (!isRecording) return;
    isRecording = false;
    clearInterval(timerInterval);
    if (speechRec) {
        try { speechRec.stop(); } catch(e) {}
        speechRec = null;
    }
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
            showRecError('');
            const ta = document.getElementById('st_transcript');
            ta.value = (ta.value ? ta.value + ' ' : '') + d.text;
            ta.scrollTop = ta.scrollHeight;
            document.getElementById('recStatus').textContent = isRecording ? 'Merekam Live...' : 'Selesai';
        } else if (!d.ok) {
            document.getElementById('recStatus').textContent = isRecording ? 'Merekam Live...' : 'Error STT';
            showRecError(d.message || 'Gagal transkrip audio.');
        }
    } catch (e) {
        document.getElementById('recStatus').textContent = isRecording ? 'Merekam Live...' : 'Error';
        showRecError('Koneksi ke server transkrip gagal.');
    }
}

async function handleFileUpload(input) {
    if (!input.files || !input.files.length) return;
    const file = input.files[0];
    const ext = (file.name.split('.').pop() || 'mp3').toLowerCase();
    await sendAudioChunk(file, ext);
}

async function runAnalyze() {
    if (isRecording) stopRecording();
    const transcript = document.getElementById('st_transcript').value.trim();
    if (!transcript) { showRecError('Transkrip masih kosong. Rekam suara atau ketik/paste catatan dulu.'); return; }
    const btn = document.getElementById('btnAnalyze');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    showRecError('');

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
            window.location.href = '/dashboard/ai-meeting/' + d.insight.id;
        } else {
            showRecError(d.message || 'Gagal menganalisa.');
        }
    } catch (e) {
        showRecError('Koneksi ke server gagal.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Analisa & Simpan';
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
