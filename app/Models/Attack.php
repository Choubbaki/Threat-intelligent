<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attack extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip',
        'country',
        'country_code',
        'city',
        'latitude',
        'longitude',
        'type',
        'severity',
        'port',
        'timestamp',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
        'latitude'  => 'float',
        'longitude' => 'float',
        'port'      => 'integer',
    ];
}
