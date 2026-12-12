<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
        'role', 'allowed_pages', 'token_version', 'totp_secret', 'totp_enabled',
        'app_lock_type', 'app_lock_hash', 'status', 'whatsapp', 'domicile',
    ];

    protected $casts = [
        'allowed_pages' => 'array',
        'totp_enabled'  => 'boolean',
    ];

    protected $hidden = ['password', 'app_lock_hash', 'totp_secret'];
}
