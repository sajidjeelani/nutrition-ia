<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoalCheckIn extends Model
{
    use HasFactory;

    protected $fillable = ['status', 'note'];

    protected function casts(): array
    {
        return ['check_in_date' => 'date'];
    }

    public function goal()
    {
        return $this->belongsTo(NutritionGoal::class, 'nutrition_goal_id');
    }
}
