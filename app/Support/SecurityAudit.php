<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SecurityAudit
{
    public static function log(
        string $eventType,
        ?string $teamId = null,
        ?string $actorName = null,
        ?string $targetUrl = null,
        ?string $details = null,
        ?Request $request = null
    ): void {
        try {
            $ip = $request?->ip();
            $ua = $request ? mb_substr((string) $request->userAgent(), 0, 250) : null;

            Log::warning("HVM Security [{$eventType}]", [
                'team_id'    => $teamId,
                'actor_name' => $actorName,
                'target_url' => $targetUrl,
                'ip'         => $ip,
                'details'    => $details,
            ]);

            if (Schema::hasTable('security_logs')) {
                DB::table('security_logs')->insert([
                    'team_id'    => $teamId ? mb_substr($teamId, 0, 32) : null,
                    'actor_name' => $actorName ? mb_substr($actorName, 0, 120) : null,
                    'event_type' => mb_substr($eventType, 0, 60),
                    'target_url' => $targetUrl ? mb_substr($targetUrl, 0, 255) : null,
                    'ip_address' => $ip ? mb_substr($ip, 0, 64) : null,
                    'user_agent' => $ua,
                    'details'    => $details,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Never crash application flow on audit logging
        }
    }

    /**
     * Record a 403 bypass attempt and auto-freeze account after 5 strikes in 5 minutes.
     */
    public static function recordBypassAttempt(Request $request, ?string $teamId, ?string $actorName, string $pageKey): bool
    {
        $url = '/' . ltrim($request->path(), '/');
        self::log(
            'bypass_attempt',
            $teamId,
            $actorName,
            $url,
            "Percobaan akses halaman terlarang: {$pageKey}",
            $request
        );

        if (!$teamId) {
            return false;
        }

        $key = "hvm_bypass_strikes:{$teamId}";
        $strikes = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $strikes, 300);

        if ($strikes >= 5) {
            DB::table('teams')->where('team_id', $teamId)->update([
                'status'        => 'inactive',
                'token_version' => DB::raw('COALESCE(token_version, 1) + 1'),
            ]);
            PageAccess::forgetCache($teamId);
            Cache::forget($key);

            self::log(
                'auto_freeze',
                $teamId,
                $actorName,
                $url,
                'Akun dibekukan otomatis karena >= 5x percobaan bypass halaman terlarang dalam 5 menit.',
                $request
            );

            return true;
        }

        return false;
    }
}
