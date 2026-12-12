@extends('layouts.app')

@section('title', 'HVM Cloud | HVM Digital')

@push('styles')
<style>
.mod-head { margin-bottom:18px; }
.mod-head h1 { font-size:1.6rem; font-weight:700; color:var(--text); letter-spacing:-0.3px; }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.s-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:24px; box-shadow:var(--card-shadow); width:100%; max-width:100%; }
.s-card.drv-card { display:flex; flex-direction:column; min-height:calc(100dvh - 135px); }
.drv-bar { display:flex; align-items:center; gap:8px; flex-wrap:nowrap; margin-bottom:10px; }
.drv-search { flex:1; min-width:0; position:relative; }
.drv-search i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:0.78rem; pointer-events:none; }
.drv-search input { width:100%; background:var(--input-bg); border:1px solid var(--input-border); border-radius:999px; padding:9px 14px 9px 34px; color:var(--text); font-size:0.82rem; font-family:inherit; outline:none; }
.drv-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:9px 14px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.76rem; font-weight:700; cursor:pointer; font-family:inherit; white-space:nowrap; flex-shrink:0; transition:0.18s; }
.drv-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }
.drv-cats { display:flex; align-items:center; gap:6px; overflow-x:auto; scrollbar-width:none; margin-bottom:10px; padding-bottom:2px; }
.drv-cats::-webkit-scrollbar { display:none; }
.drv-cat-pill { padding:6px 13px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text-muted); font-size:0.74rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; transition:0.18s; }
.drv-cat-pill.active { background:#ffffff; color:#111318; border-color:transparent; font-weight:800; }
html[data-theme="light"] .drv-cat-pill.active { background:#111318; color:#ffffff; }
.drv-crumb { display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:12px; font-size:0.76rem; color:var(--text-muted); }
.drv-crumb button { background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); border-radius:999px; padding:4px 11px; font-size:0.73rem; font-weight:700; cursor:pointer; font-family:inherit; transition:0.18s; }
.drv-crumb button.drop-over { border-color:var(--lime-solid); background:rgba(184,248,59,0.2); transform:scale(1.05); }
.drv-drop { flex:1; display:flex; flex-direction:column; border:1.5px dashed var(--card-border); border-radius:20px; padding:14px; transition:border-color 0.2s, background 0.2s; min-height:280px; }
.drv-drop.drag { border-color:var(--lime-solid); background:rgba(184,248,59,0.06); }
.drv-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; align-content:start; }

/* SMOOTH CONCAVE NOTCHED FOLDER CARD */
.nf-wrap { position:relative; transition:transform 0.2s; user-select:none; -webkit-user-select:none; cursor:pointer; }
.nf-wrap:hover { transform:translateY(-2px); }
.nf-wrap.dragging { opacity:0.55; transform:scale(0.97); }
.nf-wrap.drop-target { outline:2.5px dashed var(--lime-solid); outline-offset:4px; border-radius:26px; }
.nf-notch-acts { position:absolute; top:2px; right:2px; display:flex; gap:6px; z-index:4; }
.nf-circle-btn { width:40px; height:40px; border-radius:50%; border:1px solid rgba(255,255,255,0.12); background:#111215; color:#ffffff; display:inline-flex; align-items:center; justify-content:center; font-size:0.82rem; cursor:pointer; text-decoration:none; transition:transform 0.15s, border-color 0.15s; }
html[data-theme="light"] .nf-circle-btn { background:#ffffff; color:#111318; border-color:rgba(17,24,39,0.12); }
.nf-circle-btn:hover { transform:scale(1.07); border-color:var(--lime-solid); }

.nf-shell { display:flex; flex-direction:column; filter:drop-shadow(0 10px 24px rgba(0,0,0,0.22)); }
.nf-tab-head {
    position:relative; width:calc(100% - 96px); border-radius:26px 26px 0 0;
    padding:14px 16px 8px; display:flex; align-items:center; gap:10px; min-height:60px;
}
.nf-tab-head::after {
    content:''; position:absolute; right:-24px; bottom:0; width:24px; height:24px;
    background:radial-gradient(circle at 100% 0, transparent 24px, var(--nf-bg) 24.5px);
    pointer-events:none;
}
.nf-body {
    border-radius:0 26px 26px 26px; padding:10px 18px 16px;
    display:flex; flex-direction:column; gap:16px; flex:1; margin-top:-1px;
}
.nf-ava { width:38px; height:38px; border-radius:50%; overflow:hidden; background:rgba(0,0,0,0.18); display:flex; align-items:center; justify-content:center; font-size:0.75rem; font-weight:700; flex-shrink:0; }
.nf-ava img { width:100%; height:100%; object-fit:cover; }
.nf-creator { font-size:0.78rem; font-weight:600; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.nf-role { font-size:0.65rem; opacity:0.72; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.nf-mid { display:flex; align-items:center; gap:14px; padding:4px 0; }
.nf-big-ico { width:44px; height:44px; border-radius:50%; border:1px solid currentColor; border-color:rgba(128,128,128,0.28); background:rgba(128,128,128,0.1); display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
.nf-title { font-size:1.2rem; font-weight:500; line-height:1.2; letter-spacing:-0.2px; word-break:break-word; }
.nf-sub { font-size:0.76rem; opacity:0.76; margin-top:3px; }
.nf-foot-row { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:auto; }
.nf-status-pill {
    flex:1; min-width:0; display:flex; align-items:center; justify-content:space-between; gap:8px;
    border:1px solid rgba(128,128,128,0.3); border-radius:999px; padding:6px 12px 6px 8px;
    font-size:0.74rem; font-weight:600; background:rgba(0,0,0,0.06);
}
.nf-foot-acts { display:flex; align-items:center; gap:6px; flex-shrink:0; }
.nf-white-btn { width:38px; height:38px; border-radius:50%; border:none; background:#ffffff; color:#111318; display:inline-flex; align-items:center; justify-content:center; font-size:0.82rem; cursor:pointer; text-decoration:none; box-shadow:0 4px 12px rgba(0,0,0,0.18); }
.nf-mini-btn { width:32px; height:32px; border-radius:50%; border:1px solid rgba(128,128,128,0.28); background:transparent; color:inherit; display:inline-flex; align-items:center; justify-content:center; font-size:0.74rem; cursor:pointer; text-decoration:none; }
.nf-mini-btn.del:hover { background:#ef4444; color:#fff; border-color:#ef4444; }

/* FILE CARD WITH LIVE IMAGE / PDF THUMBNAIL PREVIEW */
.df-card {
    background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px;
    padding:12px; display:flex; flex-direction:column; gap:10px; min-width:0;
    box-shadow:var(--card-shadow); transition:transform 0.2s, border-color 0.2s;
    cursor:pointer; user-select:none; -webkit-user-select:none;
}
.df-card:hover { transform:translateY(-2px); border-color:var(--lime-solid); }
.df-card.dragging { opacity:0.55; transform:scale(0.97); }
.df-thumb {
    position:relative; width:100%; height:132px; border-radius:14px; overflow:hidden;
    background:var(--pill-bg); border:1px solid var(--card-border);
    display:flex; align-items:center; justify-content:center;
}
.df-thumb img { width:100%; height:100%; object-fit:cover; display:block; }
.df-thumb iframe { width:100%; height:100%; border:none; pointer-events:none; background:#fff; }
.df-ext-badge {
    position:absolute; top:8px; left:8px; padding:3px 8px; border-radius:999px;
    background:rgba(0,0,0,0.68); color:#fff; font-size:0.62rem; font-weight:800; letter-spacing:0.4px;
    backdrop-filter:blur(6px);
}
.df-cat-dot { position:absolute; top:8px; right:8px; width:10px; height:10px; border-radius:50%; border:1.5px solid #fff; }
.df-info { display:flex; align-items:center; justify-content:space-between; gap:8px; min-width:0; }
.df-name { font-size:0.84rem; font-weight:700; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.df-meta { font-size:0.68rem; color:var(--text-muted); margin-top:2px; }
.df-acts { display:flex; align-items:center; justify-content:space-between; gap:5px; padding-top:8px; border-top:1px solid var(--divider); }
.df-cat-tag { font-size:0.66rem; font-weight:700; color:var(--text-muted); background:var(--pill-bg); padding:4px 9px; border-radius:999px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:95px; }

.drv-move-banner { display:none; position:fixed; bottom:86px; left:50%; transform:translateX(-50%); z-index:10002; background:var(--card-solid); border:1.5px solid var(--lime-solid); color:var(--text); padding:10px 14px; border-radius:16px; font-size:0.76rem; font-weight:700; box-shadow:0 12px 32px rgba(0,0,0,0.45); align-items:center; justify-content:space-between; gap:10px; width:calc(100vw - 24px); max-width:440px; }
.drv-move-banner.active { display:flex; }
#drvMoveTxt { flex:1; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

.swatch-row { display:flex; gap:8px; flex-wrap:wrap; }
.swatch-dot { width:28px; height:28px; border-radius:50%; border:2px solid transparent; cursor:pointer; transition:transform 0.15s; }
.swatch-dot.active { border-color:#ffffff; transform:scale(1.15); box-shadow:0 0 0 2px rgba(184,248,59,0.6); }
.ico-row { display:flex; gap:6px; flex-wrap:wrap; }
.ico-opt { width:34px; height:34px; border-radius:10px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text-muted); display:inline-flex; align-items:center; justify-content:center; cursor:pointer; font-size:0.86rem; }
.ico-opt.active { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; }

.drv-modal { position:fixed; inset:0; background:rgba(0,0,0,0.76); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:14px; overscroll-behavior:contain; touch-action:none; }
.drv-modal.active { display:flex; }
.drv-modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:720px; max-height:90vh; display:flex; flex-direction:column; overflow:hidden; padding:18px; animation:iosFadeIn 0.2s ease; overscroll-behavior:contain; }
#drvPrevBody { overscroll-behavior:contain; -webkit-overflow-scrolling:touch; touch-action:pan-x pan-y; position:relative; }
.img-zoom-stage { position:relative; width:100%; height:100%; overflow:hidden; display:flex; align-items:center; justify-content:center; touch-action:none; user-select:none; -webkit-user-select:none; border-radius:12px; background:rgba(0,0,0,0.22); }
.img-zoom-stage img { max-width:100%; max-height:100%; object-fit:contain; display:block; transform-origin:center center; transition:transform 0.08s ease-out; will-change:transform; pointer-events:none; }
.zoom-pill-bar { position:absolute; bottom:12px; left:50%; transform:translateX(-50%); z-index:5; display:flex; align-items:center; gap:6px; padding:5px 10px; border-radius:999px; background:rgba(17,18,21,0.84); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.14); color:#fff; font-size:0.74rem; font-weight:700; }
.zoom-pill-bar button { background:rgba(255,255,255,0.12); border:none; color:#fff; width:28px; height:28px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; font-size:0.78rem; font-weight:800; }
.pdf-pages-wrap { width:100%; height:100%; overflow:auto; display:flex; flex-direction:column; align-items:center; gap:10px; padding:6px 4px 56px; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; }
.pdf-pages-wrap canvas { max-width:none; border-radius:10px; box-shadow:0 4px 16px rgba(0,0,0,0.28); background:#fff; display:block; }
@keyframes iosFadeIn { from{opacity:0;transform:scale(0.97)} to{opacity:1;transform:scale(1)} }
@media (max-width:1100px) { .drv-grid { grid-template-columns:repeat(2,1fr); } }
@media (max-width:768px) {
    .s-card { padding:12px; border-radius:18px; }
    .s-card.drv-card { min-height:calc(100dvh - 185px); }
    .drv-drop { padding:10px; border-radius:16px; }
    .drv-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:10px; }
    .drv-btn { padding:8px 11px; font-size:0.72rem; }
    .btn-lbl-hide { display:none; }
    /* 2-col compact notched folder card on mobile */
    .nf-tab-head { width:calc(100% - 68px); min-height:46px; padding:10px 10px 6px; border-radius:18px 18px 0 0; gap:6px; }
    .nf-tab-head::after { right:-18px; width:18px; height:18px; background:radial-gradient(circle at 100% 0, transparent 18px, var(--nf-bg) 18.5px); }
    .nf-notch-acts { top:2px; right:2px; gap:4px; }
    .nf-circle-btn { width:29px; height:29px; font-size:0.68rem; }
    .nf-ava { width:26px; height:26px; font-size:0.62rem; }
    .nf-creator { font-size:0.68rem; }
    .nf-role { display:none; }
    .nf-body { border-radius:0 18px 18px 18px; padding:8px 10px 10px; gap:10px; }
    .nf-mid { gap:8px; padding:2px 0; }
    .nf-big-ico { width:32px; height:32px; font-size:0.86rem; }
    .nf-title { font-size:0.86rem; line-height:1.2; }
    .nf-sub { font-size:0.62rem; }
    .nf-foot-row { gap:4px; }
    .nf-status-pill { padding:4px 7px; font-size:0.6rem; gap:4px; }
    .nf-foot-acts { gap:3px; }
    .nf-mini-btn { width:24px; height:24px; font-size:0.6rem; }
    .nf-white-btn { width:28px; height:28px; font-size:0.66rem; }
    /* 2-col compact file card on mobile */
    .df-card { padding:9px; border-radius:16px; gap:7px; }
    .df-thumb { height:96px; border-radius:11px; }
    .df-name { font-size:0.75rem; }
    .df-meta { font-size:0.6rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .df-acts { padding-top:6px; justify-content:flex-end; }
    .df-cat-tag { display:none; }
    .drv-modal { padding:0; align-items:flex-end; }
    #drvPreviewModal .drv-modal-box { width:100vw !important; max-width:100vw !important; height:90dvh !important; max-height:90dvh !important; border-radius:22px 22px 0 0; padding:14px; }
    .drv-modal-box { border-radius:22px 22px 0 0; padding:16px 16px calc(20px + env(safe-area-inset-bottom, 0px)); }
}
.f-grp { display:flex; flex-direction:column; gap:6px; margin-bottom:14px; }
.f-grp label { font-size:0.68rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:10px 14px; color:var(--text); font-size:0.86rem; font-family:inherit; outline:none; }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }
</style>
@endpush

@section('content')
<div class="mod-head">
    <h1>HVM Cloud</h1>
    <p>Penyimpanan dokumen, legalitas, aset &amp; arsip internal tim.</p>
</div>

<div class="s-card drv-card">
    <div class="drv-bar">
        <div class="drv-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="drvSearchInput" placeholder="Cari file atau folder..." oninput="debouncedLoadDrive()">
        </div>
        <button type="button" class="drv-btn" onclick="openFolderModal()"><i class="fa-solid fa-folder-plus"></i> <span>Folder</span></button>
        <button type="button" class="drv-btn" onclick="document.getElementById('drvFolderPicker').click()" title="Upload 1 Folder"><i class="fa-solid fa-folder-tree"></i> <span class="btn-lbl-hide">Upload Folder</span></button>
        <button type="button" class="drv-btn prim" id="btnDrvUpload" onclick="document.getElementById('drvFilePicker').click()"><i class="fa-solid fa-cloud-arrow-up"></i> <span>Upload</span></button>
        <input type="file" id="drvFilePicker" multiple style="display:none;" onchange="uploadDriveFiles(this.files)">
        <input type="file" id="drvFolderPicker" webkitdirectory directory multiple style="display:none;" onchange="uploadDriveFiles(this.files)">
    </div>

    <div id="drvUploadProgress" style="display:none;background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:10px 14px;margin-bottom:10px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:0.76rem;font-weight:700;color:var(--text);margin-bottom:6px;">
            <span id="drvProgLabel" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><i class="fa-solid fa-spinner fa-spin" style="color:var(--lime-solid);"></i> Mengunggah...</span>
            <span id="drvProgPct" style="color:var(--lime-solid);font-variant-numeric:tabular-nums;flex-shrink:0;">0%</span>
        </div>
        <div style="height:6px;background:var(--card-bg);border-radius:999px;overflow:hidden;">
            <div id="drvProgBar" style="height:100%;width:0%;background:var(--lime-solid);border-radius:999px;transition:width 0.18s ease;"></div>
        </div>
        <div id="drvProgEta" style="font-size:0.68rem;color:var(--text-muted);margin-top:5px;font-variant-numeric:tabular-nums;">Menghitung estimasi waktu...</div>
    </div>

    <div class="drv-cats" id="drvCatsBar">
        @foreach(['All','Legalitas','Dokumen','Aset & Desain','Kontrak','Keuangan','Umum'] as $catOpt)
            <button type="button" class="drv-cat-pill {{ $catOpt === 'All' ? 'active' : '' }}" onclick="setDriveCategory('{{ $catOpt }}', this)">{{ $catOpt }}</button>
        @endforeach
    </div>

    <div class="drv-crumb" id="drvBreadcrumbs"></div>

    <div class="drv-drop" id="drvDropZone"
         ondragover="event.preventDefault();this.classList.add('drag')"
         ondragleave="this.classList.remove('drag')"
         ondrop="handleDriveDrop(event)">
        <div class="drv-grid" id="drvGrid" style="flex:1;">
            <div style="grid-column:1/-1;text-align:center;padding:30px;color:var(--text-muted);font-size:0.82rem;">Memuat HVM Cloud...</div>
        </div>
    </div>
</div>

<div class="drv-move-banner" id="drvMoveBanner">
    <i class="fa-solid fa-arrows-up-down-left-right" style="color:var(--lime-solid);"></i>
    <span id="drvMoveTxt">Tap folder tujuan / breadcrumb untuk memindahkan</span>
    <button type="button" class="drv-btn" style="padding:4px 10px;font-size:0.7rem;" onclick="cancelMoveMode()">Batal</button>
</div>

<!-- MODAL BUAT FOLDER / CUSTOMIZE / HAPUS (iOS STYLE) -->
<div class="drv-modal" id="drvPromptModal" onclick="if(event.target===this) closeDrvPrompt()">
    <div class="drv-modal-box" style="max-width:440px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <strong id="drvPromptTitle" style="color:var(--text);font-size:0.96rem;">Folder Baru</strong>
            <button type="button" onclick="closeDrvPrompt()" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form onsubmit="submitDrvPrompt(event)">
            <div class="f-grp" id="drvPromptInputWrap">
                <label>Nama</label>
                <input type="text" id="drvPromptInput" class="f-inp" placeholder="Masukkan nama..." autocomplete="off">
            </div>
            <div id="drvCustomFields" style="display:none;flex-direction:column;gap:12px;margin-bottom:14px;">
                <div class="f-grp" style="margin:0;">
                    <label>Kategori</label>
                    <select id="drvCustomCat" class="f-inp">
                        @foreach(['Umum','Legalitas','Dokumen','Aset & Desain','Kontrak','Keuangan'] as $cOpt)
                            <option value="{{ $cOpt }}">{{ $cOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="f-grp" style="margin:0;">
                    <label>Warna Kartu</label>
                    <div class="swatch-row" id="drvSwatchRow">
                        @foreach(['#b8f83b','#3f3f46','#10b981','#38bdf8','#f59e0b','#fb7185','#a78bfa'] as $sw)
                            <button type="button" class="swatch-dot" data-color="{{ $sw }}" style="background:{{ $sw }};" onclick="pickSwatch('{{ $sw }}', this)"></button>
                        @endforeach
                    </div>
                </div>
                <div class="f-grp" style="margin:0;" id="drvIconPickerWrap">
                    <label>Icon</label>
                    <div class="ico-row" id="drvIconRow">
                        @foreach(['fa-folder','fa-scale-balanced','fa-file-contract','fa-landmark','fa-shield-halved','fa-building','fa-briefcase','fa-receipt'] as $icOpt)
                            <button type="button" class="ico-opt" data-icon="{{ $icOpt }}" onclick="pickDriveIcon('{{ $icOpt }}', this)"><i class="fa-solid {{ $icOpt }}"></i></button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div id="drvPromptDesc" style="display:none;font-size:0.84rem;color:var(--text-muted);margin-bottom:14px;"></div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="drv-btn" onclick="closeDrvPrompt()">Batal</button>
                <button type="submit" id="drvPromptSubmit" class="drv-btn prim">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PREVIEW FILE -->
<div class="drv-modal" id="drvPreviewModal" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="drv-modal-box" style="max-width:1180px;width:95vw;height:92dvh;max-height:92dvh;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--divider);gap:8px;">
            <strong id="drvPrevTitle" style="color:var(--text);font-size:0.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Preview</strong>
            <div style="display:flex;gap:6px;align-items:center;flex-shrink:0;">
                <a id="drvPrevOpen" href="#" target="_blank" class="drv-btn" style="padding:5px 11px;font-size:0.74rem;text-decoration:none;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Tab Baru</a>
                <a id="drvPrevDl" href="#" download class="drv-btn prim" style="padding:5px 11px;font-size:0.74rem;text-decoration:none;"><i class="fa-solid fa-download"></i> Download</a>
                <button type="button" onclick="document.getElementById('drvPreviewModal').classList.remove('active')" style="background:none;border:none;font-size:1.5rem;color:var(--text-muted);cursor:pointer;line-height:1;padding:0 4px;">&times;</button>
            </div>
        </div>
        <div id="drvPrevBody" style="flex:1;overflow:auto;min-height:0;display:flex;align-items:center;justify-content:center;"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
if (window.pdfjsLib) {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
}
let currentDriveParent = null;
let currentDriveCat = 'All';
let drvSearchTimer = null;
let dragItemId = null;
let moveItemId = null;
let selColor = '#b8f83b';
let selIcon = 'fa-folder';
let longPressTimer = null;
const drvCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

function debouncedLoadDrive() {
    clearTimeout(drvSearchTimer);
    drvSearchTimer = setTimeout(() => loadDrive(currentDriveParent), 240);
}

function setDriveCategory(cat, btn) {
    currentDriveCat = cat;
    document.querySelectorAll('.drv-cat-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    loadDrive(currentDriveParent);
}

function isBrightColor(hex) {
    hex = (hex || '#3f3f46').replace('#', '');
    if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
    const r = parseInt(hex.substr(0,2),16)||0, g = parseInt(hex.substr(2,2),16)||0, b = parseInt(hex.substr(4,2),16)||0;
    return (r * 0.299 + g * 0.587 + b * 0.114) > 155;
}

function fmtBytes(b) {
    if (!b) return '0 B';
    if (b < 1024) return b + ' B';
    if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
    return (b / 1048576).toFixed(1) + ' MB';
}

function fileIconClass(ext) {
    ext = (ext || '').toLowerCase();
    if (ext === 'pdf') return 'fa-solid fa-file-pdf';
    if (['png','jpg','jpeg','webp'].includes(ext)) return 'fa-solid fa-file-image';
    if (['doc','docx'].includes(ext)) return 'fa-solid fa-file-word';
    if (['xls','xlsx','csv'].includes(ext)) return 'fa-solid fa-file-excel';
    if (ext === 'zip') return 'fa-solid fa-file-zipper';
    return 'fa-solid fa-file-lines';
}

function startMoveMode(id, name) {
    moveItemId = id;
    document.getElementById('drvMoveTxt').textContent = 'Tap folder tujuan / Breadcrumb untuk pindah: ' + name;
    document.getElementById('drvMoveBanner').classList.add('active');
    if (navigator.vibrate) navigator.vibrate(25);
}

function cancelMoveMode() {
    moveItemId = null;
    document.getElementById('drvMoveBanner').classList.remove('active');
}

function showDrvToast(msg, isErr = false) {
    let t = document.getElementById('drvToastLive');
    if (!t) {
        t = document.createElement('div');
        t.id = 'drvToastLive';
        t.className = 'toast-msg';
        document.body.appendChild(t);
    }
    t.style.border = isErr ? '1px solid rgba(248,113,113,0.45)' : '1px solid rgba(184,248,59,0.35)';
    t.innerHTML = `<i class="fa-solid ${isErr ? 'fa-circle-exclamation' : 'fa-circle-check'}" style="color:${isErr ? '#f87171' : '#b8f83b'};"></i> <span>${msg}</span>`;
    t.style.display = 'flex';
    clearTimeout(window._drvToastT);
    window._drvToastT = setTimeout(() => { t.style.display = 'none'; }, 3600);
}

async function readDroppedEntryFiles(entry) {
    if (!entry) return [];
    if (entry.isFile) {
        return new Promise(res => entry.file(f => res([f]), () => res([])));
    }
    if (entry.isDirectory) {
        const reader = entry.createReader();
        const readAll = () => new Promise(res => {
            let all = [];
            const next = () => reader.readEntries(entries => {
                if (!entries.length) res(all);
                else { all = all.concat(entries); next(); }
            }, () => res(all));
            next();
        });
        const entries = await readAll();
        let out = [];
        for (const ent of entries) {
            out = out.concat(await readDroppedEntryFiles(ent));
        }
        return out;
    }
    return [];
}

async function handleDriveDrop(e) {
    e.preventDefault();
    document.getElementById('drvDropZone')?.classList.remove('drag');
    if (dragItemId) return;

    const items = e.dataTransfer?.items;
    let collected = [];
    if (items && items.length && items[0].webkitGetAsEntry) {
        for (const it of Array.from(items)) {
            const entry = it.webkitGetAsEntry();
            if (entry) collected = collected.concat(await readDroppedEntryFiles(entry));
        }
    }
    if (!collected.length && e.dataTransfer?.files?.length) {
        collected = Array.from(e.dataTransfer.files).filter(f => f.size > 0 || f.type !== '');
    }
    if (!collected.length) {
        showDrvToast('Tidak ada file valid di dalam folder/item yang ditarik.', true);
        return;
    }
    uploadDriveFiles(collected);
}

async function executeMove(itemId, targetParentId) {
    if (!itemId || itemId === targetParentId) return;
    try {
        const res = await fetch('/dashboard/cloud/move/' + itemId, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': drvCsrf, 'Accept': 'application/json' },
            body: JSON.stringify({ parent_id: targetParentId })
        });
        const d = await res.json();
        cancelMoveMode();
        if (!d.ok) showDrvToast(d.message || 'Gagal memindahkan item.', true);
        else showDrvToast('Berhasil dipindahkan!');
        loadDrive(currentDriveParent);
    } catch (err) {
        cancelMoveMode();
        showDrvToast('Gagal memindahkan item.', true);
    }
}

function onCrumbClick(targetId) {
    if (moveItemId) { executeMove(moveItemId, targetId); return; }
    loadDrive(targetId);
}

function onFolderCardClick(it) {
    if (moveItemId) {
        if (moveItemId !== it.id) executeMove(moveItemId, it.id);
        return;
    }
    if (it.type === 'folder') loadDrive(it.id);
    else previewDriveFile(it);
}

async function loadDrive(parentId = null) {
    currentDriveParent = parentId;
    const grid = document.getElementById('drvGrid');
    const crumbs = document.getElementById('drvBreadcrumbs');
    if (!grid) return;
    const q = (document.getElementById('drvSearchInput')?.value || '').trim();
    const url = @json(route('cloud.list')) + '?parent_id=' + (parentId || '') + '&q=' + encodeURIComponent(q) + '&category=' + encodeURIComponent(currentDriveCat);

    try {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const d = await res.json();
        if (!d.ok) return;

        let crumbHtml = `<button type="button" onclick="onCrumbClick(null)" ondragover="event.preventDefault();this.classList.add('drop-over')" ondragleave="this.classList.remove('drop-over')" ondrop="event.preventDefault();this.classList.remove('drop-over');if(dragItemId) executeMove(dragItemId, null);"><i class="fa-solid fa-cloud"></i> HVM Cloud</button>`;
        (d.breadcrumbs || []).forEach(b => {
            crumbHtml += ` <span>/</span> <button type="button" onclick="onCrumbClick(${b.id})" ondragover="event.preventDefault();this.classList.add('drop-over')" ondragleave="this.classList.remove('drop-over')" ondrop="event.preventDefault();this.classList.remove('drop-over');if(dragItemId) executeMove(dragItemId, ${b.id});">${b.name}</button>`;
        });
        if (crumbs) crumbs.innerHTML = crumbHtml;

        const items = d.items || [];
        if (!items.length) {
            grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:44px 12px;color:var(--text-muted);font-size:0.84rem;">Folder kosong. Ketuk <strong>+ Folder</strong> atau <strong>+ Upload</strong> (bisa drag &amp; drop file ke sini).</div>`;
            return;
        }

        grid.innerHTML = items.map(it => {
            const safeName = String(it.name).replace(/'/g, "\\'");
            if (it.type === 'folder') {
                const bg = it.color || '#b8f83b';
                const ink = isBrightColor(bg) ? '#111318' : '#ffffff';
                const creator = it.created_by || 'Tim HVM';
                const init = creator.substring(0,2).toUpperCase();
                const avaHtml = it.creator_photo
                    ? `<img src="/uploads/teams/${it.creator_photo}" alt="${init}" onerror="this.style.display='none';this.parentElement.textContent='${init}'">`
                    : init;
                const iconCls = 'fa-solid ' + (it.icon || 'fa-folder');
                const subTxt = `${it.child_count || 0} item &bull; Folder`;

                return `<div class="nf-wrap" draggable="true" style="--nf-bg:${bg};"
                    ondragstart="dragItemId=${it.id};this.classList.add('dragging')"
                    ondragend="dragItemId=null;this.classList.remove('dragging')"
                    ontouchstart="clearTimeout(longPressTimer);longPressTimer=setTimeout(()=>startMoveMode(${it.id},'${safeName}'),480)"
                    ontouchend="clearTimeout(longPressTimer)" ontouchmove="clearTimeout(longPressTimer)"
                    ondragover="event.preventDefault();if(dragItemId && dragItemId!==${it.id}) this.classList.add('drop-target')"
                    ondragleave="this.classList.remove('drop-target')"
                    ondrop="event.preventDefault();this.classList.remove('drop-target');if(dragItemId && dragItemId!==${it.id}) executeMove(dragItemId, ${it.id});">
                    <div class="nf-notch-acts">
                        <button type="button" class="nf-circle-btn" title="Edit Warna & Kategori" onclick='event.stopPropagation();openCustomizeModal(${JSON.stringify(it)})'><i class="fa-solid fa-sliders"></i></button>
                        <button type="button" class="nf-circle-btn" title="Buka Folder" onclick='event.stopPropagation();onFolderCardClick(${JSON.stringify(it)})'><i class="fa-solid fa-arrow-up-right-from-square"></i></button>
                    </div>
                    <div class="nf-shell" style="color:${ink};" onclick='onFolderCardClick(${JSON.stringify(it)})'>
                        <div class="nf-tab-head" style="background:${bg};">
                            <div class="nf-ava">${avaHtml}</div>
                            <div style="min-width:0;">
                                <div class="nf-creator">${creator}</div>
                                <div class="nf-role">${it.creator_role || 'HVM Team'}</div>
                            </div>
                        </div>
                        <div class="nf-body" style="background:${bg};">
                            <div class="nf-mid">
                                <div class="nf-big-ico"><i class="${iconCls}"></i></div>
                                <div style="min-width:0;">
                                    <div class="nf-title">${it.name}</div>
                                    <div class="nf-sub">${subTxt}</div>
                                </div>
                            </div>
                            <div class="nf-foot-row" onclick="event.stopPropagation()">
                                <div class="nf-status-pill" onclick='openCustomizeModal(${JSON.stringify(it)})'>
                                    <span style="display:flex;align-items:center;gap:6px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <i class="fa-solid fa-tag" style="opacity:0.7;font-size:0.68rem;"></i> ${it.category || 'Umum'}
                                    </span>
                                    <i class="fa-solid fa-chevron-down" style="font-size:0.65rem;opacity:0.7;"></i>
                                </div>
                                <div class="nf-foot-acts">
                                    <button type="button" class="nf-mini-btn" title="Pindah Folder" onclick="startMoveMode(${it.id}, '${safeName}')"><i class="fa-solid fa-arrows-up-down-left-right"></i></button>
                                    <button type="button" class="nf-mini-btn del" title="Hapus" onclick="deleteDriveItem(${it.id}, '${safeName}')"><i class="fa-solid fa-trash"></i></button>
                                    <button type="button" class="nf-white-btn" title="Buka Folder" onclick="loadDrive(${it.id})"><i class="fa-solid fa-folder-open"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
            }

            const ext = (it.file_ext || '').toLowerCase();
            const isImg = ['png','jpg','jpeg','webp'].includes(ext);
            const isPdf = ext === 'pdf';
            let thumbInner = `<i class="${fileIconClass(ext)}" style="font-size:2.4rem;color:var(--text-muted);"></i>`;
            if (isImg) {
                thumbInner = `<img src="${it.file_path}" alt="${it.name}" loading="lazy">`;
            } else if (isPdf) {
                thumbInner = `<iframe src="${it.file_path}#toolbar=0&navpanes=0&scrollbar=0&view=FitH" loading="lazy" title="${it.name}"></iframe>`;
            }
            const dotCol = it.color || '#3f3f46';

            return `<div class="df-card" draggable="true"
                ondragstart="dragItemId=${it.id};this.classList.add('dragging')"
                ondragend="dragItemId=null;this.classList.remove('dragging')"
                ontouchstart="clearTimeout(longPressTimer);longPressTimer=setTimeout(()=>startMoveMode(${it.id},'${safeName}'),480)"
                ontouchend="clearTimeout(longPressTimer)" ontouchmove="clearTimeout(longPressTimer)"
                onclick='onFolderCardClick(${JSON.stringify(it)})'>
                <div class="df-thumb">
                    ${thumbInner}
                    <span class="df-ext-badge">${ext.toUpperCase() || 'FILE'}</span>
                    <span class="df-cat-dot" style="background:${dotCol};"></span>
                </div>
                <div class="df-info">
                    <div style="min-width:0;">
                        <div class="df-name" title="${it.name}">${it.name}</div>
                        <div class="df-meta">${fmtBytes(it.file_size)} &bull; ${it.created_by || 'HVM'}</div>
                    </div>
                </div>
                <div class="df-acts" onclick="event.stopPropagation()">
                    <span class="df-cat-tag" onclick='openCustomizeModal(${JSON.stringify(it)})'>${it.category || 'Umum'}</span>
                    <div style="display:flex;gap:4px;">
                        <button type="button" class="nf-mini-btn" title="Edit Info" onclick='openCustomizeModal(${JSON.stringify(it)})'><i class="fa-solid fa-pen"></i></button>
                        <button type="button" class="nf-mini-btn" title="Pindah" onclick="startMoveMode(${it.id}, '${safeName}')"><i class="fa-solid fa-arrows-up-down-left-right"></i></button>
                        <a href="${it.file_path}" download="${it.name}" class="nf-mini-btn" title="Download"><i class="fa-solid fa-download"></i></a>
                        <button type="button" class="nf-mini-btn del" title="Hapus" onclick="deleteDriveItem(${it.id}, '${safeName}')"><i class="fa-solid fa-trash"></i></button>
                    </div>
                </div>
            </div>`;
        }).join('');
    } catch (e) {
        grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:24px;color:var(--neon-red);">Gagal memuat HVM Cloud.</div>`;
    }
}

let drvPromptAction = null;

function pickSwatch(c, btn) {
    selColor = c;
    document.querySelectorAll('.swatch-dot').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}
function pickDriveIcon(ic, btn) {
    selIcon = ic;
    document.querySelectorAll('.ico-opt').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function closeDrvPrompt() {
    document.getElementById('drvPromptModal').classList.remove('active');
    drvPromptAction = null;
}

function openFolderModal() {
    drvPromptAction = { type: 'create_folder' };
    document.getElementById('drvPromptTitle').textContent = 'Buat Folder Baru';
    document.getElementById('drvPromptInputWrap').style.display = 'flex';
    document.getElementById('drvCustomFields').style.display = 'flex';
    document.getElementById('drvIconPickerWrap').style.display = 'flex';
    document.getElementById('drvPromptDesc').style.display = 'none';
    const inp = document.getElementById('drvPromptInput');
    inp.value = '';
    inp.placeholder = 'Contoh: Legalitas, Aset Desain, Kontrak...';
    document.getElementById('drvCustomCat').value = currentDriveCat !== 'All' ? currentDriveCat : 'Umum';
    pickSwatch('#b8f83b', document.querySelector('.swatch-dot[data-color="#b8f83b"]'));
    pickDriveIcon('fa-folder', document.querySelector('.ico-opt[data-icon="fa-folder"]'));
    const btn = document.getElementById('drvPromptSubmit');
    btn.textContent = 'Buat Folder';
    btn.style.background = 'var(--lime-solid)';
    btn.style.color = 'var(--lime-ink)';
    document.getElementById('drvPromptModal').classList.add('active');
    setTimeout(() => inp.focus(), 60);
}

function openCustomizeModal(it) {
    drvPromptAction = { type: 'rename', id: it.id };
    document.getElementById('drvPromptTitle').textContent = it.type === 'folder' ? 'Edit Folder & Warna' : 'Edit File & Warna';
    document.getElementById('drvPromptInputWrap').style.display = 'flex';
    document.getElementById('drvCustomFields').style.display = 'flex';
    document.getElementById('drvIconPickerWrap').style.display = it.type === 'folder' ? 'flex' : 'none';
    document.getElementById('drvPromptDesc').style.display = 'none';
    const inp = document.getElementById('drvPromptInput');
    inp.value = it.name;
    document.getElementById('drvCustomCat').value = it.category || 'Umum';
    const cVal = it.color || (it.type === 'folder' ? '#b8f83b' : '#3f3f46');
    pickSwatch(cVal, document.querySelector(`.swatch-dot[data-color="${cVal}"]`));
    const icVal = it.icon || 'fa-folder';
    pickDriveIcon(icVal, document.querySelector(`.ico-opt[data-icon="${icVal}"]`));
    const btn = document.getElementById('drvPromptSubmit');
    btn.textContent = 'Simpan';
    btn.style.background = 'var(--lime-solid)';
    btn.style.color = 'var(--lime-ink)';
    document.getElementById('drvPromptModal').classList.add('active');
    setTimeout(() => { inp.focus(); inp.select(); }, 60);
}

function deleteDriveItem(id, name) {
    drvPromptAction = { type: 'delete', id: id };
    document.getElementById('drvPromptTitle').textContent = 'Hapus Item';
    document.getElementById('drvPromptInputWrap').style.display = 'none';
    document.getElementById('drvCustomFields').style.display = 'none';
    const desc = document.getElementById('drvPromptDesc');
    desc.style.display = 'block';
    desc.textContent = 'Yakin hapus "' + name + '" beserta seluruh isinya?';
    const btn = document.getElementById('drvPromptSubmit');
    btn.textContent = 'Hapus';
    btn.style.background = 'var(--neon-red)';
    btn.style.color = '#ffffff';
    document.getElementById('drvPromptModal').classList.add('active');
}

async function submitDrvPrompt(e) {
    e.preventDefault();
    if (!drvPromptAction) return;
    const val = (document.getElementById('drvPromptInput').value || '').trim();
    const cat = document.getElementById('drvCustomCat').value;
    const submitBtn = document.getElementById('drvPromptSubmit');
    const origTxt = submitBtn ? submitBtn.textContent : 'Simpan';
    if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Proses...'; }
    try {
        if (drvPromptAction.type === 'create_folder') {
            if (!val) return;
            await fetch(@json(route('cloud.folder')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': drvCsrf, 'Accept': 'application/json' },
                body: JSON.stringify({ parent_id: currentDriveParent, name: val, color: selColor, category: cat, icon: selIcon })
            });
            showDrvToast('Folder "' + val + '" berhasil dibuat!');
        } else if (drvPromptAction.type === 'rename') {
            if (!val) return;
            await fetch('/dashboard/cloud/rename/' + drvPromptAction.id, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': drvCsrf, 'Accept': 'application/json' },
                body: JSON.stringify({ name: val, color: selColor, category: cat, icon: selIcon })
            });
            showDrvToast('Perubahan disimpan!');
        } else if (drvPromptAction.type === 'delete') {
            await fetch('/dashboard/cloud/' + drvPromptAction.id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': drvCsrf, 'Accept': 'application/json' }
            });
            showDrvToast('Item berhasil dihapus!');
        }
    } finally {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = origTxt; }
    }
    closeDrvPrompt();
    loadDrive(currentDriveParent);
}

function fmtEta(sec) {
    if (!isFinite(sec) || sec < 0) return 'Menghitung...';
    sec = Math.ceil(sec);
    if (sec < 60) return sec + ' detik';
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return m + ' menit ' + (s > 0 ? s + ' detik' : '');
}

function uploadDriveFiles(fileList) {
    if (!fileList || !fileList.length) return;
    const btn = document.getElementById('btnDrvUpload');
    const progWrap = document.getElementById('drvUploadProgress');
    const progLabel = document.getElementById('drvProgLabel');
    const progPct = document.getElementById('drvProgPct');
    const progBar = document.getElementById('drvProgBar');
    const progEta = document.getElementById('drvProgEta');

    const files = Array.from(fileList);
    const totalSize = files.reduce((acc, f) => acc + (f.size || 0), 0);

    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Upload...</span>'; }
    if (progWrap) {
        progWrap.style.display = 'block';
        progLabel.innerHTML = `<i class="fa-solid fa-spinner fa-spin" style="color:var(--lime-solid);"></i> Mengunggah ${files.length} file (${fmtBytes(totalSize)})`;
        progPct.textContent = '0%';
        progBar.style.width = '0%';
        progEta.textContent = 'Memulai unggahan...';
    }

    const fd = new FormData();
    if (currentDriveParent) fd.append('parent_id', currentDriveParent);
    files.forEach(f => fd.append('files[]', f));

    const startTime = Date.now();
    const xhr = new XMLHttpRequest();
    xhr.open('POST', @json(route('cloud.upload')), true);
    xhr.setRequestHeader('X-CSRF-TOKEN', drvCsrf);
    xhr.setRequestHeader('Accept', 'application/json');

    xhr.upload.onprogress = function(e) {
        if (!e.lengthComputable || !progWrap) return;
        const pct = Math.min(99, Math.round((e.loaded / e.total) * 100));
        const elapsedSec = Math.max(0.2, (Date.now() - startTime) / 1000);
        const speedBps = e.loaded / elapsedSec;
        const remainSec = speedBps > 0 ? (e.total - e.loaded) / speedBps : 0;
        const speedStr = speedBps >= 1048576 ? (speedBps / 1048576).toFixed(1) + ' MB/s' : Math.round(speedBps / 1024) + ' KB/s';

        progPct.textContent = pct + '%';
        progBar.style.width = pct + '%';
        progEta.textContent = `${fmtBytes(e.loaded)} / ${fmtBytes(e.total)} • ${speedStr} • Estimasi sisa: ${fmtEta(remainSec)}`;
    };

    xhr.onload = function() {
        if (progWrap) {
            progPct.textContent = '100%';
            progBar.style.width = '100%';
            progEta.textContent = 'Selesai diproses!';
            setTimeout(() => { progWrap.style.display = 'none'; }, 1200);
        }
        try {
            const d = JSON.parse(xhr.responseText || '{}');
            if (!d.ok) showDrvToast(d.message || 'Gagal upload file.', true);
            else showDrvToast((d.uploaded || files.length) + ' file berhasil diunggah!');
        } catch (err) {
            showDrvToast('Upload selesai, tetapi respons server tidak valid.', true);
        }
        cleanupUpload();
    };

    xhr.onerror = function() {
        if (progWrap) progWrap.style.display = 'none';
        showDrvToast('Koneksi upload terputus.', true);
        cleanupUpload();
    };

    function cleanupUpload() {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> <span>Upload</span>'; }
        const p1 = document.getElementById('drvFilePicker');
        const p2 = document.getElementById('drvFolderPicker');
        if (p1) p1.value = '';
        if (p2) p2.value = '';
        loadDrive(currentDriveParent);
    }

    xhr.send(fd);
}

function initImageZoomViewer(container, src) {
    container.innerHTML = `
        <div class="img-zoom-stage" id="imgZoomStage">
            <img src="${src}" id="imgZoomTarget" alt="Preview">
            <div class="zoom-pill-bar" onclick="event.stopPropagation()">
                <button type="button" id="zOutBtn" title="Perkecil"><i class="fa-solid fa-minus"></i></button>
                <span id="zPctLbl" style="min-width:42px;text-align:center;">100%</span>
                <button type="button" id="zInBtn" title="Perbesar"><i class="fa-solid fa-plus"></i></button>
                <button type="button" id="zResetBtn" title="Reset" style="width:auto;padding:0 10px;border-radius:999px;font-size:0.7rem;">Reset</button>
            </div>
        </div>
    `;
    const stage = document.getElementById('imgZoomStage');
    const img = document.getElementById('imgZoomTarget');
    const pct = document.getElementById('zPctLbl');
    let scale = 1, tx = 0, ty = 0;
    let pointers = new Map();
    let startDist = 0, startScale = 1, lastTap = 0;
    let dragStart = null;

    function apply() {
        scale = Math.min(5, Math.max(1, scale));
        if (scale === 1) { tx = 0; ty = 0; }
        img.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
        pct.textContent = Math.round(scale * 100) + '%';
    }

    document.getElementById('zInBtn').onclick = () => { scale += 0.5; apply(); };
    document.getElementById('zOutBtn').onclick = () => { scale -= 0.5; apply(); };
    document.getElementById('zResetBtn').onclick = () => { scale = 1; tx = 0; ty = 0; apply(); };

    stage.addEventListener('wheel', e => {
        e.preventDefault();
        scale += (e.deltaY < 0 ? 0.25 : -0.25);
        apply();
    }, { passive: false });

    stage.addEventListener('pointerdown', e => {
        if (e.target.closest('.zoom-pill-bar')) return;
        const now = Date.now();
        if (pointers.size === 0 && now - lastTap < 280) {
            scale = scale > 1.1 ? 1 : 2.4;
            tx = 0; ty = 0; apply();
            lastTap = 0;
            return;
        }
        lastTap = now;
        pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        stage.setPointerCapture(e.pointerId);
        if (pointers.size === 1) {
            dragStart = { x: e.clientX - tx, y: e.clientY - ty };
        } else if (pointers.size === 2) {
            const pts = Array.from(pointers.values());
            startDist = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
            startScale = scale;
            dragStart = null;
        }
    });

    stage.addEventListener('pointermove', e => {
        if (!pointers.has(e.pointerId)) return;
        pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pointers.size === 2 && startDist > 0) {
            const pts = Array.from(pointers.values());
            const d = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
            scale = startScale * (d / startDist);
            apply();
        } else if (pointers.size === 1 && dragStart && scale > 1) {
            tx = e.clientX - dragStart.x;
            ty = e.clientY - dragStart.y;
            apply();
        }
    });

    function endPtr(e) {
        pointers.delete(e.pointerId);
        if (pointers.size < 2) startDist = 0;
        if (pointers.size === 1) {
            const pt = Array.from(pointers.values())[0];
            dragStart = { x: pt.x - tx, y: pt.y - ty };
        } else {
            dragStart = null;
        }
    }
    stage.addEventListener('pointerup', endPtr);
    stage.addEventListener('pointercancel', endPtr);
}

async function initPdfMobileViewer(container, url) {
    if (!window.pdfjsLib) {
        container.innerHTML = `<iframe src="${url}#navpanes=0&view=FitH" style="width:100%;height:100%;border:none;border-radius:12px;background:#fff;"></iframe>`;
        return;
    }
    container.innerHTML = `
        <div class="pdf-pages-wrap" id="pdfPagesWrap">
            <div style="padding:32px;color:var(--text-muted);font-size:0.82rem;"><i class="fa-solid fa-spinner fa-spin" style="color:var(--lime-solid);"></i> Memuat halaman PDF...</div>
        </div>
        <div class="zoom-pill-bar" onclick="event.stopPropagation()">
            <button type="button" id="pdfZOut" title="Perkecil"><i class="fa-solid fa-minus"></i></button>
            <span id="pdfInfoLbl" style="min-width:74px;text-align:center;">100%</span>
            <button type="button" id="pdfZIn" title="Perbesar"><i class="fa-solid fa-plus"></i></button>
        </div>
    `;
    const wrap = document.getElementById('pdfPagesWrap');
    const info = document.getElementById('pdfInfoLbl');
    let zoomMul = 1;

    try {
        const pdf = await pdfjsLib.getDocument({ url, withCredentials: true }).promise;
        const total = pdf.numPages;

        async function renderAllPages() {
            wrap.innerHTML = '';
            const availW = Math.max(260, wrap.clientWidth - 16);
            const dpr = Math.min(2, window.devicePixelRatio || 1);
            info.textContent = `${total} Hal • ${Math.round(zoomMul * 100)}%`;

            for (let p = 1; p <= total; p++) {
                const page = await pdf.getPage(p);
                const baseVp = page.getViewport({ scale: 1 });
                const fitScale = (availW / baseVp.width) * zoomMul;
                const vp = page.getViewport({ scale: fitScale });

                const canvas = document.createElement('canvas');
                canvas.width = Math.floor(vp.width * dpr);
                canvas.height = Math.floor(vp.height * dpr);
                canvas.style.width = Math.floor(vp.width) + 'px';
                canvas.style.height = Math.floor(vp.height) + 'px';

                const ctx = canvas.getContext('2d');
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                wrap.appendChild(canvas);
                await page.render({ canvasContext: ctx, viewport: vp }).promise;
            }
        }

        document.getElementById('pdfZIn').onclick = () => { zoomMul = Math.min(2.5, zoomMul + 0.25); renderAllPages(); };
        document.getElementById('pdfZOut').onclick = () => { zoomMul = Math.max(0.75, zoomMul - 0.25); renderAllPages(); };
        await renderAllPages();
    } catch (err) {
        container.innerHTML = `<iframe src="${url}#navpanes=0&view=FitH" style="width:100%;height:100%;border:none;border-radius:12px;background:#fff;"></iframe>`;
    }
}

function previewDriveFile(it) {
    const ext = (it.file_ext || '').toLowerCase();
    document.getElementById('drvPrevTitle').textContent = it.name;
    const dl = document.getElementById('drvPrevDl');
    const openBtn = document.getElementById('drvPrevOpen');
    dl.href = it.file_path + (it.file_path.includes('?') ? '&dl=1' : '?dl=1');
    dl.download = it.name;
    if (openBtn) openBtn.href = it.file_path;
    const body = document.getElementById('drvPrevBody');
    document.getElementById('drvPreviewModal').classList.add('active');

    if (['png','jpg','jpeg','webp'].includes(ext)) {
        initImageZoomViewer(body, it.file_path);
    } else if (ext === 'pdf') {
        initPdfMobileViewer(body, it.file_path);
    } else {
        body.innerHTML = `<div style="text-align:center;padding:40px 16px;color:var(--text-muted);">Preview langsung tersedia untuk PDF &amp; Gambar.<br><br><a href="${dl.href}" download="${it.name}" class="drv-btn prim" style="text-decoration:none;"><i class="fa-solid fa-download"></i> Download ${it.name}</a></div>`;
    }
}

loadDrive(null);
</script>
@endpush
