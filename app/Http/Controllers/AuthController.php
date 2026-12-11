<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('admin')) {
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

        $team = Team::query()
            ->where('email', $input)
            ->orWhere('name', $input)
            ->first();

        if ($team) {
            if ($team->password && Hash::check($pass, $team->password)) {
                $request->session()->regenerate();
                $request->session()->put([
                    'admin'   => $team->name,
                    'role'    => $team->role ?? 'admin',
                    'team_id' => $team->team_id,
                ]);

                return redirect()->route('dashboard');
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
                $request->session()->regenerate();
                $request->session()->put([
                    'admin'   => $adminUser->username,
                    'role'    => $adminUser->role ?? 'super_admin',
                    'team_id' => null,
                ]);

                return redirect()->route('dashboard');
            }

            return back()
                ->withInput(['username' => $input])
                ->with('login_error', 'Password yang Anda masukkan salah!');
        }

        return back()
            ->withInput(['username' => $input])
            ->with('login_error', 'Akun tidak ditemukan. Periksa kembali email atau username Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
