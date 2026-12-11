<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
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
    ];

    protected $casts = [
        'amount' => 'float',
    ];
}
