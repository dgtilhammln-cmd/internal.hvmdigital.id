@extends('layouts.app')

@section('title', ($prospect->company_name ?? 'Prospect Detail') . ' | HVM Digital')

@push('styles')
<style>
.pd-crumb { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:14px; font-size:0.76rem; color:var(--text-muted); }
.pd-crumb a { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); text-decoration:none; font-weight:700; transition:0.15s; }
.pd-crumb a:hover { border-color:var(--lime-solid); }

.pd-hero { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:var(--card-shadow); display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px; min-width:0; max-width:100%; }
.pd-hero.is-deal { border-color:rgba(184,248,59,0.55); box-shadow:0 12px 32px rgba(184,248,59,0.12); }
.pd-hero-left { display:flex; align-items:center; gap:14px; min-width:0; flex:1; }
.pd-ava { width:54px; height:54px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:1.15rem; font-weight:800; color:var(--text); flex-shrink:0; }
.pd-hero.is-deal .pd-ava { background:var(--lime-solid); color:#0b1305; border-color:transparent; }
.pd-title { font-size:1.25rem; font-weight:800; color:var(--text); line-height:1.2; word-break:break-word; }
.pd-sub { font-size:0.76rem; color:var(--text-muted); margin-top:5px; display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.pd-acts { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }

.pd-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 15px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.76rem; font-weight:700; text-decoration:none; cursor:pointer; font-family:inherit; transition:0.16s; }
.pd-btn:hover { border-color:var(--lime-solid); }
.pd-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }
.pd-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:0.68rem; font-weight:800; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); }
.pd-pill.deal { background:var(--lime-solid); border-color:transparent; color:#0b1305; }

.pd-tabs { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding:4px; background:var(--card-bg); border:1px solid var(--card-border); border-radius:16px; margin-bottom:16px; }
.pd-tabs::-webkit-scrollbar { display:none; }
.pd-tab { padding:8px 14px; border-radius:12px; border:none; background:transparent; color:var(--text-muted); font-size:0.76rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; display:inline-flex; align-items:center; gap:6px; transition:0.15s; }
.pd-tab.active { background:var(--lime-solid); color:var(--lime-ink); font-weight:800; }
.pd-pane { display:none; }
.pd-pane.active { display:block; }

.pd-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:18px; box-shadow:var(--card-shadow); min-width:0; max-width:100%; }
.pd-kv-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; min-width:0; }
.pd-kv { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:11px 13px; min-width:0; transition:border-color 0.16s; }
.pd-kv:hover { border-color:var(--lime-solid); }
.pd-kv-head { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.pd-kv-lbl { display:inline-flex; align-items:center; gap:6px; font-size:0.62rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.pd-kv-ico { width:13px; height:13px; color:var(--lime-solid); flex-shrink:0; }
.pd-kv-copy { font-size:0.62rem; color:var(--text-muted); opacity:0; transition:opacity 0.15s; cursor:pointer; }
.pd-kv:hover .pd-kv-copy { opacity:1; }
.pd-kv-val { font-size:0.76rem; font-weight:500; color:var(--text); margin-top:5px; line-height:1.45; word-break:break-word; }
.pd-kv-link { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; word-break:break-all; font-size:0.74rem; font-weight:500; color:var(--lime-solid); text-decoration:none; }

/* In-Page Inline Edit (No Popup) */
.pd-edit-only { display:none; }
#pdPageWrap.is-editing .pd-edit-only { display:block; }
#pdPageWrap.is-editing .pd-edit-flex { display:flex; }
#pdPageWrap.is-editing .pd-view-only { display:none !important; }
.pd-edit-banner { display:none; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-radius:14px; background:rgba(161,255,90,0.1); border:1px solid rgba(161,255,90,0.35); color:var(--text); font-size:0.75rem; font-weight:600; margin-bottom:12px; }
#pdPageWrap.is-editing .pd-edit-banner { display:flex; }
.pd-inp { width:100%; background:var(--card-bg); border:1px solid var(--card-border); color:var(--text); border-radius:9px; padding:7px 9px; font-size:0.76rem; font-family:inherit; font-weight:500; margin-top:5px; }
.pd-inp:focus { outline:none; border-color:var(--lime-solid); }
.pd-hero-edit-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:8px; width:100%; margin-top:6px; }

/* Meetings & Calendar Integration */
.pd-meet-form-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; }
.pd-meet-list { display:flex; flex-direction:column; gap:10px; margin-top:14px; }
.pd-meet-item { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:16px; padding:14px; min-width:0; }
.pd-meet-top { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap; }
.pd-meet-photos { display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
.pd-meet-photos img { width:68px; height:68px; border-radius:10px; object-fit:cover; border:1px solid var(--card-border); }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }

@media (max-width:1024px) {
    .pd-kv-grid, .pd-meet-form-grid, .pd-hero-edit-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
}
@media (max-width:768px) {
    .pd-hero { padding:14px; border-radius:18px; }
    .pd-ava { width:44px; height:44px; }
    .pd-title { font-size:1.05rem; }
    .pd-card { padding:14px; border-radius:18px; }
    .pd-kv-grid, .pd-meet-form-grid, .pd-hero-edit-grid { grid-template-columns:minmax(0, 1fr); }
    .pd-acts { width:100%; }
    .pd-acts .pd-btn { flex:1; justify-content:center; padding:8px 10px; font-size:0.72rem; }
}
</style>
@endpush

@section('content')
@php
    $init = strtoupper(substr((string) ($prospect->pic ?: $prospect->company_name), 0, 2));
    $waClean = preg_replace('/[^0-9]/', '', (string) ($prospect->wa ?? ''));
    if (str_starts_with($waClean, '0')) $waClean = '62' . substr($waClean, 1);
    $isDeal = $prospect->status === 'Deal';
@endphp

@if(session('popup'))
    <div class="toast-msg" id="pdToast"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="pd-crumb" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
    <div style="display:flex;align-items:center;gap:8px;">
        <a href="{{ route('prospects.index') }}"><i class="fa-solid fa-arrow-left"></i> Prospects</a>
        <span>/</span>
        <span>#{{ $prospect->id }} &bull; {{ $prospect->company_name }}</span>
    </div>
    <div style="display:flex;gap:7px;flex-wrap:wrap;">
        <button type="button" onclick="issueProspectBrief({{ $prospect->id }})" id="btnIssueBrief" class="pd-btn" style="padding:7px 13px;font-size:0.72rem;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:6px;"><i class="fa-solid fa-file-lines" style="color:var(--lime-solid);"></i> Terbitkan Brief Web</button>
        <button type="button" onclick="document.getElementById('reqInvModal').style.display='flex'" class="pd-btn" style="padding:7px 13px;font-size:0.72rem;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:6px;"><i class="fa-solid fa-file-invoice-dollar" style="color:var(--lime-solid);"></i> Request Invoice</button>
    </div>
</div>

<!-- MODAL REQUEST INVOICE -->
<div id="reqInvModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.72);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:18px;" onclick="if(event.target===this)this.style.display='none'">
    <div style="width:100%;max-width:560px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:24px;padding:24px 26px;box-shadow:0 24px 70px rgba(0,0,0,.55);">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--card-border);">
            <div style="min-width:0;">
                <h3 style="font-size:1.05rem;font-weight:700;color:var(--text);margin:0;line-height:1.3;">Request Invoice</h3>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $prospect->company_name }}</div>
            </div>
            <button type="button" onclick="document.getElementById('reqInvModal').style.display='none'" style="width:32px;height:32px;border-radius:50%;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text-muted);font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;">&times;</button>
        </div>
        <div style="display:grid;gap:13px;">
            <div>
                <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Email Klien / Prospek <span style="color:#f87171;">*</span></label>
                <input type="email" id="riEmail" class="pd-inp" style="display:block;width:100%;padding:10px 12px;border-radius:12px;" placeholder="email@perusahaan.com" required>
                <div style="font-size:0.68rem;color:var(--text-muted);margin-top:4px;">Wajib diisi untuk kerapian data klien &amp; pengiriman auto-reminder invoice via email.</div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Nama Layanan</label>
                    <select id="riService" class="pd-inp" style="display:block;width:100%;padding:10px 12px;border-radius:12px;" onchange="document.getElementById('riCustomWrap').style.display=this.value==='Other'?'block':'none'">
                        @foreach(['Web Development', 'Apps Development', 'SEO', 'Social Media', 'Ads / Performance', 'Design & Branding', 'Maintenance', 'Other'] as $sv)
                            <option value="{{ $sv }}">{{ $sv }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Tipe Pembayaran</label>
                    <select id="riType" class="pd-inp" style="display:block;width:100%;padding:10px 12px;border-radius:12px;">
                        <option value="DP">DP</option>
                        <option value="Full Payment">Full Payment</option>
                        <option value="Pelunasan">Pelunasan</option>
                        <option value="Termin">Termin</option>
                    </select>
                </div>
            </div>
            <div id="riCustomWrap" style="display:none;">
                <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Detail Layanan Lainnya</label>
                <input type="text" id="riCustomService" class="pd-inp" style="display:block;width:100%;padding:10px 12px;border-radius:12px;" placeholder="Contoh: Landing Page Event / Konsultasi...">
            </div>
            <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:12px;">
                <div>
                    <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Nominal (Rp)</label>
                    <input type="text" id="riAmount" class="pd-inp" style="display:block;width:100%;padding:10px 12px;border-radius:12px;font-weight:600;" placeholder="Contoh: 5.000.000" oninput="this.value=this.value.replace(/[^0-9]/g,'')?Number(this.value.replace(/[^0-9]/g,'')).toLocaleString('id-ID'):''">
                </div>
                <div>
                    <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Jatuh Tempo</label>
                    <input type="date" id="riDue" class="pd-inp" style="display:block;width:100%;padding:10px 12px;border-radius:12px;">
                </div>
            </div>
            <div>
                <label class="pd-kv-lbl" style="display:block;margin-bottom:6px;">Catatan Tambahan</label>
                <textarea id="riNotes" class="pd-inp" rows="3" style="display:block;width:100%;padding:10px 12px;border-radius:12px;resize:vertical;" placeholder="Rincian singkat untuk tim keuangan..."></textarea>
            </div>
            <button type="button" id="riSubmitBtn" onclick="submitReqInvoice({{ $prospect->id }})" style="margin-top:4px;padding:12px 20px;border:none;border-radius:999px;background:var(--lime-solid);color:var(--lime-ink);font-size:0.84rem;font-weight:700;cursor:pointer;font-family:inherit;width:100%;">Kirim Request Invoice</button>
        </div>
    </div>
</div>
<!-- MODAL BRIEF WEB LINK -->
<div id="briefLinkModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.72);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:18px;" onclick="if(event.target===this)this.style.display='none'">
    <div style="width:100%;max-width:520px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:24px;padding:24px 26px;box-shadow:0 24px 70px rgba(0,0,0,.55);">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px;">
            <div>
                <h3 style="font-size:1.02rem;font-weight:700;color:var(--text);margin:0;">Link Brief Website Siap</h3>
                <div style="font-size:0.74rem;color:var(--text-muted);margin-top:3px;">Bagikan link berikut ke {{ $prospect->company_name }} untuk mengisi brief &amp; upload aset.</div>
            </div>
            <button type="button" onclick="document.getElementById('briefLinkModal').style.display='none'" style="width:32px;height:32px;border-radius:50%;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text-muted);font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;">&times;</button>
        </div>
        <div style="display:flex;align-items:center;gap:8px;padding:8px 8px 8px 13px;border-radius:14px;border:1px solid var(--card-border);background:var(--pill-bg);margin-bottom:16px;">
            <input type="text" id="blUrlInp" readonly style="flex:1;min-width:0;background:transparent;border:none;color:var(--text);font-size:0.78rem;font-family:monospace;outline:none;">
            <button type="button" id="blCopyBtn" onclick="copyBlUrl()" style="padding:8px 14px;border-radius:10px;border:none;background:var(--lime-solid);color:var(--lime-ink);font-size:0.74rem;font-weight:700;cursor:pointer;white-space:nowrap;font-family:inherit;">Salin Link</button>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a id="blOpenBtn" href="#" target="_blank" rel="noopener" style="flex:1;text-align:center;padding:10px 16px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-size:0.78rem;font-weight:600;text-decoration:none;">Buka Form Brief ↗</a>
            <button type="button" onclick="document.getElementById('briefLinkModal').style.display='none'" style="padding:10px 18px;border-radius:999px;border:1px solid var(--card-border);background:transparent;color:var(--text-muted);font-size:0.78rem;font-weight:600;cursor:pointer;font-family:inherit;">Tutup</button>
        </div>
    </div>
</div>
<script>
function copyBlUrl() {
    const inp = document.getElementById('blUrlInp');
    const btn = document.getElementById('blCopyBtn');
    inp.select();
    navigator.clipboard?.writeText(inp.value).catch(() => {});
    btn.textContent = '✓ Tersalin';
    setTimeout(() => { btn.textContent = 'Salin Link'; }, 1800);
}
async function issueProspectBrief(id) {
    const btn = document.getElementById('btnIssueBrief');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true; btn.innerHTML = 'Membuat link...';
    try {
        const r = await fetch('/dashboard/prospects/' + id + '/issue-brief', { method:'POST', headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf} });
        const js = await r.json();
        if (!r.ok || !js.ok) { alert(js.message || 'Gagal menerbitkan brief.'); return; }
        document.getElementById('blUrlInp').value = js.brief_url;
        document.getElementById('blOpenBtn').href = js.brief_url;
        document.getElementById('briefLinkModal').style.display = 'flex';
        try { await navigator.clipboard.writeText(js.brief_url); document.getElementById('blCopyBtn').textContent = '✓ Tersalin'; setTimeout(() => { document.getElementById('blCopyBtn').textContent = 'Salin Link'; }, 2000); } catch (_) {}
    } catch (_) {
        alert('Gagal menghubungi server.');
    } finally {
        btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-file-lines" style="color:var(--lime-solid);"></i> Terbitkan Brief Web';
    }
}
async function submitReqInvoice(id) {
    const btn = document.getElementById('riSubmitBtn');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const svcSel = document.getElementById('riService').value;
    const svcCustom = (document.getElementById('riCustomService')?.value || '').trim();
    const email = (document.getElementById('riEmail')?.value || '').trim();
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        alert('Lengkapi email klien yang valid terlebih dahulu untuk kerapian data & auto-reminder via email.');
        document.getElementById('riEmail')?.focus();
        return;
    }
    const payload = {
        client_email: email,
        service_name: (svcSel === 'Other' && svcCustom) ? svcCustom : svcSel,
        payment_type: document.getElementById('riType').value,
        due_date: document.getElementById('riDue').value,
        amount: document.getElementById('riAmount').value,
        notes: document.getElementById('riNotes').value,
    };
    btn.disabled = true; btn.textContent = 'Mengirim...';
    try {
        const r = await fetch('/dashboard/prospects/' + id + '/request-invoice', {
            method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
            body: JSON.stringify(payload)
        });
        const js = await r.json();
        if (!r.ok || !js.ok) { alert(js.message || 'Gagal mengirim request.'); return; }
        alert(js.message);
        document.getElementById('reqInvModal').style.display = 'none';
    } catch (_) {
        alert('Gagal menghubungi server.');
    } finally {
        btn.disabled = false; btn.textContent = 'Kirim Request Invoice';
    }
}
</script>

<form id="pdPageWrap" method="POST" action="{{ route('prospects.update', $prospect->id) }}">
@csrf
@method('PUT')
<input type="hidden" name="redirect_to" value="detail">

<div class="pd-hero {{ $isDeal ? 'is-deal' : '' }}">
    <div class="pd-hero-left">
        <div class="pd-ava" style="overflow:hidden;">
            @if(!empty($prospect->social_avatar))
                <img src="{{ $prospect->social_avatar }}" alt="{{ $prospect->company_name }}" style="width:100%;height:100%;object-fit:cover;display:block;">
            @else
                {{ $init }}
            @endif
        </div>
        <div style="min-width:0;flex:1;">
            <div class="pd-view-only">
                <div class="pd-title">{{ $prospect->company_name }}</div>
                <div class="pd-sub">
                    <span>{{ $prospect->pic ?: 'Tanpa PIC' }}{{ $prospect->jabatan ? ' (' . $prospect->jabatan . ')' : '' }}</span>
                    @if(!empty($prospect->pic_team))
                        <span class="pd-pill" style="padding:3px 10px 3px 4px;cursor:pointer;" onclick="setProspectInlineEdit(true)" title="PIC Tim: {{ $prospect->pic_team }}">
                            @if(!empty($picTeamPhoto))
                                <img src="{{ $picTeamPhoto }}" alt="{{ $prospect->pic_team }}" style="width:20px;height:20px;border-radius:50%;object-fit:cover;border:1px solid var(--card-border);">
                            @else
                                <span style="width:20px;height:20px;border-radius:50%;background:var(--lime-solid);color:#09130a;font-size:0.62rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;">{{ strtoupper(substr($prospect->pic_team, 0, 1)) }}</span>
                            @endif
                            <span>{{ $prospect->pic_team }}</span>
                        </span>
                    @endif
                    <span class="pd-pill {{ $isDeal ? 'deal' : '' }}">{{ $isDeal ? '🔥 Deal' : $prospect->status }}</span>
                    <span class="pd-pill">{{ $prospect->tier ?: 'UMKM' }}</span>
                </div>
            </div>
            <div class="pd-edit-only">
                <div class="pd-hero-edit-grid">
                    <div><label class="pd-kv-lbl">Nama Perusahaan</label><input class="pd-inp" name="company_name" value="{{ $prospect->company_name }}" required></div>
                    <div><label class="pd-kv-lbl">Stage</label>
                        <select class="pd-inp" name="status">
                            @foreach(['Prospecting','Follow Up','Negotiation','Deal','Lost'] as $st)
                                <option value="{{ $st }}" {{ $prospect->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="pd-kv-lbl">Tier</label>
                        <select class="pd-inp" name="tier">
                            @foreach(['UMKM','Perusahaan Menengah','Korporasi','Instansi / Pemerintah'] as $tr)
                                <option value="{{ $tr }}" {{ ($prospect->tier ?: 'UMKM') === $tr ? 'selected' : '' }}>{{ $tr }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="pd-acts">
        @if($waClean)
            <a href="https://wa.me/{{ $waClean }}" target="_blank" class="pd-btn cd-view-only pd-view-only"><i class="fa-brands fa-whatsapp" style="color:#22c55e;"></i> WhatsApp</a>
        @endif
        <button type="button" class="pd-btn prim pd-view-only" onclick="setProspectInlineEdit(true)"><i class="fa-solid fa-pen"></i> Edit Prospek</button>
        <button type="button" class="pd-btn pd-edit-only" onclick="setProspectInlineEdit(false)">Batal</button>
        <button type="submit" class="pd-btn prim pd-edit-only"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
    </div>
</div>

<div class="pd-edit-banner">
    <span><i class="fa-solid fa-pen-to-square" style="color:var(--lime-solid);"></i> Mode Edit Langsung Aktif &mdash; ubah field di bawah lalu klik <strong>Simpan</strong>.</span>
</div>

<div class="pd-tabs">
    <button type="button" class="pd-tab active" onclick="switchPdTab('info', this)"><i class="fa-solid fa-building"></i> Profile &amp; Prospek</button>
    <button type="button" class="pd-tab" onclick="switchPdTab('meetings', this)"><i class="fa-solid fa-calendar-check"></i> Meetings &amp; Dokumentasi ({{ count($meetings) }})</button>
    <button type="button" class="pd-tab" onclick="switchPdTab('billing', this)"><i class="fa-solid fa-file-invoice-dollar"></i> Invoice &amp; Pembayaran ({{ ($prospectRequests->count() ?? 0) + ($prospectInvoices->count() ?? 0) }})</button>
</div>

<!-- TAB: PROFILE & PROSPEK -->
<div id="pd_info" class="pd-pane active">
    @if(($prospect->source_method ?? 'non_sosmed') === 'sosmed')
        <div class="pd-card" style="margin-bottom:14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span style="padding:4px 11px;border-radius:999px;font-size:0.7rem;font-weight:600;background:rgba(184,248,59,.18);color:var(--text);border:1px solid rgba(184,248,59,.35);">{{ ucfirst($prospect->social_platform ?: 'Sosmed') }}</span>
                    @if(!empty($prospect->social_stage))
                        <span style="padding:4px 11px;border-radius:999px;font-size:0.7rem;font-weight:500;background:var(--pill-bg);color:var(--text-muted);border:1px solid var(--card-border);">{{ $prospect->social_stage }}</span>
                    @endif
                    @if(!empty($prospect->social_username))
                        <span style="font-size:0.78rem;font-weight:600;color:var(--text);">{{ $prospect->social_username }}</span>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    @if(!empty($prospect->social_post_url))
                        <button type="button" id="pdRefreshSocialBtn" onclick="refreshProspectSocial({{ $prospect->id }})" style="padding:6px 13px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-size:0.72rem;font-weight:600;cursor:pointer;font-family:inherit;">↻ Tarik Data Terbaru</button>
                        <a href="{{ $prospect->social_post_url }}" target="_blank" rel="noopener" style="padding:6px 13px;border-radius:999px;background:var(--lime-solid);color:var(--lime-ink);font-size:0.72rem;font-weight:600;text-decoration:none;">Buka Postingan ↗</a>
                    @endif
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.72rem;font-weight:600;color:var(--text);"><i class="fa-regular fa-heart" style="color:#f43f5e;"></i> <span id="pdSocLikes">{{ number_format((int) ($prospect->social_likes ?? 0), 0, ',', '.') }}</span> Likes</span>
                <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.72rem;font-weight:600;color:var(--text);"><i class="fa-regular fa-comment" style="color:#38bdf8;"></i> <span id="pdSocComments">{{ number_format((int) ($prospect->social_comments ?? 0), 0, ',', '.') }}</span> Komentar</span>
                <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.72rem;font-weight:600;color:var(--text);"><i class="fa-solid fa-retweet" style="color:#a3e635;"></i> <span id="pdSocReposts">{{ number_format((int) ($prospect->social_reposts ?? 0), 0, ',', '.') }}</span> Repost</span>
                @if((int) ($prospect->social_views ?? 0) > 0)
                    <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;background:var(--pill-bg);border:1px solid var(--card-border);font-size:0.72rem;font-weight:600;color:var(--text);"><i class="fa-regular fa-eye"></i> <span id="pdSocViews">{{ number_format((int) ($prospect->social_views ?? 0), 0, ',', '.') }}</span> Views</span>
                @endif
                <span id="pdSocSynced" style="font-size:0.68rem;color:var(--text-muted);">{{ !empty($prospect->social_metrics_at) ? 'Update: ' . date('d M Y, H:i', strtotime($prospect->social_metrics_at)) : 'Belum pernah ditarik' }}</span>
            </div>
            <script>
            async function refreshProspectSocial(id) {
                const btn = document.getElementById('pdRefreshSocialBtn');
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                btn.disabled = true; btn.textContent = 'Menarik...';
                try {
                    const r = await fetch('/dashboard/prospects/' + id + '/refresh-social', {
                        method: 'POST',
                        headers: {'Accept':'application/json','X-CSRF-TOKEN':csrf}
                    });
                    const js = await r.json();
                    if (!r.ok || !js.ok) { alert(js.message || 'Gagal memperbarui metrik.'); return; }
                    document.getElementById('pdSocLikes').textContent = Number(js.likes || 0).toLocaleString('id-ID');
                    document.getElementById('pdSocComments').textContent = Number(js.comments || 0).toLocaleString('id-ID');
                    document.getElementById('pdSocReposts').textContent = Number(js.reposts || 0).toLocaleString('id-ID');
                    const vEl = document.getElementById('pdSocViews');
                    if (vEl) vEl.textContent = Number(js.views || 0).toLocaleString('id-ID');
                    document.getElementById('pdSocSynced').textContent = 'Update: ' + (js.synced_at || 'Baru saja');
                } catch (_) {
                    alert('Koneksi gagal saat menarik data terbaru.');
                } finally {
                    btn.disabled = false; btn.textContent = '↻ Tarik Data Terbaru';
                }
            }
            </script>
            @if(!empty($prospect->next_followup_date))
                <div style="font-size:0.74rem;color:var(--text-muted);margin-bottom:8px;"><i class="fa-regular fa-calendar"></i> Jadwal Follow-up Berikutnya: <strong style="color:var(--text);">{{ $prospect->next_followup_date }}</strong></div>
            @endif
            @if(!empty($prospect->social_snippet))
                <div style="font-size:0.8rem;line-height:1.6;color:var(--text);background:var(--pill-bg);border:1px solid var(--card-border);border-radius:12px;padding:11px 13px;white-space:pre-line;">{{ $prospect->social_snippet }}</div>
            @endif
            @if(!empty($prospect->social_screenshot))
                <div style="margin-top:10px;">
                    <a href="{{ $prospect->social_screenshot }}" target="_blank" rel="noopener">
                        <img src="{{ $prospect->social_screenshot }}" alt="Screenshot Postingan" style="max-width:320px;width:100%;border-radius:12px;border:1px solid var(--card-border);display:block;">
                    </a>
                </div>
            @endif
        </div>
    @endif
    <div class="pd-card">
        <div class="pd-kv-grid">
            <div class="pd-kv" onclick="copyPdKv(this)">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Nama PIC &amp; Jabatan</div>
                    <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
                </div>
                <div class="pd-kv-val pd-view-only">{{ $prospect->pic ?: '-' }} ({{ $prospect->jabatan ?: '-' }})</div>
                <div class="pd-edit-only pd-edit-flex" style="gap:6px;">
                    <input class="pd-inp" name="pic" value="{{ $prospect->pic }}" placeholder="Nama PIC">
                    <input class="pd-inp" name="jabatan" value="{{ $prospect->jabatan }}" placeholder="Jabatan">
                </div>
            </div>
            <div class="pd-kv" onclick="copyPdKv(this)">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg> PIC Tim HVM</div>
                    <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
                </div>
                <div class="pd-kv-val pd-view-only">{{ $prospect->pic_team ?: '-' }}</div>
                <select class="pd-inp pd-edit-only" name="pic_team">
                    <option value="">-- Pilih PIC Tim --</option>
                    @foreach($teams as $tm)
                        <option value="{{ $tm }}" {{ $prospect->pic_team === $tm ? 'selected' : '' }}>{{ $tm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pd-kv" onclick="copyPdKv(this)">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg> WhatsApp</div>
                    <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
                </div>
                <div class="pd-kv-val pd-view-only">{{ $prospect->wa ?: '-' }}</div>
                <input class="pd-inp pd-edit-only" name="wa" value="{{ $prospect->wa }}" placeholder="08... / +62...">
            </div>
            <div class="pd-kv" onclick="copyPdKv(this)">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Domain / Website</div>
                    <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
                </div>
                <div class="pd-kv-val pd-view-only">
                    @if(!empty($prospect->domain))
                        <a href="{{ str_starts_with($prospect->domain, 'http') ? $prospect->domain : 'https://' . $prospect->domain }}" target="_blank" class="pd-kv-link">{{ $prospect->domain }}</a>
                    @else - @endif
                </div>
                <input class="pd-inp pd-edit-only" name="domain" value="{{ $prospect->domain }}" placeholder="https://...">
            </div>
            <div class="pd-kv" onclick="copyPdKv(this)">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg> Link Pitch Deck</div>
                    <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
                </div>
                <div class="pd-kv-val pd-view-only">
                    @if(!empty($prospect->link_deck))
                        <a href="{{ $prospect->link_deck }}" target="_blank" class="pd-kv-link">{{ $prospect->link_deck }}</a>
                    @else - @endif
                </div>
                <input class="pd-inp pd-edit-only" name="link_deck" value="{{ $prospect->link_deck }}" placeholder="https://...">
            </div>
            <div class="pd-kv">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg> Status Sinkron Client</div>
                </div>
                <div class="pd-kv-val">{{ $prospect->is_synced ? 'Sudah Sync ke Clients' : 'Belum Sync ke Clients' }}</div>
            </div>
        </div>
        <div class="pd-kv" style="margin-top:10px;" onclick="copyPdKv(this)">
            <div class="pd-kv-head">
                <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg> Alamat</div>
                <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
            </div>
            <div class="pd-kv-val pd-view-only">{{ $prospect->alamat ?: '-' }}</div>
            <input class="pd-inp pd-edit-only" name="alamat" value="{{ $prospect->alamat }}" placeholder="Alamat lengkap">
        </div>
        <div class="pd-kv" style="margin-top:10px;" onclick="copyPdKv(this)">
            <div class="pd-kv-head">
                <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/></svg> Catatan Prospek</div>
                <i class="fa-regular fa-copy pd-kv-copy pd-view-only"></i>
            </div>
            <div class="pd-kv-val pd-view-only">{{ $prospect->catatan ?: '-' }}</div>
            <textarea class="pd-inp pd-edit-only" name="catatan" rows="2" placeholder="Catatan prospek...">{{ $prospect->catatan }}</textarea>
        </div>
        @if(!empty($isSuper) && isset($restrictedTeams) && $restrictedTeams->count())
            <div class="pd-kv pd-edit-only" style="margin-top:10px;">
                <input type="hidden" name="visible_teams_submitted" value="1">
                <div class="pd-kv-head">
                    <div class="pd-kv-lbl"><svg class="pd-kv-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Tampilkan Prospek Ini ke Akun Terbatas (BD)</div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                    @php $curVis = is_array($prospect->visible_to_teams) ? array_map('strval', $prospect->visible_to_teams) : []; @endphp
                    @foreach($restrictedTeams as $rt)
                        <label style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:999px;border:1px solid var(--card-border);background:var(--card-bg);font-size:0.74rem;font-weight:600;cursor:pointer;">
                            <input type="checkbox" name="visible_to_teams[]" value="{{ $rt->team_id }}" {{ in_array((string) $rt->team_id, $curVis, true) ? 'checked' : '' }} style="accent-color:#b8f83b;">
                            <span>{{ $rt->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
</form>

<!-- TAB: INVOICE & PEMBAYARAN -->
<div id="pd_billing" class="pd-pane">
    <div class="pd-card" style="margin-bottom:14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h3 style="font-size:0.9rem;font-weight:700;color:var(--text);margin:0;">Request Invoice ({{ isset($prospectRequests) ? $prospectRequests->count() : 0 }})</h3>
            <button type="button" onclick="document.getElementById('reqInvModal').style.display='flex'" style="padding:6px 13px;border-radius:999px;border:none;background:var(--lime-solid);color:var(--lime-ink);font-size:0.72rem;font-weight:700;cursor:pointer;font-family:inherit;">+ Request Invoice</button>
        </div>
        @forelse(($prospectRequests ?? collect()) as $rq)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;background:var(--pill-bg);border:1px solid var(--card-border);margin-bottom:8px;">
                <div>
                    <div style="font-size:0.82rem;font-weight:600;color:var(--text);">{{ $rq->service_name }} ({{ $rq->payment_type }})</div>
                    <div style="font-size:0.72rem;color:var(--text-muted);">
                        Rp {{ number_format((float)$rq->amount, 0, ',', '.') }}
                        @if(!empty($rq->client_email)) &bull; {{ $rq->client_email }} @endif
                        @if(!empty($rq->due_date)) &bull; JT: {{ $rq->due_date }} @endif
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <span class="pd-pill {{ $rq->status === 'done' ? 'deal' : '' }}">{{ $rq->status === 'done' ? 'Diproses' : 'Menunggu Finance' }}</span>
                    @if(!empty($isSuper) && $rq->status === 'pending')
                        <a href="{{ route('invoice.create', ['req_id' => $rq->id]) }}" style="padding:5px 11px;border-radius:999px;background:var(--lime-solid);color:var(--lime-ink);font-size:0.7rem;font-weight:700;text-decoration:none;">Buat Invoice</a>
                    @endif
                </div>
            </div>
        @empty
            <div style="font-size:0.78rem;color:var(--text-muted);">Belum ada request invoice untuk prospek ini.</div>
        @endforelse
    </div>

    <div class="pd-card" style="margin-bottom:14px;">
        <h3 style="font-size:0.9rem;font-weight:700;color:var(--text);margin:0 0 12px;">Invoice Terbit ({{ isset($prospectInvoices) ? $prospectInvoices->count() : 0 }})</h3>
        @forelse(($prospectInvoices ?? collect()) as $inv)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;background:var(--pill-bg);border:1px solid var(--card-border);margin-bottom:8px;">
                <div>
                    <div style="font-size:0.82rem;font-weight:600;color:var(--text);">{{ $inv->inv_no }} &bull; {{ $inv->service_label ?: 'Layanan' }}</div>
                    <div style="font-size:0.72rem;color:var(--text-muted);">Rp {{ number_format((float)$inv->total, 0, ',', '.') }} &bull; {{ $inv->inv_date }} @if($inv->due_date) &bull; JT: {{ $inv->due_date }} @endif</div>
                </div>
                <span class="pd-pill {{ $inv->status === 'Lunas' ? 'deal' : '' }}">{{ $inv->status }}</span>
            </div>
        @empty
            <div style="font-size:0.78rem;color:var(--text-muted);">Belum ada invoice resmi untuk prospek ini.</div>
        @endforelse
    </div>

    <div class="pd-card">
        <h3 style="font-size:0.9rem;font-weight:700;color:var(--text);margin:0 0 12px;">Pembayaran Masuk ({{ isset($prospectPayments) ? $prospectPayments->count() : 0 }})</h3>
        @forelse(($prospectPayments ?? collect()) as $pm)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;background:var(--pill-bg);border:1px solid var(--card-border);margin-bottom:8px;">
                <div>
                    <div style="font-size:0.82rem;font-weight:600;color:var(--text);">{{ $pm->payment_type ?: 'Pembayaran' }} @if($pm->invoice_no) &bull; {{ $pm->invoice_no }} @endif</div>
                    <div style="font-size:0.72rem;color:var(--text-muted);">{{ $pm->payment_date }} @if($pm->service_type) &bull; {{ $pm->service_type }} @endif</div>
                </div>
                <strong style="font-size:0.82rem;color:#4ade80;">+ Rp {{ number_format((float)$pm->amount, 0, ',', '.') }}</strong>
            </div>
        @empty
            <div style="font-size:0.78rem;color:var(--text-muted);">Belum ada pembayaran tercatat untuk prospek ini.</div>
        @endforelse
    </div>
</div>

<!-- TAB: MEETINGS & DOKUMENTASI (INTEGRATED WITH /dashboard CALENDAR) -->
<div id="pd_meetings" class="pd-pane">
    <div class="pd-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <div>
                <div style="font-size:0.9rem;font-weight:800;color:var(--text);">Jadwal &amp; Dokumentasi Meeting</div>
                <div style="font-size:0.72rem;color:var(--text-muted);">Otomatis terintegrasi dengan Kalender di <strong>/dashboard</strong></div>
            </div>
            <a href="{{ route('dashboard') }}" class="pd-btn" style="padding:7px 12px;font-size:0.72rem;"><i class="fa-solid fa-calendar-days" style="color:var(--lime-solid);"></i> Lihat Kalender Dashboard</a>
        </div>

        <form method="POST" action="{{ route('prospects.meetings.store', $prospect->id) }}" enctype="multipart/form-data" style="background:var(--pill-bg);border:1px solid var(--card-border);border-radius:16px;padding:14px;">
            @csrf
            <div class="pd-meet-form-grid">
                <div><label class="pd-kv-lbl">Tanggal</label><input type="date" class="pd-inp" name="event_date" value="{{ date('Y-m-d') }}" required></div>
                <div><label class="pd-kv-lbl">Jam</label><input type="time" class="pd-inp" name="time_start" value="10:00"></div>
                <div><label class="pd-kv-lbl">Tipe Meeting</label>
                    <select class="pd-inp" name="meeting_type">
                        <option value="Prospecting">Prospecting / Pitching</option>
                        <option value="Follow Up">Follow Up</option>
                        <option value="Negotiation">Negotiation</option>
                        <option value="Survey">Survey / Kunjungan</option>
                        <option value="Closing">Closing / Deal</option>
                    </select>
                </div>
                <div><label class="pd-kv-lbl">Mode</label>
                    <select class="pd-inp" name="meeting_mode">
                        <option value="Online">Online (GMeet / Zoom)</option>
                        <option value="Offline">Offline (Visit / Kantor)</option>
                    </select>
                </div>
                <div><label class="pd-kv-lbl">Lokasi / Link Meet</label><input class="pd-inp" name="location" placeholder="Link GMeet atau Alamat"></div>
                <div><label class="pd-kv-lbl">Tim Terlibat</label><input class="pd-inp" name="teams_involved" value="{{ $prospect->pic_team ?: session('admin', '') }}" placeholder="Nama tim"></div>
                <div style="grid-column:1 / -1;"><label class="pd-kv-lbl">Catatan / Hasil Meeting</label><textarea class="pd-inp" name="log_hasil" rows="2" placeholder="Tulis agenda, ringkasan, atau hasil meeting..."></textarea></div>
                <div style="grid-column:1 / -1;"><label class="pd-kv-lbl">Foto Dokumentasi (Opsional, bisa pilih banyak)</label><input type="file" class="pd-inp" name="meeting_photos[]" accept="image/*" multiple></div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:10px;">
                <button type="submit" class="pd-btn prim"><i class="fa-solid fa-calendar-plus"></i> Simpan &amp; Sinkron ke Kalender</button>
            </div>
        </form>

        <div class="pd-meet-list">
            @forelse($meetings as $m)
                @php
                    $mPhotos = json_decode((string) ($m->photos ?? '[]'), true);
                    if (!is_array($mPhotos)) $mPhotos = [];
                @endphp
                <div class="pd-meet-item">
                    <div class="pd-meet-top">
                        <div style="min-width:0;">
                            <div style="font-size:0.86rem;font-weight:800;color:var(--text);">{{ $m->title }}</div>
                            <div style="font-size:0.72rem;color:var(--text-muted);margin-top:3px;display:flex;gap:8px;flex-wrap:wrap;">
                                <span><i class="fa-regular fa-calendar"></i> {{ $m->event_date }}</span>
                                @if(!empty($m->time_start))<span><i class="fa-regular fa-clock"></i> {{ $m->time_start }}</span>@endif
                                <span><i class="fa-solid fa-video"></i> {{ $m->meeting_mode ?: 'Online' }}</span>
                                @if(!empty($m->teams_involved))<span><i class="fa-solid fa-users"></i> {{ $m->teams_involved }}</span>@endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('prospects.meetings.destroy', [$prospect->id, $m->id]) }}" onsubmit="return confirm('Hapus catatan meeting ini dari kalender?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="pd-btn" style="padding:5px 10px;font-size:0.7rem;color:#f87171;"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                    @if(!empty($m->location))
                        <div style="font-size:0.74rem;color:var(--text-muted);margin-top:6px;word-break:break-word;"><i class="fa-solid fa-location-dot" style="color:var(--lime-solid);"></i> {{ $m->location }}</div>
                    @endif
                    @if(!empty($m->log_hasil))
                        <div style="font-size:0.76rem;color:var(--text);margin-top:8px;line-height:1.45;white-space:pre-line;">{{ $m->log_hasil }}</div>
                    @endif
                    @if(count($mPhotos))
                        <div class="pd-meet-photos">
                            @foreach($mPhotos as $ph)
                                <a href="{{ $ph }}" target="_blank"><img src="{{ $ph }}" alt="Dokumentasi"></a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div style="text-align:center;color:var(--text-muted);padding:26px;font-size:0.8rem;">Belum ada jadwal atau dokumentasi meeting untuk prospek ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function switchPdTab(name, btn) {
    document.querySelectorAll('.pd-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.pd-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('pd_' + name)?.classList.add('active');
    if (btn) btn.classList.add('active');
}
function setProspectInlineEdit(on) {
    const wrap = document.getElementById('pdPageWrap');
    if (!wrap) return;
    wrap.classList.toggle('is-editing', !!on);
    if (on) {
        const infoTab = document.querySelector('.pd-tab');
        switchPdTab('info', infoTab);
    }
}
function copyPdKv(el) {
    if (document.getElementById('pdPageWrap')?.classList.contains('is-editing')) return;
    const valEl = el.querySelector('.pd-kv-val');
    const txt = (valEl?.textContent || '').trim();
    if (!txt || txt === '-') return;
    navigator.clipboard?.writeText(txt).then(() => {
        const ico = el.querySelector('.pd-kv-copy');
        if (!ico) return;
        ico.className = 'fa-solid fa-check pd-kv-copy pd-view-only';
        ico.style.opacity = '1';
        ico.style.color = 'var(--lime-solid)';
        setTimeout(() => {
            ico.className = 'fa-regular fa-copy pd-kv-copy pd-view-only';
            ico.style.opacity = '';
            ico.style.color = '';
        }, 1400);
    });
}
setTimeout(() => { const t = document.getElementById('pdToast'); if (t) t.remove(); }, 3500);
</script>
@endpush
