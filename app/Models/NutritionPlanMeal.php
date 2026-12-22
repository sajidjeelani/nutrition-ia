<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NutritionPlanMeal extends Model
{
    use HasFactory;

    protected $fillable = ['content', 'position', 'reviewed', 'needs_changes', 'review_reasons'];

    protected function casts(): array
    {
        return ['content' => 'array', 'reviewed' => 'boolean', 'needs_changes' => 'boolean', 'review_reasons' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }

    public function plan()
    {
        return $this->belongsTo(NutritionPlan::class, 'nutrition_plan_id');
    }

    public function day()
    {
        return $this->belongsTo(NutritionPlanDay::class, 'nutrition_plan_day_id');
    }

    public function ingredients()
    {
        return $this->hasMany(NutritionPlanIngredient::class)->orderBy('position');
    }
}
