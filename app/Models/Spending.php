<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Spending extends Model
{
    use SoftDeletes;
    protected $table = 'spendings';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'type',
        'detail',
        'vendor',
        'amount',
        'spending_date',
        'proof',
        'notes',
        'approval_status',
    ];

    protected $casts = [
        'amount' => 'float',
    ];
}
