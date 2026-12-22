<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nutrition_plan_ingredients', function (Blueprint $table) {
            $table->string('amount_text', 120)->nullable();
            $table->foreignId('nutrition_food_id')->nullable()->constrained('nutrition_foods')->restrictOnDelete();
            $table->decimal('quantity_grams', 7, 3)->nullable();
            $table->string('matching_status', 20)->default('unmatched');
            $table->string('matching_method', 20)->nullable();
        });

        Schema::create('nutrition_plan_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nutrition_plan_id');
            $table->unsignedBigInteger('practice_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedInteger('plan_version');
            $table->unsignedSmallInteger('schema_version');
            $table->string('engine_version', 40);
            $table->timestamp('approved_at');
            $table->unsignedBigInteger('approved_by');
            $table->char('snapshot_hash', 64);
            $table->json('payload');
            $table->unique(['nutrition_plan_id', 'plan_version'], 'plan_snapshot_revision');
            $table->foreign(['nutrition_plan_id', 'practice_id', 'patient_id'], 'plan_snapshot_owner')
                ->references(['id', 'practice_id', 'patient_id'])->on('nutrition_plans')->restrictOnDelete();
            $table->foreign(['approved_by', 'practice_id'], 'plan_snapshot_approver')
                ->references(['id', 'practice_id'])->on('practitioners')->restrictOnDelete();
        });

        Schema::create('nutrition_plan_snapshot_foods', function (Blueprint $table) {
            $table->foreignId('snapshot_id')->constrained('nutrition_plan_snapshots')->restrictOnDelete();
            $table->unsignedBigInteger('dataset_id');
            $table->unsignedBigInteger('food_id');
            $table->primary(['snapshot_id', 'food_id'], 'plan_snapshot_food_identity');
            $table->foreign(['dataset_id', 'food_id'], 'plan_snapshot_food_reference')
                ->references(['dataset_id', 'id'])->on('nutrition_foods')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_plan_snapshot_foods');
        Schema::dropIfExists('nutrition_plan_snapshots');
        Schema::table('nutrition_plan_ingredients', function (Blueprint $table) {
            $table->dropForeign(['nutrition_food_id']);
            $table->dropColumn(['amount_text', 'nutrition_food_id', 'quantity_grams', 'matching_status', 'matching_method']);
        });
    }
};
