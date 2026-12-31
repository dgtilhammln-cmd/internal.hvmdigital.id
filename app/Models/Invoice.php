<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;
    protected $table = 'invoices';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'parent_id', 'inv_no', 'client_name', 'npwp', 'hvm_npwp',
        'client_ref_type', 'client_ref_id', 'service_label', 'inv_date', 'due_date',
        'subtotal', 'ppn', 'ppn_bearer', 'pph', 'pph_bearer', 'total', 'status',
        'bank', 'rekening', 'atas_nama', 'show_manual_bank', 'show_instant_pay', 'pay_type', 'dp1_pct', 'sig_name',
        'sig_role', 'contact', 'email', 'note', 'items_json',
        'midtrans_order_id', 'payment_link_url', 'payment_link_expired_at',
        'payment_status', 'payment_method', 'paid_at',
        'last_wa_reminder_at', 'last_wa_reminder_stage',
    ];

    protected $casts = [
        'show_manual_bank'        => 'boolean',
        'show_instant_pay'        => 'boolean',
        'payment_link_expired_at' => 'datetime',
        'paid_at'                 => 'datetime',
        'last_wa_reminder_at'     => 'datetime',
    ];
}
