@extends('layouts.app')

@section('title', 'Catat Transaksi Baru | HVM Digital')

@push('styles')
<style>
.cd-crumb { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:14px; font-size:0.76rem; color:var(--text-muted); }
.cd-crumb a { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:999px; background:var(--pill-bg); border:1px solid var(--card-border); color:var(--text); text-decoration:none; font-weight:700; transition:0.15s; }
.cd-crumb a:hover { border-color:var(--lime-solid); }

.cd-hero { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:20px; box-shadow:var(--card-shadow); display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:16px; }
.cd-hero-left { display:flex; align-items:center; gap:14px; min-width:0; flex:1; }
.cd-logo { width:56px; height:56px; border-radius:16px; background:var(--pill-bg); border:1px solid var(--card-border); display:flex; align-items:center; justify-content:center; font-size:1.2rem; font-weight:800; color:var(--lime-solid); flex-shrink:0; }
.cd-title { font-size:1.25rem; font-weight:800; color:var(--text); line-height:1.2; }
.cd-sub { font-size:0.76rem; color:var(--text-muted); margin-top:4px; }
.cd-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 16px; border-radius:999px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.78rem; font-weight:700; text-decoration:none; cursor:pointer; font-family:inherit; transition:0.16s; }
.cd-btn:hover { border-color:var(--lime-solid); }
.cd-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

.cd-tabs { display:inline-flex; gap:6px; padding:4px; background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; }
.cd-tab { padding:8px 16px; border-radius:10px; border:none; background:transparent; color:var(--text-muted); font-size:0.76rem; font-weight:700; cursor:pointer; font-family:inherit; display:inline-flex; align-items:center; gap:6px; transition:0.15s; }
.cd-tab.active { background:var(--lime-solid); color:var(--lime-ink); font-weight:800; }

.cd-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:18px; box-shadow:var(--card-shadow); margin-bottom:14px; }
.cd-card-title { font-size:0.86rem; font-weight:800; color:var(--text); margin-bottom:12px; display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; }
.cd-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:0.68rem; font-weight:800; background:rgba(161,255,90,0.16); border:1px solid rgba(161,255,90,0.35); color:#a1ff5a; }
html[data-theme="light"] .cd-pill { background:#ecfccb; border-color:#bef264; color:#365314; }

.cd-kv-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; }
.cd-kv { background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px; padding:11px 13px; min-width:0; }
.cd-kv-lbl { display:inline-flex; align-items:center; gap:6px; font-size:0.62rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.4px; }
.cd-kv-ico { width:13px; height:13px; color:var(--lime-solid); flex-shrink:0; opacity:0.9; }
html[data-theme="light"] .cd-kv-ico { color:#475569; }
.cd-inp { width:100%; background:var(--card-bg); border:1px solid var(--card-border); color:var(--text); border-radius:9px; padding:8px 10px; font-size:0.78rem; font-family:inherit; font-weight:500; margin-top:6px; }
.cd-inp:focus { outline:none; border-color:var(--lime-solid); }

.svc-checks { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
.svc-chip-chk { display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:999px; border:1px solid var(--card-border); background:var(--card-bg); font-size:0.72rem; font-weight:600; color:var(--text); cursor:pointer; }
.svc-chip-chk input { accent-color:var(--lime-solid); }

.inv-picker, .cat-picker { position:relative; margin-top:6px; }
.inv-dd, .cat-dd {
    position:absolute; left:0; right:0; top:calc(100% + 5px); max-height:220px; overflow-y:auto;
    background:var(--card-solid, #151821); border:1px solid var(--card-border);
    border-radius:14px; padding:6px; z-index:1005; display:none; box-shadow:0 16px 40px rgba(0,0,0,0.4);
}
html[data-theme="light"] .inv-dd, html[data-theme="light"] .cat-dd { background:#ffffff; border-color:#e2e8f0; box-shadow:0 16px 36px rgba(15,23,42,0.12); }
.inv-dd.open, .cat-picker.open .cat-dd { display:block; }
.inv-opt, .cat-opt { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:8px 10px; border-radius:10px; cursor:pointer; font-size:0.76rem; color:var(--text); }
.inv-opt:hover, .cat-opt:hover { background:var(--pill-bg); }
.cat-opt { justify-content:flex-start; }
.cat-trigger {
    width:100%; display:flex; align-items:center; justify-content:space-between; gap:10px;
    padding:8px 10px; border-radius:9px; border:1px solid var(--card-border);
    background:var(--card-bg); color:var(--text); font-size:0.78rem; font-weight:600; cursor:pointer; text-align:left; font-family:inherit;
}
.cat-trigger-l { display:flex; align-items:center; gap:8px; min-width:0; }
.cat-trigger-ico, .cat-opt-ico {
    width:24px; height:24px; border-radius:7px; flex-shrink:0;
    display:inline-flex; align-items:center; justify-content:center; font-size:0.72rem;
    background:color-mix(in srgb, var(--cat-col, #64748b) 16%, transparent); color:var(--cat-col, #64748b);
}
.cat-search-inp { width:100%; padding:7px 10px; border-radius:9px; border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text); font-size:0.75rem; margin-bottom:5px; outline:none; }

.proof-preview-wrap { margin-top:8px; text-align:center; }
.proof-preview-wrap img { max-height:180px; border-radius:10px; border:1px solid var(--card-border); }

@media (max-width:1024px) { .cd-kv-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
@media (max-width:768px) {
    .cd-hero { padding:14px; border-radius:18px; }
    .cd-logo { width:44px; height:44px; }
    .cd-title { font-size:1.05rem; }
    .cd-card { padding:14px; border-radius:18px; }
    .cd-kv-grid { grid-template-columns:minmax(0, 1fr); }
    .cd-tabs { width:100%; }
    .cd-tab { flex:1; justify-content:center; }
}
</style>
@endpush

@section('content')
<div class="cd-crumb">
    <a href="{{ route('payment.index', ['view' => $txType]) }}"><i class="fas fa-arrow-left"></i> Finance</a>
    <span>/</span>
    <span>Catat Transaksi Baru</span>
</div>

<div class="cd-hero">
    <div class="cd-hero-left">
        <div class="cd-logo" id="createHeroIco"><i class="fas fa-{{ $txType === 'income' ? 'arrow-up' : 'arrow-down' }}"></i></div>
        <div>
            <div class="cd-title">Catat Transaksi Baru</div>
            <div class="cd-sub">Pilih jenis transaksi (Income atau Expense), lengkapi detail &amp; unggah bukti pembayaran (otomatis WebP).</div>
        </div>
    </div>
    <div class="cd-tabs">
        <button type="button" class="cd-tab {{ $txType === 'income' ? 'active' : '' }}" onclick="switchCreateMode('income', this)"><i class="fas fa-arrow-up"></i> Cash In</button>
        <button type="button" class="cd-tab {{ $txType === 'expense' ? 'active' : '' }}" onclick="switchCreateMode('expense', this)"><i class="fas fa-arrow-down"></i> Cash Out</button>
    </div>
</div>

{{-- FORM INCOME --}}
<form id="createIncomeForm" method="POST" action="{{ route('payment.income.store') }}" enctype="multipart/form-data" style="{{ $txType === 'income' ? '' : 'display:none;' }}">
    @csrf
    <input type="hidden" name="_redirect_detail" value="1">
    <div class="cd-card">
        <div class="cd-card-title">
            <span><i class="fas fa-info-circle" style="margin-right:6px;color:var(--lime-solid);"></i>Detail Pemasukan (Income)</span>
            <span class="cd-pill">AUTO WebP</span>
        </div>
        <div class="cd-kv-grid">
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-hashtag cd-kv-ico"></i>Trans ID Preview</div>
                <input type="text" id="trans_id_field" class="cd-inp" value="{{ $nextTransIdPreview }}" readonly style="font-weight:700;color:var(--lime-solid);">
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-file-invoice cd-kv-ico"></i>Nomor Invoice (Cari / Pilih)</div>
                <div class="inv-picker">
                    <input type="text" name="invoice_no" id="add_inv_input" class="cd-inp" placeholder="Cari no invoice / client..." autocomplete="off" onfocus="openInvDd()" oninput="filterInvDd(this.value)">
                    <div class="inv-dd" id="add_inv_dd"></div>
                </div>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-calendar cd-kv-ico"></i>Tanggal Pembayaran</div>
                <input type="date" name="payment_date" id="input_date" class="cd-inp" value="{{ date('Y-m-d') }}" onchange="updateTransID()" required>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-building cd-kv-ico"></i>Client / Perusahaan</div>
                <input list="clients_list" name="company_name" id="search_client" class="cd-inp" placeholder="Ketik atau pilih client..." oninput="fillClientEmail()" required>
                <datalist id="clients_list">
                    @foreach($clientsData as $cd)
                        <option value="{{ $cd->company_name }}" data-email="{{ $cd->email }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-envelope cd-kv-ico"></i>Email Client</div>
                <input type="email" name="email" id="field_email" class="cd-inp" placeholder="email@client.com">
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-coins cd-kv-ico"></i>Nominal (Rp)</div>
                <input type="text" id="add_in_amt_disp" class="cd-inp rupiah-display" data-raw="add_in_amt_raw" placeholder="Rp 0" required autocomplete="off">
                <input type="hidden" name="amount" id="add_in_amt_raw">
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-tag cd-kv-ico"></i>Tipe Pembayaran</div>
                <select name="payment_type" class="cd-inp">
                    <option value="New Client">New Client</option>
                    <option value="Recurring">Recurring</option>
                    <option value="Down Payment">Down Payment (DP)</option>
                    <option value="Pelunasan">Pelunasan</option>
                    <option value="Add-on">Add-on</option>
                    <option value="Project">Project Based</option>
                    <option value="Retainer">Retainer</option>
                </select>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fab fa-whatsapp cd-kv-ico"></i>Konfirmasi WA Group</div>
                <label class="svc-chip-chk" style="margin-top:8px;width:100%;justify-content:flex-start;padding:8px 10px;">
                    <input type="checkbox" name="wa_group_confirmed" value="1">
                    <span>Sudah diinfokan ke WA Group</span>
                </label>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-image cd-kv-ico"></i>Bukti Transfer (Auto WebP)</div>
                <input type="file" name="proof_file" class="cd-inp" accept="image/*,application/pdf" onchange="previewCreateProof(this, 'prevCreateIn')">
                <div class="proof-preview-wrap"><img id="prevCreateIn" src="" style="display:none;"></div>
            </div>
            <div class="cd-kv" style="grid-column:1 / -1;">
                <div class="cd-kv-lbl"><i class="fas fa-layer-group cd-kv-ico"></i>Layanan (bisa pilih lebih dari satu)</div>
                <div class="svc-checks">
                    @foreach(['Web Development', 'Apps Development', 'SEO', 'Social Media', 'Ads / Performance', 'Design & Branding', 'Maintenance', 'Other'] as $svc)
                        <label class="svc-chip-chk"><input type="checkbox" name="service_type[]" value="{{ $svc }}"> {{ $svc }}</label>
                    @endforeach
                </div>
            </div>
            <div class="cd-kv" style="grid-column:1 / -1;">
                <div class="cd-kv-lbl"><i class="fas fa-sticky-note cd-kv-ico"></i>Catatan (Opsional)</div>
                <textarea name="notes" class="cd-inp" rows="2" placeholder="Catatan internal..."></textarea>
            </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;flex-wrap:wrap;">
            <a href="{{ route('payment.index', ['view' => 'income']) }}" class="cd-btn">Batal</a>
            <button type="submit" class="cd-btn prim"><i class="fas fa-save"></i> Simpan Pemasukan</button>
        </div>
    </div>
</form>

{{-- FORM EXPENSE --}}
<form id="createExpenseForm" method="POST" action="{{ route('payment.expense.store') }}" enctype="multipart/form-data" style="{{ $txType === 'expense' ? '' : 'display:none;' }}">
    @csrf
    <input type="hidden" name="_redirect_detail" value="1">
    <div class="cd-card">
        <div class="cd-card-title">
            <span><i class="fas fa-info-circle" style="margin-right:6px;color:#f87171;"></i>Detail Pengeluaran (Expense)</span>
            <span class="cd-pill">AUTO WebP</span>
        </div>
        <div class="cd-kv-grid">
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-tags cd-kv-ico"></i>Kategori</div>
                <div class="cat-picker" id="cat_picker_create">
                    <input type="hidden" name="type" id="cat_val_create" value="operasional">
                    <button type="button" class="cat-trigger" onclick="toggleCatDd('create')">
                        <span class="cat-trigger-l">
                            <span class="cat-trigger-ico" id="cat_ico_create" style="--cat-col:#64748b"><i class="fas fa-cogs"></i></span>
                            <span id="cat_lbl_create">Operasional</span>
                        </span>
                        <i class="fas fa-chevron-down" style="font-size:0.7rem;color:var(--text-muted);"></i>
                    </button>
                    <div class="cat-dd" id="cat_dd_create">
                        <input type="text" class="cat-search-inp" id="cat_search_create" placeholder="Cari kategori..." autocomplete="off" oninput="filterCatDd('create', this.value)">
                        <div id="cat_list_create"></div>
                    </div>
                </div>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-calendar cd-kv-ico"></i>Tanggal Pengeluaran</div>
                <input type="date" name="spending_date" class="cd-inp" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-coins cd-kv-ico"></i>Nominal (Rp)</div>
                <input type="text" id="add_ex_amt_disp" class="cd-inp rupiah-display" data-raw="add_ex_amt_raw" placeholder="Rp 0" required autocomplete="off">
                <input type="hidden" name="amount" id="add_ex_amt_raw">
            </div>
            <div class="cd-kv" style="grid-column:span 2;">
                <div class="cd-kv-lbl"><i class="fas fa-align-left cd-kv-ico"></i>Deskripsi Pengeluaran</div>
                <input type="text" name="detail" class="cd-inp" placeholder="Contoh: Perpanjangan Domain & Server..." required>
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-store cd-kv-ico"></i>Vendor / Penerima (Opsional)</div>
                <input type="text" name="vendor" class="cd-inp" placeholder="Nama vendor / penerima">
            </div>
            <div class="cd-kv">
                <div class="cd-kv-lbl"><i class="fas fa-image cd-kv-ico"></i>Bukti Pembayaran (Auto WebP)</div>
                <input type="file" name="proof_file" class="cd-inp" accept="image/*,application/pdf" onchange="previewCreateProof(this, 'prevCreateEx')">
                <div class="proof-preview-wrap"><img id="prevCreateEx" src="" style="display:none;"></div>
            </div>
            <div class="cd-kv" style="grid-column:span 2;">
                <div class="cd-kv-lbl"><i class="fas fa-sticky-note cd-kv-ico"></i>Catatan (Opsional)</div>
                <textarea name="notes" class="cd-inp" rows="2" placeholder="Catatan internal..."></textarea>
            </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;flex-wrap:wrap;">
            <a href="{{ route('payment.index', ['view' => 'expense']) }}" class="cd-btn">Batal</a>
            <button type="submit" class="cd-btn prim"><i class="fas fa-save"></i> Simpan Pengeluaran</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function switchCreateMode(mode, btn) {
    document.querySelectorAll('.cd-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.getElementById('createIncomeForm').style.display = mode === 'income' ? '' : 'none';
    document.getElementById('createExpenseForm').style.display = mode === 'expense' ? '' : 'none';
    document.getElementById('createHeroIco').innerHTML = `<i class="fas fa-${mode === 'income' ? 'arrow-up' : 'arrow-down'}"></i>`;
}

function updateTransID(){
    const dv = document.getElementById('input_date')?.value;
    const out = document.getElementById('trans_id_field');
    if (!out) return;
    if (!dv) { out.value = 'HVM/-/-/-'; return; }
    const d = new Date(dv + 'T00:00:00');
    const r = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    out.value = 'HVM/' + r[d.getMonth()] + '/' + d.getFullYear() + '/00X';
}

function fillClientEmail(){
    const val = (document.getElementById('search_client')?.value || '').trim();
    const opts = document.querySelectorAll('#clients_list option');
    for (let i = 0; i < opts.length; i++) {
        if (opts[i].value.trim() === val) {
            const em = document.getElementById('field_email');
            if (em && !em.value) em.value = opts[i].getAttribute('data-email') || '';
            break;
        }
    }
}

function parseRupiah(v){ return String(v || '').replace(/[^0-9]/g,''); }
function syncRupiahDisplay(el){
    const raw = parseRupiah(el.value);
    el.value = raw ? 'Rp ' + parseInt(raw, 10).toLocaleString('id-ID') : '';
    const hid = document.getElementById(el.getAttribute('data-raw'));
    if (hid) hid.value = raw;
}
document.addEventListener('input', e => { if (e.target?.classList.contains('rupiah-display')) syncRupiahDisplay(e.target); });

function previewCreateProof(input, imgId){
    const img = document.getElementById(imgId);
    if (!img) return;
    if (input.files && input.files[0] && input.files[0].type.indexOf('image') !== -1) {
        const rd = new FileReader();
        rd.onload = e => { img.src = e.target.result; img.style.display = 'inline-block'; };
        rd.readAsDataURL(input.files[0]);
    } else {
        img.style.display = 'none';
    }
}

const INVOICES_LIST = @json($invoicesData ?? []);
const EXPENSE_CATEGORIES = @json($expenseCategories ?? []);
function escStr(s){ return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

function openInvDd(){ filterInvDd(document.getElementById('add_inv_input')?.value || ''); document.getElementById('add_inv_dd')?.classList.add('open'); }
function filterInvDd(q){
    const box = document.getElementById('add_inv_dd'); if (!box) return;
    const term = String(q || '').trim().toLowerCase();
    const list = INVOICES_LIST.filter(i => !term || String(i.inv_no||'').toLowerCase().includes(term) || String(i.client_name||'').toLowerCase().includes(term)).slice(0, 25);
    box.innerHTML = list.length ? list.map(inv => `
        <div class="inv-opt" onmousedown="selectInvCreate('${escStr(inv.inv_no)}')">
            <div><strong>${escStr(inv.inv_no)}</strong><div style="font-size:0.68rem;color:var(--text-muted);">${escStr(inv.client_name || '-')} &bull; ${escStr(inv.status || 'Pending')}</div></div>
            <div style="font-size:0.7rem;font-weight:700;color:var(--lime-solid);">Rp ${Number(inv.total||0).toLocaleString('id-ID')}</div>
        </div>
    `).join('') : '<div style="padding:8px;font-size:0.72rem;color:var(--text-muted);">Tidak ditemukan.</div>';
}
function selectInvCreate(invNo){
    document.getElementById('add_inv_input').value = invNo;
    document.getElementById('add_inv_dd')?.classList.remove('open');
    const inv = INVOICES_LIST.find(x => String(x.inv_no) === String(invNo));
    if (inv) {
        if (inv.client_name) document.getElementById('search_client').value = inv.client_name;
        if (inv.email) document.getElementById('field_email').value = inv.email;
        if (inv.total) {
            const raw = Math.round(Number(inv.total));
            document.getElementById('add_in_amt_raw').value = raw;
            document.getElementById('add_in_amt_disp').value = 'Rp ' + raw.toLocaleString('id-ID');
        }
    }
}

function toggleCatDd(mode){
    const p = document.getElementById('cat_picker_' + mode); if (!p) return;
    const open = !p.classList.contains('open');
    document.querySelectorAll('.cat-picker').forEach(x => x.classList.remove('open'));
    if (open) { p.classList.add('open'); const s = document.getElementById('cat_search_' + mode); if (s) { s.value = ''; setTimeout(() => s.focus(), 20); } filterCatDd(mode, ''); }
}
function filterCatDd(mode, q){
    const list = document.getElementById('cat_list_' + mode); if (!list) return;
    const term = String(q || '').toLowerCase().trim();
    const items = Object.entries(EXPENSE_CATEGORIES).filter(([k, m]) => !term || m.label.toLowerCase().includes(term) || k.includes(term));
    list.innerHTML = items.length ? items.map(([k, m]) => `
        <div class="cat-opt" onmousedown="selectCatDd('${mode}', '${escStr(k)}')">
            <span class="cat-opt-ico" style="--cat-col:${escStr(m.color)}"><i class="${escStr(m.icon)}"></i></span>
            <span>${escStr(m.label)}</span>
        </div>
    `).join('') : '<div style="padding:8px;font-size:0.72rem;color:var(--text-muted);">Tidak ditemukan.</div>';
}
function selectCatDd(mode, k){
    const m = EXPENSE_CATEGORIES[k] || { label: k, icon: 'fas fa-receipt', color: '#9ca3af' };
    document.getElementById('cat_val_' + mode).value = k;
    const ico = document.getElementById('cat_ico_' + mode);
    if (ico) { ico.style.setProperty('--cat-col', m.color); ico.innerHTML = `<i class="${escStr(m.icon)}"></i>`; }
    document.getElementById('cat_lbl_' + mode).textContent = m.label;
    document.getElementById('cat_picker_' + mode)?.classList.remove('open');
}

document.addEventListener('click', e => {
    if (!e.target.closest('.inv-picker')) document.querySelectorAll('.inv-dd').forEach(d => d.classList.remove('open'));
    if (!e.target.closest('.cat-picker')) document.querySelectorAll('.cat-picker').forEach(p => p.classList.remove('open'));
});
</script>
@endpush
