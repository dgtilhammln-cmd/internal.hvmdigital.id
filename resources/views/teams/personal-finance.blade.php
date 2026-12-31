@extends('layouts.app')

@section('title', 'Finance Pribadi | HVM Digital')

@push('styles')
<style>
.pf-wrap { max-width: 1080px; margin: 0 auto; }
.pf-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
.pf-head h1 { font-size: 1.35rem; font-weight: 600; color: var(--text); letter-spacing: -.02em; display: flex; align-items: center; gap: 9px; }
.pf-head p { font-size: 0.76rem; color: var(--text-muted); margin-top: 2px; }
.pf-shield { display: inline-flex; align-items: center; gap: 5px; font-size: 0.66rem; font-weight: 600; padding: 4px 10px; border-radius: 999px; background: rgba(34,197,94,.12); color: #15803d; border: 1px solid rgba(34,197,94,.25); }
.pf-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 999px; border: 1px solid var(--card-border); background: var(--card-bg); color: var(--text); font-size: 0.76rem; font-weight: 500; cursor: pointer; font-family: inherit; }
.pf-btn.prim { background: var(--lime-solid); color: var(--lime-ink); border-color: var(--lime-solid); font-weight: 600; }
.pf-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.pf-kpi { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 16px; padding: 15px 16px; }
.pf-kpi-l { font-size: 0.68rem; color: var(--text-muted); font-weight: 500; margin-bottom: 5px; }
.pf-kpi-v { font-size: 1.12rem; font-weight: 600; color: var(--text); font-variant-numeric: tabular-nums; }
.pf-kpi-v.in { color: #15803d; }
.pf-kpi-v.out { color: #dc2626; }
.pf-card { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 18px; padding: 18px; margin-bottom: 14px; }
.pf-card-h { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
.pf-card-h h2 { font-size: 0.88rem; font-weight: 600; color: var(--text); }
.pf-wallets { display: flex; gap: 8px; flex-wrap: wrap; }
.pf-wchip { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 12px; border: 1px solid var(--card-border); background: var(--pill-bg); font-size: 0.76rem; text-decoration: none; color: var(--text); }
.pf-wchip.active { border-color: var(--lime-solid); background: rgba(184,248,59,.18); }
.pf-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
.pf-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; }
.pf-inp { width: 100%; padding: 9px 11px; border-radius: 11px; border: 1px solid var(--input-border); background: var(--input-bg); color: var(--text); font-size: 0.8rem; font-family: inherit; outline: none; }
.pf-inp:focus { border-color: var(--lime-solid); }
.pf-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 12px; background: var(--pill-bg); margin-bottom: 7px; flex-wrap: wrap; }
.pf-bar-row { margin-bottom: 9px; }
.pf-bar-top { display: flex; justify-content: space-between; font-size: 0.74rem; margin-bottom: 4px; color: var(--text); }
.pf-bar-bg { height: 7px; border-radius: 999px; background: var(--pill-bg); overflow: hidden; }
.pf-bar-fill { height: 100%; border-radius: 999px; background: var(--lime-solid); }
.pf-lock-box { max-width: 360px; margin: 48px auto; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 22px; padding: 28px 22px; text-align: center; }
@media (max-width: 768px) {
    .pf-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
@endpush

@section('content')
<div class="pf-wrap">
    <div class="pf-head">
        <div>
            <h1>
                <i class="fa-solid fa-wallet" style="color:var(--lime-solid);"></i> Finance Pribadi
                <span class="pf-shield"><i class="fa-solid fa-shield-halved"></i> Privat Super Admin</span>
            </h1>
            <p>Terisolasi penuh per akun • catatan terenkripsi • tidak masuk log &amp; MCP kantor.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="pf-btn" onclick="configurePin()"><i class="fa-solid fa-key"></i> {{ $hasPin ? 'Ubah / Hapus PIN' : 'Pasang PIN' }}</button>
            @if($hasPin && $isUnlocked)
                <button type="button" class="pf-btn" onclick="lockNow()"><i class="fa-solid fa-lock"></i> Kunci</button>
            @endif
        </div>
    </div>

    @if(!$isUnlocked)
        <div class="pf-lock-box">
            <div style="width:52px;height:52px;border-radius:16px;background:rgba(184,248,59,.18);color:#4d7c0f;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 12px;">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h2 style="font-size:1rem;font-weight:600;margin-bottom:4px;">Finance Pribadi Terkunci</h2>
            <p style="font-size:0.75rem;color:var(--text-muted);margin-bottom:16px;">Masukkan PIN Anda untuk membuka data pribadi.</p>
            <form onsubmit="return unlockPf(event)">
                <input type="password" inputmode="numeric" maxlength="6" id="pfPinInp" class="pf-inp" placeholder="••••••" style="text-align:center;font-size:1.2rem;letter-spacing:.35em;margin-bottom:12px;" autofocus>
                <button type="submit" class="pf-btn prim" style="width:100%;justify-content:center;">Buka Akses</button>
                <div id="pfPinErr" style="font-size:0.72rem;color:#dc2626;margin-top:8px;"></div>
            </form>
        </div>
    @else
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('personal_finance.index') }}" class="pf-card" style="padding:12px 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <select name="month" class="pf-inp" style="width:auto;min-width:130px;" onchange="this.form.submit()">
                <option value="0" {{ $month === 0 ? 'selected' : '' }}>Semua Bulan</option>
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                @endfor
            </select>
            <select name="year" class="pf-inp" style="width:auto;min-width:95px;" onchange="this.form.submit()">
                @for($y = (int) date('Y') + 1; $y >= (int) date('Y') - 4; $y--)
                    <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
            @if($walletFilter)
                <input type="hidden" name="wallet_id" value="{{ $walletFilter }}">
                <a href="{{ route('personal_finance.index', ['month' => $month, 'year' => $year]) }}" class="pf-btn">Reset Dompet</a>
            @endif
        </form>

        <!-- 4 KPI -->
        <div class="pf-kpis">
            <div class="pf-kpi"><div class="pf-kpi-l">Saldo Total Dompet</div><div class="pf-kpi-v">Rp {{ number_format($totalBalance, 0, ',', '.') }}</div></div>
            <div class="pf-kpi"><div class="pf-kpi-l">Pemasukan</div><div class="pf-kpi-v in">Rp {{ number_format($monthIncome, 0, ',', '.') }}</div></div>
            <div class="pf-kpi"><div class="pf-kpi-l">Pengeluaran</div><div class="pf-kpi-v out">Rp {{ number_format($monthExpense, 0, ',', '.') }}</div></div>
            <div class="pf-kpi"><div class="pf-kpi-l">Selisih (Net)</div><div class="pf-kpi-v {{ $monthNet >= 0 ? 'in' : 'out' }}">Rp {{ number_format($monthNet, 0, ',', '.') }}</div></div>
        </div>

        <!-- Wallets -->
        <div class="pf-card">
            <div class="pf-card-h">
                <h2>Dompet / Kantong</h2>
                <button type="button" class="pf-btn" onclick="addWallet()"><i class="fa-solid fa-plus"></i> Tambah Dompet</button>
            </div>
            <div class="pf-wallets">
                @forelse($wallets as $w)
                    <a href="{{ route('personal_finance.index', ['month' => $month, 'year' => $year, 'wallet_id' => $w->id]) }}" class="pf-wchip {{ $walletFilter === (int)$w->id ? 'active' : '' }}">
                        <span class="pf-dot" style="background:{{ $w->color }};"></span>
                        <span style="font-weight:500;">{{ $w->name }}</span>
                        <span style="font-weight:600;font-variant-numeric:tabular-nums;">Rp {{ number_format($w->current_balance, 0, ',', '.') }}</span>
                        <span onclick="event.preventDefault();delWallet({{ $w->id }})" style="color:#dc2626;font-size:0.7rem;margin-left:2px;" title="Hapus">&times;</span>
                    </a>
                @empty
                    <div style="font-size:0.78rem;color:var(--text-muted);">Belum ada dompet. Tambahkan misalnya BCA Pribadi, Cash, atau E-Wallet.</div>
                @endforelse
            </div>
        </div>

        <!-- Quick Add Entry -->
        <div class="pf-card">
            <div class="pf-card-h"><h2>Catat Transaksi Cepat</h2></div>
            <form onsubmit="return saveEntry(event)" id="pfEntryForm" class="pf-grid">
                <select name="type" class="pf-inp">
                    <option value="expense">− Pengeluaran</option>
                    <option value="income">+ Pemasukan</option>
                </select>
                <input type="text" name="amount" class="pf-inp" placeholder="Nominal (Rp)" oninput="formatRpInp(this)" required>
                <select name="category" class="pf-inp">
                    @foreach($categories as $c)
                        <option value="{{ $c }}">{{ $c }}</option>
                    @endforeach
                </select>
                <select name="wallet_id" class="pf-inp">
                    <option value="">Tanpa Dompet</option>
                    @foreach($wallets as $w)
                        <option value="{{ $w->id }}">{{ $w->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="entry_date" class="pf-inp" value="{{ date('Y-m-d') }}">
                <input type="text" name="note" class="pf-inp" placeholder="Catatan (terenkripsi)">
                <button type="submit" class="pf-btn prim" style="justify-content:center;"><i class="fa-solid fa-plus"></i> Simpan</button>
            </form>
        </div>

        <!-- Category Breakdown -->
        @if(!empty($catBreakdown))
            <div class="pf-card">
                <div class="pf-card-h"><h2>Pengeluaran per Kategori</h2></div>
                @php $maxCat = max(1, max($catBreakdown)); @endphp
                @foreach($catBreakdown as $catName => $catAmt)
                    <div class="pf-bar-row">
                        <div class="pf-bar-top">
                            <span>{{ $catName }}</span>
                            <span style="font-weight:600;font-variant-numeric:tabular-nums;">Rp {{ number_format($catAmt, 0, ',', '.') }}</span>
                        </div>
                        <div class="pf-bar-bg"><div class="pf-bar-fill" style="width:{{ round(($catAmt / $maxCat) * 100) }}%;"></div></div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Entries List -->
        <div class="pf-card">
            <div class="pf-card-h"><h2>Riwayat Transaksi ({{ $entries->count() }})</h2></div>
            @php $wMap = $wallets->keyBy('id'); @endphp
            @forelse($entries as $e)
                <div class="pf-row">
                    <div style="min-width:0;">
                        <div style="font-size:0.82rem;font-weight:500;">{{ $e->category }} @if($e->note) <span style="color:var(--text-muted);font-weight:400;">— {{ $e->note }}</span> @endif</div>
                        <div style="font-size:0.7rem;color:var(--text-muted);">{{ $e->entry_date }} @if($e->wallet_id && isset($wMap[$e->wallet_id])) • {{ $wMap[$e->wallet_id]->name }} @endif</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span style="font-size:0.84rem;font-weight:600;font-variant-numeric:tabular-nums;color:{{ $e->type === 'income' ? '#15803d' : '#dc2626' }};">
                            {{ $e->type === 'income' ? '+' : '−' }} Rp {{ number_format($e->amount, 0, ',', '.') }}
                        </span>
                        <button type="button" onclick="delEntry({{ $e->id }})" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.85rem;" title="Hapus">&times;</button>
                    </div>
                </div>
            @empty
                <div style="font-size:0.8rem;color:var(--text-muted);">Belum ada transaksi pada periode ini.</div>
            @endforelse
        </div>
    @endif
</div>

@push('scripts')
<script>
const pfCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
function formatRpInp(el) {
    const num = el.value.replace(/[^0-9]/g, '');
    el.value = num ? Number(num).toLocaleString('id-ID') : '';
}
async function unlockPf(ev) {
    ev.preventDefault();
    const r = await fetch('{{ route('personal_finance.pin.unlock') }}', {
        method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':pfCsrf},
        body: JSON.stringify({ pin: document.getElementById('pfPinInp').value })
    });
    const js = await r.json();
    if (!r.ok || !js.ok) { document.getElementById('pfPinErr').textContent = js.message || 'PIN salah'; return false; }
    location.reload(); return false;
}
async function configurePin() {
    const pin = prompt('Masukkan PIN baru 4–6 digit angka (kosongkan untuk mematikan PIN lock):');
    if (pin === null) return;
    const r = await fetch('{{ route('personal_finance.pin.save') }}', {
        method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':pfCsrf},
        body: JSON.stringify({ pin })
    });
    const js = await r.json();
    alert(js.message || (js.ok ? 'Tersimpan' : 'Gagal'));
    if (js.ok) location.reload();
}
async function lockNow() {
    await fetch('{{ route('personal_finance.pin.lock') }}', { method:'POST', headers:{'X-CSRF-TOKEN':pfCsrf} });
    location.reload();
}
async function addWallet() {
    const name = prompt('Nama dompet (contoh: BCA Pribadi, Cash, GoPay):');
    if (!name) return;
    const bal = prompt('Saldo awal (angka saja, boleh 0):', '0') || '0';
    const colors = ['#0F172A','#2563EB','#15803D','#B45309','#7C3AED','#DC2626'];
    const r = await fetch('{{ route('personal_finance.wallets.store') }}', {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':pfCsrf},
        body: JSON.stringify({ name, balance_initial: bal, color: colors[Math.floor(Math.random()*colors.length)] })
    });
    const js = await r.json();
    if (!js.ok) return alert(js.message || 'Gagal menambah dompet.');
    location.reload();
}
async function delWallet(id) {
    if (!confirm('Hapus dompet ini?')) return;
    await fetch('/dashboard/my-finance/wallets/' + id, { method:'DELETE', headers:{'X-CSRF-TOKEN':pfCsrf} });
    location.reload();
}
async function saveEntry(ev) {
    ev.preventDefault();
    const payload = {};
    new FormData(document.getElementById('pfEntryForm')).forEach((v, k) => payload[k] = v);
    const r = await fetch('{{ route('personal_finance.entries.store') }}', {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':pfCsrf},
        body: JSON.stringify(payload)
    });
    const js = await r.json();
    if (!js.ok) return alert(js.message || 'Gagal menyimpan transaksi.');
    location.reload(); return false;
}
async function delEntry(id) {
    if (!confirm('Hapus transaksi ini?')) return;
    await fetch('/dashboard/my-finance/entries/' + id, { method:'DELETE', headers:{'X-CSRF-TOKEN':pfCsrf} });
    location.reload();
}
</script>
@endpush
@endsection
