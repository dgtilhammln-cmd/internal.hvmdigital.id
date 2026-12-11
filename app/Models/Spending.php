<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Spending extends Model
{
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
    ];

    protected $casts = [
        'amount' => 'float',
    ];
}
