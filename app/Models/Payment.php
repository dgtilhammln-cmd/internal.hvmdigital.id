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
    ];

    protected $casts = [
        'amount' => 'float',
    ];
}
