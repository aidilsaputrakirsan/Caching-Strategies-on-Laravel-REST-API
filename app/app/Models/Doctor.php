<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'npa', 'name', 'specialty', 'schedule_json', 'created_at',
    ];

    protected $casts = [
        'schedule_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }
}
