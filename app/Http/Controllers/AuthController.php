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
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $input = trim($request->input('username'));
        $pass  = $request->input('password');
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

    public function sendForgotOtp(Request $request, \App\Services\InvoiceMailService $mailer): \Illuminate\Http\JsonResponse
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Masukkan alamat email yang valid.'], 422);
        }

        $team = Team::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$team || ($team->status ?? 'active') !== 'active') {
            return response()->json(['ok' => false, 'message' => 'Email tidak terdaftar atau akun tidak aktif.'], 404);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        \Illuminate\Support\Facades\Cache::put('hvm_pw_otp_' . sha1($email), [
            'hash'    => Hash::make($otp),
            'team_id' => $team->team_id,
            'tries'   => 0,
        ], now()->addMinutes(10));

        $subject = 'Kode OTP Reset Password — HVM Internal';
        $html = '<div style="font-family:sans-serif;max-width:480px;margin:0 auto;padding:24px;border:1px solid #e5e7eb;border-radius:14px;">'
            . '<h2 style="margin:0 0 8px;font-size:18px;color:#0f172a;">Reset Password Akun</h2>'
            . '<p style="font-size:13px;color:#475569;line-height:1.6;">Halo <strong>' . e($team->name) . '</strong>,<br>Gunakan kode OTP berikut untuk mengatur ulang password akun internal Anda (berlaku 10 menit):</p>'
            . '<div style="margin:18px 0;padding:14px;text-align:center;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;font-size:28px;font-weight:700;letter-spacing:8px;color:#0f172a;">' . $otp . '</div>'
            . '<p style="font-size:11px;color:#94a3b8;">Abaikan email ini jika Anda tidak merasa meminta reset password.</p></div>';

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
            });
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Gagal mengirim OTP: ' . $e->getMessage()], 500);
        }

        return response()->json(['ok' => true, 'message' => 'Kode OTP 6 digit telah dikirim ke ' . $email . ' (berlaku 10 menit).']);
    }

    public function resetWithOtp(Request $request): \Illuminate\Http\JsonResponse
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $otp   = trim((string) $request->input('otp', ''));
        $pass  = (string) $request->input('password', '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $otp)) {
            return response()->json(['ok' => false, 'message' => 'Email atau format kode OTP (6 digit) tidak valid.'], 422);
        }
        if (strlen($pass) < 6) {
            return response()->json(['ok' => false, 'message' => 'Password baru minimal 6 karakter.'], 422);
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
}
