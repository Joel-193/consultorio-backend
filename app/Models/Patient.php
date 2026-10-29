<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'cedula', 'nombres', 'apellidos', 'fecha_nacimiento',
        'sexo', 'telefono', 'email', 'direccion',
        'ocupacion', 'estado_civil', 'fecha_registro'
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords()
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}