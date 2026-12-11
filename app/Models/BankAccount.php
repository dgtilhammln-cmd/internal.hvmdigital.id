<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $table = 'bank_accounts';
    public $timestamps = false;

    protected $fillable = [
        'bank_name', 'account_number', 'account_name', 'npwp',
    ];
}
