<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'patient_id', 'doctor_id', 'slot_datetime', 'status', 'created_at',
    ];

    protected $casts = [
        'slot_datetime' => 'datetime',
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
