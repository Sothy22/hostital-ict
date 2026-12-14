<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Medicine extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'medicines';

    protected $fillable = [
        'name',
        'category',
        'dosage_form',
        'unit_price',
        'stock_quantity',
        'expiry_date',
        'description',
    ];

    protected $casts = [
        'stock_quantity' => 'integer',
        'unit_price'     => 'float',
        'expiry_date'    => 'datetime',
    ];
}
