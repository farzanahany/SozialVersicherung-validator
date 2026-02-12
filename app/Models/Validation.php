<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Validation extends Model
{
    protected $fillable = ['svnr', 'dob', 'is_valid', 'qr_payload'];

    protected $casts = [
        'is_valid' => 'boolean',
    ];
}
