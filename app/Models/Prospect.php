<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prospect extends Model
{
    protected $table = 'prospects';

    protected $fillable = [
        'company_name', 'pic', 'jabatan', 'pic_team', 'wa', 'alamat', 'domain',
        'link_deck', 'catatan', 'tier', 'status', 'is_synced', 'deal_status',
    ];

    protected $casts = [
        'is_synced' => 'boolean',
    ];
}
