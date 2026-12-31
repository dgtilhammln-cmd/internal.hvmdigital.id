@extends('layouts.app')

@section('title', 'Settings | HVM Digital')

@push('styles')
<style>
.stg-shell { width: 100%; max-width: 100%; min-width: 0; }
.stg-top {
    display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
    margin-bottom: 14px;
}
.stg-top h1 { font-size: 1.65rem; font-weight: 800; color: var(--text); letter-spacing: -0.4px; margin: 0; }
.stg-top p { font-size: 0.8rem; color: var(--text-muted); margin: 3px 0 0; }

/* Horizontal Underline Tabs (SaaS / Reference Style + HVM Lime) */
.stg-tabs {
    display: flex; align-items: center; gap: 6px;
    border-bottom: 1px solid var(--divider);
    margin-bottom: 20px; overflow-x: auto; scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}
.stg-tabs::-webkit-scrollbar { display: none; }
.stg-tab {
    padding: 11px 14px; font-size: 0.8rem; font-weight: 700; text-decoration: none;
    color: var(--text-muted); white-space: nowrap; display: inline-flex; align-items: center; gap: 7px;
    border-bottom: 2px solid transparent; margin-bottom: -1px; transition: color 0.16s, border-color 0.16s;
}
.stg-tab:hover { color: var(--text); }
.stg-tab.active { color: var(--lime-solid); border-bottom-color: var(--lime-solid); }
html[data-theme="light"] .stg-tab.active { color: #0f172a; border-bottom-color: #84cc16; }

/* Main Card & Section Blocks */
.s-card {
    background: var(--card-bg); border: 1px solid var(--card-border);
    border-radius: 20px; padding: 24px; box-shadow: var(--card-shadow);
    width: 100%; max-width: 100%; overflow: hidden;
}
.stg-sec { padding: 18px 0; border-bottom: 1px solid var(--divider); }
.stg-sec:first-child { padding-top: 0; }
.stg-sec:last-child { padding-bottom: 0; border-bottom: none; }
.stg-sec-title { font-size: 0.96rem; font-weight: 800; color: var(--text); margin: 0; }
.stg-sec-sub { font-size: 0.76rem; color: var(--text-muted); margin: 3px 0 14px; }

/* Clean 2-Col Setting Rows (Label Left, Control Right on Desktop) */
.stg-row {
    display: grid; grid-template-columns: minmax(190px, 0.42fr) minmax(0, 0.58fr);
    gap: 14px; align-items: center; padding: 10px 0;
}
.stg-row-lbl { font-size: 0.82rem; font-weight: 700; color: var(--text); }
.stg-row-hint { font-size: 0.72rem; color: var(--text-muted); margin-top: 2px; line-height: 1.4; }

.f-grp { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; min-width: 0; max-width: 100%; }
.f-grp label { font-size: 0.68rem; font-weight: 800; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.35px; }
.f-inp {
    width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box;
    background: var(--input-bg); border: 1px solid var(--input-border);
    border-radius: 12px; padding: 10px 14px; color: var(--text);
    font-size: 0.84rem; font-family: inherit; outline: none; transition: border-color 0.18s;
}
.f-inp:focus { border-color: var(--lime-solid); }
input[type="file"].f-inp { padding: 8px 10px; font-size: 0.76rem; }

/* Interactive Toggle Switch */
.hvm-switch { position: relative; display: inline-flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; }
.hvm-switch input { position: absolute; opacity: 0; width: 0; height: 0; }
.hvm-switch-track {
    width: 44px; height: 24px; border-radius: 999px; background: var(--pill-bg);
    border: 1px solid var(--card-border); position: relative; transition: 0.2s ease; flex-shrink: 0;
}
.hvm-switch-track::after {
    content: ''; position: absolute; top: 2px; left: 2px; width: 18px; height: 18px;
    border-radius: 50%; background: var(--text-muted); transition: transform 0.2s ease, background 0.2s ease;
}
.hvm-switch input:checked + .hvm-switch-track { background: var(--lime-solid); border-color: transparent; }
.hvm-switch input:checked + .hvm-switch-track::after { transform: translateX(20px); background: var(--lime-ink, #0f172a); }
.hvm-switch-lbl { font-size: 0.8rem; font-weight: 700; color: var(--text); }

.btn-prim {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    background: var(--lime-solid); color: var(--lime-ink); border: none;
    border-radius: 999px; padding: 10px 20px; font-size: 0.82rem; font-weight: 800;
    cursor: pointer; font-family: inherit; white-space: nowrap;
}
.btn-sec {
    display: inline-flex; align-items: center; justify-content: center; gap: 7px;
    background: var(--pill-bg); color: var(--text); border: 1px solid var(--card-border);
    border-radius: 999px; padding: 10px 16px; font-size: 0.78rem; font-weight: 700;
    cursor: pointer; font-family: inherit; white-space: nowrap;
}
.btn-sec:hover { border-color: var(--lime-solid); }
.s-actions-row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; }
.toast-msg {
    position: fixed; top: 20px; right: 20px; z-index: 100001; background: #17181e; color: #fff;
    padding: 12px 18px; border-radius: 14px; font-size: 0.82rem; font-weight: 700;
    display: flex; align-items: center; gap: 8px; box-shadow: 0 12px 30px rgba(0,0,0,0.35);
}

@media (max-width: 768px) {
    .stg-top h1 { font-size: 1.38rem; }
    .s-card { padding: 16px; border-radius: 18px; }
    .stg-row { grid-template-columns: 1fr; gap: 8px; padding: 10px 0; }
    .s-actions-row .btn-prim, .s-actions-row .btn-sec { flex: 1; min-width: 140px; }
}
</style>
@endpush

@section('content')
@php
    $formIdMap = [
        'ai'       => 'formAiSettings',
        'meta'     => 'formMetaSettings',
        'payment'  => 'formPaymentSettings',
        'smtp'     => 'formSmtpSettings',
        'mcp'      => 'formMcpSettings',
        'internal' => 'formInternalSettings',
        'security' => 'securityForm',
    ];
    $activeFormId = $formIdMap[$activeTab] ?? 'formAiSettings';
@endphp

<div class="stg-shell">
    <div class="stg-top">
        <div>
            <h1>Settings</h1>
            <p>Kelola integrasi AI, Meta &amp; Sosmed, Payment Link, SMTP, Voice MCP, profil internal, dan keamanan akun.</p>
        </div>
        <button type="submit" form="{{ $activeFormId }}" class="btn-prim">
            <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan
        </button>
    </div>

    @if(session('popup'))
        <div class="toast-msg" id="toastMsg"><i class="fa-solid fa-circle-check" style="color:#b8f83b"></i> {{ session('popup') }}</div>
    @endif
    @if(session('error_msg'))
        <div class="toast-msg" id="toastMsg" style="border:1px solid rgba(248,113,113,0.4);color:#fca5a5"><i class="fa-solid fa-circle-exclamation" style="color:#f87171"></i> {{ session('error_msg') }}</div>
    @endif

    <nav class="stg-tabs" aria-label="Settings Tabs">
        <a href="{{ route('settings.index', ['tab' => 'ai']) }}" class="stg-tab {{ $activeTab === 'ai' ? 'active' : '' }}">
            <i class="fa-solid fa-wand-magic-sparkles"></i> AI &amp; SERP
        </a>
        <a href="{{ route('settings.index', ['tab' => 'meta']) }}" class="stg-tab {{ $activeTab === 'meta' ? 'active' : '' }}">
            <i class="fa-solid fa-share-nodes"></i> Meta &amp; Sosmed
        </a>
        <a href="{{ route('settings.index', ['tab' => 'payment']) }}" class="stg-tab {{ $activeTab === 'payment' ? 'active' : '' }}">
            <i class="fa-solid fa-credit-card"></i> Payment Link
        </a>
        <a href="{{ route('settings.index', ['tab' => 'smtp']) }}" class="stg-tab {{ $activeTab === 'smtp' ? 'active' : '' }}">
            <i class="fa-solid fa-envelope-circle-check"></i> SMTP Email
        </a>
        <a href="{{ route('settings.index', ['tab' => 'mcp']) }}" class="stg-tab {{ $activeTab === 'mcp' ? 'active' : '' }}">
            <i class="fa-solid fa-microphone-lines"></i> Voice MCP
        </a>
        <a href="{{ route('settings.index', ['tab' => 'internal']) }}" class="stg-tab {{ $activeTab === 'internal' ? 'active' : '' }}">
            <i class="fa-solid fa-building"></i> Internal Info
        </a>
        <a href="{{ route('settings.index', ['tab' => 'security']) }}" class="stg-tab {{ $activeTab === 'security' ? 'active' : '' }}">
            <i class="fa-solid fa-shield-halved"></i> Keamanan
        </a>
    </nav>

    {{-- TAB 1: AI & SERP --}}
    @if($activeTab === 'ai')
    @php $aiProviders = \App\Services\AiClientService::providers(); @endphp
    <div class="s-card">
        <form id="formAiSettings" method="POST" action="{{ route('settings.ai.save') }}" enctype="multipart/form-data">
            @csrf
            <div class="stg-sec">
                <h2 class="stg-sec-title">AI Provider &amp; Model</h2>
                <p class="stg-sec-sub">Konfigurasi LLM utama untuk AI Notulen dan asisten internal.</p>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Provider AI</div></div>
                    <div>
                        <select name="ai_provider" id="aiProviderSelect" class="f-inp" onchange="onAiProviderChange(this.value)">
                            @foreach($aiProviders as $pKey => $pMeta)
                                <option value="{{ $pKey }}" data-model="{{ $pMeta['model'] ?? '' }}" data-url="{{ $pMeta['url'] ?? '' }}" @selected(($aiSettings['ai_provider'] ?? 'glm') === $pKey)>
                                    {{ $pMeta['label'] ?? strtoupper($pKey) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">AI API Key</div></div>
                    <div style="position:relative;">
                        <input type="password" name="ai_api_key" id="aiApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['ai_api_key'] ?? '' }}" placeholder="Paste API Key">
                        <button type="button" onclick="toggleSecretField('aiApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Model ID</div></div>
                    <div><input type="text" name="ai_model" id="aiModelInput" class="f-inp" value="{{ $aiSettings['ai_model'] ?? 'glm-4-plus' }}" placeholder="glm-4-plus"></div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Base URL Override</div><div class="stg-row-hint">Opsional untuk endpoint OpenAI-compatible</div></div>
                    <div><input type="text" name="ai_base_url" id="aiBaseUrlInput" class="f-inp" value="{{ $aiSettings['ai_base_url'] ?? '' }}" placeholder="https://open.bigmodel.cn/api/paas/v4/chat/completions"></div>
                </div>
            </div>

            <div class="stg-sec">
                <h2 class="stg-sec-title">Voice Transcription &amp; SEO SERP</h2>
                <p class="stg-sec-sub">Speech-to-text notulen dan API pengecekan ranking Google otomatis.</p>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Speech-to-Text</div></div>
                    <div>
                        <select name="stt_provider" class="f-inp">
                            @foreach(['groq' => 'Groq Whisper (Gratis / Cepat)', 'openai' => 'OpenAI Whisper', 'openrouter' => 'OpenRouter Audio'] as $sVal => $sLbl)
                                <option value="{{ $sVal }}" @selected(($aiSettings['stt_provider'] ?? 'groq') === $sVal)>{{ $sLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Whisper API Key</div></div>
                    <div style="position:relative;">
                        <input type="password" name="stt_api_key" id="sttApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['stt_api_key'] ?? '' }}" placeholder="Kosongkan jika pakai OpenRouter">
                        <button type="button" onclick="toggleSecretField('sttApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Serper.dev API Key</div><div class="stg-row-hint">SEO Tracker ranking Google</div></div>
                    <div style="position:relative;">
                        <input type="password" name="serper_api_key" id="serperApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['serper_api_key'] ?? '' }}" placeholder="Paste X-API-KEY dari serper.dev">
                        <button type="button" onclick="toggleSecretField('serperApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
            </div>

            <div class="stg-sec">
                <h2 class="stg-sec-title">Identitas Asisten</h2>
                <p class="stg-sec-sub">Nama, ikon, dan fokus persona asisten AI.</p>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Nama &amp; Icon AI</div></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <input type="text" name="ai_name" class="f-inp" value="{{ $aiSettings['ai_name'] ?? 'Asisten HVM' }}">
                        <input type="file" name="ai_icon" class="f-inp" accept="image/*">
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Fokus / Persona</div></div>
                    <div><textarea name="ai_persona" class="f-inp" rows="2" placeholder="Fokus ekstrak data bisnis, karakter PIC, &amp; peluang closing">{{ $aiSettings['ai_persona'] ?? '' }}</textarea></div>
                </div>
            </div>

            <div id="aiTestResult" style="display:none;margin-top:14px;padding:10px 14px;border-radius:12px;font-size:0.78rem;font-weight:700;"></div>
            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan AI &amp; SERP</button>
                <button type="button" id="btnTestAi" onclick="testAiConnection()" class="btn-sec"><i class="fa-solid fa-plug-circle-check"></i> Test Koneksi AI</button>
            </div>
        </form>
    </div>

    {{-- TAB 2: META & SOSMED --}}
    @elseif($activeTab === 'meta')
    <div class="s-card">
        <form id="formMetaSettings" method="POST" action="{{ route('settings.meta.save') }}">
            @csrf
            <div class="stg-sec">
                <h2 class="stg-sec-title">Meta Graph API &amp; Sosmed Tracking</h2>
                <p class="stg-sec-sub">Integrasi resmi untuk tarik otomatis Views, Reach, Likes, Comments, Shares &amp; Saves dari Instagram, Facebook, dan YouTube.</p>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Meta Graph API Access Token</div><div class="stg-row-hint">Resmi (Gratis) — auto-fetch metrik Instagram &amp; Facebook Page</div></div>
                    <div style="position:relative;">
                        <input type="password" name="meta_access_token" id="metaAccessTokenInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['meta_access_token'] ?? '' }}" placeholder="EAA... (System User / Graph API Token dari Meta for Developers)">
                        <button type="button" onclick="toggleSecretField('metaAccessTokenInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Instagram Session Cookie</div><div class="stg-row-hint">Opsional — cookie <code>sessionid</code> fallback untuk auto-fetch IG Reels/Post</div></div>
                    <div style="position:relative;">
                        <input type="password" name="instagram_session_id" id="igSessionIdInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['instagram_session_id'] ?? '' }}" placeholder="Opsional: cookie sessionid IG">
                        <button type="button" onclick="toggleSecretField('igSessionIdInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">YouTube Data API v3 Key</div><div class="stg-row-hint">Opsional — auto-fetch Views, Likes &amp; Comments Shorts/Video</div></div>
                    <div style="position:relative;">
                        <input type="password" name="youtube_api_key" id="youtubeApiKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['youtube_api_key'] ?? '' }}" placeholder="AIza... (kosongkan untuk fallback publik gratis)">
                        <button type="button" onclick="toggleSecretField('youtubeApiKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
            </div>

            <div class="stg-sec">
                <h2 class="stg-sec-title">Meta WhatsApp Cloud API (Auto-Reminder Invoice)</h2>
                <p class="stg-sec-sub">Kirim pengingat tagihan H-3, Hari-H, dan Overdue otomatis setiap pukul 09:00 WIB ke WhatsApp client.</p>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">WA Phone Number ID</div><div class="stg-row-hint">Dari Meta Developer &rarr; WhatsApp &rarr; API Setup</div></div>
                    <input type="text" name="wa_phone_number_id" class="f-inp" value="{{ $aiSettings['wa_phone_number_id'] ?? '' }}" placeholder="Contoh: 123456789012345">
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">WA Cloud API Access Token</div><div class="stg-row-hint">Kosongkan jika memakai System User Token yang sama dengan Meta Graph API di atas</div></div>
                    <div style="position:relative;">
                        <input type="password" name="wa_access_token" id="waAccessTokenInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['wa_access_token'] ?? '' }}" placeholder="EAA... (System User Token dengan izin whatsapp_business_messaging)">
                        <button type="button" onclick="toggleSecretField('waAccessTokenInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Nama Template &amp; Jadwal Harian</div><div class="stg-row-hint">Template Utility harus disetujui di WhatsApp Manager (6 variabel: client, no, layanan, nominal, jatuh tempo, link)</div></div>
                    <div style="display:grid;grid-template-columns:1fr auto;gap:10px;">
                        <input type="text" name="wa_reminder_template" class="f-inp" value="{{ $aiSettings['wa_reminder_template'] ?? 'invoice_reminder_hvm' }}" placeholder="invoice_reminder_hvm">
                        <select name="wa_auto_reminder_enabled" class="f-inp" style="min-width:170px;">
                            <option value="0" @selected(($aiSettings['wa_auto_reminder_enabled'] ?? '0') !== '1')>Auto-Reminder: Nonaktif</option>
                            <option value="1" @selected(($aiSettings['wa_auto_reminder_enabled'] ?? '0') === '1')>Auto-Reminder: Aktif (09:00)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Meta &amp; Sosmed</button>
            </div>
        </form>
    </div>

    {{-- TAB 3: PAYMENT LINK --}}
    @elseif($activeTab === 'payment')
    <div class="s-card">
        <form id="formPaymentSettings" method="POST" action="{{ route('settings.payment.save') }}">
            @csrf
            <div class="stg-sec">
                <h2 class="stg-sec-title">Payment Link Gateway (Encrypted)</h2>
                <p class="stg-sec-sub">Webhook URL untuk dashboard gateway: <code style="color:var(--lime-solid);">{{ url('/api/webhooks/midtrans') }}</code></p>

                <div class="stg-row">
                    <div>
                        <div class="stg-row-lbl">Mode Live (Production)</div>
                        <div class="stg-row-hint">Matikan untuk mode Sandbox (Testing), aktifkan untuk transaksi Live.</div>
                    </div>
                    <div>
                        <label class="hvm-switch">
                            <input type="checkbox" id="mtEnvToggle" name="midtrans_is_production" value="1" @checked(($aiSettings['midtrans_is_production'] ?? '0') === '1') onchange="document.getElementById('mtEnvBadge').textContent = this.checked ? 'Production (Live)' : 'Sandbox (Testing)'">
                            <span class="hvm-switch-track"></span>
                            <span class="hvm-switch-lbl" id="mtEnvBadge">{{ ($aiSettings['midtrans_is_production'] ?? '0') === '1' ? 'Production (Live)' : 'Sandbox (Testing)' }}</span>
                        </label>
                    </div>
                </div>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Server Key</div><div class="stg-row-hint">Disimpan terenkripsi di database</div></div>
                    <div style="position:relative;">
                        <input type="password" name="midtrans_server_key" id="mtServerKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['midtrans_server_key'] ?? '' }}" placeholder="SB-Mid-server-... / Mid-server-...">
                        <button type="button" onclick="toggleSecretField('mtServerKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Client Key (Opsional)</div></div>
                    <div style="position:relative;">
                        <input type="password" name="midtrans_client_key" id="mtClientKeyInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['midtrans_client_key'] ?? '' }}" placeholder="SB-Mid-client-... / Mid-client-...">
                        <button type="button" onclick="toggleSecretField('mtClientKeyInput', this)" aria-label="Show/Hide Key" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>

                <div class="stg-row">
                    <div>
                        <div class="stg-row-lbl">Mode Redirect Selesai Bayar</div>
                        <div class="stg-row-hint">Otomatis kirim detail nominal, metode, &amp; waktu bayar ke WhatsApp Admin.</div>
                    </div>
                    <div>
                        <select name="midtrans_finish_mode" class="f-inp" onchange="document.getElementById('mtCustomUrlRow').style.display = this.value === 'custom' ? '' : 'none'">
                            <option value="dynamic_wa" @selected(($aiSettings['midtrans_finish_mode'] ?? 'dynamic_wa') === 'dynamic_wa')>Otomatis ke WA Admin (Nominal, Metode &amp; Waktu)</option>
                            <option value="custom" @selected(($aiSettings['midtrans_finish_mode'] ?? 'dynamic_wa') === 'custom')>Custom URL Manual</option>
                        </select>
                    </div>
                </div>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">No. WhatsApp Admin Konfirmasi</div><div class="stg-row-hint">Format 628... (tujuan pesan konfirmasi klien)</div></div>
                    <div><input type="text" name="midtrans_wa_number" class="f-inp" value="{{ $aiSettings['midtrans_wa_number'] ?? '6285179982373' }}" placeholder="6285179982373"></div>
                </div>

                <div class="stg-row">
                    <div>
                        <div class="stg-row-lbl">Template Pesan WA Konfirmasi</div>
                        <div class="stg-row-hint">Variabel: <code>{inv_no}</code>, <code>{client}</code>, <code>{nominal}</code>, <code>{layanan}</code>, <code>{metode}</code>, <code>{waktu}</code></div>
                    </div>
                    <div>
                        <textarea name="midtrans_wa_template" class="f-inp" rows="4" placeholder="Halo HVM Digital, saya sudah menyelesaikan pembayaran...">{{ $aiSettings['midtrans_wa_template'] ?? "Halo HVM Digital, saya sudah menyelesaikan pembayaran:\n- Invoice: {inv_no}\n- Klien: {client}\n- Nominal: {nominal}\n- Metode: {metode}\n- Waktu: {waktu}\nMohon konfirmasinya. Terima kasih." }}</textarea>
                    </div>
                </div>

                <div class="stg-row" id="mtCustomUrlRow" style="{{ ($aiSettings['midtrans_finish_mode'] ?? 'dynamic_wa') === 'custom' ? '' : 'display:none;' }}">
                    <div><div class="stg-row-lbl">Custom Finish Redirect URL</div><div class="stg-row-hint">Mendukung placeholder <code>{inv_no}</code>, <code>{client}</code>, <code>{nominal}</code></div></div>
                    <div><input type="text" name="midtrans_finish_url" class="f-inp" value="{{ $aiSettings['midtrans_finish_url'] ?? 'https://wa.me/6285179982373' }}" placeholder="https://wa.me/6285179982373"></div>
                </div>
            </div>

            <div class="stg-sec">
                <h2 class="stg-sec-title">Biaya Admin / MDR Pembayar</h2>
                <p class="stg-sec-sub">Opsional: tambahkan biaya layanan otomatis ke tagihan Payment Link agar ditanggung pembayar.</p>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Skema Biaya Admin</div></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <select name="midtrans_admin_fee_type" class="f-inp">
                            <option value="none" @selected(($aiSettings['midtrans_admin_fee_type'] ?? 'none') === 'none')>Tidak Ada (Rp 0)</option>
                            <option value="flat" @selected(($aiSettings['midtrans_admin_fee_type'] ?? 'none') === 'flat')>Nominal Flat (Rp)</option>
                            <option value="percent" @selected(($aiSettings['midtrans_admin_fee_type'] ?? 'none') === 'percent')>Persentase (%)</option>
                        </select>
                        <input type="number" step="0.1" min="0" name="midtrans_admin_fee_value" class="f-inp" value="{{ $aiSettings['midtrans_admin_fee_value'] ?? '0' }}" placeholder="Contoh: 5000 atau 1.5">
                    </div>
                </div>
            </div>

            <div id="aiTestResult" style="display:none;margin-top:14px;padding:10px 14px;border-radius:12px;font-size:0.78rem;font-weight:700;"></div>
            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Payment Link</button>
                <button type="button" id="btnTestMidtrans" onclick="testMidtransConnection()" class="btn-sec"><i class="fa-solid fa-credit-card"></i> Test Koneksi Payment</button>
            </div>
        </form>
    </div>

    {{-- TAB 3: SMTP EMAIL --}}
    @elseif($activeTab === 'smtp')
    <div class="s-card">
        <form id="formSmtpSettings" method="POST" action="{{ route('settings.smtp.save') }}">
            @csrf
            <div class="stg-sec">
                <h2 class="stg-sec-title">SMTP Email Server (Encrypted)</h2>
                <p class="stg-sec-sub">Otomatis mengirim email konfirmasi &amp; lampiran PDF Invoice Lunas saat pembayaran berhasil.</p>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">SMTP Host &amp; Port</div></div>
                    <div style="display:grid;grid-template-columns:2fr 1fr;gap:10px;">
                        <input type="text" name="smtp_host" id="smtpHostInput" class="f-inp" value="{{ $aiSettings['smtp_host'] ?? '' }}" placeholder="smtp.hostinger.com">
                        <input type="number" name="smtp_port" id="smtpPortInput" class="f-inp" value="{{ $aiSettings['smtp_port'] ?? '587' }}" placeholder="587">
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Enkripsi</div></div>
                    <div>
                        <select name="smtp_encryption" id="smtpEncSelect" class="f-inp">
                            <option value="tls" @selected(($aiSettings['smtp_encryption'] ?? 'tls') === 'tls')>TLS / STARTTLS (Port 587)</option>
                            <option value="ssl" @selected(($aiSettings['smtp_encryption'] ?? 'tls') === 'ssl')>SSL (Port 465)</option>
                            <option value="none" @selected(($aiSettings['smtp_encryption'] ?? 'tls') === 'none')>None</option>
                        </select>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">SMTP Username</div></div>
                    <div><input type="text" name="smtp_username" id="smtpUserInput" class="f-inp" value="{{ $aiSettings['smtp_username'] ?? '' }}" placeholder="bisnis@hvmdigital.id"></div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">SMTP Password</div></div>
                    <div style="position:relative;">
                        <input type="password" name="smtp_password" id="smtpPassInput" class="f-inp" style="padding-right:42px;" value="{{ $aiSettings['smtp_password'] ?? '' }}" placeholder="Password mailbox">
                        <button type="button" onclick="toggleSecretField('smtpPassInput', this)" aria-label="Show/Hide Password" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">From Email &amp; Name</div></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <input type="email" name="smtp_from_address" id="smtpFromAddrInput" class="f-inp" value="{{ $aiSettings['smtp_from_address'] ?? 'bisnis@hvmdigital.id' }}" placeholder="bisnis@hvmdigital.id">
                        <input type="text" name="smtp_from_name" id="smtpFromNameInput" class="f-inp" value="{{ $aiSettings['smtp_from_name'] ?? 'HVM Digital' }}" placeholder="HVM Digital">
                    </div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Admin CC (Opsional)</div><div class="stg-row-hint">Salinan email pelunasan untuk tim finance</div></div>
                    <div><input type="email" name="smtp_admin_cc" id="smtpCcInput" class="f-inp" value="{{ $aiSettings['smtp_admin_cc'] ?? '' }}" placeholder="finance@hvmdigital.id"></div>
                </div>
            </div>

            <div class="stg-sec">
                <h2 class="stg-sec-title">Uji Pengiriman Template Email</h2>
                <p class="stg-sec-sub">Kirim contoh email Invoice Lunas (data dummy + lampiran PDF) ke email tujuan bebas.</p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <input type="email" id="smtpTestToInput" class="f-inp" style="flex:1;min-width:220px;" placeholder="Masukkan email tujuan test (misal: email@gmail.com)">
                    <button type="button" id="btnTestSmtp" onclick="testSmtpConnection()" class="btn-sec"><i class="fa-solid fa-paper-plane"></i> Test Kirim SMTP</button>
                </div>
            </div>

            <div id="aiTestResult" style="display:none;margin-top:14px;padding:10px 14px;border-radius:12px;font-size:0.78rem;font-weight:700;"></div>
            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan SMTP</button>
            </div>
        </form>
    </div>

    {{-- TAB 4: VOICE MCP --}}
    @elseif($activeTab === 'mcp')
    <div class="s-card">
        <form id="formMcpSettings" method="POST" action="{{ route('settings.mcp.save') }}">
            @csrf
            <div class="stg-sec">
                <h2 class="stg-sec-title">Voice-to-MCP Gateway (Super Admin Only)</h2>
                <p class="stg-sec-sub">Endpoint acak tersembunyi + OAuth 2.0 PKCE ke Login Page, khusus untuk role Super Admin.</p>

                <div class="stg-row">
                    <div>
                        <div class="stg-row-lbl">Aktifkan MCP Gateway</div>
                        <div class="stg-row-hint">Izinkan Claude / Gemini terhubung lewat Voice-to-MCP.</div>
                    </div>
                    <div>
                        <label class="hvm-switch">
                            <input type="checkbox" name="mcp_enabled" value="1" @checked(($aiSettings['mcp_enabled'] ?? '0') === '1') onchange="document.getElementById('mcpStatusLbl').textContent = this.checked ? 'Aktif' : 'Nonaktif'">
                            <span class="hvm-switch-track"></span>
                            <span class="hvm-switch-lbl" id="mcpStatusLbl">{{ ($aiSettings['mcp_enabled'] ?? '0') === '1' ? 'Aktif' : 'Nonaktif' }}</span>
                        </label>
                    </div>
                </div>

                <div class="stg-row">
                    <div>
                        <div class="stg-row-lbl">Batas Nominal Aman (Rp)</div>
                        <div class="stg-row-hint">Transaksi di atas angka ini otomatis berstatus <code>draft_pending_review</code>.</div>
                    </div>
                    <div><input type="number" name="mcp_safe_amount_limit" class="f-inp" min="0" step="100000" value="{{ $aiSettings['mcp_safe_amount_limit'] ?? '5000000' }}"></div>
                </div>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Secret MCP Endpoint URL</div><div class="stg-row-hint">URL acak 48 karakter (mustahil ditebak)</div></div>
                    @php $mcpUrl = url('/api/gw/' . ($mcpCreds['slug'] ?? '')); @endphp
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <input type="text" id="mcpSecretUrlInput" class="f-inp" style="flex:1;min-width:190px;font-family:monospace;font-size:0.75rem;" value="{{ $mcpUrl }}" readonly>
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('mcpSecretUrlInput').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy URL',1500)" class="btn-sec" style="border-radius:12px;">Copy URL</button>
                    </div>
                </div>

                <div class="stg-row">
                    <div><div class="stg-row-lbl">Bearer Token (Cadangan)</div><div class="stg-row-hint">Opsional jika client tidak memakai OAuth login</div></div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <div style="position:relative;flex:1;min-width:180px;">
                            <input type="password" id="mcpTokenInput" class="f-inp" style="padding-right:42px;font-family:monospace;font-size:0.75rem;" value="{{ $mcpCreds['token'] ?? '' }}" readonly>
                            <button type="button" onclick="toggleSecretField('mcpTokenInput', this)" aria-label="Show/Hide Token" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;"><i class="fa-regular fa-eye"></i></button>
                        </div>
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('mcpTokenInput').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy Token',1500)" class="btn-sec" style="border-radius:12px;">Copy Token</button>
                        <button type="submit" form="mcpRegenForm" onclick="return confirm('Regenerate Secret URL & Token MCP? URL/Token lama tidak berlaku lagi.')" class="btn-sec" style="border-radius:12px;border-color:rgba(248,113,113,0.4);color:#f87171;"><i class="fa-solid fa-rotate"></i> Regenerate</button>
                    </div>
                </div>
            </div>

            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan MCP</button>
            </div>
        </form>
    </div>
    <form id="mcpRegenForm" method="POST" action="{{ route('settings.mcp.regenerate') }}" style="display:none;">@csrf</form>

    @if(isset($mcpActiveTokens) && count($mcpActiveTokens))
    <div class="s-card" style="margin-top:16px;">
        <h2 class="stg-sec-title" style="margin-bottom:10px;"><i class="fa-solid fa-link" style="color:var(--lime-solid);margin-right:6px;"></i>Koneksi OAuth MCP Aktif</h2>
        <div style="display:flex;flex-direction:column;gap:8px;">
            @foreach($mcpActiveTokens as $mt)
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);">
                    <div style="font-size:0.78rem;">
                        <strong>{{ $mt->team_name }}</strong> <span style="opacity:0.65;">({{ $mt->client_name ?: 'MCP Client' }})</span>
                        <div style="font-size:0.7rem;color:var(--text-muted);">
                            Terakhir dipakai: {{ $mt->last_used_at ? date('d M Y H:i', strtotime($mt->last_used_at)) : 'Baru terhubung' }}
                            &bull; Berlaku s/d {{ date('d M Y', strtotime($mt->expires_at)) }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('settings.mcp.revoke', $mt->id) }}" onsubmit="return confirm('Cabut akses MCP untuk perangkat ini?')">
                        @csrf
                        <button type="submit" class="btn-sec" style="padding:6px 14px;font-size:0.72rem;border-color:rgba(248,113,113,0.4);color:#f87171;">Cabut Akses</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if((isset($mcpPendingPayments) && $mcpPendingPayments->count()) || (isset($mcpPendingSpendings) && $mcpPendingSpendings->count()))
    <div class="s-card" style="margin-top:16px;">
        <h2 class="stg-sec-title" style="margin-bottom:10px;"><i class="fa-solid fa-shield-halved" style="color:#fbbf24;margin-right:6px;"></i>Menunggu Persetujuan (&gt; Batas Aman)</h2>
        <div style="display:flex;flex-direction:column;gap:8px;">
            @foreach($mcpPendingPayments as $pp)
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:12px;border:1px solid var(--card-border);background:var(--pill-bg);">
                    <div style="font-size:0.78rem;">
                        <strong>[INCOME] {{ $pp->company_name }}</strong> &bull; Rp {{ number_format($pp->amount, 0, ',', '.') }}
                        <div style="font-size:0.7rem;color:var(--text-muted);">{{ $pp->payment_id }} &bull; {{ $pp->notes }}</div>
                    </div>
                    <div style="display:flex;gap:6px;">
                        <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'payment', 'id' => $pp->payment_id]) }}">@csrf<input type="hidden" name="decision" value="approve"><button type="submit" class="btn-prim" style="padding:6px 14px;font-size:0.72rem;">Setujui</button></form>
                        <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'payment', 'id' => $pp->payment_id]) }}">@csrf<input type="hidden" name="decision" value="void"><button type="submit" class="btn-sec" style="padding:6px 14px;font-size:0.72rem;color:#f87171;">Void</button></form>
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
                        <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'spending', 'id' => $ps->id]) }}">@csrf<input type="hidden" name="decision" value="approve"><button type="submit" class="btn-prim" style="padding:6px 14px;font-size:0.72rem;">Setujui</button></form>
                        <form method="POST" action="{{ route('settings.mcp.review', ['type' => 'spending', 'id' => $ps->id]) }}">@csrf<input type="hidden" name="decision" value="void"><button type="submit" class="btn-sec" style="padding:6px 14px;font-size:0.72rem;color:#f87171;">Void</button></form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if(isset($mcpAuditLogs) && $mcpAuditLogs->count())
    <div class="s-card" style="margin-top:16px;">
        <h2 class="stg-sec-title" style="margin-bottom:10px;"><i class="fa-solid fa-clock-rotate-left" style="color:var(--lime-solid);margin-right:6px;"></i>Riwayat Audit MCP (20 Terbaru)</h2>
        <div style="display:flex;flex-direction:column;gap:6px;max-height:300px;overflow-y:auto;">
            @foreach($mcpAuditLogs as $ml)
                <div style="padding:9px 12px;border-radius:11px;border:1px solid var(--card-border);background:var(--pill-bg);font-size:0.74rem;">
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

    {{-- TAB 5: INTERNAL INFO --}}
    @elseif($activeTab === 'internal')
    <div class="s-card">
        <form id="formInternalSettings" method="POST" action="{{ route('settings.internal.save') }}">
            @csrf
            <div class="stg-sec">
                <h2 class="stg-sec-title">Profil Perusahaan Internal</h2>
                <p class="stg-sec-sub">Informasi legal &amp; catatan internal HVM Digital.</p>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Nama Perusahaan</div></div>
                    <div><input type="text" name="internal[company_name]" class="f-inp" value="{{ $internalSettings['company_name'] ?? 'PT HVM Orbit Studios' }}"></div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">NPWP Perusahaan</div></div>
                    <div><input type="text" name="internal[company_npwp]" class="f-inp" value="{{ $internalSettings['company_npwp'] ?? '' }}"></div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Alamat Kantor</div></div>
                    <div><textarea name="internal[company_address]" class="f-inp" rows="2">{{ $internalSettings['company_address'] ?? '' }}</textarea></div>
                </div>
                <div class="stg-row">
                    <div><div class="stg-row-lbl">Catatan Internal</div></div>
                    <div><textarea name="internal[internal_notes]" class="f-inp" rows="3">{{ $internalSettings['internal_notes'] ?? '' }}</textarea></div>
                </div>
            </div>
            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Data Internal</button>
            </div>
        </form>
    </div>

    {{-- TAB 6: KEAMANAN --}}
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
                <button type="button" onclick="window.hvmRequestPush && window.hvmRequestPush(true)" class="btn-sec" style="padding:8px 14px;font-size:0.74rem;">Aktifkan Notif</button>
            </div>

            <div class="s-actions-row">
                <button type="submit" class="btn-prim"><i class="fa-solid fa-floppy-disk"></i> Simpan Keamanan</button>
                @if(($lockType ?? 'none') !== 'none')
                    <button type="button" onclick="if(window.hvmEngageLock) window.hvmEngageLock();" class="btn-sec">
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
                <div style="font-size:0.92rem;font-weight:800;color:var(--text);"><i class="fa-solid fa-fingerprint" style="color:var(--lime-solid);"></i> Passkey / Biometrik (Face ID &amp; Sidik Jari)</div>
                <div style="font-size:0.72rem;color:var(--text-muted);">Login cepat anti-phishing menggunakan biometrik lokal perangkat Anda (tanpa menyimpan data sidik jari di server).</div>
            </div>
            <button type="button" class="btn-sec" onclick="registerNewPasskey()"><i class="fa-solid fa-plus"></i> Daftarkan Perangkat Ini</button>
        </div>
        <div id="passkeyListBox" style="display:flex;flex-direction:column;gap:7px;font-size:0.76rem;color:var(--text-muted);">Memuat perangkat terdaftar...</div>
    </div>

    <div class="s-card" style="margin-top:14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div>
                <div style="font-size:0.92rem;font-weight:800;color:var(--text);"><i class="fa-solid fa-shield-halved" style="color:var(--lime-solid);"></i> Login Alert &amp; Sesi Aktif</div>
                <div style="font-size:0.72rem;color:var(--text-muted);">Email peringatan otomatis terkirim saat ada login dari IP/perangkat baru. Klik tombol untuk mengeluarkan seluruh perangkat lain.</div>
            </div>
            <button type="button" class="btn-sec" style="border-color:rgba(248,113,113,0.4);color:#f87171;" onclick="revokeOtherSessions()"><i class="fa-solid fa-right-from-bracket"></i> Logout Semua Perangkat Lain</button>
        </div>
    </div>
    <script>
    (function(){
        const pkCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        function b64uToBuf(s) {
            s = s.replace(/-/g, '+').replace(/_/g, '/');
            while (s.length % 4) s += '=';
            const bin = atob(s), arr = new Uint8Array(bin.length);
            for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
            return arr.buffer;
        }
        function bufToB64u(buf) {
            let bin = '', bytes = new Uint8Array(buf);
            for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }
        window.loadPasskeys = async function() {
            const box = document.getElementById('passkeyListBox');
            if (!box) return;
            try {
                const r = await fetch('{{ route('passkey.list') }}');
                const js = await r.json();
                if (!js.ok || !js.passkeys.length) { box.innerHTML = 'Belum ada perangkat biometrik terdaftar.'; return; }
                box.innerHTML = js.passkeys.map(p => `
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;border-radius:11px;border:1px solid var(--card-border);background:var(--pill-bg);">
                        <div><strong style="color:var(--text);">${String(p.device_name||'Perangkat').replace(/</g,'&lt;')}</strong> <span style="opacity:.7;">• Terakhir: ${p.last_used_at || 'belum dipakai'}</span></div>
                        <button type="button" onclick="delPasskey(${p.id})" style="background:none;border:none;color:#f87171;cursor:pointer;font-size:0.74rem;font-weight:600;">Hapus</button>
                    </div>`).join('');
            } catch (_) { box.textContent = 'Gagal memuat perangkat.'; }
        };
        window.registerNewPasskey = async function() {
            if (!window.PublicKeyCredential) return alert('Browser ini belum mendukung Passkey / Biometrik.');
            try {
                const r1 = await fetch('{{ route('passkey.register.options') }}', { method:'POST', headers:{'Accept':'application/json','X-CSRF-TOKEN':pkCsrf} });
                const j1 = await r1.json();
                if (!r1.ok || !j1.ok) return alert(j1.message || 'Gagal memulai pendaftaran.');
                const opts = j1.options;
                opts.challenge = b64uToBuf(opts.challenge);
                opts.user.id = b64uToBuf(opts.user.id);
                opts.excludeCredentials = (opts.excludeCredentials || []).map(c => ({ ...c, id: b64uToBuf(c.id) }));
                const cred = await navigator.credentials.create({ publicKey: opts });
                if (!cred || !cred.response.getPublicKey) return alert('Perangkat/browser belum mendukung ekspor public key SPKI.');
                const spki = cred.response.getPublicKey();
                const device_name = prompt('Beri nama perangkat ini (misal: iPhone Ilham / Laptop Kantor):', '') || '';
                const r2 = await fetch('{{ route('passkey.register.verify') }}', {
                    method:'POST',
                    headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':pkCsrf},
                    body: JSON.stringify({
                        credentialId: bufToB64u(cred.rawId),
                        clientDataJSON: bufToB64u(cred.response.clientDataJSON),
                        publicKeySpki: bufToB64u(spki),
                        device_name
                    })
                });
                const j2 = await r2.json();
                alert(j2.message || (j2.ok ? 'Passkey terdaftar!' : 'Gagal mendaftarkan passkey.'));
                if (j2.ok) window.loadPasskeys();
            } catch (e) {
                alert('Pendaftaran biometrik dibatalkan atau tidak didukung di perangkat ini.');
            }
        };
        window.delPasskey = async function(id) {
            if (!confirm('Hapus perangkat biometrik ini?')) return;
            await fetch('/dashboard/security/passkeys/' + id, { method:'DELETE', headers:{'X-CSRF-TOKEN':pkCsrf} });
            window.loadPasskeys();
        };
        window.revokeOtherSessions = async function() {
            if (!confirm('Keluarkan seluruh sesi aktif di semua perangkat lain sekarang?')) return;
            const r = await fetch('{{ route('security.sessions.revoke_all') }}', { method:'POST', headers:{'Accept':'application/json','X-CSRF-TOKEN':pkCsrf} });
            const js = await r.json();
            alert(js.message || 'Selesai.');
        };
        window.loadPasskeys();
    })();
    </script>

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
                <button type="submit" class="btn-sec" style="border-color:rgba(248,113,113,0.4);color:#f87171;">Nonaktifkan 2FA</button>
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
        <div style="margin-bottom:10px;">
            <div style="font-size:0.92rem;font-weight:800;color:var(--text);"><i class="fa-solid fa-radar" style="color:var(--lime-solid);"></i> Audit Log Keamanan (20 Terbaru)</div>
            <div style="font-size:0.72rem;color:var(--text-muted);">Deteksi percobaan login gagal berulang, token revoked, &amp; percobaan bypass URL (403).</div>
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
    @endif
</div>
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

function showTestBanner(ok, msg) {
    const resBox = document.getElementById('aiTestResult');
    if (!resBox) return;
    resBox.style.display = 'block';
    if (ok) {
        resBox.style.background = 'rgba(184,248,59,0.14)';
        resBox.style.border = '1px solid rgba(184,248,59,0.35)';
        resBox.style.color = '#b8f83b';
        resBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + msg;
    } else {
        resBox.style.background = 'rgba(248,113,113,0.14)';
        resBox.style.border = '1px solid rgba(248,113,113,0.35)';
        resBox.style.color = '#f87171';
        resBox.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> ' + msg;
    }
}

async function testAiConnection() {
    const btn = document.getElementById('btnTestAi');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menguji...';
    try {
        const res = await fetch(@json(route('settings.ai.test')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                ai_provider: document.getElementById('aiProviderSelect')?.value || '',
                ai_api_key: document.getElementById('aiApiKeyInput')?.value || '',
                ai_model: document.getElementById('aiModelInput')?.value || '',
                ai_base_url: document.getElementById('aiBaseUrlInput')?.value || ''
            })
        });
        const d = await res.json();
        showTestBanner(res.ok && d.ok, d.message || 'Gagal terhubung');
    } catch (e) {
        showTestBanner(false, 'Koneksi ke server gagal.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-plug-circle-check"></i> Test Koneksi AI';
    }
}

async function testMidtransConnection() {
    const btn = document.getElementById('btnTestMidtrans');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menguji...';
    try {
        const res = await fetch('{{ route("settings.midtrans.test") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                midtrans_server_key: document.getElementById('mtServerKeyInput')?.value || '',
                midtrans_is_production: document.getElementById('mtEnvToggle')?.checked ? '1' : '0'
            })
        });
        const d = await res.json();
        showTestBanner(res.ok && d.ok, d.message || 'Gagal terhubung');
    } catch (e) {
        showTestBanner(false, 'Koneksi ke server gagal.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-credit-card"></i> Test Koneksi Payment';
    }
}

async function testSmtpConnection() {
    const btn = document.getElementById('btnTestSmtp');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengirim...';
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
        showTestBanner(res.ok && d.ok, d.message || 'Gagal terhubung ke SMTP');
    } catch (e) {
        showTestBanner(false, 'Koneksi ke server gagal.');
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
