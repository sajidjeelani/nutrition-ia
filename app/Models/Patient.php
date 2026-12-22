<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = ['first_name', 'last_name', 'date_of_birth', 'email', 'phone', 'preferred_language', 'status', 'external_reference'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::ulid());
    }

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'archived_at' => 'datetime'];
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }

    public function practice()
    {
        return $this->belongsTo(Practice::class);
    }

    public function user(){return $this->belongsTo(User::class);}
    public function portalInvitations(){return $this->hasMany(PatientPortalInvitation::class);}
    public function nutritionPlans(){return $this->hasMany(NutritionPlan::class);}

    public function consultations()
    {
        return $this->hasMany(Consultation::class);
    }

    public function getFullNameAttribute()
    {
        return $this->first_name.' '.$this->last_name;
    }
 public function clinicalDocuments(){return $this->hasMany(ClinicalDocument::class);}
}
