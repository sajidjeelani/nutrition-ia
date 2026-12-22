<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyCheckIn extends Model
{
    use HasFactory;

    protected $fillable = ['status', 'note'];

    protected function casts(): array
    {
        return ['check_in_date' => 'date'];
    }

    public function plan()
    {
        return $this->belongsTo(NutritionPlan::class, 'nutrition_plan_id');
    }
}
