@extends('layouts.app')

@section('title', 'Teams — HVM Digital')

@push('styles')
<style>
.mod-head { display:flex; justify-content:space-between; align-items:center; gap:14px; margin-bottom:20px; flex-wrap:wrap; }
.mod-head h1 { font-size:1.6rem; font-weight:900; color:var(--text); }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.btn-prim { display:inline-flex; align-items:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:10px 18px; font-size:0.8rem; font-weight:800; cursor:pointer; font-family:inherit; }
.t-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
.t-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:18px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:12px; }
.t-top { display:flex; align-items:center; gap:12px; }
.t-ava { width:48px; height:48px; border-radius:16px; background:var(--pill-bg); overflow:hidden; display:flex; align-items:center; justify-content:center; font-weight:900; color:var(--text); flex-shrink:0; }
.t-ava img { width:100%; height:100%; object-fit:cover; }
.t-name { font-size:0.95rem; font-weight:800; color:var(--text); }
.t-pos { font-size:0.74rem; color:var(--text-muted); }
.t-role { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.62rem; font-weight:800; background:var(--lime-solid); color:var(--lime-ink); text-transform:uppercase; }
.t-actions { display:flex; gap:8px; margin-top:auto; padding-top:8px; border-top:1px solid var(--divider); }
.t-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px; border-radius:12px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); font-size:0.74rem; font-weight:700; cursor:pointer; font-family:inherit; }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:18px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:540px; max-height:90vh; overflow-y:auto; padding:24px; }
.f-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.f-grp { display:flex; flex-direction:column; gap:5px; }
.f-grp.full { grid-column:span 2; }
.f-grp label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 12px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }
@media(max-width:1100px) { .t-grid { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) { .t-grid { grid-template-columns:1fr; } .f-grid { grid-template-columns:1fr; } .f-grp.full { grid-column:span 1; } }
</style>
@endpush

@section('content')
<div class="mod-head">
    <div>
        <h1>Teams</h1>
        <p>Direktori tim internal, role akses, dan kontak HVM Digital.</p>
    </div>
    @if($isSuper)
        <button type="button" class="btn-prim" onclick="openTeamModal()"><i class="fa-solid fa-plus"></i> Tambah Anggota</button>
    @endif
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="t-grid">
    @foreach($teams as $t)
        <div class="t-card">
            <div class="t-top">
                <div class="t-ava">
                    @if(!empty($t->photo))
                        <img src="{{ asset('uploads/teams/' . $t->photo) }}" alt="{{ $t->name }}">
                    @else
                        {{ strtoupper(substr((string) $t->name, 0, 2)) }}
                    @endif
                </div>
                <div style="min-width:0;flex:1;">
                    <div class="t-name">{{ $t->name }}</div>
                    <div class="t-pos">{{ $t->position ?: 'Team Member' }}</div>
                </div>
                <span class="t-role">{{ $t->role === 'super_admin' ? 'Super Admin' : 'Admin' }}</span>
            </div>
            <div style="font-size:0.75rem;color:var(--text-muted);line-height:1.5;">
                @if($t->email)<div><i class="fa-solid fa-envelope"></i> {{ $t->email }}</div>@endif
                @if($t->whatsapp)<div><i class="fa-brands fa-whatsapp"></i> {{ $t->whatsapp }}</div>@endif
                @if($t->domicile)<div><i class="fa-solid fa-location-dot"></i> {{ $t->domicile }}</div>@endif
            </div>
            @if($isSuper)
                <div class="t-actions">
                    <button type="button" class="t-btn" onclick='editTeam(@json($t))'><i class="fa-solid fa-pen"></i> Edit</button>
                    <form method="POST" action="{{ route('teams.destroy', $t->team_id) }}" onsubmit="return confirm('Hapus {{ addslashes((string)$t->name) }}?')" style="display:contents;">
                        @csrf @method('DELETE')
                        <button type="submit" class="t-btn" style="flex:0 0 40px;color:var(--neon-red);"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div>
            @endif
        </div>
    @endforeach
</div>

@if($isSuper)
<div class="modal-overlay" id="teamModal" onclick="if(event.target===this) document.getElementById('teamModal').classList.remove('active')">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3 id="tmTitle">Tambah Anggota Tim</h3>
            <button type="button" onclick="document.getElementById('teamModal').classList.remove('active')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" id="teamForm" action="{{ route('teams.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="tmMethod" value="POST">
            <div class="f-grid">
                <div class="f-grp full"><label>Nama Lengkap *</label><input type="text" name="name" id="tm_name" class="f-inp" required></div>
                <div class="f-grp"><label>Posisi / Jabatan</label><input type="text" name="position" id="tm_pos" class="f-inp"></div>
                <div class="f-grp"><label>Role</label><select name="role" id="tm_role" class="f-inp"><option value="admin">Admin</option><option value="super_admin">Super Admin</option></select></div>
                <div class="f-grp"><label>Email Login</label><input type="email" name="email" id="tm_email" class="f-inp"></div>
                <div class="f-grp"><label>Password (kosongkan jika tetap)</label><input type="password" name="password" id="tm_pass" class="f-inp"></div>
                <div class="f-grp"><label>WhatsApp</label><input type="text" name="whatsapp" id="tm_wa" class="f-inp"></div>
                <div class="f-grp"><label>Domisili</label><input type="text" name="domicile" id="tm_dom" class="f-inp"></div>
                <div class="f-grp"><label>Pendidikan</label><input type="text" name="education" id="tm_edu" class="f-inp"></div>
                <div class="f-grp"><label>Foto Profil</label><input type="file" name="photo" class="f-inp" accept="image/*"></div>
                <div class="f-grp full"><label>Jobdesk</label><textarea name="jobdesk" id="tm_job" class="f-inp" rows="2"></textarea></div>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
function openTeamModal(){
    document.getElementById('tmTitle').textContent = 'Tambah Anggota Tim';
    document.getElementById('teamForm').action = "{{ route('teams.store') }}";
    document.getElementById('tmMethod').value = 'POST';
    document.getElementById('teamForm').reset();
    document.getElementById('teamModal').classList.add('active');
}
function editTeam(t){
    document.getElementById('tmTitle').textContent = 'Edit: ' + t.name;
    document.getElementById('teamForm').action = '/dashboard/teams/' + t.team_id;
    document.getElementById('tmMethod').value = 'PUT';
    document.getElementById('tm_name').value = t.name || '';
    document.getElementById('tm_pos').value = t.position || '';
    document.getElementById('tm_role').value = t.role || 'admin';
    document.getElementById('tm_email').value = t.email || '';
    document.getElementById('tm_pass').value = '';
    document.getElementById('tm_wa').value = t.whatsapp || '';
    document.getElementById('tm_dom').value = t.domicile || '';
    document.getElementById('tm_edu').value = t.education || '';
    document.getElementById('tm_job').value = t.jobdesk || '';
    document.getElementById('teamModal').classList.add('active');
}
setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);
</script>
@endpush
