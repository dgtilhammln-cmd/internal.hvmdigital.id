<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Support\SecurityAudit;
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
            return redirect()->route('dashboard');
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
                    ->with('login_error', 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin.');
            }

            if ($team->password && Hash::check($pass, $team->password)) {
                RateLimiter::clear($throttleKey);
                RateLimiter::clear($accountKey);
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

                return redirect()->route('dashboard');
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

                return redirect()->route('dashboard');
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

    public function logout(Request $request): RedirectResponse
    {
        Cookie::queue(Cookie::forget('hvm_stay_token'));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
