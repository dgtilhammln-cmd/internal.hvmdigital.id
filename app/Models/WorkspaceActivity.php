<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkspaceActivity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workspace_id',
        'actor_name',
        'action',
        'summary',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}

