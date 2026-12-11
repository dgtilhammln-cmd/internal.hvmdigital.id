<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalanceSheetRecord extends Model
{
    protected $table = 'balance_sheet_records';
    public $timestamps = false;

    protected $fillable = [
        'period_year',
        'period_type',
        'account_code',
        'account_name',
        'account_category',
        'amount',
        'notes',
        'is_auto',
    ];

    protected $casts = [
        'period_year' => 'integer',
        'amount'      => 'float',
        'is_auto'     => 'boolean',
    ];
}
