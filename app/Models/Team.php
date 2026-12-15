<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Team extends Model
{
    protected $table = 'teams';
    protected $primaryKey = 'team_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'team_id', 'name', 'position', 'phone', 'jobdesk', 'education',
        'start_date', 'end_date', 'photo', 'id_card', 'email', 'password',
        'role', 'allowed_pages', 'client_access_scope', 'allowed_clients',
        'prospect_scope', 'token_version', 'totp_secret', 'totp_enabled',
        'app_lock_type', 'app_lock_hash', 'status', 'whatsapp', 'domicile',
    ];

    protected $casts = [
        'allowed_pages'   => 'array',
        'allowed_clients' => 'array',
        'totp_enabled'    => 'boolean',
    ];

    protected $hidden = ['password', 'app_lock_hash', 'totp_secret'];

    public static function currentForSession(Request $request): ?self
    {
        $teamId = (string) $request->session()->get('team_id', '');
        if ($teamId === '') {
            return null;
        }
        return self::find($teamId);
    }

    /**
     * Returns null if user can see ALL clients (super_admin or scope === 'all'),
     * or an array of allowed client_id strings if scope === 'selected'.
     */
    public static function allowedClientIdsForSession(Request $request): ?array
    {
        if ($request->session()->get('role') === 'super_admin') {
            return null;
        }
        $team = self::currentForSession($request);
        if (!$team || ($team->client_access_scope ?? 'all') !== 'selected') {
            return null;
        }
        $list = is_array($team->allowed_clients) ? $team->allowed_clients : [];
        return array_values(array_unique(array_filter(array_map('strval', $list))));
    }

    public static function canAccessClient(Request $request, string $clientId): bool
    {
        $allowed = self::allowedClientIdsForSession($request);
        return $allowed === null || in_array((string) $clientId, $allowed, true);
    }

    public static function isOwnProspectsOnly(Request $request): bool
    {
        if ($request->session()->get('role') === 'super_admin') {
            return false;
        }
        $team = self::currentForSession($request);
        return $team && ($team->prospect_scope ?? 'all') === 'own';
    }
}
