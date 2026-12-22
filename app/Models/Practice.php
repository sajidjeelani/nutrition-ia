<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Practice extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'default_locale', 'timezone', 'status'];

    public function memberships()
    {
        return $this->hasMany(PracticeMembership::class);
    }

    public function practitioners()
    {
        return $this->hasMany(Practitioner::class);
    }

    public function patients()
    {
        return $this->hasMany(Patient::class);
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class);
    }
}
