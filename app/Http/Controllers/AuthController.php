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
}
