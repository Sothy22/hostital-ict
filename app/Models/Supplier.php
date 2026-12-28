<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Supplier extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'suppliers';
    protected $primaryKey = '_id';

    protected $fillable = [
        'name',
        'category',
        'phone',
        'email',
        'address',
    ];

    /**
     * ទំនាក់ទំនងជាមួយ table/collection medications (ថ្នាំទាំងអស់ដែលផ្គត់ផ្គង់ដោយ supplier នេះ)
     */
    public function medications()
    {
        return $this->hasMany(Medicine::class, 'supplier_name', 'name');
    }
}
