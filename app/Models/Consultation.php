<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Consultation extends Model
{
    use HasFactory;

    protected $fillable = ['reason_for_visit', 'preparation_notes', 'consultation_language'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::ulid());
    }

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'saved_at' => 'datetime'];
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }

    public function practice()
    {
        return $this->belongsTo(Practice::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function nutritionPlans(){return $this->hasMany(NutritionPlan::class);}

    public function transcript()
    {
        return $this->hasOne(ConsultationTranscript::class);
    }

    public function documentation()
    {
        return $this->hasOne(ConsultationDocumentation::class);
    }
 public function clinicalDocuments(){return $this->hasMany(ClinicalDocument::class);}
}
