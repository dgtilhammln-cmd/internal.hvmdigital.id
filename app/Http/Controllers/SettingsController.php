<?php

namespace App\Http\Controllers;

use App\Models\McpAuditLog;
use App\Models\Payment;
use App\Models\Spending;
use App\Services\AiClientService;
use App\Services\InvoiceMailService;
use App\Services\McpToolExecutor;
use App\Services\MidtransPaymentLinkService;
use App\Support\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->query('tab') === 'legal') {
            return redirect()->route('cloud.index');
        }

        $activeTab = in_array($request->query('tab'), ['ai', 'meta', 'payment', 'smtp', 'mcp', 'internal', 'security'], true) ? $request->query('tab') : 'ai';

        $mcpCreds = app(McpToolExecutor::class)->ensureCredentials();
        $aiSettings = DB::table('ai_settings')->pluck('setting_value', 'setting_key')->toArray();
        foreach (['midtrans_server_key', 'midtrans_client_key', 'smtp_password', 'mcp_bearer_token'] as $encKey) {
            if (!empty($aiSettings[$encKey])) {
                try {
                    $aiSettings[$encKey] = Crypt::decryptString($aiSettings[$encKey]);
                } catch (\Throwable $e) {
                }
            }
        }
        $internalSettings = DB::table('internal_settings')->pluck('setting_value', 'setting_key')->toArray();

        $lockType = 'none';
        $totpEnabled = false;
        $teamId = $request->session()->get('team_id');
        $teamEmail = $request->session()->get('admin', 'admin');
        if ($teamId) {
            $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash', 'totp_enabled', 'email']);
            if ($team && !empty($team->app_lock_hash) && in_array($team->app_lock_type, ['pin', 'pattern'], true)) {
                $lockType = $team->app_lock_type;
            }
            $totpEnabled = (bool) ($team->totp_enabled ?? false);
            if (!empty($team->email)) {
                $teamEmail = $team->email;
            }
        }

        $totpPendingSecret = $request->session()->get('totp_setup_secret');
        $totpUri = $totpPendingSecret ? TotpService::getOtpAuthUri('HVM Digital', $teamEmail, $totpPendingSecret) : null;

        $securityLogs = [];
        if ($activeTab === 'security' && \Illuminate\Support\Facades\Schema::hasTable('security_logs')) {
            $securityLogs = DB::table('security_logs')->orderByDesc('id')->limit(20)->get();
        }

        $mcpPendingPayments = [];
        $mcpPendingSpendings = [];
        $mcpAuditLogs = [];
        $mcpActiveTokens = [];
        if ($activeTab === 'mcp' && \Illuminate\Support\Facades\Schema::hasTable('mcp_audit_logs')) {
            $mcpPendingPayments = Payment::where('approval_status', 'draft_pending_review')->orderByDesc('payment_date')->limit(15)->get();
            $mcpPendingSpendings = Spending::where('approval_status', 'draft_pending_review')->orderByDesc('spending_date')->limit(15)->get();
            $mcpAuditLogs = McpAuditLog::orderByDesc('id')->limit(20)->get();
            if (\Illuminate\Support\Facades\Schema::hasTable('mcp_oauth_tokens')) {
                $teamNames = DB::table('teams')->pluck('name', 'team_id')->toArray();
                $mcpActiveTokens = DB::table('mcp_oauth_tokens')
                    ->whereNull('revoked_at')
                    ->where('expires_at', '>', now())
                    ->orderByDesc('id')
                    ->get()
                    ->map(function ($t) use ($teamNames) {
                        $t->team_name = $teamNames[$t->team_id] ?? $t->team_id;
                        return $t;
                    });
            }
        }

        return view('settings.index', compact(
            'activeTab', 'aiSettings', 'internalSettings', 'lockType', 'securityLogs',
            'totpEnabled', 'totpPendingSecret', 'totpUri', 'mcpCreds',
            'mcpPendingPayments', 'mcpPendingSpendings', 'mcpAuditLogs', 'mcpActiveTokens'
        ));
    }

    public function saveAi(Request $request): RedirectResponse
    {
        $fields = [
            'ai_provider'    => (string) $request->input('ai_provider', 'glm'),
            'ai_api_key'     => (string) $request->input('ai_api_key', ''),
            'ai_model'       => (string) $request->input('ai_model', 'glm-4-plus'),
            'ai_base_url'    => (string) $request->input('ai_base_url', ''),
            'stt_provider'   => (string) $request->input('stt_provider', 'groq'),
            'stt_api_key'    => (string) $request->input('stt_api_key', ''),
            'serper_api_key' => (string) $request->input('serper_api_key', ''),
            'ai_name'        => (string) $request->input('ai_name', 'Asisten HVM'),
            'ai_persona'     => (string) $request->input('ai_persona', ''),
        ];

        if ($request->hasFile('ai_icon') && $request->file('ai_icon')->isValid()) {
            $ext = strtolower($request->file('ai_icon')->getClientOriginalExtension());
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) {
                $dir = public_path('uploads/ai');
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $fn = 'ai_icon.' . $ext;
                $request->file('ai_icon')->move($dir, $fn);
                $fields['ai_icon'] = $fn;
            }
        }

        $this->upsertAiSettings($fields);
        return redirect()->route('settings.index', ['tab' => 'ai'])->with('popup', 'Pengaturan AI & SERP disimpan!');
    }

    public function saveMeta(Request $request): RedirectResponse
    {
        $fields = [
            'youtube_api_key'          => (string) $request->input('youtube_api_key', ''),
            'meta_access_token'        => (string) $request->input('meta_access_token', ''),
            'instagram_session_id'     => (string) $request->input('instagram_session_id', ''),
            'wa_phone_number_id'       => (string) $request->input('wa_phone_number_id', ''),
            'wa_access_token'          => (string) $request->input('wa_access_token', ''),
            'wa_reminder_template'     => trim((string) $request->input('wa_reminder_template', '')) ?: 'invoice_reminder_hvm',
            'wa_auto_reminder_enabled' => $request->input('wa_auto_reminder_enabled') === '1' ? '1' : '0',
        ];

        $this->upsertAiSettings($fields);
        return redirect()->route('settings.index', ['tab' => 'meta'])->with('popup', 'Pengaturan Meta & Sosmed disimpan!');
    }

    public function savePayment(Request $request): RedirectResponse
    {
        $waNum = preg_replace('/\D+/', '', (string) $request->input('midtrans_wa_number', '6285179982373')) ?: '6285179982373';
        if (str_starts_with($waNum, '0')) {
            $waNum = '62' . substr($waNum, 1);
        }

        $fields = [
            'midtrans_is_production'   => $request->input('midtrans_is_production') === '1' ? '1' : '0',
            'midtrans_finish_mode'     => $request->input('midtrans_finish_mode') === 'custom' ? 'custom' : 'dynamic_wa',
            'midtrans_wa_number'       => $waNum,
            'midtrans_wa_template'     => trim((string) $request->input('midtrans_wa_template', '')),
            'midtrans_finish_url'      => trim((string) $request->input('midtrans_finish_url', '')) ?: 'https://wa.me/' . $waNum,
            'midtrans_admin_fee_type'  => in_array($request->input('midtrans_admin_fee_type'), ['none', 'flat', 'percent'], true) ? $request->input('midtrans_admin_fee_type') : 'none',
            'midtrans_admin_fee_value' => (string) max(0, (float) str_replace(',', '.', (string) $request->input('midtrans_admin_fee_value', '0'))),
        ];
        $mtServer = trim((string) $request->input('midtrans_server_key', ''));
        $mtClient = trim((string) $request->input('midtrans_client_key', ''));
        $fields['midtrans_server_key'] = $mtServer !== '' ? Crypt::encryptString($mtServer) : '';
        $fields['midtrans_client_key'] = $mtClient !== '' ? Crypt::encryptString($mtClient) : '';

        $this->upsertAiSettings($fields);
        return redirect()->route('settings.index', ['tab' => 'payment'])->with('popup', 'Pengaturan Payment Link disimpan!');
    }

    public function saveSmtp(Request $request): RedirectResponse
    {
        $fields = [
            'smtp_host'         => trim((string) $request->input('smtp_host', '')),
            'smtp_port'         => (string) max(1, (int) $request->input('smtp_port', 587)),
            'smtp_encryption'   => in_array($request->input('smtp_encryption'), ['tls', 'ssl', 'none'], true) ? $request->input('smtp_encryption') : 'tls',
            'smtp_username'     => trim((string) $request->input('smtp_username', '')),
            'smtp_from_address' => trim((string) $request->input('smtp_from_address', 'bisnis@hvmdigital.id')) ?: 'bisnis@hvmdigital.id',
            'smtp_from_name'    => trim((string) $request->input('smtp_from_name', 'HVM Digital')) ?: 'HVM Digital',
            'smtp_admin_cc'     => trim((string) $request->input('smtp_admin_cc', '')),
        ];
        $smtpPass = trim((string) $request->input('smtp_password', ''));
        $fields['smtp_password'] = $smtpPass !== '' ? Crypt::encryptString($smtpPass) : '';

        $this->upsertAiSettings($fields);
        return redirect()->route('settings.index', ['tab' => 'smtp'])->with('popup', 'Pengaturan SMTP Email disimpan!');
    }

    public function saveMcp(Request $request): RedirectResponse
    {
        $fields = [
            'mcp_enabled'           => $request->input('mcp_enabled') === '1' ? '1' : '0',
            'mcp_safe_amount_limit' => (string) max(0, (int) preg_replace('/\D+/', '', (string) $request->input('mcp_safe_amount_limit', '5000000'))),
        ];
        $this->upsertAiSettings($fields);
        return redirect()->route('settings.index', ['tab' => 'mcp'])->with('popup', 'Pengaturan Voice-to-MCP disimpan!');
    }

    private function upsertAiSettings(array $fields): void
    {
        foreach ($fields as $k => $v) {
            DB::table('ai_settings')->updateOrInsert(
                ['setting_key' => $k],
                ['setting_value' => trim((string) $v)]
            );
        }
    }

    public function testAi(Request $request): JsonResponse
    {
        $provider = trim((string) $request->input('ai_provider', 'glm'));
        $apiKey   = trim((string) $request->input('ai_api_key', ''));
        $model    = trim((string) $request->input('ai_model', ''));
        $baseUrl  = trim((string) $request->input('ai_base_url', ''));

        if ($apiKey === '') {
            return response()->json(['ok' => false, 'message' => 'AI API Key masih kosong.'], 422);
        }

        $start = microtime(true);
        try {
            $reply = AiClientService::chat(
                $provider,
                $apiKey,
                $model,
                $baseUrl,
                'Reply briefly.',
                'Balas dengan kata: KONEKSI OK',
                20
            );
            $ms = (int) round((microtime(true) - $start) * 1000);
            $preview = mb_substr(trim(preg_replace('/\s+/', ' ', $reply)), 0, 60);

            return response()->json([
                'ok'      => true,
                'message' => strtoupper($provider) . " terhubung! ({$ms}ms) — " . ($preview ?: 'OK'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function testMidtrans(Request $request, MidtransPaymentLinkService $midtrans): JsonResponse
    {
        $serverKey = trim((string) $request->input('midtrans_server_key', ''));
        $isProd    = $request->input('midtrans_is_production') === '1';
        if ($serverKey === '') {
            $cfg = $midtrans->getConfig();
            $serverKey = $cfg['server_key'];
        }
        $res = $midtrans->testConnection($serverKey, $isProd);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function testSmtp(Request $request, InvoiceMailService $mailer): JsonResponse
    {
        $saved = $mailer->getConfig();
        $cfg = [
            'host'         => trim((string) $request->input('smtp_host', '')) ?: $saved['host'],
            'port'         => (int) ($request->input('smtp_port') ?: $saved['port'] ?: 587),
            'encryption'   => trim((string) $request->input('smtp_encryption', '')) ?: $saved['encryption'],
            'username'     => trim((string) $request->input('smtp_username', '')) ?: $saved['username'],
            'password'     => trim((string) $request->input('smtp_password', '')) ?: $saved['password'],
            'from_address' => trim((string) $request->input('smtp_from_address', '')) ?: $saved['from_address'],
            'from_name'    => trim((string) $request->input('smtp_from_name', '')) ?: $saved['from_name'],
            'admin_cc'     => trim((string) $request->input('smtp_admin_cc', '')) ?: $saved['admin_cc'],
        ];
        $testTo = trim((string) $request->input('test_to', ''));
        if ($testTo !== '' && !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Format email tujuan test tidak valid.'], 422);
        }
        $recipient = $testTo !== '' ? $testTo : ($cfg['admin_cc'] ?: $cfg['from_address']);
        $res = $mailer->testConnection($cfg, $recipient);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function regenerateMcp(McpToolExecutor $mcp): RedirectResponse
    {
        $mcp->regenerateCredentials();
        return redirect()->route('settings.index', ['tab' => 'mcp'])->with('popup', 'Secret URL & Bearer Token MCP berhasil di-regenerate!');
    }

    public function revokeMcpToken(int $id): RedirectResponse
    {
        DB::table('mcp_oauth_tokens')->where('id', $id)->update(['revoked_at' => now()]);
        return redirect()->route('settings.index', ['tab' => 'mcp'])->with('popup', 'Koneksi OAuth MCP berhasil dicabut!');
    }

    public function reviewMcpTx(Request $request, string $type, string $id): RedirectResponse
    {
        $decision = $request->input('decision') === 'approve' ? 'approved' : 'void';
        $model = $type === 'payment'
            ? Payment::where('payment_id', $id)->firstOrFail()
            : Spending::findOrFail((int) $id);

        if ($decision === 'approved') {
            $model->update(['approval_status' => 'approved']);
            $msg = 'Transaksi MCP disetujui dan masuk ke saldo keuangan!';
        } else {
            $model->update(['approval_status' => 'void']);
            $model->delete();
            $msg = 'Transaksi MCP ditolak & di-void (soft delete).';
        }

        return redirect()->route('settings.index', ['tab' => 'mcp'])->with('popup', $msg);
    }

    public function saveInternal(Request $request): RedirectResponse
    {
        $inputs = $request->input('internal', []);
        if (is_array($inputs)) {
            foreach ($inputs as $k => $v) {
                DB::table('internal_settings')->updateOrInsert(
                    ['setting_key' => trim((string) $k)],
                    ['setting_value' => trim((string) $v)]
                );
            }
        }

        return redirect()->route('settings.index', ['tab' => 'internal'])->with('popup', 'Data internal HVM disimpan!');
    }

    public function saveSecurity(Request $request): RedirectResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Login dengan akun Team terlebih dahulu untuk mengatur PIN/Pola.');
        }

        $type = (string) $request->input('app_lock_type', 'none');
        if (!in_array($type, ['none', 'pin', 'pattern'], true)) {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Tipe kunci keamanan tidak valid.');
        }

        if ($type === 'none') {
            DB::table('teams')->where('team_id', $teamId)->update([
                'app_lock_type' => 'none',
                'app_lock_hash' => null,
            ]);
            Cache::forget("hvm_lock_type:{$teamId}");
            $request->session()->put('hvm_locked', false);

            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('popup', 'Kunci PIN / Pola dinonaktifkan.');
        }

        $secret = trim((string) $request->input('app_lock_secret', ''));
        if ($type === 'pin') {
            if (!preg_match('/^\d{4,6}$/', $secret)) {
                return redirect()->route('settings.index', ['tab' => 'security'])
                    ->with('error_msg', 'PIN harus terdiri dari 4 sampai 6 angka.');
            }
        } else {
            if (!preg_match('/^[1-9](-[1-9]){3,8}$/', $secret)) {
                return redirect()->route('settings.index', ['tab' => 'security'])
                    ->with('error_msg', 'Pola harus menghubungkan minimal 4 titik.');
            }
            $nodes = explode('-', $secret);
            if (count($nodes) !== count(array_unique($nodes))) {
                return redirect()->route('settings.index', ['tab' => 'security'])
                    ->with('error_msg', 'Pola tidak valid.');
            }
        }

        DB::table('teams')->where('team_id', $teamId)->update([
            'app_lock_type' => $type,
            'app_lock_hash' => Hash::make($secret),
        ]);
        Cache::forget("hvm_lock_type:{$teamId}");
        $request->session()->put('hvm_locked', false);

        return redirect()->route('settings.index', ['tab' => 'security'])
            ->with('popup', 'Kunci ' . ($type === 'pin' ? 'PIN' : 'Pola') . ' berhasil disimpan!');
    }

    public function lockStatus(Request $request): JsonResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return response()->json(['type' => 'none', 'locked' => false, 'retry_after' => 0, 'attempts_left' => 5]);
        }

        $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash']);
        $type = ($team && !empty($team->app_lock_hash) && in_array($team->app_lock_type, ['pin', 'pattern'], true))
            ? $team->app_lock_type
            : 'none';

        $cacheKey = $this->lockCacheKey($request, $teamId);
        $state = Cache::get($cacheKey, ['fails' => 0, 'locked_until' => 0]);
        $retryAfter = max(0, (int) ($state['locked_until'] ?? 0) - time());
        $fails = (int) ($state['fails'] ?? 0);

        return response()->json([
            'type'          => $type,
            'locked'        => $type !== 'none' && (bool) $request->session()->get('hvm_locked', false),
            'retry_after'   => $retryAfter,
            'attempts_left' => $retryAfter > 0 ? 0 : max(0, 5 - $fails),
        ]);
    }

    public function engageLock(Request $request): JsonResponse
    {
        $request->session()->put('hvm_locked', true);
        return response()->json(['ok' => true]);
    }

    public function latestNotifications(Request $request): JsonResponse
    {
        try {
            $isSuperAdmin = $request->session()->get('role') === 'super_admin';
            $cacheKey = $isSuperAdmin ? 'hvm_latest_notifs_sa_v1' : 'hvm_latest_notifs_user_v1';
            $data = Cache::remember($cacheKey, 10, function () use ($isSuperAdmin) {
                $q = DB::table('notifications')->orderByDesc('id');
                if (!$isSuperAdmin) {
                    $q->where('type', '!=', \App\Services\SuperAdminNotifier::NOTIF_TYPE);
                }
                $items = $q->limit(15)->get(['id', 'type', 'title', 'message', 'created_at']);
                $latestId = $items->first()->id ?? 0;

                return [
                    'latest_id' => (int) $latestId,
                    'items'     => $items,
                ];
            });

            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json(['latest_id' => 0, 'items' => []]);
        }
    }

    public function verifyLock(Request $request): JsonResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return response()->json(['ok' => true]);
        }

        $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash']);
        if (!$team || empty($team->app_lock_hash) || ($team->app_lock_type ?? 'none') === 'none') {
            $request->session()->put('hvm_locked', false);
            return response()->json(['ok' => true]);
        }

        $cacheKey = $this->lockCacheKey($request, $teamId);
        $state = Cache::get($cacheKey, ['fails' => 0, 'locked_until' => 0]);
        $now = time();

        if (!empty($state['locked_until']) && $now < (int) $state['locked_until']) {
            $retryAfter = (int) $state['locked_until'] - $now;
            return response()->json([
                'ok'            => false,
                'retry_after'   => $retryAfter,
                'attempts_left' => 0,
                'message'       => "Terlalu banyak percobaan salah. Tunggu {$retryAfter} detik.",
            ], 429);
        }

        $secret = trim((string) $request->input('secret', ''));
        if ($secret !== '' && Hash::check($secret, $team->app_lock_hash)) {
            Cache::forget($cacheKey);
            $request->session()->put('hvm_locked', false);

            return response()->json(['ok' => true]);
        }

        $fails = ((int) ($state['fails'] ?? 0)) + 1;
        $cooldown = match (true) {
            $fails < 5  => 0,
            $fails === 5 => 30,
            $fails === 6 => 60,
            $fails === 7 => 120,
            $fails === 8 => 300,
            default     => 900,
        };

        $lockedUntil = $cooldown > 0 ? $now + $cooldown : 0;
        Cache::put($cacheKey, ['fails' => $fails, 'locked_until' => $lockedUntil], now()->addMinutes(30));

        if ($cooldown > 0) {
            return response()->json([
                'ok'            => false,
                'retry_after'   => $cooldown,
                'attempts_left' => 0,
                'message'       => "Terlalu banyak percobaan salah. Tunggu {$cooldown} detik.",
            ], 429);
        }

        $left = max(0, 5 - $fails);
        return response()->json([
            'ok'            => false,
            'retry_after'   => 0,
            'attempts_left' => $left,
            'message'       => ($team->app_lock_type === 'pin' ? 'PIN' : 'Pola') . " salah! Sisa percobaan: {$left}",
        ], 422);
    }

    private function lockCacheKey(Request $request, string $teamId): string
    {
        return 'hvm_lock_state:' . sha1($teamId . '|' . $request->ip());
    }

    public function setupTotp(Request $request): RedirectResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId || $request->session()->get('role') !== 'super_admin') {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', '2FA Authenticator hanya tersedia untuk akun Super Admin.');
        }

        $request->session()->put('totp_setup_secret', TotpService::generateSecret(16));
        return redirect()->route('settings.index', ['tab' => 'security']);
    }

    public function confirmTotp(Request $request): RedirectResponse
    {
        $teamId = $request->session()->get('team_id');
        $secret = (string) $request->session()->get('totp_setup_secret', '');
        $code = (string) $request->input('code', '');

        if (!$teamId || $secret === '') {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Sesi setup 2FA tidak ditemukan. Silakan mulai ulang.');
        }

        if (!TotpService::verifyCode($secret, $code, 1)) {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Kode Authenticator tidak valid. Pastikan jam HP Anda sinkron.');
        }

        $curTv = (int) (DB::table('teams')->where('team_id', $teamId)->value('token_version') ?? 1);
        $newTv = $curTv + 1;
        DB::table('teams')->where('team_id', $teamId)->update([
            'totp_secret'   => Crypt::encryptString($secret),
            'totp_enabled'  => true,
            'token_version' => $newTv,
        ]);
        $request->session()->put('token_version', $newTv);
        $request->session()->forget('totp_setup_secret');

        return redirect()->route('settings.index', ['tab' => 'security'])
            ->with('popup', '2FA Authenticator berhasil diaktifkan!');
    }

    public function disableTotp(Request $request): RedirectResponse
    {
        $teamId = $request->session()->get('team_id');
        if (!$teamId) {
            return redirect()->route('settings.index', ['tab' => 'security']);
        }

        $team = DB::table('teams')->where('team_id', $teamId)->first(['totp_secret', 'totp_enabled']);
        if (!$team || !$team->totp_enabled || empty($team->totp_secret)) {
            return redirect()->route('settings.index', ['tab' => 'security']);
        }

        try {
            $secret = Crypt::decryptString($team->totp_secret);
        } catch (\Throwable $e) {
            $secret = '';
        }

        $code = (string) $request->input('code', '');
        if ($secret === '' || !TotpService::verifyCode($secret, $code, 1)) {
            return redirect()->route('settings.index', ['tab' => 'security'])
                ->with('error_msg', 'Masukkan kode 6 digit Authenticator yang benar untuk menonaktifkan 2FA.');
        }

        DB::table('teams')->where('team_id', $teamId)->update([
            'totp_secret'  => null,
            'totp_enabled' => false,
        ]);

        return redirect()->route('settings.index', ['tab' => 'security'])
            ->with('popup', '2FA Authenticator dinonaktifkan.');
    }
}
