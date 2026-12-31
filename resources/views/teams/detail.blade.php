@extends('layouts.app')

@section('title', $team->name . ' — Detail Team | HVM Digital')

@push('styles')
<style>
.td-wrap { max-width: 1120px; margin: 0 auto; }
.td-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
.td-back { display: inline-flex; align-items: center; gap: 7px; font-size: 0.78rem; font-weight: 500; color: var(--text-muted); text-decoration: none; padding: 7px 14px; border-radius: 999px; border: 1px solid var(--card-border); background: var(--card-bg); }
.td-back:hover { color: var(--text); }
.td-hero { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 20px; padding: 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
.td-hero-l { display: flex; align-items: center; gap: 14px; min-width: 0; }
.td-ava { width: 64px; height: 64px; border-radius: 18px; object-fit: cover; border: 1px solid var(--card-border); background: var(--pill-bg); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.25rem; color: var(--text); flex-shrink: 0; overflow: hidden; }
.td-name { font-size: 1.2rem; font-weight: 600; color: var(--text); letter-spacing: -.01em; line-height: 1.25; }
.td-meta { font-size: 0.78rem; color: var(--text-muted); margin-top: 3px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.td-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 0.68rem; font-weight: 600; background: var(--pill-bg); color: var(--text); border: 1px solid var(--card-border); }
.td-pill.ok { background: rgba(34,197,94,.12); color: #15803d; border-color: rgba(34,197,94,.25); }
.td-tabs { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 14px; -webkit-overflow-scrolling: touch; }
.td-tab { padding: 8px 16px; border-radius: 999px; border: 1px solid var(--card-border); background: var(--card-bg); color: var(--text-muted); font-size: 0.78rem; font-weight: 500; cursor: pointer; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.td-tab.active { background: var(--lime-solid); color: var(--lime-ink); border-color: var(--lime-solid); font-weight: 600; }
.td-panel { display: none; }
.td-panel.active { display: block; }
.td-card { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 18px; padding: 18px; margin-bottom: 14px; }
.td-card h2 { font-size: 0.88rem; font-weight: 600; color: var(--text); margin-bottom: 12px; }
.td-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.td-box { padding: 11px 13px; border-radius: 12px; border: 1px solid var(--card-border); background: var(--pill-bg); }
.td-k { font-size: 0.66rem; color: var(--text-muted); font-weight: 500; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 3px; }
.td-v { font-size: 0.82rem; color: var(--text); font-weight: 500; word-break: break-word; }
.td-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border: 1px solid var(--card-border); border-radius: 12px; background: var(--pill-bg); margin-bottom: 8px; flex-wrap: wrap; text-decoration: none; color: inherit; }
.td-row:hover { border-color: var(--lime-solid); }
@media (max-width: 640px) {
    .td-hero { padding: 16px; }
    .td-ava { width: 52px; height: 52px; }
}
</style>
@endpush

@section('content')
@php
    $rawPhoto = trim((string) ($team->photo ?? ''));
    $photoUrl = $rawPhoto !== '' ? (str_starts_with($rawPhoto, 'http') || str_starts_with($rawPhoto, '/') ? $rawPhoto : '/uploads/teams/' . ltrim($rawPhoto, '/')) : null;
    $initials = strtoupper(mb_substr($team->name ?? 'T', 0, 2));
    $roleLabel = match($team->role ?? 'admin') {
        'super_admin' => 'Super Admin',
        'staff'       => 'Staff',
        default       => 'Admin',
    };
@endphp
<div class="td-wrap">
    <div class="td-top">
        <a href="{{ route('teams.index') }}" class="td-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Teams</a>
        @if($isOwnSuperProfile)
            <a href="{{ route('personal_finance.index') }}" class="td-tab active"><i class="fa-solid fa-lock"></i> Buka Finance Pribadi</a>
        @endif
    </div>

    <div class="td-hero">
        <div class="td-hero-l">
            <div class="td-ava">
                @if($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $team->name }}" style="width:100%;height:100%;object-fit:cover;">
                @else
                    {{ $initials }}
                @endif
            </div>
            <div>
                <div class="td-name">{{ $team->name }}</div>
                <div class="td-meta">
                    <span>#{{ $team->team_id }}</span>
                    <span>•</span>
                    <span>{{ $team->position ?: 'Anggota Tim' }}</span>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="td-pill">{{ $roleLabel }}</span>
            <span class="td-pill {{ ($team->status ?? 'active') === 'active' ? 'ok' : '' }}">{{ ucfirst($team->status ?? 'active') }}</span>
        </div>
    </div>

    <div class="td-tabs">
        <button type="button" class="td-tab active" onclick="switchTdTab('profile', this)"><i class="fa-regular fa-id-card"></i> Profil &amp; Info</button>
        <button type="button" class="td-tab" onclick="switchTdTab('clients', this)"><i class="fa-solid fa-briefcase"></i> Klien ({{ $handledClients->count() }})</button>
        <button type="button" class="td-tab" onclick="switchTdTab('meetings', this)"><i class="fa-regular fa-calendar"></i> Meeting ({{ count($meetings) }})</button>
        @if($isOwnSuperProfile)
            <a href="{{ route('personal_finance.index') }}" class="td-tab"><i class="fa-solid fa-wallet"></i> Finance Pribadi (Privat)</a>
        @endif
    </div>

    <div id="td-profile" class="td-panel active">
        <div class="td-card">
            <h2>Informasi Anggota Tim</h2>
            <div class="td-grid">
                <div class="td-box"><div class="td-k">ID Team</div><div class="td-v">#{{ $team->team_id }}</div></div>
                <div class="td-box"><div class="td-k">Posisi / Jabatan</div><div class="td-v">{{ $team->position ?: '-' }}</div></div>
                <div class="td-box"><div class="td-k">WhatsApp</div><div class="td-v">{{ $team->whatsapp ?: '-' }}</div></div>
                <div class="td-box"><div class="td-k">Email</div><div class="td-v">{{ $team->email ?: '-' }}</div></div>
                <div class="td-box"><div class="td-k">Domisili</div><div class="td-v">{{ $team->domicile ?: '-' }}</div></div>
                <div class="td-box"><div class="td-k">Role Akses</div><div class="td-v">{{ $roleLabel }}</div></div>
                @if($isSuper && !empty($team->notes))
                    <div class="td-box" style="grid-column:1 / -1;"><div class="td-k">Catatan Internal</div><div class="td-v">{{ $team->notes }}</div></div>
                @endif
            </div>
        </div>
    </div>

    <div id="td-clients" class="td-panel">
        <div class="td-card">
            <h2>Klien yang Ditangani</h2>
            @forelse($handledClients as $cl)
                <a href="{{ route('clients.detail', $cl->client_id) }}" class="td-row">
                    <div>
                        <div style="font-size:0.84rem;font-weight:600;">{{ $cl->company_name }}</div>
                        <div style="font-size:0.72rem;color:var(--text-muted);">#{{ $cl->client_id }} • {{ $cl->sector ?: 'Umum' }}</div>
                    </div>
                    <span class="td-pill {{ strtolower($cl->status ?? '') === 'active' ? 'ok' : '' }}">{{ $cl->status ?: 'Active' }}</span>
                </a>
            @empty
                <div style="font-size:0.8rem;color:var(--text-muted);">Belum ada klien yang ditugaskan ke {{ $team->name }}.</div>
            @endforelse
        </div>
    </div>

    <div id="td-meetings" class="td-panel">
        <div class="td-card">
            <h2>Riwayat Meeting Terlibat</h2>
            @forelse($meetings as $mt)
                <div class="td-row">
                    <div>
                        <div style="font-size:0.84rem;font-weight:600;">{{ $mt->title ?? 'Meeting' }}</div>
                        <div style="font-size:0.72rem;color:var(--text-muted);">{{ $mt->event_date ?? '-' }} {{ !empty($mt->time_start) ? '• ' . substr($mt->time_start, 0, 5) : '' }} {{ !empty($mt->target_name) ? '• ' . $mt->target_name : '' }}</div>
                    </div>
                    <span class="td-pill">{{ $mt->meeting_mode ?? $mt->meeting_type ?? 'Meeting' }}</span>
                </div>
            @empty
                <div style="font-size:0.8rem;color:var(--text-muted);">Belum ada riwayat meeting.</div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
function switchTdTab(id, btn) {
    document.querySelectorAll('.td-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.td-tabs button.td-tab').forEach(b => b.classList.remove('active'));
    const el = document.getElementById('td-' + id);
    if (el) el.classList.add('active');
    if (btn) btn.classList.add('active');
}
</script>
@endpush
@endsection
