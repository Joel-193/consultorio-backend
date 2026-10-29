<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['nombre', 'descripcion', 'precio', 'estado'];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}