<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NutritionPlanIngredient extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'amount', 'unit', 'position'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'nutrition_food_id' => 'integer', 'quantity_grams' => 'decimal:3'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class, 'nutrition_plan_meal_id');
    }
}
