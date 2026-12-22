<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', fn (Blueprint $t) => $t->unique(['id', 'practice_id', 'patient_id'], 'consultation_patient_owner'));
        Schema::create('nutrition_plans', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('consultation_id');
            $t->unsignedBigInteger('practitioner_id');
            $t->foreign(['practitioner_id', 'practice_id'], 'plan_practitioner_owner')->references(['id', 'practice_id'])->on('practitioners')->restrictOnDelete();
            $t->foreign(['consultation_id', 'practice_id', 'patient_id'], 'plan_consultation_owner')->references(['id', 'practice_id', 'patient_id'])->on('consultations')->restrictOnDelete();
            $t->json('content');
            $t->string('locale', 5);
            $t->string('status', 20)->default('draft');
            $t->boolean('patient_visible_notes')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->date('starts_on')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['id', 'practice_id', 'patient_id'], 'plan_owner');
            $t->index(['practice_id', 'patient_id', 'status'], 'plan_directory');
        });
        Schema::create('nutrition_plan_days', function (Blueprint $t) {
            $this->child($t);
            $t->unsignedTinyInteger('day_number');
            $t->foreign(['nutrition_plan_id', 'practice_id', 'patient_id'], 'day_plan_owner')->references(['id', 'practice_id', 'patient_id'])->on('nutrition_plans')->restrictOnDelete();
            $t->unique(['id', 'nutrition_plan_id', 'practice_id', 'patient_id'], 'day_owner');
            $t->unique(['nutrition_plan_id', 'day_number'], 'plan_day_number');
        });
        Schema::create('nutrition_plan_meals', function (Blueprint $t) {
            $this->child($t);
            $t->unsignedBigInteger('nutrition_plan_day_id');
            $t->unsignedTinyInteger('position');
            $t->json('content');
            $t->boolean('reviewed')->default(false);
            $t->boolean('needs_changes')->default(false);
            $t->json('review_reasons');
            $t->foreign(['nutrition_plan_day_id', 'nutrition_plan_id', 'practice_id', 'patient_id'], 'meal_day_owner')->references(['id', 'nutrition_plan_id', 'practice_id', 'patient_id'])->on('nutrition_plan_days')->restrictOnDelete();
            $t->unique(['id', 'nutrition_plan_id', 'practice_id', 'patient_id'], 'meal_owner');
            $t->index(['nutrition_plan_day_id', 'position'], 'meal_order');
        });
        Schema::create('nutrition_plan_ingredients', function (Blueprint $t) {
            $this->child($t);
            $t->unsignedBigInteger('nutrition_plan_meal_id');
            $t->unsignedTinyInteger('position');
            $t->string('name', 120);
            $t->decimal('amount', 12, 4)->nullable();
            $t->string('unit', 20)->nullable();
            $t->foreign(['nutrition_plan_meal_id', 'nutrition_plan_id', 'practice_id', 'patient_id'], 'ingredient_meal_owner')->references(['id', 'nutrition_plan_id', 'practice_id', 'patient_id'])->on('nutrition_plan_meals')->restrictOnDelete();
            $t->index(['nutrition_plan_meal_id', 'position'], 'ingredient_order');
        });
        Schema::create('nutrition_goals', function (Blueprint $t) {
            $this->child($t);
            $t->unsignedTinyInteger('position');
            $t->text('content');
            $t->foreign(['nutrition_plan_id', 'practice_id', 'patient_id'], 'goal_plan_owner')->references(['id', 'practice_id', 'patient_id'])->on('nutrition_plans')->restrictOnDelete();
            $t->unique(['id', 'nutrition_plan_id', 'practice_id', 'patient_id'], 'goal_owner');
        });
        foreach (['meal_check_ins' => 'nutrition_plan_meal_id', 'goal_check_ins' => 'nutrition_goal_id', 'daily_check_ins' => null] as $table => $target) {
            Schema::create($table, function (Blueprint $t) use ($table, $target) {
                $t->engine = 'InnoDB';
                $t->id();
                $t->unsignedBigInteger('practice_id');
                $t->unsignedBigInteger('patient_id');
                $t->unsignedBigInteger('nutrition_plan_id');
                $t->date('check_in_date');
                $t->string('status', 20);
                $t->string('note', 500)->nullable();
                $t->timestamps();
                if ($target) {
                    $t->unsignedBigInteger($target);
                    $foreignTable = $table === 'meal_check_ins' ? 'nutrition_plan_meals' : 'nutrition_goals';
                    $prefix = $table === 'meal_check_ins' ? 'meal_checkin' : 'goal_checkin';
                    $t->foreign([$target, 'nutrition_plan_id', 'practice_id', 'patient_id'], $prefix.'_owner')->references(['id', 'nutrition_plan_id', 'practice_id', 'patient_id'])->on($foreignTable)->restrictOnDelete();
                    $t->unique([$target, 'check_in_date'], $prefix.'_date');
                } else {
                    $t->foreign(['nutrition_plan_id', 'practice_id', 'patient_id'], 'daily_plan_owner')->references(['id', 'practice_id', 'patient_id'])->on('nutrition_plans')->restrictOnDelete();
                    $t->unique(['nutrition_plan_id', 'check_in_date'], 'daily_plan_date');
                }
                $t->index(['practice_id', 'patient_id', 'check_in_date'], str_replace('_check_ins', '', $table).'_patient_date');
            });
        }
    }

    private function child(Blueprint $t): void
    {
        $t->engine = 'InnoDB';
        $t->id();
        $t->uuid('public_id')->unique();
        $t->unsignedBigInteger('practice_id');
        $t->unsignedBigInteger('patient_id');
        $t->unsignedBigInteger('nutrition_plan_id');
        $t->timestamps();
    }

    public function down(): void
    {
        foreach (['daily_check_ins', 'goal_check_ins', 'meal_check_ins', 'nutrition_goals', 'nutrition_plan_ingredients', 'nutrition_plan_meals', 'nutrition_plan_days', 'nutrition_plans'] as $table) {
            Schema::dropIfExists($table);
        }Schema::table('consultations',fn (Blueprint $t) => $t->dropUnique('consultation_patient_owner'));
    }
};
