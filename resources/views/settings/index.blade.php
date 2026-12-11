@extends('layouts.app')

@section('title', 'Settings — HVM Digital')

@push('styles')
<style>
.mod-head { margin-bottom:20px; }
.mod-head h1 { font-size:1.6rem; font-weight:900; color:var(--text); }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.tabs-pill { display:inline-flex; gap:6px; background:var(--pill-bg); padding:4px; border-radius:14px; margin-bottom:20px; border:1px solid var(--card-border); }
.t-tab { padding:9px 18px; border-radius:10px; font-size:0.82rem; font-weight:700; text-decoration:none; color:var(--text-muted); }
.t-tab.active { background:var(--lime-solid); color:var(--lime-ink); }
.s-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:24px; box-shadow:var(--card-shadow); max-width:760px; }
.f-grp { display:flex; flex-direction:column; gap:6px; margin-bottom:14px; }
.f-grp label { font-size:0.68rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); }
.f-inp { background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:10px 14px; color:var(--text); font-size:0.86rem; font-family:inherit; outline:none; }
.btn-prim { display:inline-flex; align-items:center; gap:8px; background:var(--lime-solid); color:var(--lime-ink); border:none; border-radius:999px; padding:11px 22px; font-size:0.82rem; font-weight:800; cursor:pointer; font-family:inherit; }
.toast-msg { position:fixed; top:20px; right:20px; z-index:100001; background:#17181e; color:#fff; padding:12px 18px; border-radius:14px; font-size:0.82rem; font-weight:700; display:flex; align-items:center; gap:8px; }
</style>
@endpush

@section('content')
<div class="mod-head">
    <h1>Settings</h1>
    <p>Konfigurasi AI Assistant &amp; Data Internal HVM Digital.</p>
</div>

@if(session('popup'))
    <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
@endif

<div class="tabs-pill">
    <a href="{{ route('settings.index', ['tab' => 'ai']) }}" class="t-tab {{ $activeTab === 'ai' ? 'active' : '' }}">AI Settings</a>
    <a href="{{ route('settings.index', ['tab' => 'internal']) }}" class="t-tab {{ $activeTab === 'internal' ? 'active' : '' }}">Internal Info</a>
</div>

@if($activeTab === 'ai')
<div class="s-card">
    <form method="POST" action="{{ route('settings.ai.save') }}" enctype="multipart/form-data">
        @csrf
        <div class="f-grp"><label>Provider</label>
            <select name="ai_provider" class="f-inp">
                @foreach(['openai'=>'OpenAI','gemini'=>'Google Gemini','anthropic'=>'Anthropic'] as $k=>$v)
                    <option value="{{ $k }}" @selected(($aiSettings['ai_provider'] ?? 'openai') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="f-grp"><label>Model</label><input type="text" name="ai_model" class="f-inp" value="{{ $aiSettings['ai_model'] ?? 'gpt-4o' }}"></div>
        <div class="f-grp"><label>API Key</label><input type="password" name="ai_api_key" class="f-inp" value="{{ $aiSettings['ai_api_key'] ?? '' }}"></div>
        <div class="f-grp"><label>Nama AI</label><input type="text" name="ai_name" class="f-inp" value="{{ $aiSettings['ai_name'] ?? 'Asisten HVM' }}"></div>
        <div class="f-grp"><label>Persona / Instruksi</label><textarea name="ai_persona" class="f-inp" rows="4">{{ $aiSettings['ai_persona'] ?? '' }}</textarea></div>
        <div class="f-grp"><label>Icon AI (Opsional)</label><input type="file" name="ai_icon" class="f-inp" accept="image/*"></div>
        <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan AI</button>
    </form>
</div>
@else
<div class="s-card">
    <form method="POST" action="{{ route('settings.internal.save') }}">
        @csrf
        <div class="f-grp"><label>Nama Perusahaan</label><input type="text" name="internal[company_name]" class="f-inp" value="{{ $internalSettings['company_name'] ?? 'PT HVM Orbit Studios' }}"></div>
        <div class="f-grp"><label>NPWP Perusahaan</label><input type="text" name="internal[company_npwp]" class="f-inp" value="{{ $internalSettings['company_npwp'] ?? '' }}"></div>
        <div class="f-grp"><label>Alamat Kantor</label><textarea name="internal[company_address]" class="f-inp" rows="2">{{ $internalSettings['company_address'] ?? '' }}</textarea></div>
        <div class="f-grp"><label>Catatan Internal</label><textarea name="internal[internal_notes]" class="f-inp" rows="3">{{ $internalSettings['internal_notes'] ?? '' }}</textarea></div>
        <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Data Internal</button>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);</script>
@endpush
