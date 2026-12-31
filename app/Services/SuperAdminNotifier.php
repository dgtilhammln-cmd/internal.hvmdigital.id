<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuperAdminNotifier
{
    public const NOTIF_TYPE = 'super_admin_audit';

    public static function notify(
        string $actor,
        string $module,
        string $action,
        string $targetLabel,
        ?string $targetId = null,
        ?array $old = null,
        ?array $new = null,
        bool $writeAuditLog = true
    ): void {
        $actor = trim($actor) !== '' ? trim($actor) : 'User';
        $timestamp = now()->format('d/m/Y H:i');
        $title = "{$module} {$action}";
        $message = "{$actor} {$action} {$targetLabel} • {$timestamp}";

        try {
            if (Schema::hasTable('notifications')) {
                DB::table('notifications')->insert([
                    'type'       => self::NOTIF_TYPE,
                    'title'      => mb_substr($title, 0, 120),
                    'message'    => mb_substr($message, 0, 500),
                    'is_read'    => 0,
                    'created_at' => now(),
                ]);
                Cache::forget('hvm_latest_notifs_sa_v1');
                Cache::forget('hvm_latest_notifs_v1');
            }

            if ($writeAuditLog && Schema::hasTable('mcp_audit_logs')) {
                DB::table('mcp_audit_logs')->insert([
                    'tool_name'    => 'web_' . strtolower(str_replace(' ', '_', $module)),
                    'action_type'  => strtolower($action),
                    'target_table' => strtolower($module),
                    'target_id'    => $targetId,
                    'status'       => 'success',
                    'old_value'    => $old ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
                    'new_value'    => $new ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
                    'receipt_text' => $message,
                    'client_ip'    => request()?->ip() ?? '0.0.0.0',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Never block main user action if notification logging fails
        }
    }

    public static function actorName(?Request $request = null): string
    {
        $req = $request ?? request();
        if (!$req || !$req->hasSession()) {
            return 'Admin';
        }
        return (string) ($req->session()->get('admin') ?: 'Admin');
    }
}
