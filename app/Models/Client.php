<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'clients';
    protected $primaryKey = 'client_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'client_id', 'company_name', 'email', 'city', 'address', 'sector',
        'contract_start', 'contract_end', 'contract_type', 'pic_name', 'pic_position', 'pic_team',
        'whatsapp', 'phone', 'link_website', 'link_social', 'link_drive', 'status',
        'service_type', 'link_planner', 'link_design', 'cred_instagram', 'cred_tiktok',
        'cred_youtube', 'logo_path', 'notes', 'client_character', 'teamwork_notes',
        'link_artikel', 'link_thumbnail', 'link_other', 'legal_docs', 'services_data', 'credentials_data',
        'visibility_scope',
    ];

    protected $casts = [
        'client_character' => 'array',
        'teamwork_notes'   => 'array',
    ];
}
