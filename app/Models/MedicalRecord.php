<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'medical_records';
    protected $primaryKey = '_id';
    protected $fillable = [
        'patient_id',
        'staff_id',
        'appointment_id',
        'visit_date',
        'diagnosis',
        'treatment_notes',
        'follow_up_date',
    ];

    protected $casts = [
        'visit_date' => 'datetime',
        'follow_up_date' => 'date',
    ];

    public function patient () {
        return $this->belongsTo(Patient::class, 'patient_id', '_id');
    }
    public function staff () {
        return $this->belongsTo(User::class, 'staff_id', '_id');
    }

    public function prescriptions() {
        return $this->hasMany(Prescription::class, 'record_id');
    }
    public function prescription()
    {
        return $this->prescriptions();
    }

    public function labTests () {
        return $this->hasMany(LabTest::class, 'record_id', '_id');
    }

    public function labTest()
    {
        return $this->labTests();
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class, 'record_id', '_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'record_id', '_id');
    }
}
