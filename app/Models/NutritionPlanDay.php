<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NutritionPlanDay extends Model
{
    use HasFactory;

    protected $fillable = ['day_number'];

    protected function casts(): array
    {
        return ['day_number' => 'integer'];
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

    public function meals()
    {
        return $this->hasMany(NutritionPlanMeal::class)->orderBy('position');
    }
}
