<?php

namespace App\Http\Middleware;

use App\Support\SecurityAudit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('role') !== 'super_admin') {
            $frozen = SecurityAudit::recordBypassAttempt(
                $request,
                $request->session()->get('team_id'),
                $request->session()->get('admin'),
                'super_admin_only'
            );

            if ($frozen) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Cookie::queue(Cookie::forget('hvm_stay_token'));
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['ok' => false, 'message' => 'Akun dibekukan otomatis karena percobaan akses ilegal berulang.'], 403);
                }
                return redirect()->route('login')->with('login_error', 'Akun dibekukan otomatis karena percobaan akses ilegal berulang.');
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['ok' => false, 'message' => 'Akses khusus Super Admin.'], 403);
            }

            return response()->view('errors.forbidden', [], 403);
        }

        return $next($request);
    }
}
