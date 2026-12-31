<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prospect extends Model
{
    use SoftDeletes;
    protected $table = 'prospects';

    protected $fillable = [
        'company_name', 'pic', 'jabatan', 'pic_team', 'is_private', 'visible_to_teams',
        'wa', 'alamat', 'domain', 'link_deck', 'catatan', 'tier', 'status',
        'is_synced', 'deal_status', 'visibility_scope',
    ];

    protected $casts = [
        'is_synced'        => 'boolean',
        'is_private'       => 'boolean',
        'visible_to_teams' => 'array',
    ];
}
