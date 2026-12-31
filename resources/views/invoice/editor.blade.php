@extends('layouts.app')

@section('title', ($invoice ? 'Edit Invoice ' . $invoice->inv_no : 'Create Invoice') . ' | HVM Digital')

@push('styles')
<style>
.ie-shell { display:flex; flex-direction:column; gap:14px; min-width:0; max-width:100%; }
.ie-head {
    display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px;
    padding:16px 20px; box-shadow:var(--card-shadow);
}
.ie-head-l { display:flex; align-items:center; gap:12px; min-width:0; }
.ie-back {
    width:36px; height:36px; border-radius:11px; border:1px solid var(--card-border);
    background:var(--pill-bg); color:var(--text); display:inline-flex; align-items:center; justify-content:center;
    text-decoration:none; flex-shrink:0;
}
.ie-back:hover { border-color:var(--lime-solid); }
.ie-title { font-size:1.18rem; font-weight:800; color:var(--text); line-height:1.2; }
.ie-sub { font-size:0.74rem; color:var(--text-muted); margin-top:2px; }
.ie-head-r { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

.ie-btn {
    display:inline-flex; align-items:center; gap:7px; padding:9px 15px; border-radius:999px;
    border:1px solid var(--card-border); background:var(--pill-bg); color:var(--text);
    font-size:0.76rem; font-weight:700; cursor:pointer; font-family:inherit; text-decoration:none; white-space:nowrap;
}
.ie-btn:hover { border-color:var(--lime-solid); }
.ie-btn.prim { background:var(--lime-solid); color:var(--lime-ink); border-color:transparent; font-weight:800; }

/* Split Editor + Live Preview */
.ie-grid { display:grid; grid-template-columns:1.06fr 0.94fr; gap:16px; align-items:start; min-width:0; }
.ie-col { display:flex; flex-direction:column; gap:14px; min-width:0; }
.ie-card {
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:20px;
    padding:18px; box-shadow:var(--card-shadow); min-width:0;
}
.ie-sec-title {
    font-size:0.84rem; font-weight:800; color:var(--text); margin-bottom:12px;
    display:flex; align-items:center; justify-content:space-between; gap:8px;
}
.ie-form-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:10px; }
.ie-grp { display:flex; flex-direction:column; gap:4px; min-width:0; }
.ie-grp.full { grid-column:1 / -1; }
.ie-grp label { font-size:0.64rem; font-weight:700; text-transform:uppercase; letter-spacing:0.4px; color:var(--text-muted); }
.ie-inp {
    width:100%; background:var(--input-bg, var(--pill-bg)); border:1px solid var(--input-border, var(--card-border));
    border-radius:11px; padding:9px 11px; color:var(--text); font-size:0.8rem; font-family:inherit; outline:none;
}
.ie-inp:focus { border-color:var(--lime-solid); }

/* 3 Billing Mode Tabs (Standard / Split DP / Pelunasan) */
.ie-mode-tabs {
    display:grid; grid-template-columns:repeat(3, 1fr); gap:6px; padding:4px;
    background:var(--pill-bg); border:1px solid var(--card-border); border-radius:13px; margin-bottom:10px;
}
.ie-mode-tab {
    border:none; background:transparent; color:var(--text-muted); padding:8px 10px; border-radius:9px;
    font-size:0.74rem; font-weight:700; cursor:pointer; font-family:inherit;
    display:inline-flex; align-items:center; justify-content:center; gap:6px; transition:0.15s;
}
.ie-mode-tab.active { background:var(--card-bg); color:var(--text); box-shadow:0 2px 8px rgba(0,0,0,0.16); border:1px solid var(--card-border); }

/* Invoice Items Builder */
.ie-items-list { display:flex; flex-direction:column; gap:8px; }
.ie-item-box {
    background:var(--pill-bg); border:1px solid var(--card-border); border-radius:14px;
    padding:10px 12px; display:flex; flex-direction:column; gap:8px;
}
.ie-item-top { display:grid; grid-template-columns:1.6fr 68px 1.1fr 1fr 32px; gap:8px; align-items:center; }
.ie-item-amt { font-size:0.76rem; font-weight:800; color:var(--text); text-align:right; white-space:nowrap; }
.ie-del-btn {
    width:30px; height:30px; border-radius:9px; border:1px solid rgba(248,113,113,0.28);
    background:rgba(248,113,113,0.12); color:#f87171; cursor:pointer;
    display:inline-flex; align-items:center; justify-content:center;
}
.ie-add-item {
    width:100%; margin-top:10px; padding:10px; border-radius:12px;
    border:1px dashed var(--card-border); background:transparent; color:var(--text);
    font-size:0.78rem; font-weight:700; cursor:pointer; font-family:inherit;
    display:flex; align-items:center; justify-content:center; gap:7px;
}
.ie-add-item:hover { border-color:var(--lime-solid); color:var(--lime-solid); }

/* Live Preview Card (Sticky Desktop) */
.ie-preview-sticky { position:sticky; top:16px; min-width:0; }
.ie-prev-bar {
    display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;
}
.ie-prev-switch {
    display:inline-flex; background:var(--pill-bg); border:1px solid var(--card-border);
    border-radius:10px; padding:3px; gap:3px;
}
.ie-prev-opt {
    border:none; background:transparent; color:var(--text-muted); font-size:0.7rem; font-weight:700;
    padding:5px 10px; border-radius:7px; cursor:pointer; font-family:inherit;
}
.ie-prev-opt.active { background:var(--lime-solid); color:var(--lime-ink); font-weight:800; }

.pv-paper {
    background:#000000; color:#ffffff; border:1px solid rgba(255,255,255,0.1);
    border-radius:14px; padding:26px; box-shadow:0 20px 50px rgba(0,0,0,0.45);
    transition:background 0.2s, color 0.2s; font-size:0.76rem; min-width:0; overflow:hidden;
}
.pv-paper.is-light {
    background:#ffffff; color:#0f172a; border-color:#e2e8f0;
    box-shadow:0 14px 36px rgba(15,23,42,0.08);
}
.pv-top { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:10px; }
.pv-logo-pill { display:inline-flex; align-items:center; padding:4px 0; border-radius:999px; }
.pv-paper.is-light .pv-logo-pill { background:#111318; padding:6px 12px; }
.pv-logo-pill img { height:26px; width:auto; display:block; }
.pv-inv-lbl { font-size:2.05rem; font-weight:800; letter-spacing:-1.4px; line-height:1; color:#ffffff; margin-bottom:8px; }
.pv-paper.is-light .pv-inv-lbl { color:#0f172a; }
.pv-inv-no { font-size:0.76rem; font-weight:700; color:#ffffff; text-align:right; margin-top:4px; }
.pv-paper.is-light .pv-inv-no { color:#0f172a; }
.pv-badge {
    display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px;
    font-size:0.58rem; font-weight:800; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:16px;
    background:rgba(148,163,184,0.14); color:#cbd5e1; border:1px solid rgba(148,163,184,0.22);
}
.pv-paper.is-light .pv-badge { background:#f1f5f9; color:#475569; border-color:#cbd5e1; }
.pv-badge.lunas { background:rgba(74,222,128,0.16); color:#4ade80; border-color:rgba(74,222,128,0.3); }
.pv-paper.is-light .pv-badge.lunas { background:#dcfce7; color:#15803d; border-color:#bbf7d0; }
.pv-badge.dp, .pv-badge.pelunasan { background:rgba(251,191,36,0.16); color:#fbbf24; border-color:rgba(251,191,36,0.3); }
.pv-paper.is-light .pv-badge.dp, .pv-paper.is-light .pv-badge.pelunasan { background:#fef3c7; color:#b45309; border-color:#fde68a; }
.pv-badge.overdue { background:rgba(248,113,113,0.16); color:#f87171; border-color:rgba(248,113,113,0.3); }
.pv-paper.is-light .pv-badge.overdue { background:#fee2e2; color:#b91c1c; border-color:#fecaca; }

.pv-parties { display:grid; grid-template-columns:1fr 1fr 0.9fr; gap:14px; margin-bottom:18px; }
.pv-plbl { font-size:0.58rem; font-weight:700; text-transform:uppercase; color:#6b7280; letter-spacing:0.7px; margin-bottom:3px; }
.pv-paper.is-light .pv-plbl { color:#64748b; }
.pv-pname { font-size:0.8rem; font-weight:700; color:#ffffff; line-height:1.3; word-break:break-word; }
.pv-paper.is-light .pv-pname { color:#0f172a; }
.pv-pinfo { font-size:0.69rem; color:#9ca3af; line-height:1.45; margin-top:2px; word-break:break-word; }
.pv-paper.is-light .pv-pinfo { color:#475569; }

.pv-table { width:100%; border-collapse:collapse; margin-bottom:14px; background:transparent !important; }
.pv-table thead, .pv-table thead tr, .pv-table tbody, .pv-table tbody tr, .pv-table tbody tr:hover { background:transparent !important; }
.pv-table th {
    font-size:0.58rem; font-weight:700; text-transform:uppercase; letter-spacing:0.7px;
    padding:7px 4px; border-bottom:1px solid #222222; color:#6b7280; text-align:left; background:transparent !important;
}
.pv-paper.is-light .pv-table th { border-bottom-color:#cbd5e1; color:#64748b; }
.pv-table th:not(:first-child), .pv-table td:not(:first-child) { text-align:right; }
.pv-table td { padding:9px 4px; border-bottom:1px solid #1a1a1a; font-size:0.74rem; color:#d1d5db; vertical-align:top; background:transparent !important; }
.pv-table td strong { color:#ffffff; font-weight:700; }
.pv-subs { font-size:0.66rem; color:#888888; margin-top:4px; line-height:1.5; white-space:pre-line; }
.pv-paper.is-light .pv-table td { border-bottom-color:#e2e8f0; color:#334155; }
.pv-paper.is-light .pv-table td strong { color:#0f172a; }
.pv-paper.is-light .pv-subs { color:#64748b; }

.pv-totals { display:flex; justify-content:flex-end; margin-bottom:16px; }
.pv-totals-box { width:240px; max-width:100%; }
.pv-tline { display:flex; justify-content:space-between; font-size:0.72rem; color:#9ca3af; margin-bottom:4px; }
.pv-paper.is-light .pv-tline { color:#475569; }
.pv-tgrand {
    display:flex; justify-content:space-between; font-size:0.94rem; font-weight:800; color:#ffffff;
    padding-top:8px; margin-top:6px; border-top:1px solid #333333;
}
.pv-paper.is-light .pv-tgrand { border-top-color:#cbd5e1; color:#0f172a; }

.pv-foot { display:flex; justify-content:space-between; align-items:flex-start; gap:14px; padding-top:12px; border-top:1px dashed rgba(255,255,255,0.14); flex-wrap:wrap; }
.pv-paper.is-light .pv-foot { border-top-color:#cbd5e1; }
.pv-instant-box {
    margin-top:14px; padding:10px 12px; border-radius:11px;
    border:1px solid rgba(255,255,255,0.14); background:rgba(255,255,255,0.04);
    display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
}
.pv-paper.is-light .pv-instant-box { border-color:#e2e8f0; background:#f8fafc; }
.pv-pay-btn {
    display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border-radius:999px;
    background:#ffffff; color:#0f172a; font-size:0.7rem; font-weight:800; text-decoration:none; white-space:nowrap;
}
.pv-paper.is-light .pv-pay-btn { background:#111318; color:#ffffff; }

@media (max-width: 1080px) {
    .ie-grid { grid-template-columns:1fr; }
    .ie-preview-sticky { position:static; }
}
@media (max-width: 640px) {
    .ie-head { padding:14px; border-radius:16px; }
    .ie-card { padding:14px; border-radius:16px; }
    .ie-form-grid { grid-template-columns:1fr; }
    .ie-mode-tabs { grid-template-columns:1fr; }
    .ie-item-top { grid-template-columns:1fr 1fr; }
    .ie-item-top > :first-child { grid-column:1 / -1; }
    .ie-item-amt { text-align:left; }
    .pv-paper { padding:16px; }
    .pv-parties, .pv-foot { grid-template-columns:1fr; }
}
</style>
@endpush

@section('content')
@php
    $isEdit = (bool) $invoice;
    $initItems = count($items) ? $items : [['desc' => '', 'subs' => '', 'qty' => 1, 'price' => 0]];
    $curPayType = $invoice->pay_type ?? 'Lunas';
@endphp

<form id="invEditorForm" method="POST" action="{{ route('invoice.store') }}">
@csrf
<input type="hidden" name="invoice_id" value="{{ $invoice->id ?? '' }}">
<input type="hidden" name="items_json" id="ie_items_json" value="">
<input type="hidden" name="pay_type" id="ie_pay_type" value="{{ $curPayType }}">
<input type="hidden" name="client_ref_type" id="ie_ref_type" value="{{ $invoice->client_ref_type ?? '' }}">
<input type="hidden" name="client_ref_id" id="ie_ref_id" value="{{ $invoice->client_ref_id ?? '' }}">

<div class="ie-shell">
    <div class="ie-head">
        <div class="ie-head-l">
            <a href="{{ route('invoice.index') }}" class="ie-back" title="Kembali"><i class="fa-solid fa-arrow-left"></i></a>
            <div style="min-width:0;">
                <div class="ie-title">{{ $isEdit ? 'Edit Invoice ' . $invoice->inv_no : 'Create Invoice' }}</div>
                <div class="ie-sub">Isi detail tagihan di kiri dan pantau hasil pratinjau live di kanan.</div>
            </div>
        </div>
        <div class="ie-head-r">
            <a href="#iePreviewAnchor" class="ie-btn"><i class="fa-regular fa-eye"></i> Preview</a>
            @if($isEdit)
                <a href="{{ route('invoice.pdf', $invoice->id) }}" target="_blank" class="ie-btn"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                @if($invoice->status !== 'Lunas' && ($invoice->payment_status ?? 'unpaid') !== 'paid')
                    @if(!empty($invoice->payment_link_url) && ($invoice->payment_status ?? 'unpaid') !== 'expired')
                        <a href="{{ $invoice->payment_link_url }}" target="_blank" class="ie-btn"><i class="fa-solid fa-credit-card"></i> Bayar Link</a>
                        <button type="submit" form="ieRegenLinkForm" class="ie-btn" title="Buat ulang link pembayaran"><i class="fa-solid fa-rotate"></i> Regenerate Link</button>
                    @else
                        <button type="submit" form="ieRegenLinkForm" class="ie-btn"><i class="fa-solid fa-link"></i> Generate Link</button>
                    @endif
                @endif
            @endif
            <button type="submit" class="ie-btn prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Invoice</button>
        </div>
    </div>

    <div class="ie-grid">
        {{-- LEFT: FORM BUILDER --}}
        <div class="ie-col">
            {{-- 1. Customer Information --}}
            <div class="ie-card">
                <div class="ie-sec-title">
                    <span><i class="fa-solid fa-building" style="color:var(--lime-solid);margin-right:6px;"></i>Customer Information</span>
                </div>

                <div class="ie-mode-tabs" role="tablist">
                    <button type="button" class="ie-mode-tab {{ $curPayType === 'Lunas' ? 'active' : '' }}" onclick="setPayMode('Lunas', this)">
                        <i class="fa-solid fa-file-invoice"></i> Standard (Lunas)
                    </button>
                    <button type="button" class="ie-mode-tab {{ $curPayType === 'DP' ? 'active' : '' }}" onclick="setPayMode('DP', this)">
                        <i class="fa-solid fa-scissors"></i> Split Billing (DP)
                    </button>
                    <button type="button" class="ie-mode-tab {{ $curPayType === 'Pelunasan' ? 'active' : '' }}" onclick="setPayMode('Pelunasan', this)">
                        <i class="fa-solid fa-rotate"></i> Pelunasan
                    </button>
                </div>

                <div class="ie-form-grid">
                    <div class="ie-grp full">
                        <label>Ambil dari Client / Prospek (Opsional)</label>
                        <select id="ie_pick_source" class="ie-inp" onchange="pickCustomerSource(this)">
                            <option value="">-- Ketik Manual atau Pilih Client / Prospek --</option>
                            <optgroup label="Clients">
                                @foreach($clients as $c)
                                    <option value="client|{{ $c->client_id }}" data-name="{{ $c->company_name }}"
                                        @selected(($invoice->client_ref_type ?? '') === 'client' && ($invoice->client_ref_id ?? '') === (string)$c->client_id)>
                                        {{ $c->company_name }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Prospects">
                                @foreach($prospects as $pr)
                                    <option value="prospect|{{ $pr->id }}" data-name="{{ $pr->company_name }}"
                                        @selected(($invoice->client_ref_type ?? '') === 'prospect' && ($invoice->client_ref_id ?? '') === (string)$pr->id)>
                                        {{ $pr->company_name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div class="ie-grp">
                        <label>Nama Client / Perusahaan *</label>
                        <input type="text" name="client_name" id="ie_client_name" class="ie-inp" value="{{ $invoice->client_name ?? '' }}" required oninput="renderPreview()">
                    </div>
                    <div class="ie-grp">
                        <label>Label Layanan</label>
                        <input type="text" name="service_label" id="ie_service_label" class="ie-inp" value="{{ $invoice->service_label ?? '' }}" placeholder="SEO / Web Dev / Ads" oninput="renderPreview()">
                    </div>
                    <div class="ie-grp">
                        <label>NPWP Client (Opsional)</label>
                        <input type="text" name="npwp" id="ie_npwp" class="ie-inp" value="{{ $invoice->npwp ?? '' }}" oninput="renderPreview()">
                    </div>
                    <div class="ie-grp">
                        <label>NPWP HVM (Opsional)</label>
                        <input type="text" name="hvm_npwp" id="ie_hvm_npwp" class="ie-inp" value="{{ $invoice->hvm_npwp ?? '' }}" oninput="renderPreview()">
                    </div>
                    @if(!empty($isSuper) && isset($restrictedTeams) && $restrictedTeams->count())
                        <div class="ie-grp full">
                            <input type="hidden" name="visible_teams_submitted" value="1">
                            <label>Tampilkan ke Akun Terbatas (BD) &mdash; Kosong = Privat Super Admin</label>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:2px;">
                                @php $curClientId = ($invoice->client_ref_type ?? '') === 'client' ? (string) ($invoice->client_ref_id ?? '') : ''; @endphp
                                @foreach($restrictedTeams as $rt)
                                    @php $hasVis = $curClientId !== '' && is_array($rt->allowed_clients) && in_array($curClientId, array_map('strval', $rt->allowed_clients), true); @endphp
                                    <label style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);font-size:0.72rem;font-weight:600;cursor:pointer;text-transform:none;">
                                        <input type="checkbox" name="visible_to_teams[]" value="{{ $rt->team_id }}" {{ $hasVis ? 'checked' : '' }} style="accent-color:#b8f83b;">
                                        <span>{{ $rt->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- 2. Billing Details --}}
            <div class="ie-card">
                <div class="ie-sec-title">
                    <span><i class="fa-solid fa-calendar-check" style="color:var(--lime-solid);margin-right:6px;"></i>Billing Details</span>
                </div>
                <div class="ie-form-grid">
                    <div class="ie-grp">
                        <label>Invoice ID / No.</label>
                        <div style="display:flex;gap:6px;">
                            <input type="text" name="inv_no" id="ie_inv_no" class="ie-inp" value="{{ $invoice->inv_no ?? $nextNo }}" oninput="renderPreview()">
                            <button type="button" class="ie-btn" style="padding:7px 12px;border-radius:11px;font-size:0.7rem;" onclick="genInvNo()">Auto</button>
                        </div>
                    </div>
                    <div class="ie-grp">
                        <label>Status Invoice</label>
                        <select name="status" id="ie_status" class="ie-inp" onchange="renderPreview()">
                            @foreach(['Pending', 'DP', 'Pelunasan', 'Lunas', 'Overdue'] as $st)
                                <option value="{{ $st }}" @selected(($invoice->status ?? 'Pending') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ie-grp">
                        <label>Tanggal Invoice</label>
                        <input type="date" name="inv_date" id="ie_inv_date" class="ie-inp" value="{{ $invoice->inv_date ?? date('Y-m-d') }}" onchange="renderPreview()">
                    </div>
                    <div class="ie-grp">
                        <label>Jatuh Tempo</label>
                        <input type="date" name="due_date" id="ie_due_date" class="ie-inp" value="{{ $invoice->due_date ?? date('Y-m-d', strtotime('+14 days')) }}" onchange="renderPreview()">
                    </div>
                    <div class="ie-grp" id="ie_dp_wrap" style="{{ $curPayType === 'DP' ? '' : 'display:none;' }}">
                        <label>Persentase DP 1 (%)</label>
                        <input type="number" name="dp1_pct" id="ie_dp1_pct" class="ie-inp" min="1" max="99" value="{{ $invoice->dp1_pct ?? 50 }}" oninput="renderPreview()">
                    </div>
                </div>
            </div>

            {{-- 3. Invoice Items & Tax --}}
            <div class="ie-card">
                <div class="ie-sec-title">
                    <span><i class="fa-solid fa-list-check" style="color:var(--lime-solid);margin-right:6px;"></i>Invoice Items</span>
                </div>
                <div id="ieItemsList" class="ie-items-list"></div>
                <button type="button" class="ie-add-item" onclick="addItemRow()"><i class="fa-solid fa-plus"></i> Add New Item</button>

                <div class="ie-form-grid" style="margin-top:14px;padding-top:12px;border-top:1px solid var(--divider);">
                    <div class="ie-grp">
                        <label>PPN (%)</label>
                        <input type="number" step="any" min="0" max="100" name="ppn" id="ie_ppn" class="ie-inp" value="{{ $invoice->ppn ?? 0 }}" oninput="renderPreview()">
                    </div>
                    <div class="ie-grp">
                        <label>PPN Ditanggung</label>
                        <select name="ppn_bearer" id="ie_ppn_bearer" class="ie-inp" onchange="renderPreview()">
                            <option value="client" @selected(($invoice->ppn_bearer ?? 'client') === 'client')>Client (+)</option>
                            <option value="hvm" @selected(($invoice->ppn_bearer ?? 'client') === 'hvm')>HVM (-)</option>
                        </select>
                    </div>
                    <div class="ie-grp">
                        <label>PPh (%)</label>
                        <input type="number" step="any" min="0" max="100" name="pph" id="ie_pph" class="ie-inp" value="{{ $invoice->pph ?? 0 }}" oninput="renderPreview()">
                    </div>
                    <div class="ie-grp">
                        <label>PPh Ditanggung</label>
                        <select name="pph_bearer" id="ie_pph_bearer" class="ie-inp" onchange="renderPreview()">
                            <option value="hvm" @selected(($invoice->pph_bearer ?? 'hvm') === 'hvm')>HVM (-)</option>
                            <option value="client" @selected(($invoice->pph_bearer ?? 'hvm') === 'client')>Client (+)</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 4. Payment Settings & Notes --}}
            <div class="ie-card">
                <div class="ie-sec-title">
                    <span><i class="fa-solid fa-building-columns" style="color:var(--lime-solid);margin-right:6px;"></i>Payment Settings &amp; Notes</span>
                </div>
                <div class="ie-form-grid">
                    <div class="ie-grp full">
                        <label>Metode Pembayaran yang Ditampilkan di Invoice</label>
                        @php
                            $chkManual  = $isEdit ? (bool) ($invoice->show_manual_bank ?? true) : true;
                            $chkInstant = $isEdit ? (bool) ($invoice->show_instant_pay ?? true) : true;
                        @endphp
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:2px;">
                            <label style="display:inline-flex;align-items:center;gap:8px;padding:8px 13px;border-radius:11px;border:1px solid var(--card-border);background:var(--pill-bg);font-size:0.75rem;font-weight:700;cursor:pointer;text-transform:none;color:var(--text);">
                                <input type="checkbox" name="show_manual_bank" id="ie_show_manual_bank" value="1" {{ $chkManual ? 'checked' : '' }} onchange="onPayDisplayToggle(this)" style="accent-color:#b8f83b;">
                                <span>Transfer Bank Manual (No. Rekening)</span>
                            </label>
                            <label style="display:inline-flex;align-items:center;gap:8px;padding:8px 13px;border-radius:11px;border:1px solid var(--card-border);background:var(--pill-bg);font-size:0.75rem;font-weight:700;cursor:pointer;text-transform:none;color:var(--text);">
                                <input type="checkbox" name="show_instant_pay" id="ie_show_instant_pay" value="1" {{ $chkInstant ? 'checked' : '' }} onchange="onPayDisplayToggle(this)" style="accent-color:#b8f83b;">
                                <span>Pembayaran Instan (VA / QRIS / E-Wallet)</span>
                            </label>
                        </div>
                    </div>
                    <div class="ie-grp full ie-manual-bank-row">
                        <label>Pilih Rekening Bank PT</label>
                        <select id="ie_bank_pick" class="ie-inp" onchange="pickBank(this)">
                            <option value="">-- Pilih Rekening Tersimpan --</option>
                            @foreach($banks as $b)
                                <option value="{{ $b->bank_name }}|{{ $b->account_number }}|{{ $b->account_name }}"
                                    @selected(($invoice->bank ?? '') === $b->bank_name && ($invoice->rekening ?? '') === $b->account_number)>
                                    {{ $b->bank_name }} - {{ $b->account_number }} ({{ $b->account_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ie-grp ie-manual-bank-row"><label>Nama Bank</label><input type="text" name="bank" id="ie_bank" class="ie-inp" value="{{ $invoice->bank ?? ($banks->first()->bank_name ?? '') }}" oninput="renderPreview()"></div>
                    <div class="ie-grp ie-manual-bank-row"><label>No. Rekening</label><input type="text" name="rekening" id="ie_rekening" class="ie-inp" value="{{ $invoice->rekening ?? ($banks->first()->account_number ?? '') }}" oninput="renderPreview()"></div>
                    <div class="ie-grp full ie-manual-bank-row"><label>Atas Nama (A/N)</label><input type="text" name="atas_nama" id="ie_atas_nama" class="ie-inp" value="{{ $invoice->atas_nama ?? ($banks->first()->account_name ?? '') }}" oninput="renderPreview()"></div>
                    <div class="ie-grp"><label>Penandatangan</label><input type="text" name="sig_name" id="ie_sig_name" class="ie-inp" value="{{ $invoice->sig_name ?? 'HIVIA' }}" oninput="renderPreview()"></div>
                    <div class="ie-grp"><label>Jabatan</label><input type="text" name="sig_role" id="ie_sig_role" class="ie-inp" value="{{ $invoice->sig_role ?? 'Public Relations' }}" oninput="renderPreview()"></div>
                    <div class="ie-grp"><label>Kontak</label><input type="text" name="contact" id="ie_contact" class="ie-inp" value="{{ $invoice->contact ?? '0851-7998-2373' }}" oninput="renderPreview()"></div>
                    <div class="ie-grp"><label>Email</label><input type="email" name="email" id="ie_email" class="ie-inp" value="{{ $invoice->email ?? 'bisnis@hvmdigital.id' }}" oninput="renderPreview()"></div>
                    <div class="ie-grp full"><label>Catatan / Notes</label><textarea name="note" id="ie_note" class="ie-inp" rows="2" oninput="renderPreview()">{{ $invoice->note ?? '' }}</textarea></div>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid var(--divider);">
                    <span style="font-size:0.7rem;color:var(--text-muted);"><i class="fa-solid fa-circle-info" style="color:var(--lime-solid);"></i> Status <strong>Lunas</strong> otomatis masuk ke Payment Income.</span>
                    <div style="display:flex;gap:8px;">
                        <a href="{{ route('invoice.index') }}" class="ie-btn">Batal</a>
                        <button type="submit" class="ie-btn prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Invoice</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT: LIVE PREVIEW --}}
        <div class="ie-preview-sticky" id="iePreviewAnchor">
            <div class="ie-prev-bar">
                <span style="font-size:0.74rem;font-weight:800;text-transform:uppercase;color:var(--text-muted);letter-spacing:0.5px;">Live Preview</span>
                <div class="ie-prev-switch">
                    <button type="button" id="pvBtnDark" class="ie-prev-opt active" onclick="setPreviewTheme('dark')">Dark</button>
                    <button type="button" id="pvBtnLight" class="ie-prev-opt" onclick="setPreviewTheme('light')">Light</button>
                </div>
            </div>

            <div class="pv-paper" id="pvPaper">
                <div class="pv-top">
                    <div class="pv-logo-pill"><img src="/uploads/logohvm.png" alt="HVM Digital"></div>
                    <div class="pv-inv-no" id="pv_inv_no">-</div>
                </div>
                <div class="pv-inv-lbl">INVOICE</div>
                <div class="pv-badge" id="pv_badge">Pending</div>

                <div class="pv-parties">
                    <div>
                        <div class="pv-plbl">From</div>
                        <div class="pv-pname">HVM Digital</div>
                        <div class="pv-pinfo" id="pv_hvm_npwp" style="display:none;"></div>
                        <div class="pv-pinfo" id="pv_hvm_contact"></div>
                    </div>
                    <div>
                        <div class="pv-plbl">Bill To</div>
                        <div class="pv-pname" id="pv_client_name">-</div>
                        <div class="pv-pinfo" id="pv_client_npwp" style="display:none;"></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="pv-plbl">Issued</div>
                        <div class="pv-pname" id="pv_inv_date">-</div>
                        <div class="pv-plbl" style="margin-top:6px;">Due</div>
                        <div class="pv-pname" id="pv_due_date">-</div>
                    </div>
                </div>

                <table class="pv-table">
                    <thead>
                        <tr>
                            <th style="width:48%;">Item</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody id="pv_items_body"></tbody>
                </table>

                <div class="pv-totals">
                    <div class="pv-totals-box">
                        <div class="pv-tline"><span>Subtotal</span><span id="pv_subtotal">Rp 0</span></div>
                        <div class="pv-tline" id="pv_ppn_row" style="display:none;"><span id="pv_ppn_lbl">PPN</span><span id="pv_ppn_val">Rp 0</span></div>
                        <div class="pv-tline" id="pv_pph_row" style="display:none;"><span id="pv_pph_lbl">PPh</span><span id="pv_pph_val">Rp 0</span></div>
                        <div class="pv-tgrand"><span>Total</span><span id="pv_total">Rp 0</span></div>
                        <div id="pv_dp_box" style="display:none;margin-top:6px;padding-top:6px;border-top:1px dashed rgba(148,163,184,0.3);">
                            <div class="pv-tline" style="font-weight:700;opacity:0.9;"><span id="pv_dp1_lbl">DP 1</span><span id="pv_dp1_val">Rp 0</span></div>
                            <div class="pv-tline" style="font-weight:600;opacity:0.75;"><span id="pv_dp2_lbl">Pelunasan</span><span id="pv_dp2_val">Rp 0</span></div>
                        </div>
                    </div>
                </div>

                <div class="pv-foot">
                    <div style="flex:1;min-width:190px;">
                        <div class="pv-plbl">Payment Details</div>
                        <div class="pv-pinfo" id="pv_pay_meta"></div>
                        <div class="pv-pinfo" id="pv_note_box" style="margin-top:8px;"></div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        @php
                            $pvPayUrl = ($isEdit && !empty($invoice->payment_link_url) && $invoice->status !== 'Lunas')
                                ? $invoice->payment_link_url
                                : ('https://wa.me/6285179982373');
                        @endphp
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=90x90&data={{ rawurlencode($pvPayUrl) }}"
                            style="width:72px;height:72px;border-radius:4px;border:2px solid #fff;background:#fff;margin-bottom:6px;display:inline-block;" alt="QR">
                        <div class="pv-pname" style="font-size:0.7rem;"><span id="pv_sig_name">HIVIA</span> <span style="opacity:0.7;font-weight:400;">| <span id="pv_sig_role">Public Relations</span></span></div>
                        <div class="pv-pinfo" id="pv_sig_contact" style="font-size:0.64rem;margin-top:2px;">0851-7998-2373 | bisnis@hvmdigital.id</div>
                    </div>
                </div>
                <div class="pv-instant-box" id="pv_instant_box" style="{{ ($isEdit && $invoice->status === 'Lunas') ? 'display:none;' : '' }}">
                    <div>
                        <div class="pv-plbl" style="margin-bottom:2px;">Pembayaran Instan (VA / QRIS)</div>
                        <div class="pv-pinfo" style="margin-top:0;">
                            @if($isEdit && !empty($invoice->payment_link_url))
                                Klik tombol untuk pembayaran instan via Virtual Account, GoPay, atau QRIS.
                            @else
                                Pembayaran otomatis tersedia via Virtual Account, QRIS, dan e-Wallet.
                            @endif
                        </div>
                    </div>
                    @if($isEdit && !empty($invoice->payment_link_url))
                        <a href="{{ $invoice->payment_link_url }}" target="_blank" class="pv-pay-btn">
                            <i class="fa-solid fa-credit-card"></i> Bayar Sekarang
                        </a>
                    @else
                        <span class="pv-pay-btn" style="opacity:0.78;cursor:default;">
                            <i class="fa-solid fa-credit-card"></i> Bayar Sekarang
                        </span>
                    @endif
                </div>
                <div id="pv_methods_bar" style="margin-top:12px;padding-top:10px;border-top:1px solid rgba(148,163,184,0.2);">
                    <div class="pv-plbl" style="margin-bottom:6px;">Metode Pembayaran yang Didukung</div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        @foreach(['mandiri.webp' => 'Mandiri', 'bni.png' => 'BNI', 'bri.jpg' => 'BRI', 'permata.webp' => 'Permata', 'cimb.jpg' => 'CIMB', 'bsi.png' => 'BSI', 'gopay.webp' => 'GoPay'] as $fn => $alt)
                            <span style="background:#fff;border:1px solid #e2e8f0;border-radius:6px;padding:2px 6px;width:56px;height:24px;display:inline-flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                                <img src="/uploads/bank_logos/{{ $fn }}" alt="{{ $alt }}" style="max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain;display:block;">
                            </span>
                        @endforeach
                        <span style="background:#fff;border:1px solid #e2e8f0;border-radius:6px;padding:2px 6px;width:56px;height:24px;display:inline-flex;align-items:center;justify-content:center;gap:3px;font-size:0.56rem;font-weight:900;color:#0f172a;flex-shrink:0;">
                            <i class="fa-solid fa-qrcode"></i> QRIS
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</form>
@if($isEdit)
<form id="ieRegenLinkForm" method="POST" action="{{ route('invoice.regenerate_link', $invoice->id) }}" style="display:none;">@csrf</form>
@endif
@endsection

@push('scripts')
<script>
let ieItems = @json($initItems);
const NEXT_INV_NO = @json($nextNo);

function escIe(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
function fmtRp(n) {
    return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
}

function setPayMode(mode, btn) {
    document.getElementById('ie_pay_type').value = mode;
    document.querySelectorAll('.ie-mode-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.getElementById('ie_dp_wrap').style.display = (mode === 'DP') ? 'flex' : 'none';
    renderPreview();
}

function pickCustomerSource(sel) {
    if (!sel || !sel.value) return;
    const [type, id] = sel.value.split('|');
    const opt = sel.options[sel.selectedIndex];
    const name = opt ? (opt.getAttribute('data-name') || opt.textContent || '').trim() : '';
    document.getElementById('ie_ref_type').value = type || '';
    document.getElementById('ie_ref_id').value = id || '';
    if (name) document.getElementById('ie_client_name').value = name;
    renderPreview();
}

function pickBank(sel) {
    if (!sel.value) return;
    const [bank, rek, an] = sel.value.split('|');
    document.getElementById('ie_bank').value = bank || '';
    document.getElementById('ie_rekening').value = rek || '';
    document.getElementById('ie_atas_nama').value = an || '';
    renderPreview();
}

function genInvNo() {
    document.getElementById('ie_inv_no').value = NEXT_INV_NO;
    renderPreview();
}

function renderItemsEditor() {
    const box = document.getElementById('ieItemsList');
    if (!box) return;
    box.innerHTML = ieItems.map((it, idx) => {
        const q = Number(it.qty || 1);
        const p = Number(it.price || 0);
        const pDisp = p > 0 ? Math.round(p).toLocaleString('id-ID') : '';
        return `
            <div class="ie-item-box">
                <div class="ie-item-top">
                    <input type="text" class="ie-inp" placeholder="Nama Layanan / Item" value="${escIe(it.desc || it.name || '')}" oninput="updateItem(${idx}, 'desc', this.value)">
                    <input type="number" class="ie-inp" min="1" value="${q}" oninput="updateItem(${idx}, 'qty', this.value)" title="Qty">
                    <input type="text" inputmode="numeric" class="ie-inp" placeholder="5.000.000" value="${pDisp}" oninput="const d=this.value.replace(/\D+/g,'');this.value=d?Number(d).toLocaleString('id-ID'):'';updateItem(${idx}, 'price', d||0)" title="Harga Satuan">
                    <div class="ie-item-amt">${fmtRp(q * p)}</div>
                    <button type="button" class="ie-del-btn" onclick="removeItemRow(${idx})" title="Hapus"><i class="fa-solid fa-trash-can" style="font-size:0.7rem;"></i></button>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    <span style="font-size:0.62rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);letter-spacing:0.4px;">Rincian / Deskripsi Item</span>
                    <div style="display:flex;gap:5px;">
                        <button type="button" onclick="formatItemSubs(${idx}, 'bullet')" style="padding:3px 9px;border-radius:7px;border:1px solid var(--card-border);background:var(--card-bg);color:var(--text);font-size:0.66rem;font-weight:700;cursor:pointer;">&bull; Bullet</button>
                        <button type="button" onclick="formatItemSubs(${idx}, 'number')" style="padding:3px 9px;border-radius:7px;border:1px solid var(--card-border);background:var(--card-bg);color:var(--text);font-size:0.66rem;font-weight:700;cursor:pointer;">1. Angka</button>
                    </div>
                </div>
                <textarea id="ie_subs_${idx}" class="ie-inp" rows="4" placeholder="Tulis rincian layanan (Enter untuk baris baru, atau klik • Bullet / 1. Angka)..." oninput="updateItem(${idx}, 'subs', this.value)" style="font-size:0.78rem;padding:9px 11px;line-height:1.5;min-height:84px;resize:vertical;">${escIe(it.subs || '')}</textarea>
            </div>
        `;
    }).join('');
    renderPreview();
}

function updateItem(idx, key, val) {
    if (!ieItems[idx]) return;
    if (key === 'price') {
        const digits = String(val ?? '').replace(/\D+/g, '');
        ieItems[idx][key] = digits ? Number(digits) : 0;
    } else if (key === 'qty') {
        ieItems[idx][key] = Math.max(1, Number(val || 1));
    } else {
        ieItems[idx][key] = val;
    }
    const boxes = document.querySelectorAll('.ie-item-amt');
    if (boxes[idx]) {
        boxes[idx].textContent = fmtRp((ieItems[idx].qty || 1) * (ieItems[idx].price || 0));
    }
    renderPreview();
}

function addItemRow() {
    ieItems.push({ desc: '', subs: '', qty: 1, price: 0 });
    renderItemsEditor();
}

function formatItemSubs(idx, type) {
    const ta = document.getElementById('ie_subs_' + idx);
    if (!ta) return;
    const raw = ta.value || '';
    const lines = raw.split(/\r?\n/);
    const formatted = lines.map((line, i) => {
        const clean = line.replace(/^\s*(?:•|-|\*|\d+\.)\s+/, '').trim();
        if (!clean && lines.length === 1) return type === 'bullet' ? '• ' : '1. ';
        if (!clean) return '';
        return type === 'bullet' ? ('• ' + clean) : ((i + 1) + '. ' + clean);
    }).join('\n');
    ta.value = formatted;
    updateItem(idx, 'subs', formatted);
    ta.focus();
}

function removeItemRow(idx) {
    if (ieItems.length <= 1) return;
    ieItems.splice(idx, 1);
    renderItemsEditor();
}

function setPreviewTheme(t) {
    const p = document.getElementById('pvPaper');
    p.classList.toggle('is-light', t === 'light');
    document.getElementById('pvBtnDark').classList.toggle('active', t === 'dark');
    document.getElementById('pvBtnLight').classList.toggle('active', t === 'light');
}

function renderPreview() {
    document.getElementById('ie_items_json').value = JSON.stringify(ieItems);

    const invNo   = document.getElementById('ie_inv_no').value.trim() || NEXT_INV_NO;
    const status  = document.getElementById('ie_status').value || 'Pending';
    const client  = document.getElementById('ie_client_name').value.trim() || '-';
    const npwp    = document.getElementById('ie_npwp').value.trim();
    const hvmNpwp = document.getElementById('ie_hvm_npwp').value.trim();
    const invDate = document.getElementById('ie_inv_date').value || '-';
    const dueDate = document.getElementById('ie_due_date').value || '-';
    const contact = document.getElementById('ie_contact').value.trim();
    const email   = document.getElementById('ie_email').value.trim();

    document.getElementById('pv_inv_no').textContent = invNo;
    const badge = document.getElementById('pv_badge');
    badge.textContent = status;
    badge.className = 'pv-badge ' + status.toLowerCase();

    document.getElementById('pv_client_name').textContent = client;
    const cnEl = document.getElementById('pv_client_npwp');
    cnEl.style.display = npwp ? 'block' : 'none';
    cnEl.textContent = npwp ? ('NPWP: ' + npwp) : '';

    const hnEl = document.getElementById('pv_hvm_npwp');
    hnEl.style.display = hvmNpwp ? 'block' : 'none';
    hnEl.textContent = hvmNpwp ? ('NPWP: ' + hvmNpwp) : '';

    document.getElementById('pv_hvm_contact').innerHTML = escIe(email) + '<br>' + escIe(contact);
    document.getElementById('pv_inv_date').textContent = invDate;
    document.getElementById('pv_due_date').textContent = dueDate;

    let sub = 0;
    const tbody = document.getElementById('pv_items_body');
    tbody.innerHTML = ieItems.map(it => {
        const q = Number(it.qty || 1);
        const p = Number(it.price || 0);
        const amt = q * p;
        sub += amt;
        return `
            <tr>
                <td>
                    <strong>${escIe(it.desc || it.name || 'Layanan Digital')}</strong>
                    ${it.subs ? `<div class="pv-subs">${escIe(it.subs)}</div>` : ''}
                </td>
                <td>${q}</td>
                <td>${fmtRp(p)}</td>
                <td><strong>${fmtRp(amt)}</strong></td>
            </tr>
        `;
    }).join('');

    const parsePct = (v) => {
        const n = parseFloat(String(v || '0').replace(',', '.'));
        return isFinite(n) ? Math.max(0, Math.min(100, n)) : 0;
    };
    const ppn = parsePct(document.getElementById('ie_ppn').value);
    const ppnB = document.getElementById('ie_ppn_bearer').value;
    const pph = parsePct(document.getElementById('ie_pph').value);
    const pphB = document.getElementById('ie_pph_bearer').value;

    const ppnVal = Math.round(sub * (ppn / 100));
    const pphVal = Math.round(sub * (pph / 100));
    let total = sub;
    if (ppn > 0) total += (ppnB === 'client' ? ppnVal : -ppnVal);
    if (pph > 0) total += (pphB === 'client' ? pphVal : -pphVal);
    total = Math.max(0, Math.round(total));

    document.getElementById('pv_subtotal').textContent = fmtRp(sub);
    document.getElementById('pv_ppn_row').style.display = ppn > 0 ? 'flex' : 'none';
    document.getElementById('pv_ppn_lbl').textContent = `PPN (${ppn}%)`;
    document.getElementById('pv_ppn_val').textContent = (ppnB === 'client' ? '+ ' : '- ') + fmtRp(ppnVal);

    document.getElementById('pv_pph_row').style.display = pph > 0 ? 'flex' : 'none';
    document.getElementById('pv_pph_lbl').textContent = `PPh (${pph}%)`;
    document.getElementById('pv_pph_val').textContent = (pphB === 'client' ? '+ ' : '- ') + fmtRp(pphVal);

    document.getElementById('pv_total').textContent = fmtRp(total);

    const payType = document.getElementById('ie_pay_type').value;
    const dpPct = Math.max(1, Math.min(99, Number(document.getElementById('ie_dp1_pct').value || 50)));
    const dpBox = document.getElementById('pv_dp_box');
    if (payType === 'DP') {
        const dp1 = Math.round(total * (dpPct / 100));
        const dp2 = total - dp1;
        dpBox.style.display = 'block';
        document.getElementById('pv_dp1_lbl').textContent = `DP 1 (${dpPct}%)`;
        document.getElementById('pv_dp1_val').textContent = fmtRp(dp1);
        document.getElementById('pv_dp2_lbl').textContent = `Pelunasan (${100 - dpPct}%)`;
        document.getElementById('pv_dp2_val').textContent = fmtRp(dp2);
    } else {
        dpBox.style.display = 'none';
    }

    const bank = document.getElementById('ie_bank').value.trim() || '-';
    const rek  = document.getElementById('ie_rekening').value.trim() || '-';
    const an   = document.getElementById('ie_atas_nama').value.trim() || '-';
    const note = document.getElementById('ie_note').value.trim();

    const showManual  = document.getElementById('ie_show_manual_bank')?.checked ?? true;
    const showInstant = document.getElementById('ie_show_instant_pay')?.checked ?? true;
    document.querySelectorAll('.ie-manual-bank-row').forEach(el => {
        el.style.display = showManual ? '' : 'none';
    });

    const payModeLbl = payType === 'DP' ? `2x (DP ${dpPct}%)` : (payType === 'Lunas' ? 'Lunas (Full Payment)' : payType);
    const methodSummary = (showManual && showInstant)
        ? 'Transfer Bank / Pembayaran Instan'
        : (showInstant ? 'Pembayaran Instan (VA / QRIS / E-Wallet)' : 'Transfer Bank Manual');
    let payHtml = `Jenis: <strong>${escIe(payModeLbl)}</strong><br>Metode: <strong>${escIe(methodSummary)}</strong>`;
    if (showManual) {
        payHtml += `<br>Bank: <strong>${escIe(bank)}</strong><br>Rek: ${escIe(rek)}<br>A/N: ${escIe(an)}`;
    }
    document.getElementById('pv_pay_meta').innerHTML = payHtml;
    document.getElementById('pv_note_box').textContent = note ? ('Note: ' + note) : '';
    document.getElementById('pv_sig_name').textContent = document.getElementById('ie_sig_name').value.trim() || 'HIVIA';
    document.getElementById('pv_sig_role').textContent = document.getElementById('ie_sig_role').value.trim() || 'Public Relations';
    const sigContactEl = document.getElementById('pv_sig_contact');
    if (sigContactEl) {
        sigContactEl.textContent = (contact || '0851-7998-2373') + ' | ' + (email || 'bisnis@hvmdigital.id');
    }
    const instBox = document.getElementById('pv_instant_box');
    if (instBox) instBox.style.display = (status === 'Lunas' || !showInstant) ? 'none' : 'flex';
    const methBar = document.getElementById('pv_methods_bar');
    if (methBar) methBar.style.display = showInstant ? 'block' : 'none';
}

function onPayDisplayToggle(el) {
    const m = document.getElementById('ie_show_manual_bank');
    const i = document.getElementById('ie_show_instant_pay');
    if (m && i && !m.checked && !i.checked) {
        el.checked = true;
    }
    renderPreview();
}

document.getElementById('invEditorForm').addEventListener('submit', function() {
    document.getElementById('ie_items_json').value = JSON.stringify(ieItems);
});

(function initCustomerPrefill() {
    const src = document.getElementById('ie_pick_source');
    const cn  = document.getElementById('ie_client_name');
    if (src && src.value && cn && !cn.value.trim()) {
        pickCustomerSource(src);
    }
})();

renderItemsEditor();
</script>
@endpush
