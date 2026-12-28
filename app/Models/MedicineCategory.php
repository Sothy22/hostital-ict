<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class MedicineCategory extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'medicine_categories';
    protected $primaryKey = '_id';

    protected $fillable = [
        'name',
        'description',
    ];
}
