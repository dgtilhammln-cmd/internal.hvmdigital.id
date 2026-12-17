<?php

namespace App\Http\Middleware;

use App\Support\PageAccess;
use App\Support\SecurityAudit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureTeamAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('admin')) {
            $restored = $this->attemptRestoreFromStayCookie($request);
            if (!$restored) {
                if ($request->isMethod('get') && !$request->expectsJson()) {
                    $request->session()->put('url.intended', $request->fullUrl());
                }
                return redirect()->route('login');
            }
        }

        // Enforce live account status, token_version & share allowed pages with all views
        $acl = PageAccess::resolveForRequest($request);
        $sessionTv = $request->session()->get('token_version');
        $tvMismatch = $request->session()->get('team_id') && $sessionTv !== null && isset($acl['token_version']) && (int) $sessionTv !== (int) $acl['token_version'];
        if (!$acl['active'] || $tvMismatch) {
            if ($tvMismatch) {
                SecurityAudit::log('token_revoked', $request->session()->get('team_id'), $request->session()->get('admin'), '/' . ltrim($request->path(), '/'), 'Sesi dihentikan karena token_version berubah.', $request);
            }
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Cookie::queue(Cookie::forget('hvm_stay_token'));
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Sesi tidak valid atau akun dinonaktifkan.'], 403);
            }
            return redirect()->route('login')->with('login_error', 'Sesi Anda telah berakhir. Silakan login kembali.');
        }
        view()->share('hvmAllowedPages', $acl['pages']);

        // Share current user's app lock state with all views
        $lockState = $this->resolveLockState($request);
        view()->share('hvmLockType', $lockState['type']);
        view()->share('hvmServerLocked', $request->session()->get('hvm_locked', false));

        // If server-side lock is engaged, only allow lock endpoints & logout
        if ($request->session()->get('hvm_locked', false) && $lockState['type'] !== 'none') {
            if (!$request->routeIs('lock.verify', 'lock.status', 'lock.engage', 'logout')) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'locked' => true, 'message' => 'Aplikasi terkunci.'], 423);
                }
                if (!$request->routeIs('dashboard')) {
                    return redirect()->route('dashboard');
                }
            }
        }

        return $next($request);
    }

    private function attemptRestoreFromStayCookie(Request $request): bool
    {
        $raw = $request->cookie('hvm_stay_token');
        if (!$raw || !is_string($raw)) {
            return false;
        }

        try {
            $payload = json_decode(Crypt::decryptString($raw), true);
            if (!is_array($payload) || empty($payload['type']) || empty($payload['id'])) {
                return false;
            }

            if ($payload['type'] === 'team') {
                $team = DB::table('teams')->where('team_id', $payload['id'])->first();
                if (!$team || (isset($team->status) && $team->status === 'inactive')) {
                    return false;
                }
                $liveTv = (int) ($team->token_version ?? 1);
                if (isset($payload['tv']) && (int) $payload['tv'] !== $liveTv) {
                    Cookie::queue(Cookie::forget('hvm_stay_token'));
                    return false;
                }
                $request->session()->regenerate();
                $request->session()->put([
                    'admin'         => $team->name,
                    'role'          => $team->role ?? 'admin',
                    'team_id'       => $team->team_id,
                    'token_version' => $liveTv,
                    'hvm_locked'    => ($team->app_lock_type ?? 'none') !== 'none',
                ]);
                return true;
            }

            if ($payload['type'] === 'admin_user') {
                $adminUser = DB::table('admin_users')->where('username', $payload['id'])->first();
                if (!$adminUser) {
                    return false;
                }
                $request->session()->regenerate();
                $request->session()->put([
                    'admin'      => $adminUser->username,
                    'role'       => $adminUser->role ?? 'super_admin',
                    'team_id'    => null,
                    'hvm_locked' => false,
                ]);
                return true;
            }
        } catch (\Throwable $e) {
            Cookie::queue(Cookie::forget('hvm_stay_token'));
            return false;
        }

        return false;
    }

    private function resolveLockState(Request $request): array
    {
        $teamId = $request->session()->get('team_id');
        if ($teamId) {
            $type = Cache::remember("hvm_lock_type:{$teamId}", 120, function () use ($teamId) {
                $team = DB::table('teams')->where('team_id', $teamId)->first(['app_lock_type', 'app_lock_hash']);
                return ($team && !empty($team->app_lock_hash) && in_array($team->app_lock_type, ['pin', 'pattern'], true))
                    ? $team->app_lock_type
                    : 'none';
            });
            return ['type' => $type];
        }

        return ['type' => 'none'];
    }
}
