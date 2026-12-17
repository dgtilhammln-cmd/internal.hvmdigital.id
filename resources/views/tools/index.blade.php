@extends('layouts.app')

@section('title', 'Tools | HVM Digital')

@push('styles')
<style>
.mod-head { margin-bottom:18px; }
.mod-head h1 { font-size:1.6rem; font-weight:700; color:var(--text); letter-spacing:-0.3px; margin:0; }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:4px; }

.tools-shell {
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px;
    padding:22px; box-shadow:var(--card-shadow); width:100%; max-width:100%;
}
.tools-bar {
    display:flex; align-items:center; justify-content:space-between; gap:10px;
    flex-wrap:wrap; margin-bottom:18px;
}
.tools-pill-info {
    display:inline-flex; align-items:center; gap:7px; padding:6px 13px; border-radius:999px;
    background:var(--pill-bg); border:1px solid var(--card-border);
    font-size:0.74rem; font-weight:700; color:var(--text-muted);
}

.tools-grid {
    display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px;
}

/* Cloud-matching Interactive Notched Tool Card */
.tl-wrap { position:relative; transition:transform 0.2s ease; }
.tl-wrap:hover { transform:translateY(-3px); }
.tl-notch-btn {
    position:absolute; top:2px; right:2px; z-index:4;
    width:42px; height:42px; border-radius:50%;
    border:1px solid rgba(255,255,255,0.12); background:#111215; color:#ffffff;
    display:inline-flex; align-items:center; justify-content:center;
    font-size:0.85rem; text-decoration:none; transition:transform 0.16s, border-color 0.16s, background 0.16s;
}
html[data-theme="light"] .tl-notch-btn {
    background:#ffffff; color:#111318; border-color:rgba(17,24,39,0.12);
}
.tl-wrap:hover .tl-notch-btn {
    background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; transform:scale(1.06);
}

.tl-card {
    display:flex; flex-direction:column; justify-content:space-between; min-height:206px;
    background:var(--pill-bg); border:1px solid var(--card-border);
    border-radius:24px; padding:20px; text-decoration:none; color:var(--text);
    transition:border-color 0.2s, box-shadow 0.2s, background 0.2s;
    position:relative; overflow:hidden;
}
.tl-wrap:hover .tl-card {
    border-color:var(--lime-solid);
    box-shadow:0 14px 34px rgba(0,0,0,0.2);
}
html[data-theme="light"] .tl-card {
    background:#f8fafc;
}
html[data-theme="light"] .tl-wrap:hover .tl-card {
    background:#ffffff;
    box-shadow:0 14px 30px rgba(15,23,42,0.08);
}

.tl-top { display:flex; align-items:center; gap:12px; padding-right:46px; }
.tl-ico {
    width:46px; height:46px; border-radius:15px; flex-shrink:0;
    background:rgba(184,248,59,0.15); border:1px solid rgba(184,248,59,0.32);
    color:var(--lime-solid); display:flex; align-items:center; justify-content:center;
    font-size:1.15rem;
}
html[data-theme="light"] .tl-ico {
    background:var(--lime-solid); border-color:transparent; color:var(--lime-ink);
}
.tl-name { font-size:1rem; font-weight:700; color:var(--text); line-height:1.25; }
.tl-count { font-size:0.72rem; font-weight:600; color:var(--text-muted); margin-top:2px; }

.tl-desc {
    font-size:0.78rem; color:var(--text-muted); line-height:1.55; margin:14px 0 16px;
}

.tl-foot {
    display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;
    padding-top:12px; border-top:1px solid var(--divider);
}
.tl-tag {
    display:inline-flex; align-items:center; gap:5px; padding:5px 11px; border-radius:999px;
    background:var(--card-bg); border:1px solid var(--card-border);
    font-size:0.7rem; font-weight:700; color:var(--text);
}
.tl-go {
    font-size:0.74rem; font-weight:700; color:var(--lime-solid);
    display:inline-flex; align-items:center; gap:5px;
}
html[data-theme="light"] .tl-go { color:#0f172a; }

@media (max-width: 960px) {
    .tools-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .tools-shell { padding:14px; border-radius:18px; }
    .tools-grid { grid-template-columns:1fr; gap:12px; }
    .tl-card { min-height:176px; padding:16px; border-radius:20px; }
}
</style>
@endpush

@section('content')
<div class="mod-head">
    <h1>Tools</h1>
    <p>Pusat alat kerja operasional HVM Digital &mdash; HVM Cloud, Invoice Generator, &amp; AI Notulen.</p>
</div>

<div class="tools-shell">
    <div class="tools-bar">
        <span class="tools-pill-info">
            <i class="fa-solid fa-toolbox" style="color:var(--lime-solid);"></i>
            <span>Akses Terintegrasi Role</span>
        </span>
        <span class="tools-pill-info">
            <i class="fa-solid fa-shield-halved" style="color:var(--lime-solid);"></i>
            <span>{{ ($canCloud ? 1 : 0) + ($canInvoice ? 1 : 0) + ($canAiMeeting ? 1 : 0) }} Modul Aktif</span>
        </span>
    </div>

    <div class="tools-grid">
        @if($canCloud)
        <div class="tl-wrap">
            <a href="{{ route('cloud.index') }}" class="tl-notch-btn" aria-label="Buka HVM Cloud">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
            <a href="{{ route('cloud.index') }}" class="tl-card">
                <div>
                    <div class="tl-top">
                        <div class="tl-ico"><i class="fa-solid fa-cloud"></i></div>
                        <div>
                            <div class="tl-name">HVM Cloud</div>
                            <div class="tl-count">{{ number_format($cloudFilesCount) }} file tersimpan</div>
                        </div>
                    </div>
                    <p class="tl-desc">Penyimpanan dokumen internal, legalitas, dan aset perusahaan dengan folder terstruktur &amp; pratinjau instan.</p>
                </div>
                <div class="tl-foot">
                    <span class="tl-tag"><i class="fa-solid fa-folder-open"></i> Drive &amp; Aset</span>
                    <span class="tl-go">Buka Cloud <i class="fa-solid fa-arrow-right"></i></span>
                </div>
            </a>
        </div>
        @endif

        @if($canInvoice)
        <div class="tl-wrap">
            <a href="{{ route('invoice.index') }}" class="tl-notch-btn" aria-label="Buka Invoice Generator">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
            <a href="{{ route('invoice.index') }}" class="tl-card">
                <div>
                    <div class="tl-top">
                        <div class="tl-ico"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                        <div>
                            <div class="tl-name">Invoice Generator</div>
                            <div class="tl-count">{{ number_format($invoicesCount) }} invoice tercatat</div>
                        </div>
                    </div>
                    <p class="tl-desc">Buat &amp; kirim invoice resmi PDF, link pembayaran instan otomatis, serta notifikasi pelunasan SMTP.</p>
                </div>
                <div class="tl-foot">
                    <span class="tl-tag"><i class="fa-solid fa-receipt"></i> Billing &amp; PDF</span>
                    <span class="tl-go">Buka Invoice <i class="fa-solid fa-arrow-right"></i></span>
                </div>
            </a>
        </div>
        @endif

        @if($canAiMeeting)
        <div class="tl-wrap">
            <a href="{{ route('ai.meeting.index') }}" class="tl-notch-btn" aria-label="Buka AI Notulen">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
            <a href="{{ route('ai.meeting.index') }}" class="tl-card">
                <div>
                    <div class="tl-top">
                        <div class="tl-ico"><i class="fa-solid fa-microphone-lines"></i></div>
                        <div>
                            <div class="tl-name">AI Meeting Notulen</div>
                            <div class="tl-count">{{ number_format($meetingsCount) }} notulen tersimpan</div>
                        </div>
                    </div>
                    <p class="tl-desc">Rekam atau unggah audio meeting untuk transkripsi otomatis, ringkasan poin penting, dan action items.</p>
                </div>
                <div class="tl-foot">
                    <span class="tl-tag"><i class="fa-solid fa-wand-magic-sparkles"></i> Transkrip AI</span>
                    <span class="tl-go">Buka Notulen <i class="fa-solid fa-arrow-right"></i></span>
                </div>
            </a>
        </div>
        @endif
    </div>
</div>
@endsection
