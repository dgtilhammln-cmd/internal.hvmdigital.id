<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PageAccess
{
    public const PAGES = [
        'dashboard'   => ['label' => 'Overview / Home', 'icon' => 'fa-solid fa-house', 'route' => 'dashboard', 'default_staff' => true],
        'clients'     => ['label' => 'Clients', 'icon' => 'fa-solid fa-users', 'route' => 'clients.index', 'default_staff' => true],
        'workspace'   => ['label' => 'Workspace', 'icon' => 'fa-solid fa-cubes', 'route' => 'workspace.index', 'default_staff' => true],
        'prospects'   => ['label' => 'Prospects', 'icon' => 'fa-solid fa-binoculars', 'route' => 'prospects.index', 'default_staff' => true],
        'teams'       => ['label' => 'Teams', 'icon' => 'fa-solid fa-user-friends', 'route' => 'teams.index', 'default_staff' => true],
        'ai_meeting'  => ['label' => 'AI Meeting', 'icon' => 'fa-solid fa-microphone-lines', 'route' => 'ai.meeting.index', 'default_staff' => true],
        'cloud'       => ['label' => 'HVM Cloud', 'icon' => 'fa-solid fa-cloud', 'route' => 'cloud.index', 'default_staff' => true],
        'payment'     => ['label' => 'Finance Payment', 'icon' => 'fa-solid fa-wallet', 'route' => 'payment.index', 'default_staff' => false],
        'performance' => ['label' => 'Performance', 'icon' => 'fa-solid fa-chart-pie', 'route' => 'performance.index', 'default_staff' => false],
        'neraca'      => ['label' => 'Neraca Keuangan', 'icon' => 'fa-solid fa-scale-balanced', 'route' => 'performance.neraca', 'default_staff' => false],
        'invoice'     => ['label' => 'Invoice', 'icon' => 'fa-solid fa-file-invoice', 'route' => 'invoice.index', 'default_staff' => false],
        'settings'    => ['label' => 'Settings', 'icon' => 'fa-solid fa-cog', 'route' => 'settings.index', 'default_staff' => false],
    ];

    public static function allKeys(): array
    {
        return array_keys(self::PAGES);
    }

    public static function defaultStaffKeys(): array
    {
        return array_keys(array_filter(self::PAGES, fn (array $meta) => $meta['default_staff']));
    }

    public static function sanitize(?array $pages): array
    {
        if (!is_array($pages)) {
            return [];
        }
        $valid = self::allKeys();
        return array_values(array_unique(array_filter($pages, fn ($p) => is_string($p) && in_array($p, $valid, true))));
    }

    public static function forgetCache(string $teamId): void
    {
        Cache::forget("hvm_team_acl:{$teamId}");
    }

    public static function resolveForRequest(Request $request): array
    {
        $teamId = $request->session()->get('team_id');

        if ($teamId) {
            $acl = Cache::remember("hvm_team_acl:{$teamId}", 60, function () use ($teamId) {
                $cols = ['role', 'status'];
                if (Schema::hasColumn('teams', 'allowed_pages')) {
                    $cols[] = 'allowed_pages';
                }
                if (Schema::hasColumn('teams', 'token_version')) {
                    $cols[] = 'token_version';
                }
                $team = DB::table('teams')->where('team_id', $teamId)->first($cols);
                if (!$team || (($team->status ?? 'active') === 'inactive')) {
                    return ['active' => false, 'role' => 'staff', 'pages' => [], 'token_version' => 0];
                }

                $tv = property_exists($team, 'token_version') ? (int) ($team->token_version ?? 1) : 1;
                $role = $team->role ?? 'admin';
                if ($role === 'super_admin') {
                    return ['active' => true, 'role' => 'super_admin', 'pages' => self::allKeys(), 'token_version' => $tv];
                }

                $rawPages = property_exists($team, 'allowed_pages') ? $team->allowed_pages : null;
                if ($rawPages === null) {
                    $pages = self::defaultStaffKeys();
                } else {
                    $decoded = is_string($rawPages) ? json_decode($rawPages, true) : (is_array($rawPages) ? $rawPages : []);
                    $pages = self::sanitize(is_array($decoded) ? $decoded : []);
                }

                return ['active' => true, 'role' => $role, 'pages' => $pages, 'token_version' => $tv];
            });

            if ($acl['active'] && $request->session()->get('role') !== $acl['role']) {
                $request->session()->put('role', $acl['role']);
            }

            return $acl;
        }

        // Legacy admin_users fallback (without team_id)
        $role = $request->session()->get('role', 'admin');
        if ($role === 'super_admin') {
            return ['active' => true, 'role' => 'super_admin', 'pages' => self::allKeys()];
        }

        return ['active' => true, 'role' => $role, 'pages' => self::defaultStaffKeys()];
    }

    public static function canAccess(Request $request, string $pageKey): bool
    {
        $acl = self::resolveForRequest($request);
        if (!$acl['active']) {
            return false;
        }
        return in_array($pageKey, $acl['pages'], true);
    }

    public static function firstAllowedRoute(array $allowedPages): ?string
    {
        foreach (self::PAGES as $key => $meta) {
            if (in_array($key, $allowedPages, true)) {
                return $meta['route'];
            }
        }
        return null;
    }
}
