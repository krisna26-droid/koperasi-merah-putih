<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CooperativeSetting extends Model
{
    protected $table = 'cooperative_settings';

    protected $fillable = [
        'name', 'address', 'logo_path', 'default_loan_interest_rate',
        'late_penalty_mode', 'late_penalty_value',
    ];

    protected $attributes = [
        'name' => 'Koperasi Merah Putih',
        'address' => 'Desa Buruan, Gianyar, Bali',
        'default_loan_interest_rate' => 1.50,
        'late_penalty_mode' => 'nominal',
        'late_penalty_value' => 0,
    ];

    protected $casts = [
        'default_loan_interest_rate' => 'decimal:2',
        'late_penalty_value' => 'decimal:2',
    ];
}
