<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecord extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'patient_id', 'doctor_id', 'visit_date', 'diagnosis_icd10',
        'prescription_summary', 'vital_signs_json', 'created_at',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'vital_signs_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
