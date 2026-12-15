<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Medicine extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'medicines';

    protected $fillable = [
        'name',
        'generic_name',
        'category',
        'dosage_form',
        'strength',
        'batch_number',
        'stock_quantity',
        'reorder_level',
        'unit_price',
        'expiry_date',
        'supplier_name',
    ];

    protected $casts = [
        'stock_quantity' => 'integer',
        'reorder_level' => 'integer',
        'unit_price' => 'float',
        'expiry_date' => 'date',
    ];
}
