<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NutritionPlan extends Model
{
    use HasFactory;

    protected $fillable = ['content', 'locale', 'patient_visible_notes'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'content' => 'array', 'patient_visible_notes' => 'boolean', 'starts_on' => 'date', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function days()
    {
        return $this->hasMany(NutritionPlanDay::class)->orderBy('day_number');
    }

    public function meals()
    {
        return $this->hasMany(NutritionPlanMeal::class);
    }

    public function nutritionSnapshots()
    {
        return $this->hasMany(NutritionPlanSnapshot::class);
    }

    public function goals()
    {
        return $this->hasMany(NutritionGoal::class)->orderBy('position');
    }

    public function mealCheckIns()
    {
        return $this->hasMany(MealCheckIn::class);
    }

    public function goalCheckIns()
    {
        return $this->hasMany(GoalCheckIn::class);
    }

    public function dailyCheckIns()
    {
        return $this->hasMany(DailyCheckIn::class);
    }
}
