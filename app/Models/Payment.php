<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;
    protected $table = 'payments';
    protected $primaryKey = 'payment_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'payment_id',
        'client_id',
        'email',
        'company_name',
        'amount',
        'payment_date',
        'service_type',
        'payment_type',
        'proof',
        'notes',
        'invoice_no',
        'approval_status',
        'email_confirmed_at',
        'wa_group_confirmed',
        'wa_group_confirmed_at',
    ];

    protected $casts = [
        'amount'                => 'float',
        'wa_group_confirmed'    => 'boolean',
        'email_confirmed_at'    => 'datetime',
        'wa_group_confirmed_at' => 'datetime',
    ];
}
