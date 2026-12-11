<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceAuditLog extends Model
{
    protected $table = 'finance_audit_log';
    public $timestamps = false;

    protected $fillable = [
        'action',
        'table_name',
        'record_id',
        'description',
        'user_name',
        'ip',
    ];
}
