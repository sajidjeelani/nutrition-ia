<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutrition_datasets', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->string('source', 24);
            $table->string('name');
            $table->string('version', 16);
            $table->unique(['source', 'version']);
            $table->string('active_source', 24)->nullable()->unique();
            $table->date('published_at');
            $table->timestamp('imported_at');
            $table->string('source_url');
            $table->char('source_checksum', 64);
            $table->string('attribution');
            $table->unsignedInteger('food_count');
            $table->unsignedSmallInteger('constituent_count');
            $table->unsignedInteger('value_count');
            $table->unsignedSmallInteger('basis_grams');
            $table->json('file_checksums');
        });

        Schema::create('nutrition_food_groups', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('dataset_id')->constrained('nutrition_datasets')->restrictOnDelete();
            $table->string('source_code', 16);
            $table->string('source_path', 50);
            $table->foreignId('parent_id')->nullable();
            $table->unsignedTinyInteger('depth');
            $table->string('name_fr');
            $table->string('name_en')->nullable();
            $table->unique(['dataset_id', 'source_path'], 'nutrition_group_path');
            $table->unique(['dataset_id', 'id'], 'nutrition_group_scope');
            $table->foreign(['dataset_id', 'parent_id'], 'nutrition_group_parent')
                ->references(['dataset_id', 'id'])->on('nutrition_food_groups')->restrictOnDelete();
        });

        Schema::create('nutrition_foods', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('dataset_id')->constrained('nutrition_datasets')->restrictOnDelete();
            $table->foreignId('food_group_id');
            $table->string('source_code', 16);
            $table->string('name_fr', 500);
            $table->string('name_en', 500)->nullable();
            $table->string('scientific_name', 500)->nullable();
            $table->string('jones_factor', 32)->nullable();
            $table->string('search_fr', 500)->charset('ascii');
            $table->string('search_en', 500)->charset('ascii')->nullable();
            $table->unique(['dataset_id', 'source_code'], 'nutrition_food_code');
            $table->unique(['dataset_id', 'id'], 'nutrition_food_scope');
            $table->index(['dataset_id', 'search_fr'], 'nutrition_food_search');
            $table->foreign(['dataset_id', 'food_group_id'], 'nutrition_food_group')
                ->references(['dataset_id', 'id'])->on('nutrition_food_groups')->restrictOnDelete();
        });

        Schema::create('nutrition_constituents', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('dataset_id')->constrained('nutrition_datasets')->restrictOnDelete();
            $table->string('source_code', 16);
            $table->string('infoods_code', 64)->nullable();
            $table->string('name_fr');
            $table->string('name_en')->nullable();
            $table->string('unit', 12);
            $table->boolean('key_nutrient');
            $table->unique(['dataset_id', 'source_code'], 'nutrition_constituent_code');
            $table->unique(['dataset_id', 'id'], 'nutrition_constituent_scope');
        });

        Schema::create('nutrition_sources', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->foreignId('dataset_id')->constrained('nutrition_datasets')->restrictOnDelete();
            $table->string('source_code', 16);
            $table->text('citation');
            $table->primary(['dataset_id', 'source_code'], 'nutrition_source_code');
        });

        Schema::create('nutrition_food_values', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->foreignId('dataset_id');
            $table->foreignId('food_id');
            $table->foreignId('constituent_id');
            $table->string('status', 16);
            $table->unsignedBigInteger('amount_scaled')->nullable();
            $table->unsignedBigInteger('upper_bound_scaled')->nullable();
            $table->string('raw_value', 48)->nullable();
            $table->string('raw_min', 48)->nullable();
            $table->string('raw_max', 48)->nullable();
            $table->string('source_confidence', 16)->nullable();
            $table->string('source_code', 16)->nullable();
            $table->primary(['food_id', 'constituent_id'], 'nutrition_value_identity');
            $table->foreign(['dataset_id', 'food_id'], 'nutrition_value_food')
                ->references(['dataset_id', 'id'])->on('nutrition_foods')->restrictOnDelete();
            $table->foreign(['dataset_id', 'constituent_id'], 'nutrition_value_constituent')
                ->references(['dataset_id', 'id'])->on('nutrition_constituents')->restrictOnDelete();
            $table->foreign(['dataset_id', 'source_code'], 'nutrition_value_source')
                ->references(['dataset_id', 'source_code'])->on('nutrition_sources')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['food_values', 'sources', 'constituents', 'foods', 'food_groups', 'datasets'] as $suffix) {
            Schema::dropIfExists('nutrition_'.$suffix);
        }
    }
};
