@extends('layouts.app')

@section('title', 'Prospects — HVM Digital')

@push('styles')
<style>
.mod-head { display:flex; justify-content:space-between; align-items:center; gap:14px; margin-bottom:20px; flex-wrap:wrap; }
.mod-head h1 { font-size:1.6rem; font-weight:900; color:var(--text); }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.btn-prim { display:inline-flex; align-items:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:10px 18px; font-size:0.8rem; font-weight:800; cursor:pointer; font-family:inherit; }
.kpi-4 { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.kpi-box { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px 18px; box-shadow:var(--card-shadow); display:flex; align-items:center; gap:12px; }
.kpi-ico { width:40px; height:40px; border-radius:13px; background:var(--lime-solid); color:var(--lime-ink); display:flex; align-items:center; justify-content:center; font-size:0.95rem; flex-shrink:0; }
.kpi-val { font-size:1.3rem; font-weight:900; color:var(--text); }
.kpi-lbl { font-size:0.68rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; }
.filter-bar { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:14px 16px; box-shadow:var(--card-shadow); display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:18px; }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 14px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; }
.p-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
.p-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:18px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:10px; min-width:0; }
.p-top { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; }
.p-name { font-size:0.94rem; font-weight:800; color:var(--text); }
.p-sub { font-size:0.72rem; color:var(--text-muted); }
.p-badge { padding:4px 10px; border-radius:999px; font-size:0.65rem; font-weight:800; background:var(--pill-bg); color:var(--text); white-space:nowrap; }
.p-badge.deal { background:var(--lime-solid); color:var(--lime-ink); }
.p-badge.lost { background:rgba(255,90,90,0.14); color:var(--neon-red); }
.p-actions { display:flex; gap:8px; margin-top:auto; padding-top:8px; border-top:1px solid var(--divider); }
.p-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:5px; padding:8px 10px; border-radius:12px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); font-size:0.72rem; font-weight:700; cursor:pointer; font-family:inherit; }
.p-btn.sync { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; }
.p-btn.del { flex:0 0 38px; color:var(--neon-red); }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:18px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:540px; max-height:90vh; overflow-y:auto; padding:24px; }
.m-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:10px; border-bottom:1px solid var(--divider); }
.f-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.f-grp { display:flex; flex-direction:column; gap:5px; }
.f-grp.full { grid-column:span 2; }
.f-grp label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }
@media(max-width:1180px) { .p-grid { grid-template-columns:repeat(2,1fr); } .kpi-4 { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) { .p-grid { grid-template-columns:1fr; } .f-grid { grid-template-columns:1fr; } .f-grp.full { grid-column:span 1; } }
</style>
@endpush

@section('content')
<div class="mod-head">
    <div>
        <h1>Prospects Pipeline</h1>
        <p>Pantau prospek dari Prospecting hingga Deal &amp; sinkronisasi ke Client.</p>
    </div>
    <button type="button" class="btn-prim" onclick="openProspectModal()"><i class="fa-solid fa-plus"></i> Tambah Prospek</button>
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="kpi-4">
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-binoculars"></i></div><div><div class="kpi-val">{{ $totalProspects }}</div><div class="kpi-lbl">Total Prospek</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-comments"></i></div><div><div class="kpi-val">{{ $negotiating }}</div><div class="kpi-lbl">Follow Up / Nego</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-handshake"></i></div><div><div class="kpi-val">{{ $deals }}</div><div class="kpi-lbl">Deal</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-rotate"></i></div><div><div class="kpi-val">{{ $synced }}</div><div class="kpi-lbl">Synced to Client</div></div></div>
</div>

<form method="GET" action="{{ route('prospects.index') }}" class="filter-bar">
    <input type="text" name="q" class="f-inp" style="flex:1 1 200px;" placeholder="Cari perusahaan, PIC, domain..." value="{{ $search }}">
    <select name="status" class="f-inp" onchange="this.form.submit()">
        <option value="">Semua Stage</option>
        @foreach(['Prospecting','Follow Up','Negotiation','Deal','Lost'] as $st)
            <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
        @endforeach
    </select>
    <select name="tier" class="f-inp" onchange="this.form.submit()">
        <option value="">Semua Tier</option>
        @foreach(['UMKM','Perusahaan Menengah','Korporasi','Instansi / Pemerintah'] as $tr)
            <option value="{{ $tr }}" @selected($tier === $tr)>{{ $tr }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-prim" style="padding:9px 16px;">Filter</button>
</form>

<div class="p-grid">
    @forelse($prospects as $p)
        <div class="p-card">
            <div class="p-top">
                <div style="min-width:0;">
                    <div class="p-name">{{ $p->company_name }}</div>
                    <div class="p-sub">{{ $p->pic ?: '-' }} {{ $p->jabatan ? '• '.$p->jabatan : '' }}</div>
                </div>
                <span class="p-badge {{ $p->status === 'Deal' ? 'deal' : ($p->status === 'Lost' ? 'lost' : '') }}">{{ $p->status }}</span>
            </div>
            <div style="font-size:0.74rem;color:var(--text-muted);display:flex;gap:8px;flex-wrap:wrap;">
                <span class="p-badge">{{ $p->tier }}</span>
                @if($p->wa)<span class="p-badge"><i class="fa-brands fa-whatsapp"></i> {{ $p->wa }}</span>@endif
            </div>
            @if($p->catatan)
                <div style="font-size:0.76rem;color:var(--text-muted);line-height:1.4;">{{ \Illuminate\Support\Str::limit($p->catatan, 90) }}</div>
            @endif
            <div class="p-actions">
                <button type="button" class="p-btn" onclick='editProspect(@json($p))'><i class="fa-solid fa-pen"></i> Edit</button>
                @if(!$p->is_synced)
                    <form method="POST" action="{{ route('prospects.sync', $p->id) }}" style="display:contents;">
                        @csrf
                        <button type="submit" class="p-btn sync"><i class="fa-solid fa-user-check"></i> Jadi Client</button>
                    </form>
                @else
                    <span class="p-btn" style="opacity:0.6;cursor:default;"><i class="fa-solid fa-check"></i> Synced</span>
                @endif
                <form method="POST" action="{{ route('prospects.destroy', $p->id) }}" onsubmit="return confirm('Hapus prospek ini?')" style="display:contents;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-btn del"><i class="fa-solid fa-trash"></i></button>
                </form>
            </div>
        </div>
    @empty
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted);">Belum ada prospek.</div>
    @endforelse
</div>

<div class="modal-overlay" id="prospectModal" onclick="if(event.target===this) document.getElementById('prospectModal').classList.remove('active')">
    <div class="modal-box">
        <div class="m-head">
            <h3 id="pmTitle">Tambah Prospek</h3>
            <button type="button" onclick="document.getElementById('prospectModal').classList.remove('active')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" id="prospectForm" action="{{ route('prospects.store') }}">
            @csrf
            <input type="hidden" name="_method" id="pmMethod" value="POST">
            <div class="f-grid">
                <div class="f-grp full"><label>Nama Perusahaan *</label><input type="text" name="company_name" id="pm_company" class="f-inp" required></div>
                <div class="f-grp"><label>PIC</label><input type="text" name="pic" id="pm_pic" class="f-inp"></div>
                <div class="f-grp"><label>Jabatan</label><input type="text" name="jabatan" id="pm_jabatan" class="f-inp"></div>
                <div class="f-grp"><label>WhatsApp</label><input type="text" name="wa" id="pm_wa" class="f-inp"></div>
                <div class="f-grp"><label>Domain / Website</label><input type="text" name="domain" id="pm_domain" class="f-inp"></div>
                <div class="f-grp"><label>Tier</label><select name="tier" id="pm_tier" class="f-inp"><option value="UMKM">UMKM</option><option value="Perusahaan Menengah">Perusahaan Menengah</option><option value="Korporasi">Korporasi</option><option value="Instansi / Pemerintah">Instansi / Pemerintah</option></select></div>
                <div class="f-grp"><label>Stage</label><select name="status" id="pm_status" class="f-inp"><option value="Prospecting">Prospecting</option><option value="Follow Up">Follow Up</option><option value="Negotiation">Negotiation</option><option value="Deal">Deal</option><option value="Lost">Lost</option></select></div>
                <div class="f-grp full"><label>Link Pitch Deck</label><input type="text" name="link_deck" id="pm_deck" class="f-inp"></div>
                <div class="f-grp full"><label>Alamat</label><input type="text" name="alamat" id="pm_alamat" class="f-inp"></div>
                <div class="f-grp full"><label>Catatan</label><textarea name="catatan" id="pm_catatan" class="f-inp" rows="2"></textarea></div>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Prospek</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openProspectModal(){
    document.getElementById('pmTitle').textContent = 'Tambah Prospek Baru';
    document.getElementById('prospectForm').action = "{{ route('prospects.store') }}";
    document.getElementById('pmMethod').value = 'POST';
    document.getElementById('prospectForm').reset();
    document.getElementById('prospectModal').classList.add('active');
}
function editProspect(p){
    document.getElementById('pmTitle').textContent = 'Edit: ' + p.company_name;
    document.getElementById('prospectForm').action = '/dashboard/prospects/' + p.id;
    document.getElementById('pmMethod').value = 'PUT';
    document.getElementById('pm_company').value = p.company_name || '';
    document.getElementById('pm_pic').value = p.pic || '';
    document.getElementById('pm_jabatan').value = p.jabatan || '';
    document.getElementById('pm_wa').value = p.wa || '';
    document.getElementById('pm_domain').value = p.domain || '';
    document.getElementById('pm_tier').value = p.tier || 'UMKM';
    document.getElementById('pm_status').value = p.status || 'Prospecting';
    document.getElementById('pm_deck').value = p.link_deck || '';
    document.getElementById('pm_alamat').value = p.alamat || '';
    document.getElementById('pm_catatan').value = p.catatan || '';
    document.getElementById('prospectModal').classList.add('active');
}
setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);
</script>
@endpush
