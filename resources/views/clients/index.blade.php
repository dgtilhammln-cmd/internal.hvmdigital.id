@extends('layouts.app')

@section('title', 'Clients — HVM Digital')

@push('styles')
<style>
.mod-head { display:flex; justify-content:space-between; align-items:center; gap:14px; margin-bottom:20px; flex-wrap:wrap; }
.mod-head h1 { font-size:1.6rem; font-weight:900; color:var(--text); }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.btn-prim { display:inline-flex; align-items:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:10px 18px; font-size:0.8rem; font-weight:800; cursor:pointer; font-family:inherit; text-decoration:none; }
.kpi-4 { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.kpi-box { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px 18px; box-shadow:var(--card-shadow); display:flex; align-items:center; gap:12px; }
.kpi-ico { width:40px; height:40px; border-radius:13px; background:var(--lime-solid); color:var(--lime-ink); display:flex; align-items:center; justify-content:center; font-size:0.95rem; flex-shrink:0; }
.kpi-val { font-size:1.3rem; font-weight:900; color:var(--text); line-height:1.1; }
.kpi-lbl { font-size:0.68rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.6px; margin-top:2px; }
.filter-bar { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:14px 16px; box-shadow:var(--card-shadow); display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:18px; }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 14px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; }
.client-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
.c-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:18px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:12px; min-width:0; }
.c-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
.c-brand { display:flex; align-items:center; gap:11px; min-width:0; }
.c-ava { width:42px; height:42px; border-radius:13px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-weight:900; font-size:0.9rem; color:var(--text); overflow:hidden; flex-shrink:0; }
.c-ava img { width:100%; height:100%; object-fit:cover; }
.c-name { font-size:0.92rem; font-weight:800; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.c-sub { font-size:0.7rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.st-pill { padding:4px 10px; border-radius:999px; font-size:0.65rem; font-weight:800; flex-shrink:0; }
.st-active { background:var(--lime-solid); color:var(--lime-ink); }
.st-other { background:rgba(255,90,90,0.14); color:var(--neon-red); }
.c-meta { display:flex; flex-wrap:wrap; gap:6px; font-size:0.72rem; color:var(--text-muted); }
.c-chip { background:var(--pill-bg); padding:4px 10px; border-radius:999px; font-weight:600; }
.c-actions { display:flex; gap:8px; margin-top:auto; padding-top:8px; border-top:1px solid var(--divider); }
.c-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 10px; border-radius:12px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); font-size:0.74rem; font-weight:700; cursor:pointer; text-decoration:none; font-family:inherit; }
.c-btn.del { flex:0 0 38px; color:var(--neon-red); }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:18px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:560px; max-height:90vh; overflow-y:auto; padding:24px; }
.m-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:10px; border-bottom:1px solid var(--divider); }
.m-head h3 { font-size:1rem; font-weight:800; color:var(--text); }
.f-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.f-grp { display:flex; flex-direction:column; gap:5px; }
.f-grp.full { grid-column:span 2; }
.f-grp label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; box-shadow:0 10px 30px rgba(0,0,0,0.35); }
@media(max-width:1180px) { .client-grid { grid-template-columns:repeat(2,1fr); } .kpi-4 { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) { .client-grid { grid-template-columns:1fr; } .f-grid { grid-template-columns:1fr; } .f-grp.full { grid-column:span 1; } }
</style>
@endpush

@section('content')
<div class="mod-head">
    <div>
        <h1>Clients</h1>
        <p>Kelola database klien aktif, kontrak, dan riwayat proyek.</p>
    </div>
    <button type="button" class="btn-prim" onclick="openClientModal()"><i class="fa-solid fa-plus"></i> Tambah Client</button>
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="kpi-4">
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-users"></i></div><div><div class="kpi-val">{{ $totalClients }}</div><div class="kpi-lbl">Total Clients</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-circle-check"></i></div><div><div class="kpi-val">{{ $activeClients }}</div><div class="kpi-lbl">Active</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="kpi-val">{{ $expiringSoon }}</div><div class="kpi-lbl">Expiring &le;30d</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-pause"></i></div><div><div class="kpi-val">{{ $suspendedClients }}</div><div class="kpi-lbl">Non-Active</div></div></div>
</div>

<form method="GET" action="{{ route('clients.index') }}" class="filter-bar">
    <input type="text" name="q" class="f-inp" style="flex:1 1 220px;" placeholder="Cari nama perusahaan, PIC, kota, ID..." value="{{ $search }}">
    <select name="status" class="f-inp" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        @foreach(['Active', 'Suspended', 'Expired'] as $st)
            <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-prim" style="padding:9px 16px;">Filter</button>
</form>

<div class="client-grid">
    @forelse($clients as $c)
        <div class="c-card">
            <div class="c-top">
                <div class="c-brand">
                    <div class="c-ava">
                        @if(!empty($c->logo_path))
                            <img src="{{ $c->logo_path }}" alt="{{ $c->company_name }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                            <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;">{{ strtoupper(substr((string) $c->company_name, 0, 2)) }}</span>
                        @else
                            {{ strtoupper(substr((string) $c->company_name, 0, 2)) }}
                        @endif
                    </div>
                    <div style="min-width:0;">
                        <div class="c-name">{{ $c->company_name }}</div>
                        <div class="c-sub">#{{ $c->client_id }} &bull; {{ $c->pic_name ?: 'Tanpa PIC' }}</div>
                    </div>
                </div>
                <span class="st-pill {{ $c->status === 'Active' ? 'st-active' : 'st-other' }}">{{ $c->status ?: 'Active' }}</span>
            </div>

            <div class="c-meta">
                @if($c->contract_type)<span class="c-chip">{{ $c->contract_type }}</span>@endif
                @if($c->city)<span class="c-chip"><i class="fa-solid fa-location-dot"></i> {{ $c->city }}</span>@endif
                @if($c->contract_end && $c->contract_end !== '0000-00-00' && strtotime($c->contract_end) > 0)<span class="c-chip">Exp: {{ date('d M Y', strtotime($c->contract_end)) }}</span>@endif
            </div>

            <div class="c-actions">
                <button type="button" class="c-btn" onclick="viewClient('{{ $c->client_id }}')"><i class="fa-solid fa-eye"></i> Detail</button>
                <button type="button" class="c-btn" onclick='editClient(@json($c))'><i class="fa-solid fa-pen"></i> Edit</button>
                <form method="POST" action="{{ route('clients.destroy', $c->client_id) }}" onsubmit="return confirm('Hapus client {{ addslashes((string)$c->company_name) }}?')" style="display:contents;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="c-btn del" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                </form>
            </div>
        </div>
    @empty
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted);">Belum ada data client.</div>
    @endforelse
</div>

<!-- ADD / EDIT MODAL -->
<div class="modal-overlay" id="clientModal" onclick="if(event.target===this) closeModal('clientModal')">
    <div class="modal-box">
        <div class="m-head">
            <h3 id="cmTitle">Tambah Client</h3>
            <button type="button" onclick="closeModal('clientModal')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" id="clientForm" action="{{ route('clients.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="cmMethod" value="POST">
            <div class="f-grid">
                <div class="f-grp full"><label>Nama Perusahaan *</label><input type="text" name="company_name" id="cm_company" class="f-inp" required></div>
                <div class="f-grp"><label>PIC</label><input type="text" name="pic_name" id="cm_pic" class="f-inp"></div>
                <div class="f-grp"><label>Jabatan PIC</label><input type="text" name="pic_position" id="cm_pos" class="f-inp"></div>
                <div class="f-grp"><label>Email</label><input type="email" name="email" id="cm_email" class="f-inp"></div>
                <div class="f-grp"><label>WhatsApp</label><input type="text" name="whatsapp" id="cm_wa" class="f-inp"></div>
                <div class="f-grp"><label>Kota</label><input type="text" name="city" id="cm_city" class="f-inp"></div>
                <div class="f-grp"><label>Sektor</label><input type="text" name="sector" id="cm_sector" class="f-inp"></div>
                <div class="f-grp"><label>Layanan / Kontrak</label><input type="text" name="contract_type" id="cm_ctype" class="f-inp" placeholder="Web Dev, SEO..."></div>
                <div class="f-grp"><label>Status</label><select name="status" id="cm_status" class="f-inp"><option value="Active">Active</option><option value="Suspended">Suspended</option><option value="Expired">Expired</option></select></div>
                <div class="f-grp"><label>Mulai Kontrak</label><input type="date" name="contract_start" id="cm_start" class="f-inp"></div>
                <div class="f-grp"><label>Akhir Kontrak</label><input type="date" name="contract_end" id="cm_end" class="f-inp"></div>
                <div class="f-grp"><label>Website</label><input type="text" name="link_website" id="cm_web" class="f-inp"></div>
                <div class="f-grp"><label>Logo (Opsional)</label><input type="file" name="logo" class="f-inp" accept="image/*"></div>
                <div class="f-grp full"><label>Catatan</label><textarea name="notes" id="cm_notes" class="f-inp" rows="2"></textarea></div>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Client</button>
        </form>
    </div>
</div>

<!-- DETAIL MODAL -->
<div class="modal-overlay" id="clientDetailModal" onclick="if(event.target===this) closeModal('clientDetailModal')">
    <div class="modal-box">
        <div class="m-head">
            <h3 id="cdTitle">Detail Client</h3>
            <button type="button" onclick="closeModal('clientDetailModal')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <div id="cdBody" style="font-size:0.84rem;color:var(--text);">Memuat...</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function closeModal(id){ document.getElementById(id).classList.remove('active'); }
function openClientModal(){
    document.getElementById('cmTitle').textContent = 'Tambah Client Baru';
    document.getElementById('clientForm').action = "{{ route('clients.store') }}";
    document.getElementById('cmMethod').value = 'POST';
    document.getElementById('clientForm').reset();
    document.getElementById('clientModal').classList.add('active');
}
function editClient(c){
    document.getElementById('cmTitle').textContent = 'Edit: ' + c.company_name;
    document.getElementById('clientForm').action = '/dashboard/clients/' + c.client_id;
    document.getElementById('cmMethod').value = 'PUT';
    document.getElementById('cm_company').value = c.company_name || '';
    document.getElementById('cm_pic').value = c.pic_name || '';
    document.getElementById('cm_pos').value = c.pic_position || '';
    document.getElementById('cm_email').value = c.email || '';
    document.getElementById('cm_wa').value = c.whatsapp || '';
    document.getElementById('cm_city').value = c.city || '';
    document.getElementById('cm_sector').value = c.sector || '';
    document.getElementById('cm_ctype').value = c.contract_type || '';
    document.getElementById('cm_status').value = c.status || 'Active';
    document.getElementById('cm_start').value = c.contract_start || '';
    document.getElementById('cm_end').value = c.contract_end || '';
    document.getElementById('cm_web').value = c.link_website || '';
    document.getElementById('cm_notes').value = c.notes || '';
    document.getElementById('clientModal').classList.add('active');
}
function viewClient(id){
    document.getElementById('cdBody').innerHTML = 'Memuat data...';
    document.getElementById('clientDetailModal').classList.add('active');
    fetch('/dashboard/clients/' + id)
        .then(r => r.json())
        .then(res => {
            const d = res.data;
            document.getElementById('cdTitle').textContent = d.company_name;
            let payHtml = '';
            if(res.history && res.history.length){
                payHtml = '<div style="margin-top:14px;font-weight:800;font-size:0.75rem;color:var(--text-muted);text-transform:uppercase;">Riwayat Pembayaran</div>';
                res.history.forEach(h => {
                    payHtml += `<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--divider);"><span>${h.date} &bull; ${h.service}</span><strong style="color:var(--neon-main)">Rp ${h.amount}</strong></div>`;
                });
            }
            document.getElementById('cdBody').innerHTML = `
                <div style="display:grid;gap:8px;">
                    <div><span style="color:var(--text-muted)">PIC:</span> <strong>${d.pic_name || '-'}</strong> (${d.pic_position || '-'})</div>
                    <div><span style="color:var(--text-muted)">WhatsApp:</span> <strong>${d.whatsapp || '-'}</strong></div>
                    <div><span style="color:var(--text-muted)">Email:</span> <strong>${d.email || '-'}</strong></div>
                    <div><span style="color:var(--text-muted)">Layanan:</span> <strong>${d.contract_type || '-'}</strong></div>
                    <div><span style="color:var(--text-muted)">Periode:</span> <strong>${d.contract_start || '-'} s/d ${d.contract_end || '-'}</strong></div>
                    <div><span style="color:var(--text-muted)">Catatan:</span> ${d.notes || '-'}</div>
                </div>
                ${payHtml}
            `;
        });
}
setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);
</script>
@endpush
