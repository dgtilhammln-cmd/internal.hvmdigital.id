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
        'source_method', 'social_platform', 'social_username',
        'social_post_url', 'social_snippet', 'social_stage',
        'next_followup_date', 'social_screenshot', 'social_avatar',
        'social_views', 'social_likes', 'social_comments', 'social_reposts', 'social_metrics_at',
    ];

    protected $casts = [
        'is_synced'        => 'boolean',
        'is_private'       => 'boolean',
        'visible_to_teams' => 'array',
    ];
}
