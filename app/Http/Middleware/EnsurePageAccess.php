<?php

namespace App\Http\Middleware;

use App\Support\PageAccess;
use App\Support\SecurityAudit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageAccess
{
    public function handle(Request $request, Closure $next, string $pageKey): Response
    {
        $acl = PageAccess::resolveForRequest($request);

        if (!$acl['active']) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Akun tidak aktif atau sesi berakhir.'], 403);
            }
            return redirect()->route('login')->with('login_error', 'Akun Anda dinonaktifkan atau tidak ditemukan.');
        }

        if (!in_array($pageKey, $acl['pages'], true)) {
            // If user hits /dashboard home without dashboard permission, redirect to their first allowed page
            if ($pageKey === 'dashboard' && $request->isMethod('GET') && !$request->expectsJson()) {
                $firstRoute = PageAccess::firstAllowedRoute($acl['pages']);
                if ($firstRoute && $firstRoute !== 'dashboard') {
                    return redirect()->route($firstRoute);
                }
            }

            $frozen = SecurityAudit::recordBypassAttempt(
                $request,
                $request->session()->get('team_id'),
                $request->session()->get('admin'),
                $pageKey
            );

            if ($frozen) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Cookie::queue(Cookie::forget('hvm_stay_token'));
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['ok' => false, 'message' => 'Akun dibekukan otomatis karena percobaan akses ilegal berulang.'], 403);
                }
                return redirect()->route('login')->with('login_error', 'Akun dibekukan otomatis karena percobaan akses halaman terlarang berulang.');
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['ok' => false, 'message' => 'Akses halaman ini dibatasi untuk akun Anda.'], 403);
            }

            return response()->view('errors.forbidden', [], 403);
        }

        return $next($request);
    }
}
