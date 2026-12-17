@extends('layouts.app')

@section('title', 'Settings | HVM Digital')

@push('styles')
<style>
.mod-head { margin-bottom:18px; }
.mod-head h1 { font-size:1.6rem; font-weight:700; color:var(--text); letter-spacing:-0.3px; }
.mod-head p { font-size:0.8rem; color:var(--text-muted); margin-top:3px; }
.tabs-pill { display:inline-flex; gap:6px; background:var(--pill-bg); padding:4px; border-radius:14px; margin-bottom:18px; border:1px solid var(--card-border); max-width:100%; overflow-x:auto; scrollbar-width:none; }
.tabs-pill::-webkit-scrollbar { display:none; }
.t-tab { padding:8px 15px; border-radius:10px; font-size:0.78rem; font-weight:700; text-decoration:none; color:var(--text-muted); white-space:nowrap; display:inline-flex; align-items:center; gap:6px; transition:0.18s; }
.t-tab.active { background:var(--lime-solid); color:var(--lime-ink); }
.s-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:22px; padding:24px; box-shadow:var(--card-shadow); width:100%; max-width:100%; overflow:hidden; }
.s-card-head { display:flex; align-items:center; gap:12px; padding-bottom:14px; margin-bottom:16px; border-bottom:1px solid var(--divider); }
.s-card-ico { width:38px; height:38px; border-radius:12px; background:rgba(184,248,59,0.14); color:var(--lime-solid); display:flex; align-items:center; justify-content:center; font-size:0.95rem; flex-shrink:0; }
.s-card-title { font-size:0.94rem; font-weight:800; color:var(--text); }
.s-card-sub { font-size:0.72rem; color:var(--text-muted); margin-top:2px; }
.s-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.s-actions-row { display:flex; gap:10px; flex-wrap:wrap; margin-top:6px; }
@media (max-width:768px) {
    .tabs-pill { display:flex; width:100%; }
    .t-tab { flex:1; justify-content:center; padding:8px 10px; font-size:0.74rem; }
    .s-card { padding:16px; border-radius:18px; }
    .s-grid-2 { grid-template-columns:1fr; gap:0; }
    .s-actions-row .btn-prim, .s-actions-row button { flex:1; justify-content:center; min-width:140px; }
}
.f-grp { display:flex; flex-direction:column; gap:6px; margin-bottom:14px; min-width:0; max-width:100%; }
.f-grp label { font-size:0.68rem; font-weight:800; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.3px; }
.f-inp { width:100%; max-width:100%; min-width:0; box-sizing:border-box; background:var(--input-bg); border:1px solid var(--input-border); border-radius:12px; padding:10px 14px; color:var(--text); font-size:0.84rem; font-family:inherit; outline:none; transition:border-color 0.18s; }
.f-inp:focus { border-color:var(--lime-solid); }
input[type="file"].f-inp { padding:8px 10px; font-size:0.76rem; }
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
@if(session('error_msg'))
    <div class="toast-msg" id="toastMsg" style="border-color:rgba(248,113,113,0.4);color:#fca5a5"><i class="fa-solid fa-circle-exclamation" style="color:#f87171"></i> {{ session('error_msg') }}</div>
@endif

<div class="tabs-pill">
    <a href="{{ route('settings.index', ['tab' => 'ai']) }}" class="t-tab {{ $activeTab === 'ai' ? 'active' : '' }}">AI Settings</a>
    <a href="{{ route('settings.index', ['tab' => 'internal']) }}" class="t-tab {{ $activeTab === 'internal' ? 'active' : '' }}">Internal Info</a>
    <a href="{{ route('settings.index', ['tab' => 'security']) }}" class="t-tab {{ $activeTab === 'security' ? 'active' : '' }}"><i class="fa-solid fa-shield-halved"></i> Keamanan</a>
</div>

@if($activeTab === 'ai')
@php
    $aiProviders = \App\Services\AiClientService::providers();
@endphp
<div class="s-card">
    <div class="s-card-head">
        <div class="s-card-ico"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
        <div>
            <div class="s-card-title">Konfigurasi AI &amp; Voice Intelligence</div>
            <div class="s-card-sub">Atur provider LLM, API key, &amp; transkripsi suara meeting.</div>
        </div>
    </div>
    <form method="POST" action="{{ route('settings.ai.save') }}" enctype="multipart/form-data">
        @csrf
        <div class="s-grid-2">
            <div class="f-grp"><label>AI Provider</label>
                <select name="ai_provider" id="aiProviderSelect" class="f-inp" onchange="onAiProviderChange(this.value)">
                    @foreach($aiProviders as $k => $meta)
                        <option value="{{ $k }}" data-model="{{ $meta['model'] }}" data-url="{{ $meta['url'] }}" @selected(($aiSettings['ai_provider'] ?? 'glm') === $k)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="f-grp"><label>Model AI</label><input type="text" name="ai_model" id="aiModelInput" class="f-inp" value="{{ $aiSettings['ai_model'] ?? 'glm-4-plus' }}" placeholder="glm-4-plus / deepseek-chat"></div>
        </div>
        <div class="f-grp">
            <label>AI API Key</label>
            <div style="position:relative;width:100%;">
                <input type="password" name="ai_api_key" id="aiApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['ai_api_key'] ?? '' }}" placeholder="Paste API Key di sini">
                <button type="button" onclick="toggleSecretField('aiApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
            </div>
        </div>
        <div class="f-grp"><label>Endpoint URL (Opsional / Custom)</label><input type="text" name="ai_base_url" id="aiBaseUrlInput" class="f-inp" value="{{ $aiSettings['ai_base_url'] ?? '' }}" placeholder="Kosongkan untuk default provider"></div>

        <div class="s-grid-2" style="margin:6px 0;padding-top:14px;border-top:1px solid var(--divider);">
            <div class="f-grp"><label>Voice Transcript (STT)</label>
                <select name="stt_provider" class="f-inp">
                    @foreach(['groq'=>'Groq Whisper / Auto OpenRouter','openai'=>'OpenAI Whisper'] as $k=>$v)
                        <option value="{{ $k }}" @selected(($aiSettings['stt_provider'] ?? 'groq') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="f-grp">
                <label>Whisper API Key (Opsional)</label>
                <div style="position:relative;width:100%;">
                    <input type="password" name="stt_api_key" id="sttApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['stt_api_key'] ?? '' }}" placeholder="Kosongkan jika pakai OpenRouter">
                    <button type="button" onclick="toggleSecretField('sttApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                </div>
            </div>
        </div>

        <div class="f-grp">
            <label>Serper.dev API Key (SEO Auto-Ranking Google)</label>
            <div style="position:relative;width:100%;">
                <input type="password" name="serper_api_key" id="serperApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['serper_api_key'] ?? '' }}" placeholder="Paste X-API-KEY dari serper.dev">
                <button type="button" onclick="toggleSecretField('serperApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
            </div>
        </div>

        <div class="s-grid-2">
            <div class="f-grp"><label>Nama AI</label><input type="text" name="ai_name" class="f-inp" value="{{ $aiSettings['ai_name'] ?? 'Asisten HVM' }}"></div>
            <div class="f-grp"><label>Icon AI (Opsional)</label><input type="file" name="ai_icon" class="f-inp" accept="image/*"></div>
        </div>
        <div class="f-grp"><label>Fokus / Persona AI</label><textarea name="ai_persona" class="f-inp" rows="2" placeholder="Fokus ekstrak data bisnis, karakter PIC, & peluang closing">{{ $aiSettings['ai_persona'] ?? '' }}</textarea></div>

        <div style="margin:18px 0 12px;padding-top:14px;border-top:1px solid var(--divider);">
            <div style="font-size:0.84rem;font-weight:800;color:var(--text);margin-bottom:4px;display:flex;align-items:center;gap:7px;">
                <i class="fa-solid fa-credit-card" style="color:var(--lime-solid);"></i> Midtrans Payment Link (Encrypted)
            </div>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:10px;">
                Webhook URL untuk Dashboard Midtrans: <code style="color:var(--lime-solid);">{{ url('/api/webhooks/midtrans') }}</code>
            </div>
            <div class="s-grid-2">
                <div class="f-grp">
                    <label>Environment Midtrans</label>
                    <select name="midtrans_is_production" id="mtEnvSelect" class="f-inp">
                        <option value="0" @selected(($aiSettings['midtrans_is_production'] ?? '0') !== '1')>Sandbox (Testing)</option>
                        <option value="1" @selected(($aiSettings['midtrans_is_production'] ?? '0') === '1')>Production (Live)</option>
                    </select>
                </div>
                <div class="f-grp">
                    <label>Finish Redirect URL</label>
                    <input type="text" name="midtrans_finish_url" class="f-inp" value="{{ $aiSettings['midtrans_finish_url'] ?? 'https://wa.me/6285179982373?text=Halo%20HVM%20Digital%2C%20pembayaran%20invoice%20saya%20sudah%20berhasil.' }}" placeholder="https://wa.me/6285179982373?text=...">
                </div>
            </div>
            <div class="s-grid-2">
                <div class="f-grp">
                    <label>Midtrans Server Key</label>
                    <div style="position:relative;width:100%;">
                        <input type="password" name="midtrans_server_key" id="mtServerKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['midtrans_server_key'] ?? '' }}" placeholder="SB-Mid-server-... / Mid-server-...">
                        <button type="button" onclick="toggleSecretField('mtServerKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="f-grp">
                    <label>Midtrans Client Key (Opsional)</label>
                    <div style="position:relative;width:100%;">
                        <input type="password" name="midtrans_client_key" id="mtClientKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['midtrans_client_key'] ?? '' }}" placeholder="SB-Mid-client-... / Mid-client-...">
                        <button type="button" onclick="toggleSecretField('mtClientKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
            </div>
            <div class="s-grid-2">
                <div class="f-grp">
                    <label>Biaya Admin / MDR (Ditanggung Pembayar)</label>
                    <select name="midtrans_admin_fee_type" class="f-inp">
                        <option value="none" @selected(($aiSettings['midtrans_admin_fee_type'] ?? 'none') === 'none')>Tidak Ada (Rp 0)</option>
                        <option value="flat" @selected(($aiSettings['midtrans_admin_fee_type'] ?? 'none') === 'flat')>Nominal Flat (Rp)</option>
                        <option value="percent" @selected(($aiSettings['midtrans_admin_fee_type'] ?? 'none') === 'percent')>Persentase (%)</option>
                    </select>
                </div>
                <div class="f-grp">
                    <label>Nilai Biaya Admin (Rp atau %)</label>
                    <input type="number" step="0.1" min="0" name="midtrans_admin_fee_value" class="f-inp" value="{{ $aiSettings['midtrans_admin_fee_value'] ?? '0' }}" placeholder="Contoh: 5000 atau 1.5">
                </div>
            </div>
        </div>

        <div style="margin:18px 0 12px;padding-top:14px;border-top:1px solid var(--divider);">
            <div style="font-size:0.84rem;font-weight:800;color:var(--text);margin-bottom:4px;display:flex;align-items:center;gap:7px;">
                <i class="fa-solid fa-envelope-circle-check" style="color:var(--lime-solid);"></i> SMTP Email Notifikasi Invoice Lunas (Encrypted)
            </div>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:10px;">
                Otomatis mengirim email bukti pembayaran &amp; status Invoice Lunas saat pembayaran berhasil.
            </div>
            <div class="s-grid-2">
                <div class="f-grp"><label>SMTP Host</label><input type="text" name="smtp_host" id="smtpHostInput" class="f-inp" value="{{ $aiSettings['smtp_host'] ?? '' }}" placeholder="smtp.hostinger.com"></div>
                <div class="f-grp"><label>SMTP Port</label><input type="number" name="smtp_port" id="smtpPortInput" class="f-inp" value="{{ $aiSettings['smtp_port'] ?? '587' }}" placeholder="587"></div>
            </div>
            <div class="s-grid-2">
                <div class="f-grp">
                    <label>Enkripsi</label>
                    <select name="smtp_encryption" id="smtpEncSelect" class="f-inp">
                        <option value="tls" @selected(($aiSettings['smtp_encryption'] ?? 'tls') === 'tls')>TLS (Port 587)</option>
                        <option value="ssl" @selected(($aiSettings['smtp_encryption'] ?? 'tls') === 'ssl')>SSL (Port 465)</option>
                        <option value="none" @selected(($aiSettings['smtp_encryption'] ?? 'tls') === 'none')>None</option>
                    </select>
                </div>
                <div class="f-grp"><label>SMTP Username</label><input type="text" name="smtp_username" id="smtpUserInput" class="f-inp" value="{{ $aiSettings['smtp_username'] ?? '' }}" placeholder="bisnis@hvmdigital.id"></div>
            </div>
            <div class="s-grid-2">
                <div class="f-grp">
                    <label>SMTP Password / App Password</label>
                    <div style="position:relative;width:100%;">
                        <input type="password" name="smtp_password" id="smtpPassInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['smtp_password'] ?? '' }}" placeholder="Password / App Password">
                        <button type="button" onclick="toggleSecretField('smtpPassInput', this)" aria-label="Show/Hide Password" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="f-grp"><label>From Email</label><input type="email" name="smtp_from_address" id="smtpFromAddrInput" class="f-inp" value="{{ $aiSettings['smtp_from_address'] ?? 'bisnis@hvmdigital.id' }}" placeholder="bisnis@hvmdigital.id"></div>
            </div>
            <div class="s-grid-2">
                <div class="f-grp"><label>From Name</label><input type="text" name="smtp_from_name" id="smtpFromNameInput" class="f-inp" value="{{ $aiSettings['smtp_from_name'] ?? 'HVM Digital' }}" placeholder="HVM Digital"></div>
                <div class="f-grp"><label>Admin CC Email (Opsional)</label><input type="email" name="smtp_admin_cc" id="smtpCcInput" class="f-inp" value="{{ $aiSettings['smtp_admin_cc'] ?? '' }}" placeholder="finance@hvmdigital.id"></div>
            </div>
            <div class="f-grp">
                <label>Email Tujuan Test SMTP (Bebas)</label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="email" id="smtpTestToInput" class="f-inp" style="flex:1;min-width:200px;" placeholder="Masukkan email tujuan untuk test kirim (misal: emailpribadi@gmail.com)">
                    <button type="button" id="btnTestSmtp" onclick="testSmtpConnection()" style="padding:10px 16px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-weight:700;font-size:0.78rem;cursor:pointer;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;">
                        <i class="fa-solid fa-paper-plane"></i> Test Kirim SMTP
                    </button>
                </div>
            </div>
        </div>

        <div style="margin:18px 0 12px;padding-top:14px;border-top:1px solid var(--divider);">
            <div style="font-size:0.84rem;font-weight:800;color:var(--text);margin-bottom:4px;display:flex;align-items:center;gap:7px;">
                <i class="fa-solid fa-microphone-lines" style="color:var(--lime-solid);"></i> Voice-to-MCP Gateway (Secret URL &amp; Guardrails)
            </div>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:10px;">
                Endpoint acak tersembunyi untuk Claude / Gemini MCP (JSON-RPC 2.0). Dilengkapi Fuzzy Match, Resi Konfirmasi, Batas Nominal Aman, Soft Delete, &amp; Audit Log.
            </div>
            <div class="s-grid-2">
                <div class="f-grp">
                    <label>Status MCP Gateway</label>
                    <select name="mcp_enabled" class="f-inp">
                        <option value="0" @selected(($aiSettings['mcp_enabled'] ?? '0') !== '1')>Nonaktif</option>
                        <option value="1" @selected(($aiSettings['mcp_enabled'] ?? '0') === '1')>Aktif (Terima Request MCP)</option>
                    </select>
                </div>
                <div class="f-grp">
                    <label>Batas Nominal Aman / Auto-Review (Rp)</label>
                    <input type="number" name="mcp_safe_amount_limit" class="f-inp" min="0" step="100000" value="{{ $aiSettings['mcp_safe_amount_limit'] ?? '5000000' }}" placeholder="5000000">
                </div>
            </div>
            <div class="f-grp">
                <label>Secret MCP Endpoint URL (Mustahil Ditebak)</label>
                @php $mcpUrl = url('/api/gw/' . ($mcpCreds['slug'] ?? '')); @endphp
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="text" id="mcpSecretUrlInput" class="f-inp" style="flex:1;min-width:220px;font-family:monospace;font-size:0.75rem;" value="{{ $mcpUrl }}" readonly>
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('mcpSecretUrlInput').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy URL',1500)" style="padding:10px 14px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-weight:700;font-size:0.76rem;cursor:pointer;">Copy URL</button>
                </div>
            </div>
            <div class="f-grp">
                <label>MCP Bearer Token (Authorization: Bearer ...)</label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <div style="position:relative;flex:1;min-width:220px;">
                        <input type="password" id="mcpTokenInput" class="f-inp" style="padding-right:42px;font-family:monospace;font-size:0.75rem;" value="{{ $mcpCreds['token'] ?? '' }}" readonly>
                        <button type="button" onclick="toggleSecretField('mcpTokenInput', this)" aria-label="Show/Hide Token" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.9rem;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('mcpTokenInput').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy Token',1500)" style="padding:10px 14px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-weight:700;font-size:0.76rem;cursor:pointer;">Copy Token</button>
                    <button type="submit" form="mcpRegenForm" onclick="return confirm('Regenerate Secret URL & Token MCP? URL/Token lama tidak akan berlaku lagi.')" style="padding:10px 14px;border-radius:12px;border:1px solid rgba(248,113,113,0.35);background:rgba(248,113,113,0.12);color:#f87171;font-weight:700;font-size:0.76rem;cursor:pointer;"><i class="fa-solid fa-rotate"></i> Regenerate</button>
                </div>
            </div>
        </div>

        <div id="aiTestResult" style="display:none;margin-bottom:12px;padding:10px 12px;border-radius:12px;font-size:0.78rem;font-weight:700;"></div>

        <div class="s-actions-row">
            <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button>
            <button type="button" id="btnTestAi" onclick="testAiConnection()" style="padding:11px 18px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-weight:700;font-size:0.8rem;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                <i class="fa-solid fa-plug-circle-check"></i> Test Koneksi AI
            </button>
            <button type="button" id="btnTestMidtrans" onclick="testMidtransConnection()" style="padding:11px 18px;border-radius:999px;border:1px solid var(--card-border);background:var(--pill-bg);color:var(--text);font-weight:700;font-size:0.8rem;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                <i class="fa-solid fa-credit-card"></i> Test Midtrans
            </button>
        </div>
    </form>
</div>
<form id="mcpRegenForm" method="POST" action="{{ route('settings.mcp.regenerate') }}" style="display:none;">@csrf</form>

@if((isset($mcpPendingPayments) && $mcpPendingPayments->count()) || (isset($mcpPendingSpendings) && $mcpPendingSpendings->count()))
<div class="s-card" style="margin-top:16px;">
    <div style="font-size:0.88rem;font-weight:800;color:var(--text);margin-bottom:10px;display:flex;align-items:center;gap:8px;">
        <i class="fa-solid fa-shield-halved" style="color:#fbbf24;"></i> Transaksi MCP Menunggu Persetujuan (&gt; Batas Aman)
    </div>
    <div style="display:flex;flex-direction:column;gap:8px;">
        @foreach($mcpPendingPayments as $pp)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);">
                <div style="font-size:0.78rem;">
                    <strong>[INCOME] {{ $pp->company_name }}</strong> &bull; Rp {{ number_format($pp->amount, 0, ',', '.') }}
                    <div style="font-size:0.7rem;color:var(--text-muted);">{{ $pp->payment_id }} &bull; {{ $pp->notes }}</div>
                </div>
                <div style="display:flex;gap:6px;">
                    <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'payment', 'id' => $pp->payment_id]) }}">@csrf<input type="hidden" name="decision" value="approve"><button type="submit" style="padding:6px 12px;border-radius:9px;border:none;background:#b8f83b;color:#111;font-weight:800;font-size:0.72rem;cursor:pointer;">Setujui</button></form>
                    <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'payment', 'id' => $pp->payment_id]) }}">@csrf<input type="hidden" name="decision" value="void"><button type="submit" style="padding:6px 12px;border-radius:9px;border:1px solid rgba(248,113,113,0.4);background:transparent;color:#f87171;font-weight:700;font-size:0.72rem;cursor:pointer;">Void</button></form>
                </div>
            </div>
        @endforeach
        @foreach($mcpPendingSpendings as $ps)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);">
                <div style="font-size:0.78rem;">
                    <strong>[EXPENSE] {{ $ps->vendor }}</strong> &bull; Rp {{ number_format($ps->amount, 0, ',', '.') }}
                    <div style="font-size:0.7rem;color:var(--text-muted);">EXP-{{ $ps->id }} &bull; {{ $ps->detail }}</div>
                </div>
                <div style="display:flex;gap:6px;">
                    <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'spending', 'id' => $ps->id]) }}">@csrf<input type="hidden" name="decision" value="approve"><button type="submit" style="padding:6px 12px;border-radius:9px;border:none;background:#b8f83b;color:#111;font-weight:800;font-size:0.72rem;cursor:pointer;">Setujui</button></form>
                    <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'spending', 'id' => $ps->id]) }}">@csrf<input type="hidden" name="decision" value="void"><button type="submit" style="padding:6px 12px;border-radius:9px;border:1px solid rgba(248,113,113,0.4);background:transparent;color:#f87171;font-weight:700;font-size:0.72rem;cursor:pointer;">Void</button></form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

@if(isset($mcpAuditLogs) && $mcpAuditLogs->count())
<div class="s-card" style="margin-top:16px;">
    <div style="font-size:0.88rem;font-weight:800;color:var(--text);margin-bottom:10px;display:flex;align-items:center;gap:8px;">
        <i class="fa-solid fa-clock-rotate-left" style="color:var(--lime-solid);"></i> Riwayat Audit MCP (20 Terakhir)
    </div>
    <div style="display:flex;flex-direction:column;gap:6px;">
        @foreach($mcpAuditLogs as $ml)
            <div style="padding:8px 10px;border-radius:10px;border:1px solid var(--card-border);background:var(--pill-bg);font-size:0.73rem;">
                <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    <strong>{{ $ml->tool_name }} <span style="opacity:0.65;">({{ $ml->status }})</span></strong>
                    <span style="color:var(--text-muted);">{{ $ml->created_at ? $ml->created_at->format('d M Y H:i') : '' }} &bull; {{ $ml->client_ip }}</span>
                </div>
                <div style="color:var(--text-muted);margin-top:2px;">{{ $ml->receipt_text }}</div>
            </div>
        @endforeach
    </div>
</div>
@endif
@elseif($activeTab === 'security')
<div class="s-card">
    <form method="POST" action="{{ route('settings.security.save') }}" id="securityForm" onsubmit="return validateSecurityForm()">
        @csrf
        <div class="f-grp">
            <label>Mode Kunci Aplikasi (Saat PWA Dibuka)</label>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:6px;">
                @foreach(['none' => ['Nonaktif', 'fa-lock-open'], 'pin' => ['PIN Angka', 'fa-hashtag'], 'pattern' => ['Pola 3x3', 'fa-braille']] as $val => [$lbl, $ico])
                    <label style="cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 8px;border-radius:14px;border:1px solid var(--border-subtle);background:var(--bg-elevated);text-align:center;font-size:0.78rem;font-weight:700;" class="sec-mode-opt" data-val="{{ $val }}">
                        <input type="radio" name="app_lock_type" value="{{ $val }}" @checked(($lockType ?? 'none') === $val) onchange="switchSecMode('{{ $val }}')" style="display:none;">
                        <i class="fa-solid {{ $ico }}" style="font-size:1.05rem;"></i>
                        <span>{{ $lbl }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <input type="hidden" name="app_lock_secret" id="appLockSecret" value="">

        <div id="secPinBox" style="display:none;margin-top:16px;">
            <div class="f-grp">
                <label>PIN Baru (4 - 6 Angka)</label>
                <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="6" id="secPinInput" class="f-inp" placeholder="Masukkan 4-6 digit angka" autocomplete="new-password">
            </div>
            <div class="f-grp">
                <label>Ulangi PIN</label>
                <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="6" id="secPinConfirm" class="f-inp" placeholder="Konfirmasi PIN" autocomplete="new-password">
            </div>
        </div>

        <div id="secPatternBox" style="display:none;margin-top:16px;">
            <label style="display:block;font-size:0.76rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-bottom:8px;">Gambar Pola Baru (Minimal 4 Titik)</label>
            <div style="display:flex;flex-direction:column;align-items:center;gap:10px;padding:14px;border-radius:18px;background:var(--bg-elevated);border:1px solid var(--border-subtle);">
                <div id="setupPatternPad" style="position:relative;width:228px;height:228px;touch-action:none;user-select:none;">
                    <svg id="setupPatternSvg" viewBox="0 0 228 228" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;"></svg>
                    <div class="pat-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;width:100%;height:100%;padding:16px;">
                        @for($i = 1; $i <= 9; $i++)
                            <div class="pat-dot" data-node="{{ $i }}" style="width:44px;height:44px;border-radius:50%;border:2px solid var(--border-strong);background:var(--bg-card);display:flex;align-items:center;justify-content:center;margin:auto;transition:all 0.15s;">
                                <span style="width:12px;height:12px;border-radius:50%;background:var(--text-dim);transition:all 0.15s;"></span>
                            </div>
                        @endfor
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;font-size:0.75rem;color:var(--text-muted);">
                    <span id="setupPatternInfo">Geser jari untuk menggambar pola</span>
                    <button type="button" onclick="resetSetupPattern()" style="background:transparent;border:1px solid var(--border-subtle);color:var(--text-main);border-radius:999px;padding:4px 10px;font-size:0.72rem;font-weight:700;cursor:pointer;">Reset</button>
                </div>
            </div>
        </div>

        <div style="margin-top:16px;padding:10px 12px;border-radius:12px;background:rgba(184,248,59,0.08);border:1px solid rgba(184,248,59,0.22);font-size:0.76rem;color:var(--text-muted);line-height:1.5;">
            <i class="fa-solid fa-shield-halved" style="color:#b8f83b;"></i>
            <strong>Anti-Bobol Aktif:</strong> Verifikasi dilakukan di server dengan enkripsi hash &amp; limit 5x percobaan (jeda otomatis 30 detik s/d 15 menit jika salah terus).
        </div>

        <div style="margin-top:12px;padding:12px;border-radius:14px;background:var(--bg-elevated);border:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div>
                <div style="font-size:0.82rem;font-weight:700;color:var(--text-main);"><i class="fa-solid fa-bell" style="color:#b8f83b;"></i> Push Notification</div>
                <div id="pushPermStatus" style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">Notif saat ada client, prospek, income, atau expense baru.</div>
            </div>
            <button type="button" onclick="window.hvmRequestPush && window.hvmRequestPush(true)" style="padding:8px 14px;border-radius:999px;border:1px solid var(--border-subtle);background:var(--bg-card);color:var(--text-main);font-size:0.74rem;font-weight:700;cursor:pointer;">Aktifkan Notif</button>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;">
            <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Keamanan</button>
            @if(($lockType ?? 'none') !== 'none')
                <button type="button" onclick="if(window.hvmEngageLock) window.hvmEngageLock();" style="padding:10px 16px;border-radius:12px;border:1px solid var(--border-subtle);background:var(--bg-elevated);color:var(--text-main);font-weight:700;font-size:0.82rem;cursor:pointer;">
                    <i class="fa-solid fa-lock"></i> Uji Kunci Layar
                </button>
            @endif
        </div>
    </form>
</div>

@if(session('role') === 'super_admin' && session('team_id'))
<div class="s-card" style="margin-top:14px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
        <div>
            <div style="font-size:0.92rem;font-weight:800;color:var(--text);"><i class="fa-solid fa-mobile-screen-button" style="color:var(--lime-solid);"></i> 2FA Authenticator (TOTP)</div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Lapisan wajib kode 6 digit Google / Microsoft Authenticator saat Super Admin login.</div>
        </div>
        @if(!empty($totpEnabled))
            <span style="padding:4px 10px;border-radius:999px;background:rgba(184,248,59,0.16);color:var(--lime-solid);font-size:0.7rem;font-weight:800;">AKTIF</span>
        @else
            <span style="padding:4px 10px;border-radius:999px;background:var(--pill-bg);color:var(--text-muted);font-size:0.7rem;font-weight:700;">NONAKTIF</span>
        @endif
    </div>

    @if(!empty($totpEnabled))
        <form method="POST" action="{{ route('settings.2fa.disable') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            @csrf
            <input type="text" name="code" class="f-inp" inputmode="numeric" maxlength="6" placeholder="Kode 6 digit" style="max-width:160px;" required>
            <button type="submit" style="padding:10px 16px;border-radius:999px;border:1px solid rgba(248,113,113,0.4);background:rgba(248,113,113,0.12);color:#f87171;font-weight:700;font-size:0.78rem;cursor:pointer;">Nonaktifkan 2FA</button>
        </form>
    @elseif(!empty($totpPendingSecret))
        <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;padding:12px;border-radius:14px;background:var(--pill-bg);border:1px solid var(--card-border);">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($totpUri) }}" alt="QR 2FA" style="width:140px;height:140px;border-radius:12px;background:#fff;padding:6px;">
            <div style="flex:1;min-width:200px;">
                <div style="font-size:0.76rem;color:var(--text-muted);margin-bottom:6px;">Scan QR di aplikasi Authenticator, atau masukkan kunci manual:</div>
                <div style="font-family:monospace;font-size:0.86rem;font-weight:800;color:var(--lime-solid);background:var(--card-bg);padding:6px 10px;border-radius:8px;display:inline-block;margin-bottom:10px;">{{ $totpPendingSecret }}</div>
                <form method="POST" action="{{ route('settings.2fa.confirm') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
                    @csrf
                    <input type="text" name="code" class="f-inp" inputmode="numeric" maxlength="6" placeholder="Masukkan 6 digit OTP" style="max-width:175px;" required>
                    <button type="submit" class="btn-prim" style="padding:9px 18px;">Konfirmasi &amp; Aktifkan</button>
                </form>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('settings.2fa.setup') }}">
            @csrf
            <button type="submit" class="btn-prim" style="padding:9px 18px;"><i class="fa-solid fa-qrcode"></i> Setup 2FA Authenticator</button>
        </form>
    @endif
</div>
@endif

<div class="s-card" style="margin-top:14px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
        <div>
            <div style="font-size:0.92rem;font-weight:800;color:var(--text);"><i class="fa-solid fa-radar" style="color:var(--lime-solid);"></i> Audit Log Keamanan (20 Terbaru)</div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Deteksi percobaan login gagal berulang, token revoked, &amp; percobaan bypass URL (403).</div>
        </div>
    </div>
    @if(empty($securityLogs) || count($securityLogs) === 0)
        <div style="padding:14px;border-radius:12px;background:var(--pill-bg);font-size:0.78rem;color:var(--text-muted);text-align:center;">Belum ada insiden keamanan tercatat.</div>
    @else
        <div style="display:flex;flex-direction:column;gap:8px;max-height:320px;overflow-y:auto;">
            @foreach($securityLogs as $slog)
                <div style="padding:10px 12px;border-radius:12px;background:var(--pill-bg);border:1px solid var(--card-border);display:flex;justify-content:space-between;align-items:flex-start;gap:10px;font-size:0.76rem;">
                    <div style="min-width:0;">
                        <div style="font-weight:800;color:var(--text);">
                            <span style="padding:2px 7px;border-radius:999px;font-size:0.65rem;background:rgba(248,113,113,0.18);color:#f87171;margin-right:6px;">{{ strtoupper($slog->event_type) }}</span>
                            {{ $slog->actor_name ?: 'Unknown' }}
                        </div>
                        <div style="color:var(--text-muted);margin-top:3px;word-break:break-all;">{{ $slog->details }} ({{ $slog->target_url ?: '-' }})</div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;font-size:0.68rem;color:var(--text-muted);">
                        <div>{{ $slog->ip_address ?: '-' }}</div>
                        <div>{{ $slog->created_at ? date('d M H:i', strtotime($slog->created_at)) : '' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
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
<script>
setTimeout(() => { const t = document.getElementById('toastMsg'); if(t) t.remove(); }, 3500);

function toggleSecretField(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    const ic = btn.querySelector('i');
    if (ic) {
        ic.classList.toggle('fa-eye', !isHidden);
        ic.classList.toggle('fa-eye-slash', isHidden);
    }
}

function onAiProviderChange(val) {
    const sel = document.getElementById('aiProviderSelect');
    const opt = sel ? sel.options[sel.selectedIndex] : null;
    const modelInp = document.getElementById('aiModelInput');
    const urlInp = document.getElementById('aiBaseUrlInput');
    if (opt && modelInp) {
        modelInp.placeholder = opt.dataset.model || 'Model ID';
        modelInp.value = opt.dataset.model || '';
    }
    if (opt && urlInp) {
        urlInp.placeholder = opt.dataset.url || 'Custom OpenAI-Compatible Endpoint URL';
    }
}

async function testAiConnection() {
    const btn = document.getElementById('btnTestAi');
    const resBox = document.getElementById('aiTestResult');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menguji...';
    resBox.style.display = 'none';
    try {
        const res = await fetch(@json(route('settings.ai.test')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                ai_provider: document.getElementById('aiProviderSelect').value,
                ai_model: document.getElementById('aiModelInput').value,
                ai_api_key: document.getElementById('aiApiKeyInput').value,
                ai_base_url: document.getElementById('aiBaseUrlInput').value
            })
        });
        const d = await res.json();
        resBox.style.display = 'block';
        if (res.ok && d.ok) {
            resBox.style.background = 'rgba(184,248,59,0.14)';
            resBox.style.border = '1px solid rgba(184,248,59,0.35)';
            resBox.style.color = '#b8f83b';
            resBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + d.message;
        } else {
            resBox.style.background = 'rgba(248,113,113,0.14)';
            resBox.style.border = '1px solid rgba(248,113,113,0.35)';
            resBox.style.color = '#f87171';
            resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> ' + (d.message || 'Gagal terhubung');
        }
    } catch (e) {
        resBox.style.display = 'block';
        resBox.style.background = 'rgba(248,113,113,0.14)';
        resBox.style.border = '1px solid rgba(248,113,113,0.35)';
        resBox.style.color = '#f87171';
        resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Koneksi ke server gagal.';
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-plug-circle-check"></i> Test Koneksi AI';
    }
}

async function testMidtransConnection() {
    const btn = document.getElementById('btnTestMidtrans');
    const resBox = document.getElementById('aiTestResult');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menguji Midtrans...';
    resBox.style.display = 'none';
    try {
        const res = await fetch('{{ route("settings.midtrans.test") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                midtrans_server_key: document.getElementById('mtServerKeyInput')?.value || '',
                midtrans_is_production: document.getElementById('mtEnvSelect')?.value || '0'
            })
        });
        const d = await res.json();
        resBox.style.display = 'block';
        if (res.ok && d.ok) {
            resBox.style.background = 'rgba(184,248,59,0.14)';
            resBox.style.border = '1px solid rgba(184,248,59,0.35)';
            resBox.style.color = '#b8f83b';
            resBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + d.message;
        } else {
            resBox.style.background = 'rgba(248,113,113,0.14)';
            resBox.style.border = '1px solid rgba(248,113,113,0.35)';
            resBox.style.color = '#f87171';
            resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> ' + (d.message || 'Gagal terhubung ke Midtrans');
        }
    } catch (e) {
        resBox.style.display = 'block';
        resBox.style.background = 'rgba(248,113,113,0.14)';
        resBox.style.border = '1px solid rgba(248,113,113,0.35)';
        resBox.style.color = '#f87171';
        resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Koneksi ke server gagal.';
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-credit-card"></i> Test Midtrans';
    }
}

async function testSmtpConnection() {
    const btn = document.getElementById('btnTestSmtp');
    const resBox = document.getElementById('aiTestResult');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim Test SMTP...';
    resBox.style.display = 'none';
    try {
        const res = await fetch('{{ route("settings.smtp.test") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                smtp_host: document.getElementById('smtpHostInput')?.value || '',
                smtp_port: document.getElementById('smtpPortInput')?.value || '587',
                smtp_encryption: document.getElementById('smtpEncSelect')?.value || 'tls',
                smtp_username: document.getElementById('smtpUserInput')?.value || '',
                smtp_password: document.getElementById('smtpPassInput')?.value || '',
                smtp_from_address: document.getElementById('smtpFromAddrInput')?.value || '',
                smtp_from_name: document.getElementById('smtpFromNameInput')?.value || '',
                smtp_admin_cc: document.getElementById('smtpCcInput')?.value || '',
                test_to: document.getElementById('smtpTestToInput')?.value || ''
            })
        });
        const d = await res.json();
        resBox.style.display = 'block';
        if (res.ok && d.ok) {
            resBox.style.background = 'rgba(184,248,59,0.14)';
            resBox.style.border = '1px solid rgba(184,248,59,0.35)';
            resBox.style.color = '#b8f83b';
            resBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + d.message;
        } else {
            resBox.style.background = 'rgba(248,113,113,0.14)';
            resBox.style.border = '1px solid rgba(248,113,113,0.35)';
            resBox.style.color = '#f87171';
            resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> ' + (d.message || 'Gagal terhubung ke SMTP');
        }
    } catch (e) {
        resBox.style.display = 'block';
        resBox.style.background = 'rgba(248,113,113,0.14)';
        resBox.style.border = '1px solid rgba(248,113,113,0.35)';
        resBox.style.color = '#f87171';
        resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Koneksi ke server gagal.';
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Test Kirim SMTP';
    }
}

function switchSecMode(mode) {
    document.querySelectorAll('.sec-mode-opt').forEach(el => {
        const active = el.dataset.val === mode;
        el.style.borderColor = active ? '#b8f83b' : 'var(--border-subtle)';
        el.style.background = active ? 'rgba(184,248,59,0.12)' : 'var(--bg-elevated)';
        el.style.color = active ? 'var(--text-main)' : 'var(--text-muted)';
    });
    const pinBox = document.getElementById('secPinBox');
    const patBox = document.getElementById('secPatternBox');
    if (pinBox) pinBox.style.display = mode === 'pin' ? 'block' : 'none';
    if (patBox) patBox.style.display = mode === 'pattern' ? 'block' : 'none';
}

let setupPatternNodes = [];
function resetSetupPattern() {
    setupPatternNodes = [];
    const svg = document.getElementById('setupPatternSvg');
    if (svg) svg.innerHTML = '';
    document.querySelectorAll('#setupPatternPad .pat-dot').forEach(d => {
        d.style.borderColor = 'var(--border-strong)';
        d.style.background = 'var(--bg-card)';
        d.querySelector('span').style.background = 'var(--text-dim)';
        d.querySelector('span').style.transform = 'scale(1)';
    });
    const info = document.getElementById('setupPatternInfo');
    if (info) info.textContent = 'Geser jari untuk menggambar pola';
}

(function initSetupPattern() {
    const pad = document.getElementById('setupPatternPad');
    if (!pad) return;
    switchSecMode(@json($lockType ?? 'none'));
    let drawing = false;
    const svg = document.getElementById('setupPatternSvg');

    function centerOf(dot) {
        const pr = pad.getBoundingClientRect();
        const dr = dot.getBoundingClientRect();
        return { x: dr.left - pr.left + dr.width / 2, y: dr.top - pr.top + dr.height / 2 };
    }
    function renderLines(pointerPos) {
        if (!svg) return;
        let pts = setupPatternNodes.map(n => {
            const d = pad.querySelector('.pat-dot[data-node="' + n + '"]');
            const c = centerOf(d);
            return c.x + ',' + c.y;
        });
        if (drawing && pointerPos && pts.length) {
            const pr = pad.getBoundingClientRect();
            pts.push((pointerPos.x - pr.left) + ',' + (pointerPos.y - pr.top));
        }
        svg.innerHTML = pts.length > 1
            ? `<polyline points="${pts.join(' ')}" fill="none" stroke="#b8f83b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />`
            : '';
    }
    function hitNode(x, y) {
        pad.querySelectorAll('.pat-dot').forEach(d => {
            const r = d.getBoundingClientRect();
            const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
            if (Math.hypot(x - cx, y - cy) <= 26) {
                const n = d.dataset.node;
                if (!setupPatternNodes.includes(n)) {
                    setupPatternNodes.push(n);
                    d.style.borderColor = '#b8f83b';
                    d.style.background = 'rgba(184,248,59,0.16)';
                    d.querySelector('span').style.background = '#b8f83b';
                    d.querySelector('span').style.transform = 'scale(1.35)';
                }
            }
        });
    }

    pad.addEventListener('pointerdown', e => {
        e.preventDefault();
        resetSetupPattern();
        drawing = true;
        pad.setPointerCapture(e.pointerId);
        hitNode(e.clientX, e.clientY);
        renderLines({ x: e.clientX, y: e.clientY });
    });
    pad.addEventListener('pointermove', e => {
        if (!drawing) return;
        hitNode(e.clientX, e.clientY);
        renderLines({ x: e.clientX, y: e.clientY });
    });
    function finish() {
        if (!drawing) return;
        drawing = false;
        renderLines(null);
        const info = document.getElementById('setupPatternInfo');
        if (info) {
            info.textContent = setupPatternNodes.length >= 4
                ? 'Pola siap disimpan (' + setupPatternNodes.length + ' titik)'
                : 'Minimal 4 titik! Ulangi pola.';
        }
    }
    pad.addEventListener('pointerup', finish);
    pad.addEventListener('pointercancel', finish);
})();

function validateSecurityForm() {
    const checked = document.querySelector('input[name="app_lock_type"]:checked');
    const mode = checked ? checked.value : 'none';
    const hidden = document.getElementById('appLockSecret');
    if (mode === 'none') {
        hidden.value = '';
        return true;
    }
    if (mode === 'pin') {
        const p1 = (document.getElementById('secPinInput').value || '').trim();
        const p2 = (document.getElementById('secPinConfirm').value || '').trim();
        if (!/^\d{4,6}$/.test(p1)) {
            alert('PIN harus terdiri dari 4 sampai 6 angka.');
            return false;
        }
        if (p1 !== p2) {
            alert('Konfirmasi PIN tidak sama.');
            return false;
        }
        hidden.value = p1;
        return true;
    }
    if (mode === 'pattern') {
        if (setupPatternNodes.length < 4) {
            alert('Pola harus menghubungkan minimal 4 titik.');
            return false;
        }
        hidden.value = setupPatternNodes.join('-');
        return true;
    }
    return true;
}
</script>
@endpush
