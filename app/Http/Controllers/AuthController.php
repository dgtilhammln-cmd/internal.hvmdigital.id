<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Support\SecurityAudit;
use App\Support\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('admin') || $request->hasCookie('hvm_stay_token')) {
            return redirect()->intended(route('dashboard'));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        // Honeypot anti-bot trap (random non-autofillable field name)
        if (trim((string) $request->input('hvm_hp_x9', '')) !== '') {
            usleep(random_int(200000, 450000));
            return back()->with('login_error', 'Permintaan login ditolak.');
        }

        $request->validate([
            'username' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $input = trim(str_replace("\0", '', (string) $request->input('username')));
        $pass  = str_replace("\0", '', (string) $request->input('password'));
        $throttleKey = Str::lower($input) . '|' . $request->ip();
        $accountKey  = 'login_acct:' . sha1(Str::lower($input));

        if (RateLimiter::tooManyAttempts($accountKey, 10)) {
            $seconds = RateLimiter::availableIn($accountKey);
            return back()
                ->withInput(['username' => $input])
                ->with('login_error', "Akun dikunci sementara demi keamanan (lintas IP). Coba lagi dalam {$seconds} detik.");
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput(['username' => $input])
                ->with('login_error', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");
        }

        $team = Team::query()
            ->where('email', $input)
            ->orWhere('name', $input)
            ->first();

        if ($team) {
            if (($team->status ?? 'active') === 'inactive') {
                return back()
                    ->withInput(['username' => $input])
                    ->with('login_error', 'Akun Anda sedang tidak aktif. Silakan hubungi tim pengelola.');
            }

            if ($team->password && Hash::check($pass, $team->password)) {
                RateLimiter::clear($throttleKey);
                RateLimiter::clear($accountKey);

                if (($team->totp_enabled ?? false) && !empty($team->totp_secret)) {
                    $request->session()->regenerate();
                    $request->session()->put('pending_2fa', [
                        'team_id'    => $team->team_id,
                        'expires_at' => now()->addMinutes(5)->timestamp,
                    ]);
                    return redirect()->route('login.2fa');
                }

                return $this->completeTeamLogin($request, $team);
            }

            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($accountKey, 900);
            if (RateLimiter::attempts($accountKey) === 10) {
                SecurityAudit::log('login_lockout', $team->team_id, $team->name, '/login', '10x gagal login lintas IP — akun dikunci 15 menit.', $request);
            }

            return back()
                ->withInput(['username' => $input])
                ->with('login_error', 'Password yang Anda masukkan salah!');
        }

        // Fallback to legacy admin_users table
        $adminUser = DB::table('admin_users')->where('username', $input)->first();
        if ($adminUser) {
            $valid = Hash::info($adminUser->password)['algoName'] !== 'unknown'
                ? Hash::check($pass, $adminUser->password)
                : hash_equals((string) $adminUser->password, (string) $pass);

            if ($valid) {
                RateLimiter::clear($throttleKey);
                $request->session()->regenerate();
                $request->session()->put([
                    'admin'      => $adminUser->username,
                    'role'       => $adminUser->role ?? 'super_admin',
                    'team_id'    => null,
                    'hvm_locked' => false,
                ]);
                Cookie::queue('hvm_stay_token', Crypt::encryptString(json_encode([
                    'type' => 'admin_user',
                    'id'   => $adminUser->username,
                ])), 43200, '/', null, $request->isSecure(), true, false, 'lax');

                return redirect()->intended(route('dashboard'));
            }

            RateLimiter::hit($throttleKey, 60);

            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput(['username' => $input])
                ->with('login_error', 'Password yang Anda masukkan salah!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput(['username' => $input])
            ->with('login_error', 'Akun tidak ditemukan. Periksa kembali email atau username Anda.');
    }

    public function show2fa(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('pending_2fa');
        if (!is_array($pending) || empty($pending['team_id']) || ($pending['expires_at'] ?? 0) < time()) {
            $request->session()->forget('pending_2fa');
            return redirect()->route('login');
        }

        return view('auth.totp');
    }

    public function verify2fa(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('pending_2fa');
        if (!is_array($pending) || empty($pending['team_id']) || ($pending['expires_at'] ?? 0) < time()) {
            $request->session()->forget('pending_2fa');
            return redirect()->route('login')->with('login_error', 'Sesi 2FA kedaluwarsa. Silakan login ulang.');
        }

        $teamId = (string) $pending['team_id'];
        $rateKey = '2fa_verify:' . $teamId;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $sec = RateLimiter::availableIn($rateKey);
            return back()->with('totp_error', "Terlalu banyak percobaan 2FA. Coba lagi dalam {$sec} detik.");
        }

        $team = Team::where('team_id', $teamId)->first();
        if (!$team || ($team->status ?? 'active') === 'inactive' || empty($team->totp_secret)) {
            $request->session()->forget('pending_2fa');
            return redirect()->route('login');
        }

        try {
            $secret = Crypt::decryptString($team->totp_secret);
        } catch (\Throwable $e) {
            return back()->with('totp_error', 'Konfigurasi 2FA tidak valid.');
        }

        $code = (string) $request->input('code', '');
        if (!TotpService::verifyCode($secret, $code, 1)) {
            RateLimiter::hit($rateKey, 300);
            SecurityAudit::log('2fa_failed', $team->team_id, $team->name, '/login/2fa', 'Kode 2FA Authenticator salah.', $request);
            return back()->with('totp_error', 'Kode Authenticator salah atau kedaluwarsa.');
        }

        RateLimiter::clear($rateKey);
        $request->session()->forget('pending_2fa');
        return $this->completeTeamLogin($request, $team);
    }

    private function completeTeamLogin(Request $request, Team $team): RedirectResponse
    {
        $tv = (int) ($team->token_version ?? 1);
        $request->session()->regenerate();
        $request->session()->put([
            'admin'         => $team->name,
            'role'          => $team->role ?? 'admin',
            'team_id'       => $team->team_id,
            'token_version' => $tv,
            'hvm_locked'    => false,
        ]);
        Cookie::queue('hvm_stay_token', Crypt::encryptString(json_encode([
            'type' => 'team',
            'id'   => $team->team_id,
            'tv'   => $tv,
        ])), 43200, '/', null, $request->isSecure(), true, false, 'lax');

        $this->maybeSendLoginAlert($request, $team);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Cookie::queue(Cookie::forget('hvm_stay_token'));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    private function generateMixedOtp(int $length = 8): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $nums  = '23456789';
        $syms  = '!@#$%&*';
        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $nums[random_int(0, strlen($nums) - 1)],
            $syms[random_int(0, strlen($syms) - 1)],
        ];
        $all = $upper . $lower . $nums . $syms;
        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    public function sendForgotOtp(Request $request, \App\Services\InvoiceMailService $mailer): \Illuminate\Http\JsonResponse
    {
        // Honeypot anti-bot trap
        if (trim((string) $request->input('hvm_hp_x9', '')) !== '') {
            return response()->json(['ok' => false, 'message' => 'Permintaan ditolak.'], 422);
        }

        $email = strtolower(trim(str_replace("\0", '', (string) $request->input('email', ''))));
        if ($email === '' || strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Masukkan alamat email yang valid.'], 422);
        }

        // 60-second cooldown per email to block email bombing / spam
        $coolKey = 'hvm_pw_cool_' . sha1($email);
        if (\Illuminate\Support\Facades\Cache::has($coolKey)) {
            return response()->json(['ok' => false, 'message' => 'Tunggu 60 detik sebelum meminta kode baru.'], 429);
        }
        \Illuminate\Support\Facades\Cache::put($coolKey, 1, now()->addSeconds(60));

        // Neutral response prevents attackers from enumerating valid emails
        $neutralMsg = 'Jika email terdaftar, kode verifikasi telah dikirim.';

        $team = Team::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$team || ($team->status ?? 'active') !== 'active') {
            usleep(random_int(150000, 350000));
            return response()->json(['ok' => true, 'message' => $neutralMsg]);
        }

        $otp = $this->generateMixedOtp(8);
        \Illuminate\Support\Facades\Cache::put('hvm_pw_otp_' . sha1($email), [
            'hash'    => Hash::make($otp),
            'team_id' => $team->team_id,
            'tries'   => 0,
        ], now()->addMinutes(10));

        $subject = 'Kode Verifikasi Reset Password — HVM Internal';
        $html = view('emails.hvm_brand', [
            'emailTitle'    => $subject,
            'heading'       => 'Ganti Password Akun',
            'bodyHtml'      => 'Halo <strong>' . e($team->name) . '</strong>, gunakan kode verifikasi berikut untuk mengatur ulang password akun Anda. Kode kombinasi huruf, angka &amp; simbol ini berlaku selama <strong>10 menit</strong>.',
            'highlightCode' => $otp,
        ])->render();

        try {
            $cfg = $mailer->getConfig();
            if (empty($cfg['host']) || empty($cfg['username'])) {
                return response()->json(['ok' => false, 'message' => 'SMTP belum dikonfigurasi di Settings.'], 500);
            }
            $mailer->applyConfig($cfg);
            \Illuminate\Support\Facades\Mail::html($html, function ($m) use ($email, $subject, $cfg) {
                $fromAddr = $cfg['from_address'] ?: $cfg['username'];
                $fromName = $cfg['from_name'] ?: 'HVM Digital';
                $m->from($fromAddr, $fromName)->to($email)->subject($subject);
                \App\Services\InvoiceMailService::applyDefaultBcc($m, $email);
            });
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Gagal mengirim kode ke email. Coba beberapa saat lagi.'], 500);
        }

        return response()->json(['ok' => true, 'message' => $neutralMsg]);
    }

    public function resetWithOtp(Request $request): \Illuminate\Http\JsonResponse
    {
        if (trim((string) $request->input('hvm_hp_x9', '')) !== '') {
            return response()->json(['ok' => false, 'message' => 'Permintaan ditolak.'], 422);
        }

        $email = strtolower(trim(str_replace("\0", '', (string) $request->input('email', ''))));
        $otp   = trim(str_replace("\0", '', (string) $request->input('otp', '')));
        $pass  = str_replace("\0", '', (string) $request->input('password', ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($otp) < 6 || strlen($otp) > 16) {
            return response()->json(['ok' => false, 'message' => 'Email atau kode verifikasi tidak valid.'], 422);
        }
        if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass) || !preg_match('/[^A-Za-z0-9]/', $pass)) {
            return response()->json(['ok' => false, 'message' => 'Password baru minimal 8 karakter dan wajib kombinasi huruf, angka, serta simbol.'], 422);
        }

        $cacheKey = 'hvm_pw_otp_' . sha1($email);
        $entry = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (!is_array($entry) || empty($entry['hash']) || empty($entry['team_id'])) {
            return response()->json(['ok' => false, 'message' => 'Kode OTP sudah kedaluwarsa atau belum diminta.'], 422);
        }
        if (($entry['tries'] ?? 0) >= 5) {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            return response()->json(['ok' => false, 'message' => 'Terlalu banyak percobaan OTP. Minta kode baru.'], 429);
        }
        if (!Hash::check($otp, (string) $entry['hash'])) {
            $entry['tries'] = ($entry['tries'] ?? 0) + 1;
            \Illuminate\Support\Facades\Cache::put($cacheKey, $entry, now()->addMinutes(10));
            return response()->json(['ok' => false, 'message' => 'Kode OTP salah.'], 422);
        }

        $team = Team::where('team_id', (string) $entry['team_id'])->first();
        if (!$team) {
            return response()->json(['ok' => false, 'message' => 'Akun tidak ditemukan.'], 404);
        }

        $team->password = Hash::make($pass);
        if (\Illuminate\Support\Facades\Schema::hasColumn('teams', 'token_version')) {
            $team->token_version = ((int) ($team->token_version ?? 0)) + 1;
        }
        $team->save();
        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        \App\Services\SuperAdminNotifier::notify($team->name, 'Keamanan Akun', 'Reset Password via OTP', $team->name, (string) $team->team_id);

        return response()->json(['ok' => true, 'message' => 'Password berhasil diperbarui! Silakan login dengan password baru Anda.']);
    }

    public function maybeSendLoginAlert(Request $request, Team $team): void
    {
        if (($team->role ?? '') !== 'super_admin' || empty($team->email) || !filter_var($team->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $ip = (string) ($request->ip() ?? '0.0.0.0');
        $ua = (string) ($request->userAgent() ?? 'Browser');
        $sig = sha1($ip . '|' . substr($ua, 0, 80));
        $cacheKey = 'hvm_login_sig_' . sha1((string) $team->team_id);
        $prevSig = (string) \Illuminate\Support\Facades\Cache::get($cacheKey, '');
        if ($prevSig === $sig) {
            return; // Same known device & IP
        }
        \Illuminate\Support\Facades\Cache::put($cacheKey, $sig, now()->addDays(30));

        // Create 24-hour emergency logout token
        $emToken = bin2hex(random_bytes(24));
        \Illuminate\Support\Facades\Cache::put('hvm_em_logout_' . $emToken, (string) $team->team_id, now()->addHours(24));
        $emUrl = route('security.emergency_logout', ['token' => $emToken]);

        try {
            $mailer = app(\App\Services\InvoiceMailService::class);
            $cfg = $mailer->getConfig();
            if (empty($cfg['host']) || empty($cfg['username'])) {
                return;
            }
            $mailer->applyConfig($cfg);
            $deviceShort = str_contains($ua, 'iPhone') ? 'iPhone'
                : (str_contains($ua, 'Android') ? 'Android'
                : (str_contains($ua, 'Windows') ? 'Windows PC'
                : (str_contains($ua, 'Mac') ? 'Mac' : 'Perangkat Baru')));
            $timeStr = now()->format('d M Y, H:i') . ' WIB';
            $table = '<table style="width:100%;border-collapse:collapse;background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;text-align:left;font-size:12.5px;margin-top:12px;">'
                . '<tr><td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;color:#64748b;width:36%;">Waktu</td><td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;font-weight:600;color:#111827;">' . e($timeStr) . '</td></tr>'
                . '<tr><td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;color:#64748b;">Perangkat</td><td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;font-weight:600;color:#111827;">' . e($deviceShort) . '</td></tr>'
                . '<tr><td style="padding:8px 12px;color:#64748b;">Alamat IP</td><td style="padding:8px 12px;font-weight:600;font-family:monospace;color:#111827;">' . e($ip) . '</td></tr>'
                . '</table>';

            $html = view('emails.hvm_brand', [
                'emailTitle' => 'Peringatan Login Baru — HVM Digital',
                'heading'    => 'Login Baru Terdeteksi',
                'bodyHtml'   => 'Halo <strong>' . e($team->name) . '</strong>, akun Anda baru saja masuk dari IP/perangkat baru. Jika ini Anda, abaikan email ini. Jika bukan, segera klik tombol di bawah untuk mengakhiri semua sesi aktif.' . $table,
                'ctaText'    => 'Bukan Saya — Logout Semua Perangkat',
                'ctaUrl'     => $emUrl,
            ])->render();

            \Illuminate\Support\Facades\Mail::html($html, function ($m) use ($team, $cfg) {
                $fromAddr = $cfg['from_address'] ?: $cfg['username'];
                $fromName = $cfg['from_name'] ?: 'HVM Digital';
                $m->from($fromAddr, $fromName)->to($team->email, $team->name)->subject('Peringatan Login Baru — HVM Digital');
                \App\Services\InvoiceMailService::applyDefaultBcc($m, (string) $team->email);
            });
        } catch (\Throwable) {
            // Non-fatal
        }
    }

    public function emergencyLogout(string $token): RedirectResponse
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return redirect()->route('login')->with('login_error', 'Link keamanan tidak valid.');
        }
        $teamId = (string) \Illuminate\Support\Facades\Cache::pull('hvm_em_logout_' . $token, '');
        if ($teamId === '') {
            return redirect()->route('login')->with('login_error', 'Link keamanan sudah digunakan atau kedaluwarsa.');
        }
        $team = Team::where('team_id', $teamId)->first();
        if ($team && \Illuminate\Support\Facades\Schema::hasColumn('teams', 'token_version')) {
            $team->token_version = ((int) ($team->token_version ?? 0)) + 1;
            $team->save();
        }
        return redirect()->route('login')->with('login_error', 'Semua sesi perangkat telah diakhiri demi keamanan. Silakan login ulang.');
    }

    public function revokeAllOtherSessions(Request $request): \Illuminate\Http\JsonResponse
    {
        $teamId = trim((string) ($request->session()->get('team_id') ?? ''));
        if ($teamId === '') {
            return response()->json(['ok' => false, 'message' => 'Tidak tersedia untuk akun ini.'], 422);
        }
        $team = Team::where('team_id', $teamId)->first();
        if (!$team) {
            return response()->json(['ok' => false, 'message' => 'Akun tidak ditemukan.'], 404);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('teams', 'token_version')) {
            $newTv = ((int) ($team->token_version ?? 0)) + 1;
            $team->token_version = $newTv;
            $team->save();
            $request->session()->put('token_version', $newTv);
            Cookie::queue('hvm_stay_token', Crypt::encryptString(json_encode([
                'type' => 'team',
                'id'   => $team->team_id,
                'tv'   => $newTv,
            ])), 43200, '/', null, $request->isSecure(), true, false, 'lax');
        }
        return response()->json(['ok' => true, 'message' => 'Seluruh sesi di perangkat lain berhasil diakhiri.']);
    }
}
