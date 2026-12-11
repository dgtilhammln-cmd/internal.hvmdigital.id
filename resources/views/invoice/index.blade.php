@extends('layouts.app')

@section('title', 'Invoice Generator — HVM Digital')

@push('styles')
<style>
.mod-head { display:flex; justify-content:space-between; align-items:center; gap:14px; margin-bottom:20px; flex-wrap:wrap; }
.mod-head h1 { font-size:1.6rem; font-weight:900; color:var(--text); }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.btn-prim { display:inline-flex; align-items:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:10px 18px; font-size:0.8rem; font-weight:800; cursor:pointer; font-family:inherit; text-decoration:none; }
.btn-sec { display:inline-flex; align-items:center; gap:8px; background:var(--card-bg); color:var(--text); border:1px solid var(--card-border); border-radius:999px; padding:10px 16px; font-size:0.78rem; font-weight:700; cursor:pointer; font-family:inherit; }
.kpi-4 { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.kpi-box { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:16px 18px; box-shadow:var(--card-shadow); display:flex; align-items:center; gap:12px; }
.kpi-ico { width:40px; height:40px; border-radius:13px; background:var(--lime-solid); color:var(--lime-ink); display:flex; align-items:center; justify-content:center; font-size:0.95rem; flex-shrink:0; }
.kpi-val { font-size:1.18rem; font-weight:900; color:var(--text); }
.kpi-lbl { font-size:0.66rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; }
.filter-bar { background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px; padding:14px 16px; box-shadow:var(--card-shadow); display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:18px; }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:9px 12px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; }
.tbl-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; box-shadow:var(--card-shadow); overflow:hidden; }
.tbl-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th { text-align:left; padding:13px 16px; font-size:0.65rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); border-bottom:1px solid var(--divider); }
td { padding:13px 16px; font-size:0.83rem; color:var(--text); border-bottom:1px solid var(--divider); vertical-align:middle; }
.inv-badge { padding:4px 10px; border-radius:999px; font-size:0.65rem; font-weight:800; }
.ib-lunas { background:var(--lime-solid); color:var(--lime-ink); }
.ib-pending { background:rgba(255,159,67,0.16); color:var(--neon-orange); }
.ib-over { background:rgba(255,90,90,0.16); color:var(--neon-red); }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.78); backdrop-filter:blur(6px); z-index:10000; display:none; align-items:center; justify-content:center; padding:18px; }
.modal-overlay.active { display:flex; }
.modal-box { background:var(--card-solid); border:1px solid var(--card-border); border-radius:22px; width:100%; max-width:680px; max-height:92vh; overflow-y:auto; padding:24px; }
.m-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:10px; border-bottom:1px solid var(--divider); }
.f-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.f-grp { display:flex; flex-direction:column; gap:5px; }
.f-grp.full { grid-column:span 2; }
.f-grp label { font-size:0.65rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.item-row { display:grid; grid-template-columns:2fr 70px 130px 36px; gap:8px; margin-bottom:8px; align-items:center; }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }
@media(max-width:1100px) { .kpi-4 { grid-template-columns:repeat(2,1fr); } }
@media(max-width:768px) { .f-grid { grid-template-columns:1fr; } .f-grp.full { grid-column:span 1; } .item-row { grid-template-columns:1fr 70px 1fr 34px; } }
</style>
@endpush

@section('content')
<div class="mod-head">
    <div>
        <h1>Invoice Generator</h1>
        <p>Buat, kelola, dan cetak invoice resmi HVM Digital.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn-sec" onclick="document.getElementById('bankModal').classList.add('active')"><i class="fa-solid fa-building-columns"></i> Rekening Bank</button>
        <button type="button" class="btn-prim" onclick="openInvModal()"><i class="fa-solid fa-plus"></i> Buat Invoice</button>
    </div>
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="kpi-4">
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-file-invoice"></i></div><div><div class="kpi-val">{{ $totalInvoices }}</div><div class="kpi-lbl">Total Invoice</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-clock"></i></div><div><div class="kpi-val">Rp {{ number_format($unpaidTotal / 1e6, 1) }}jt</div><div class="kpi-lbl">Unpaid / Overdue</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-circle-check"></i></div><div><div class="kpi-val">Rp {{ number_format($paidTotal / 1e6, 1) }}jt</div><div class="kpi-lbl">Lunas</div></div></div>
    <div class="kpi-box"><div class="kpi-ico"><i class="fa-solid fa-percent"></i></div><div><div class="kpi-val">{{ $dpCount }}</div><div class="kpi-lbl">DP / Pelunasan</div></div></div>
</div>

<form method="GET" action="{{ route('invoice.index') }}" class="filter-bar">
    <input type="text" name="q" class="f-inp" style="flex:1 1 220px;" placeholder="Cari nomor invoice, client, layanan..." value="{{ $search }}">
    <select name="status" class="f-inp" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        @foreach(['Pending','DP','Pelunasan','Lunas','Overdue'] as $st)
            <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-prim" style="padding:9px 16px;">Filter</button>
</form>

<div class="tbl-card">
    <div class="tbl-wrap">
        <table>
            <thead>
                <tr><th>No. Invoice</th><th>Client</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td><strong>{{ $inv->inv_no }}</strong><div style="font-size:0.7rem;color:var(--text-muted);">{{ $inv->service_label ?: '-' }}</div></td>
                    <td><strong>{{ $inv->client_name }}</strong></td>
                    <td>{{ $inv->inv_date ? date('d M Y', strtotime($inv->inv_date)) : '-' }}</td>
                    <td><strong>Rp {{ number_format((float) $inv->total, 0, ',', '.') }}</strong></td>
                    <td>
                        <form method="POST" action="{{ route('invoice.status', $inv->id) }}">
                            @csrf
                            <select name="status" class="f-inp" style="padding:4px 8px;font-size:0.74rem;" onchange="this.form.submit()">
                                @foreach(['Pending','DP','Pelunasan','Lunas','Overdue'] as $st)
                                    <option value="{{ $st }}" @selected($inv->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('invoice.pdf', $inv->id) }}" target="_blank" class="btn-sec" style="padding:6px 10px;font-size:0.72rem;text-decoration:none;"><i class="fa-solid fa-print"></i> PDF</a>
                        <button type="button" class="btn-sec" style="padding:6px 10px;font-size:0.72rem;" onclick='editInv(@json($inv))'><i class="fa-solid fa-pen"></i></button>
                        <form method="POST" action="{{ route('invoice.destroy', $inv->id) }}" onsubmit="return confirm('Hapus invoice {{ $inv->inv_no }}?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-sec" style="padding:6px 10px;font-size:0.72rem;color:var(--neon-red);"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted);">Belum ada invoice.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL: INVOICE -->
<div class="modal-overlay" id="invModal" onclick="if(event.target===this) document.getElementById('invModal').classList.remove('active')">
    <div class="modal-box">
        <div class="m-head">
            <h3 id="imTitle">Buat Invoice</h3>
            <button type="button" onclick="document.getElementById('invModal').classList.remove('active')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="{{ route('invoice.store') }}" onsubmit="syncItemsJson()">
            @csrf
            <input type="hidden" name="invoice_id" id="im_id">
            <input type="hidden" name="items_json" id="im_items_json">
            <div class="f-grid">
                <div class="f-grp"><label>No. Invoice</label><input type="text" name="inv_no" id="im_no" class="f-inp" value="{{ $nextNo }}" required></div>
                <div class="f-grp"><label>Tanggal Invoice</label><input type="date" name="inv_date" id="im_date" class="f-inp" value="{{ date('Y-m-d') }}" required></div>
                <div class="f-grp full">
                    <label>Nama Client *</label>
                    <input list="inv_clients" name="client_name" id="im_client" class="f-inp" required placeholder="Ketik atau pilih client...">
                    <datalist id="inv_clients">
                        @foreach($clients as $cl)<option value="{{ $cl->company_name }}"></option>@endforeach
                        @foreach($prospects as $pr)<option value="{{ $pr->company_name }}"></option>@endforeach
                    </datalist>
                </div>
                <div class="f-grp"><label>Layanan</label><input type="text" name="service_label" id="im_svc" class="f-inp" placeholder="Web Development"></div>
                <div class="f-grp"><label>Jatuh Tempo</label><input type="date" name="due_date" id="im_due" class="f-inp"></div>
                <div class="f-grp"><label>PPN (%)</label><input type="number" name="ppn" id="im_ppn" class="f-inp" value="0" min="0" oninput="recalcInv()"></div>
                <div class="f-grp"><label>PPh (%)</label><input type="number" step="0.1" name="pph" id="im_pph" class="f-inp" value="0" min="0" oninput="recalcInv()"></div>
                <div class="f-grp full">
                    <label>Rekening Bank Tujuan</label>
                    <select class="f-inp" onchange="pickBank(this)">
                        <option value="">-- Pilih Rekening Tersimpan --</option>
                        @foreach($banks as $b)
                            <option value='@json($b)'>{{ $b->bank_name }} - {{ $b->account_number }} ({{ $b->account_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="f-grp"><label>Bank</label><input type="text" name="bank" id="im_bank" class="f-inp" placeholder="BCA / Mandiri"></div>
                <div class="f-grp"><label>No. Rekening</label><input type="text" name="rekening" id="im_rek" class="f-inp"></div>
                <div class="f-grp full"><label>Atas Nama</label><input type="text" name="atas_nama" id="im_an" class="f-inp"></div>
                <div class="f-grp full">
                    <label>Item Tagihan</label>
                    <div id="itemsContainer"></div>
                    <button type="button" class="btn-sec" style="padding:7px 12px;font-size:0.74rem;margin-top:4px;" onclick="addItemRow()"><i class="fa-solid fa-plus"></i> Tambah Item</button>
                </div>
                <div class="f-grp full" style="background:var(--pill-bg);padding:12px;border-radius:12px;display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:0.8rem;font-weight:700;color:var(--text-muted);">Estimasi Total:</span>
                    <strong id="imTotalPreview" style="font-size:1.1rem;color:var(--text);">Rp 0</strong>
                </div>
                <div class="f-grp full"><label>Catatan</label><textarea name="note" id="im_note" class="f-inp" rows="2"></textarea></div>
            </div>
            <button type="submit" class="btn-prim" style="width:100%;justify-content:center;margin-top:16px;"><i class="fa-solid fa-floppy-disk"></i> Simpan Invoice</button>
        </form>
    </div>
</div>

<!-- MODAL: BANK ACCOUNTS -->
<div class="modal-overlay" id="bankModal" onclick="if(event.target===this) document.getElementById('bankModal').classList.remove('active')">
    <div class="modal-box" style="max-width:480px;">
        <div class="m-head">
            <h3>Rekening Bank HVM</h3>
            <button type="button" onclick="document.getElementById('bankModal').classList.remove('active')" style="background:none;border:none;font-size:1.4rem;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <div style="margin-bottom:16px;">
            @forelse($banks as $b)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--pill-bg);border-radius:12px;margin-bottom:8px;">
                    <div><strong>{{ $b->bank_name }}</strong> &bull; {{ $b->account_number }}<div style="font-size:0.72rem;color:var(--text-muted);">{{ $b->account_name }}</div></div>
                    <form method="POST" action="{{ route('invoice.bank.destroy', $b->id) }}">@csrf @method('DELETE')<button type="submit" class="btn-sec" style="padding:5px 9px;color:var(--neon-red);"><i class="fa-solid fa-trash"></i></button></form>
                </div>
            @empty
                <div style="font-size:0.8rem;color:var(--text-muted);">Belum ada rekening tersimpan.</div>
            @endforelse
        </div>
        <form method="POST" action="{{ route('invoice.bank.store') }}" class="f-grid">
            @csrf
            <div class="f-grp"><label>Nama Bank</label><input type="text" name="bank_name" class="f-inp" required placeholder="BCA"></div>
            <div class="f-grp"><label>No. Rekening</label><input type="text" name="account_number" class="f-inp" required></div>
            <div class="f-grp full"><label>Atas Nama</label><input type="text" name="account_name" class="f-inp" required></div>
            <div class="f-grp full"><button type="submit" class="btn-prim" style="width:100%;justify-content:center;">Tambah Rekening</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function addItemRow(desc='', qty=1, price=0){
    const c = document.getElementById('itemsContainer');
    const div = document.createElement('div');
    div.className = 'item-row';
    div.innerHTML = `
        <input type="text" class="f-inp it-desc" placeholder="Deskripsi item" value="${desc}">
        <input type="number" class="f-inp it-qty" min="1" value="${qty}" oninput="recalcInv()">
        <input type="number" class="f-inp it-price" min="0" value="${price}" placeholder="Harga" oninput="recalcInv()">
        <button type="button" class="btn-sec" style="padding:8px;justify-content:center;color:var(--neon-red);" onclick="this.parentElement.remove();recalcInv();">&times;</button>
    `;
    c.appendChild(div);
    recalcInv();
}
function recalcInv(){
    let sub = 0;
    document.querySelectorAll('#itemsContainer .item-row').forEach(r => {
        const q = parseFloat(r.querySelector('.it-qty').value) || 0;
        const p = parseFloat(r.querySelector('.it-price').value) || 0;
        sub += q * p;
    });
    const ppn = parseFloat(document.getElementById('im_ppn').value) || 0;
    const total = Math.round(sub + (sub * ppn / 100));
    document.getElementById('imTotalPreview').textContent = 'Rp ' + total.toLocaleString('id-ID');
}
function syncItemsJson(){
    const items = [];
    document.querySelectorAll('#itemsContainer .item-row').forEach(r => {
        items.push({
            desc: r.querySelector('.it-desc').value,
            qty: parseInt(r.querySelector('.it-qty').value) || 1,
            price: parseInt(r.querySelector('.it-price').value) || 0
        });
    });
    document.getElementById('im_items_json').value = JSON.stringify(items);
}
function pickBank(sel){
    if(!sel.value) return;
    const b = JSON.parse(sel.value);
    document.getElementById('im_bank').value = b.bank_name || '';
    document.getElementById('im_rek').value = b.account_number || '';
    document.getElementById('im_an').value = b.account_name || '';
}
function openInvModal(){
    document.getElementById('imTitle').textContent = 'Buat Invoice Baru';
    document.getElementById('im_id').value = '';
    document.getElementById('im_no').value = @json($nextNo);
    document.getElementById('im_client').value = '';
    document.getElementById('im_svc').value = '';
    document.getElementById('im_ppn').value = 0;
    document.getElementById('im_pph').value = 0;
    document.getElementById('im_note').value = '';
    document.getElementById('itemsContainer').innerHTML = '';
    addItemRow();
    document.getElementById('invModal').classList.add('active');
}
function editInv(inv){
    document.getElementById('imTitle').textContent = 'Edit Invoice ' + inv.inv_no;
    document.getElementById('im_id').value = inv.id;
    document.getElementById('im_no').value = inv.inv_no || '';
    document.getElementById('im_date').value = inv.inv_date || '';
    document.getElementById('im_due').value = inv.due_date || '';
    document.getElementById('im_client').value = inv.client_name || '';
    document.getElementById('im_svc').value = inv.service_label || '';
    document.getElementById('im_ppn').value = inv.ppn || 0;
    document.getElementById('im_pph').value = inv.pph || 0;
    document.getElementById('im_bank').value = inv.bank || '';
    document.getElementById('im_rek').value = inv.rekening || '';
    document.getElementById('im_an').value = inv.atas_nama || '';
    document.getElementById('im_note').value = inv.note || '';
    const c = document.getElementById('itemsContainer');
    c.innerHTML = '';
    let items = [];
    try { items = JSON.parse(inv.items_json || '[]'); } catch(e) {}
    if(items.length) items.forEach(it => addItemRow(it.desc || '', it.qty || 1, it.price || 0));
    else addItemRow();
    document.getElementById('invModal').classList.add('active');
}
setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);
</script>
@endpush
