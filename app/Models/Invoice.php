<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'parent_id', 'inv_no', 'client_name', 'npwp', 'hvm_npwp',
        'client_ref_type', 'client_ref_id', 'service_label', 'inv_date', 'due_date',
        'subtotal', 'ppn', 'ppn_bearer', 'pph', 'pph_bearer', 'total', 'status',
        'bank', 'rekening', 'atas_nama', 'pay_type', 'dp1_pct', 'sig_name',
        'sig_role', 'contact', 'email', 'note', 'items_json',
    ];
}
