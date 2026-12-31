@extends('layouts.app')

@section('title', 'Teams | HVM Digital')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css" />
<style>
.mod-head { display:flex; justify-content:space-between; align-items:center; gap:14px; margin-bottom:20px; flex-wrap:wrap; }
.mod-head h1 { font-size:1.6rem; font-weight:900; color:var(--text); letter-spacing:-0.4px; }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.btn-prim { display:inline-flex; align-items:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:10px 18px; font-size:0.8rem; font-weight:800; cursor:pointer; font-family:inherit; }
.btn-sec { display:inline-flex; align-items:center; gap:8px; background:var(--pill-bg); color:var(--text); border:1px solid var(--card-border); border-radius:999px; padding:10px 16px; font-size:0.8rem; font-weight:700; cursor:pointer; font-family:inherit; }
.filter-bar { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:12px 16px; box-shadow:var(--card-shadow); display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:18px; }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 13px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; width:100%; }
.f-inp:focus { border-color:var(--lime-solid); }
.t-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
.t-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:18px; box-shadow:var(--card-shadow); display:flex; flex-direction:column; gap:11px; min-width:0; }
.t-top { display:flex; align-items:center; gap:12px; }
.t-ava { width:50px; height:50px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border); overflow:hidden; display:flex; align-items:center; justify-content:center; font-weight:900; color:var(--text); flex-shrink:0; }
.t-ava img { width:100%; height:100%; object-fit:cover; }
.t-name { font-size:0.95rem; font-weight:800; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.t-pos { font-size:0.74rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.t-role { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.62rem; font-weight:800; background:var(--lime-solid); color:var(--lime-ink); text-transform:uppercase; flex-shrink:0; }
.t-meta { font-size:0.75rem; color:var(--text-muted); line-height:1.55; }
.t-actions { display:flex; gap:8px; margin-top:auto; padding-top:10px; border-top:1px solid var(--divider); }
.t-btn { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px; border-radius:12px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); font-size:0.74rem; font-weight:700; cursor:pointer; font-family:inherit; }
.t-btn.ico { flex:0 0 38px; }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:16px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:660px; max-height:92vh; overflow-y:auto; padding:24px; }
.f-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.f-grp { display:flex; flex-direction:column; gap:5px; }
.f-grp.full { grid-column:span 2; }
.f-grp label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.d-group { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:16px; padding:4px 14px; margin-bottom:14px; }
.d-row { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding:9px 0; border-bottom:1px solid var(--divider); font-size:0.81rem; }
.d-row:last-child { border-bottom:none; }
.d-row.col { flex-direction:column; gap:4px; }
.d-lbl { color:var(--text-muted); font-weight:600; flex-shrink:0; }
.d-val { color:var(--text); font-weight:700; text-align:right; word-break:break-word; }
.d-row.col .d-val { text-align:left; font-weight:500; line-height:1.5; color:var(--text-soft); }
.m-item { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:12px; padding:10px 12px; margin-bottom:8px; font-size:0.8rem; }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; box-shadow:0 10px 30px rgba(0,0,0,0.35); }
@media(max-width:1100px) { .t-grid { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) { .t-grid { grid-template-columns:1fr; } .f-grid { grid-template-columns:1fr 1fr; gap:9px; } .f-grp.full { grid-column:span 2; } }
</style>
@endpush

@section('content')
<div class="mod-head">
    <div>
        <h1>Teams Squad</h1>
        <p>Direktori tim internal, role akses, ID Card, dan kontak HVM Digital.</p>
    </div>
    @if($isSuper)
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('personal_finance.index') }}" class="btn-sec" style="text-decoration:none;"><i class="fa-solid fa-lock"></i> Keuangan Pribadi</a>
            <button type="button" class="btn-sec" onclick="openBroadcast()"><i class="fa-solid fa-bullhorn"></i> Broadcast</button>
            <button type="button" class="btn-prim" onclick="openTeamModal()"><i class="fa-solid fa-plus"></i> New Team</button>
        </div>
    @endif
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<form method="GET" action="{{ route('teams.index') }}" class="filter-bar">
    <input type="text" name="q" class="f-inp" style="flex:1 1 220px;" placeholder="Cari Team ID / Nama / Posisi..." value="{{ $search }}">
    <button type="submit" class="btn-prim" style="padding:9px 16px;">Cari</button>
</form>

<div class="t-grid">
    @forelse($teams as $t)
        <div class="t-card">
            <div class="t-top">
                <div class="t-ava">
                    @if(!empty($t->photo))
                        <img src="{{ asset('uploads/teams/' . $t->photo) }}" alt="{{ $t->name }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;">{{ strtoupper(substr((string) $t->name, 0, 2)) }}</span>
                    @else
                        {{ strtoupper(substr((string) $t->name, 0, 2)) }}
                    @endif
                </div>
                <div style="min-width:0;flex:1;">
                    <div class="t-name">{{ $t->name }}</div>
                    <div class="t-pos">#{{ $t->team_id }} &bull; {{ $t->position ?: 'Team Member' }}</div>
                </div>
                <span class="t-role">{{ strtoupper(str_replace('_', ' ', (string) $t->role)) }}</span>
            </div>
            <div class="t-meta">
                @if($t->email)<div><i class="fa-solid fa-envelope"></i> {{ $t->email }}</div>@endif
                @if($t->whatsapp)<div><i class="fa-brands fa-whatsapp"></i> {{ $t->whatsapp }}</div>@endif
                @if($t->domicile)<div><i class="fa-solid fa-location-dot"></i> {{ $t->domicile }}</div>@endif
                @if($t->education)<div><i class="fa-solid fa-graduation-cap"></i> {{ $t->education }}</div>@endif
            </div>
            <div class="t-actions">
                <a href="{{ route('teams.detail', $t->team_id) }}" class="t-btn" style="text-decoration:none;"><i class="fa-solid fa-id-badge"></i> Detail</a>
                @if(!empty($t->id_card))
                    <button type="button" class="t-btn ico" onclick="viewIdCard('{{ asset('uploads/teams/' . $t->id_card) }}')" title="Lihat ID Card"><i class="fa-solid fa-address-card"></i></button>
                @endif
                @if($isSuper)
                    @if($t->role !== 'super_admin')
                        <form method="POST" action="{{ route('teams.impersonate', $t->team_id) }}" style="display:contents;">
                            @csrf
                            <button type="submit" class="t-btn ico" title="Login sebagai {{ $t->name }} (Impersonate)"><i class="fa-solid fa-right-to-bracket"></i></button>
                        </form>
                    @endif
                    <button type="button" class="t-btn ico" onclick='editTeam(@json($t))' title="Edit"><i class="fa-solid fa-pen"></i></button>
                    <form method="POST" action="{{ route('teams.destroy', $t->team_id) }}" onsubmit="return confirm('Hapus {{ addslashes((string)$t->name) }}?')" style="display:contents;">
                        @csrf @method('DELETE')
                        <button type="submit" class="t-btn ico" style="color:var(--neon-red);" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text-muted);">Belum ada data tim.</div>
    @endforelse
</div>

<!-- MODAL DETAIL PROFIL + MEETING HISTORY -->
<div class="modal-overlay" id="viewModal" onclick="if(event.target===this) closeModal('viewModal')">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3 id="vdTitle">Detail Profil</h3>
            <button type="button" onclick="closeModal('viewModal')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <div id="viewContent"></div>
    </div>
</div>

<!-- MODAL ID CARD -->
<div class="modal-overlay" id="idCardModal" onclick="if(event.target===this) closeModal('idCardModal')">
    <div style="position:relative;max-width:92vw;max-height:90vh;">
        <button type="button" onclick="closeModal('idCardModal')" style="position:absolute;top:-38px;right:0;background:rgba(255,255,255,0.18);border:none;color:#fff;width:34px;height:34px;border-radius:50%;cursor:pointer;font-size:1.1rem;">&times;</button>
        <img id="idCardImg" src="" alt="ID Card" style="max-width:100%;max-height:88vh;border-radius:18px;box-shadow:0 20px 60px rgba(0,0,0,0.8);">
    </div>
</div>

@if($isSuper)
<!-- MODAL ADD / EDIT TEAM -->
<div class="modal-overlay" id="teamModal" onclick="if(event.target===this) closeModal('teamModal')">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3 id="tmTitle">Tambah Anggota Tim</h3>
            <button type="button" onclick="closeModal('teamModal')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" id="teamForm" action="{{ route('teams.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="tmMethod" value="POST">
            <div class="f-grid">
                <div class="f-grp"><label>Team ID</label><input type="text" id="tm_id" class="f-inp" readonly value="{{ $nextId }}"></div>
                <div class="f-grp"><label>Status</label>
                    <select name="status" id="tm_status" class="f-inp">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="f-grp full"><label>Nama Lengkap *</label><input type="text" name="name" id="tm_name" class="f-inp" required></div>
                <div class="f-grp"><label>Posisi / Jabatan</label><input type="text" name="position" id="tm_pos" class="f-inp"></div>
                <div class="f-grp"><label>Role Access</label>
                    <select name="role" id="tm_role" class="f-inp" onchange="syncPageAccessRoleState()">
                        <option value="staff">Staff</option>
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div class="f-grp"><label>Email Login</label><input type="email" name="email" id="tm_email" class="f-inp"></div>
                <div class="f-grp"><label>Password (kosongkan jika tetap)</label><input type="password" name="password" id="tm_pass" class="f-inp"></div>
                <div class="f-grp"><label>WhatsApp</label><input type="text" name="whatsapp" id="tm_wa" class="f-inp"></div>
                <div class="f-grp"><label>No. Telepon</label><input type="text" name="phone" id="tm_phone" class="f-inp"></div>
                <div class="f-grp"><label>Domisili</label><input type="text" name="domicile" id="tm_dom" class="f-inp"></div>
                <div class="f-grp"><label>Pendidikan</label><input type="text" name="education" id="tm_edu" class="f-inp"></div>
                <div class="f-grp"><label>Tanggal Bergabung</label><input type="date" name="start_date" id="tm_start" class="f-inp"></div>
                <div class="f-grp"><label>Tanggal Selesai</label><input type="date" name="end_date" id="tm_end" class="f-inp"></div>
                <div class="f-grp"><label>Foto Profil (Auto WebP + Crop)</label>
                    <input type="file" name="photo" id="tm_photo_inp" class="f-inp" accept="image/*" onchange="openCropper(this, 1)">
                    <div id="photoPreviewBox" style="display:none;margin-top:6px;align-items:center;gap:8px;font-size:0.74rem;color:var(--neon-main);">
                        <img id="photoPreviewImg" src="" style="width:40px;height:40px;border-radius:10px;object-fit:cover;">
                        <span>Siap upload (WebP)</span>
                    </div>
                </div>
                <div class="f-grp"><label>ID Card (Auto WebP + Crop)</label>
                    <input type="file" name="id_card" id="tm_idcard_inp" class="f-inp" accept="image/*" onchange="openCropper(this, 2233/3546)">
                </div>
                <div class="f-grp full">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                        <label style="margin:0;">Akses Halaman (Custom Page Access)</label>
                        <div id="tmAccessQuickBtns" style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button" onclick="setPageChecks('all')" style="padding:3px 9px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-size:0.68rem;font-weight:700;cursor:pointer;">Semua</button>
                            <button type="button" onclick="setPageChecks('default')" style="padding:3px 9px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-size:0.68rem;font-weight:700;cursor:pointer;">Default Staff</button>
                            <button type="button" onclick="setPageChecks('none')" style="padding:3px 9px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-size:0.68rem;font-weight:700;cursor:pointer;">Kosongkan</button>
                        </div>
                    </div>
                    <input type="hidden" name="allowed_pages_submitted" value="1">
                    <div id="tmSuperNotice" style="display:none;padding:10px 12px;border-radius:12px;background:rgba(184,248,59,0.12);border:1px solid rgba(184,248,59,0.3);font-size:0.76rem;font-weight:700;color:var(--text);">
                        <i class="fa-solid fa-shield-halved" style="color:var(--lime-solid);"></i> Super Admin otomatis memiliki akses ke seluruh halaman.
                    </div>
                    <div id="tmPagesGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;">
                        @foreach($pageOptions as $pKey => $pMeta)
                            <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);cursor:pointer;font-size:0.76rem;font-weight:600;color:var(--text);text-transform:none;">
                                <input type="checkbox" name="allowed_pages[]" value="{{ $pKey }}" class="tm-page-chk" style="accent-color:#b8f83b;width:15px;height:15px;flex-shrink:0;">
                                <i class="{{ $pMeta['icon'] }}" style="font-size:0.74rem;color:var(--text-muted);width:14px;text-align:center;"></i>
                                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pMeta['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="f-grp full" id="tmDataScopeBox" style="border-top:1px solid var(--divider);padding-top:12px;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                        <div>
                            <label>Akses Data Client</label>
                            <select name="client_access_scope" id="tm_client_scope" class="f-inp" onchange="toggleClientScopeBox()">
                                <option value="all">Semua Client (Default)</option>
                                <option value="selected">Hanya Client Terpilih (BD / Terbatas)</option>
                            </select>
                        </div>
                        <div>
                            <label>Akses Data Prospek</label>
                            <select name="prospect_scope" id="tm_prospect_scope" class="f-inp">
                                <option value="all">Semua Prospek</option>
                                <option value="own">Hanya Prospek Milik Sendiri (PIC Tim)</option>
                            </select>
                        </div>
                    </div>
                    <div id="tmAllowedClientsWrap" style="display:none;background:var(--pill-bg);border:1px solid var(--card-border);border-radius:14px;padding:10px 12px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                            <span style="font-size:0.7rem;font-weight:800;text-transform:uppercase;color:var(--text-muted);">Pilih Client yang Boleh Dilihat</span>
                            <input type="text" id="tmClientSearch" placeholder="Cari client..." oninput="filterClientChecks(this.value)" style="background:var(--card-bg);border:1px solid var(--card-border);border-radius:999px;padding:4px 10px;font-size:0.72rem;color:var(--text);outline:none;width:160px;">
                        </div>
                        <div id="tmClientsGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:6px;max-height:165px;overflow-y:auto;">
                            @foreach($allClients as $ac)
                                <label class="tm-client-lbl" data-name="{{ strtolower($ac->company_name . ' ' . $ac->client_id) }}" style="display:flex;align-items:center;gap:7px;padding:6px 9px;border-radius:10px;border:1px solid var(--card-border);background:var(--card-bg);cursor:pointer;font-size:0.72rem;font-weight:600;color:var(--text);text-transform:none;">
                                    <input type="checkbox" name="allowed_clients[]" value="{{ $ac->client_id }}" class="tm-client-chk" style="accent-color:#b8f83b;width:14px;height:14px;flex-shrink:0;">
                                    <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">#{{ $ac->client_id }} {{ $ac->company_name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div style="font-size:0.66rem;color:var(--text-muted);margin-top:6px;">Kosongkan semua jika tim BD baru tidak boleh melihat client deal sebelumnya.</div>
                    </div>
                </div>
                <div class="f-grp full"><label>Job Description</label><textarea name="jobdesk" id="tm_job" class="f-inp" rows="3"></textarea></div>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Data</button>
        </form>
    </div>
</div>

<!-- MODAL BROADCAST -->
<div class="modal-overlay" id="broadcastModal" onclick="if(event.target===this) closeModal('broadcastModal')">
    <div class="modal-box" style="max-width:480px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3>Broadcast Message</h3>
            <button type="button" onclick="closeModal('broadcastModal')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="{{ route('teams.broadcast') }}">
            @csrf
            <div class="f-grp" style="margin-bottom:12px;">
                <label>Target Audience</label>
                <select name="target" class="f-inp">
                    <option value="all">All Teams</option>
                    @foreach($teams as $tl)
                        <option value="{{ $tl->team_id }}">{{ $tl->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="f-grp" style="margin-bottom:14px;">
                <label>Message</label>
                <textarea name="message" class="f-inp" rows="4" required placeholder="Tulis pengumuman di sini..."></textarea>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;"><i class="fa-solid fa-paper-plane"></i> Kirim Broadcast</button>
        </form>
    </div>
</div>
@endif

<!-- MODAL INTERACTIVE CROPPER (AUTO WEBP) -->
<div class="modal-overlay" id="cropModal" style="z-index:10050;">
    <div class="modal-box" style="max-width:560px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--divider);">
            <h3><i class="fa-solid fa-crop-simple" style="color:var(--lime-solid);margin-right:6px;"></i>Crop &amp; Optimize WebP</h3>
            <button type="button" onclick="cancelCrop()" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <div style="max-height:52vh;overflow:hidden;border-radius:14px;background:#000;margin-bottom:12px;">
            <img id="cropTargetImg" src="" style="max-width:100%;display:block;">
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="setCropRatio(1)">1:1</button>
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="setCropRatio(3/4)">3:4</button>
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="setCropRatio(2233/3546)">ID Card</button>
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="setCropRatio(NaN)">Bebas</button>
            </div>
            <div style="display:flex;gap:5px;">
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="if(cropperInst) cropperInst.rotate(-90)"><i class="fa-solid fa-rotate-left"></i></button>
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="if(cropperInst) cropperInst.rotate(90)"><i class="fa-solid fa-rotate-right"></i></button>
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="if(cropperInst) cropperInst.zoom(0.1)"><i class="fa-solid fa-magnifying-glass-plus"></i></button>
                <button type="button" class="t-btn" style="flex:0 0 auto;padding:6px 10px;" onclick="if(cropperInst) cropperInst.zoom(-0.1)"><i class="fa-solid fa-magnifying-glass-minus"></i></button>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="button" class="t-btn" onclick="cancelCrop()">Batal</button>
            <button type="button" class="btn-prim" style="flex:2;justify-content:center;" onclick="applyCropWebp()"><i class="fa-solid fa-check"></i> Crop &amp; Pakai WebP</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
let cropperInst = null;
let activeFileInput = null;

function openCropper(input, ratio) {
    if (!input.files || !input.files[0]) return;
    activeFileInput = input;
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = document.getElementById('cropTargetImg');
        img.src = e.target.result;
        document.getElementById('cropModal').classList.add('active');
        if (cropperInst) { cropperInst.destroy(); cropperInst = null; }
        cropperInst = new Cropper(img, {
            aspectRatio: ratio,
            viewMode: 1,
            autoCropArea: 0.9,
            responsive: true,
        });
    };
    reader.readAsDataURL(input.files[0]);
}

function setCropRatio(r) {
    if (cropperInst) cropperInst.setAspectRatio(r);
}

function cancelCrop() {
    if (cropperInst) { cropperInst.destroy(); cropperInst = null; }
    document.getElementById('cropModal').classList.remove('active');
}

function applyCropWebp() {
    if (!cropperInst || !activeFileInput) return;
    const canvas = cropperInst.getCroppedCanvas({ maxWidth: 1200, maxHeight: 1600, imageSmoothingQuality: 'high' });
    canvas.toBlob(function(blob) {
        if (!blob) { cancelCrop(); return; }
        const file = new File([blob], 'cropped_' + Date.now() + '.webp', { type: 'image/webp' });
        const dt = new DataTransfer();
        dt.items.add(file);
        activeFileInput.files = dt.files;
        if (activeFileInput.id === 'tm_photo_inp') {
            document.getElementById('photoPreviewImg').src = URL.createObjectURL(blob);
            document.getElementById('photoPreviewBox').style.display = 'flex';
        }
        cancelCrop();
    }, 'image/webp', 0.85);
}
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function viewIdCard(src) {
    document.getElementById('idCardImg').src = src;
    document.getElementById('idCardModal').classList.add('active');
}
function openBroadcast() {
    document.getElementById('broadcastModal').classList.add('active');
}
const defaultStaffPages = @json($defaultStaffPages);
function setPageChecks(mode, list = null) {
    document.querySelectorAll('.tm-page-chk').forEach(chk => {
        if (mode === 'all') chk.checked = true;
        else if (mode === 'none') chk.checked = false;
        else if (mode === 'default') chk.checked = defaultStaffPages.includes(chk.value);
        else if (mode === 'list' && Array.isArray(list)) chk.checked = list.includes(chk.value);
    });
}
function syncPageAccessRoleState() {
    const isSuperRole = document.getElementById('tm_role').value === 'super_admin';
    document.getElementById('tmSuperNotice').style.display = isSuperRole ? 'block' : 'none';
    document.getElementById('tmPagesGrid').style.display = isSuperRole ? 'none' : 'grid';
    document.getElementById('tmAccessQuickBtns').style.display = isSuperRole ? 'none' : 'flex';
}
function openTeamModal() {
    document.getElementById('tmTitle').textContent = 'Tambah Anggota Tim';
    document.getElementById('teamForm').action = "{{ route('teams.store') }}";
    document.getElementById('tmMethod').value = 'POST';
    document.getElementById('teamForm').reset();
    document.getElementById('tm_id').value = '{{ $nextId }}';
    setPageChecks('default');
    document.getElementById('tm_client_scope').value = 'all';
    document.getElementById('tm_prospect_scope').value = 'all';
    setClientChecks([]);
    toggleClientScopeBox();
    syncPageAccessRoleState();
    document.getElementById('teamModal').classList.add('active');
}
function editTeam(t) {
    document.getElementById('tmTitle').textContent = 'Edit: ' + t.name;
    document.getElementById('teamForm').action = '/dashboard/teams/' + t.team_id;
    document.getElementById('tmMethod').value = 'PUT';
    document.getElementById('tm_id').value = t.team_id || '';
    document.getElementById('tm_status').value = t.status || 'active';
    document.getElementById('tm_name').value = t.name || '';
    document.getElementById('tm_pos').value = t.position || '';
    document.getElementById('tm_role').value = t.role || 'admin';
    document.getElementById('tm_email').value = t.email || '';
    document.getElementById('tm_pass').value = '';
    document.getElementById('tm_wa').value = t.whatsapp || '';
    document.getElementById('tm_phone').value = t.phone || '';
    document.getElementById('tm_dom').value = t.domicile || '';
    document.getElementById('tm_edu').value = t.education || '';
    document.getElementById('tm_start').value = t.start_date || '';
    document.getElementById('tm_end').value = t.end_date || '';
    document.getElementById('tm_job').value = t.jobdesk || '';
    if (t.role === 'super_admin') {
        setPageChecks('all');
        document.getElementById('tm_client_scope').value = 'all';
        document.getElementById('tm_prospect_scope').value = 'all';
        setClientChecks([]);
    } else {
        if (Array.isArray(t.allowed_pages)) {
            setPageChecks('list', t.allowed_pages);
        } else {
            setPageChecks('default');
        }
        document.getElementById('tm_client_scope').value = t.client_access_scope || 'all';
        document.getElementById('tm_prospect_scope').value = t.prospect_scope || 'all';
        setClientChecks(Array.isArray(t.allowed_clients) ? t.allowed_clients : []);
    }
    toggleClientScopeBox();
    syncPageAccessRoleState();
    document.getElementById('teamModal').classList.add('active');
}
function setClientChecks(ids) {
    const set = new Set((ids || []).map(String));
    document.querySelectorAll('.tm-client-chk').forEach(chk => { chk.checked = set.has(String(chk.value)); });
}
function toggleClientScopeBox() {
    const isSel = document.getElementById('tm_client_scope')?.value === 'selected';
    const wrap = document.getElementById('tmAllowedClientsWrap');
    if (wrap) wrap.style.display = isSel ? 'block' : 'none';
}
function filterClientChecks(q) {
    const term = String(q || '').trim().toLowerCase();
    document.querySelectorAll('.tm-client-lbl').forEach(lbl => {
        const nm = lbl.getAttribute('data-name') || '';
        lbl.style.display = (!term || nm.includes(term)) ? 'flex' : 'none';
    });
}
function viewDetail(t) {
    document.getElementById('vdTitle').textContent = t.name + ' (#' + t.team_id + ')';
    const photoHtml = t.photo ? `<img src="/uploads/teams/${t.photo}" style="width:68px;height:68px;border-radius:18px;object-fit:cover;">` : `<div style="width:68px;height:68px;border-radius:18px;background:var(--pill-bg);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:1.3rem;">${(t.name||'??').substring(0,2).toUpperCase()}</div>`;
    document.getElementById('viewContent').innerHTML = `
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
            ${photoHtml}
            <div>
                <div style="font-size:1.1rem;font-weight:900;color:var(--text);">${t.name}</div>
                <div style="font-size:0.8rem;color:var(--text-muted);">${t.position || '-'} &bull; ${String(t.role || '').toUpperCase()}</div>
            </div>
        </div>
        <div class="d-group">
            <div class="d-row"><span class="d-lbl">Email</span><span class="d-val">${t.email || '-'}</span></div>
            <div class="d-row"><span class="d-lbl">WhatsApp</span><span class="d-val">${t.whatsapp || '-'}</span></div>
            <div class="d-row"><span class="d-lbl">No. Telepon</span><span class="d-val">${t.phone || '-'}</span></div>
            <div class="d-row"><span class="d-lbl">Domisili</span><span class="d-val">${t.domicile || '-'}</span></div>
            <div class="d-row"><span class="d-lbl">Pendidikan</span><span class="d-val">${t.education || '-'}</span></div>
            <div class="d-row"><span class="d-lbl">Periode Kerja</span><span class="d-val">${t.start_date || '-'} s/d ${t.end_date || 'Sekarang'}</span></div>
            <div class="d-row col"><span class="d-lbl">Jobdesk</span><span class="d-val">${t.jobdesk || '-'}</span></div>
        </div>
        ${t.id_card ? `<div style="margin-top:12px;"><button type="button" class="btn-sec" onclick="viewIdCard('/uploads/teams/${t.id_card}')"><i class="fa-solid fa-address-card"></i> Lihat ID Card</button></div>` : ''}
        <div style="margin-top:16px;font-size:0.72rem;font-weight:800;color:var(--text-muted);text-transform:uppercase;">Riwayat Meeting</div>
        <div id="teamMeetingsBox" style="margin-top:8px;font-size:0.8rem;color:var(--text-muted);">Memuat...</div>
    `;
    document.getElementById('viewModal').classList.add('active');
    fetch('/dashboard/teams/meetings?name=' + encodeURIComponent(t.name))
        .then(r => r.json())
        .then(res => {
            const ms = res.meetings || [];
            document.getElementById('teamMeetingsBox').innerHTML = ms.length
                ? ms.map(m => `<div class="m-item"><strong>${m.title || 'Meeting'}</strong><div style="font-size:0.74rem;color:var(--text-muted);">${m.event_date || ''} ${m.time_start || ''} &bull; ${m.target_name || ''}</div></div>`).join('')
                : 'Belum ada riwayat meeting.';
        });
}
setTimeout(() => { const t = document.getElementById('toastMsg'); if (t) t.style.display = 'none'; }, 3200);
</script>
@endpush
