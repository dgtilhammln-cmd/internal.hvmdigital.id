<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpAuditLog extends Model
{
    protected $table = 'mcp_audit_logs';
    public $timestamps = false;

    protected $fillable = [
        'tool_name',
        'action_type',
        'target_table',
        'target_id',
        'status',
        'old_value',
        'new_value',
        'receipt_text',
        'client_ip',
        'created_at',
    ];

    protected $casts = [
        'old_value'  => 'array',
        'new_value'  => 'array',
        'created_at' => 'datetime',
    ];
}
