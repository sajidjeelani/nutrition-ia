<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MealCheckIn extends Model
{
    use HasFactory;

    protected $fillable = ['status', 'note'];

    protected function casts(): array
    {
        return ['check_in_date' => 'date'];
    }

    public function meal()
    {
        return $this->belongsTo(NutritionPlanMeal::class, 'nutrition_plan_meal_id');
    }
}
