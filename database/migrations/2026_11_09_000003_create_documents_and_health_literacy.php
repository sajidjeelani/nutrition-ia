<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_documents', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('consultation_id');
            $t->unsignedBigInteger('practitioner_id');
            $t->foreign(['consultation_id', 'practice_id', 'patient_id'], 'document_consultation_owner')->references(['id', 'practice_id', 'patient_id'])->on('consultations')->restrictOnDelete();
            $t->foreign(['practitioner_id', 'practice_id'], 'document_practitioner_owner')->references(['id', 'practice_id'])->on('practitioners')->restrictOnDelete();
            $t->unique(['id', 'practice_id', 'patient_id'], 'document_owner');
            $t->string('template_id', 80);
            $t->json('template_snapshot')->nullable();
            $t->string('document_type', 40);
            $t->string('locale', 5);
            $t->string('title', 180);
            $t->date('document_date')->nullable();
            foreach (['name', 'role', 'practice', 'address'] as $f) {
                $t->string('recipient_'.$f, 500)->nullable();
            }$t->string('recipient_email', 180)->nullable();
            $t->text('closing')->nullable();
            $t->text('internal_practitioner_note')->nullable();
            $t->boolean('patient_copy')->default(false);
            $t->boolean('include_patient')->default(true);
            $t->string('status', 20)->default('draft');
            $t->json('review_state')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->index(['practice_id', 'patient_id', 'consultation_id'], 'document_directory');
        });
        Schema::create('clinical_document_sections', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('clinical_document_id');
            $t->foreign(['clinical_document_id', 'practice_id', 'patient_id'], 'section_document_owner')->references(['id', 'practice_id', 'patient_id'])->on('clinical_documents')->restrictOnDelete();
            $t->unique(['id', 'clinical_document_id', 'practice_id', 'patient_id'], 'document_section_owner');
            $t->unique(['clinical_document_id', 'section_key'], 'document_section_key');
            $t->string('section_key', 100);
            $t->string('heading', 100);
            $t->text('content')->nullable();
            $t->unsignedTinyInteger('position');
            $t->string('review_status', 20)->default('not_reviewed');
            $t->boolean('needs_changes')->default(false);
            $t->boolean('patient_visible')->default(false);
            $t->json('source_references')->nullable();
            $t->json('warnings')->nullable();
            $t->timestamps();
        });
        Schema::create('health_literacy_annotations', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('created_by_practitioner_id');
            $t->foreign(['created_by_practitioner_id', 'practice_id'], 'annotation_creator_owner')->references(['id', 'practice_id'])->on('practitioners')->restrictOnDelete();
            $t->string('source_type', 30);
            $t->uuid('source_public_id');
            $t->unsignedBigInteger('nutrition_plan_id')->nullable();
            $t->unsignedBigInteger('clinical_document_id')->nullable();
            $t->unsignedBigInteger('clinical_document_section_id')->nullable();
            $t->foreign(['nutrition_plan_id', 'practice_id', 'patient_id'], 'annotation_plan_owner')->references(['id', 'practice_id', 'patient_id'])->on('nutrition_plans')->restrictOnDelete();
            $t->foreign(['clinical_document_id', 'practice_id', 'patient_id'], 'annotation_document_owner')->references(['id', 'practice_id', 'patient_id'])->on('clinical_documents')->restrictOnDelete();
            $t->foreign(['clinical_document_section_id', 'clinical_document_id', 'practice_id', 'patient_id'], 'annotation_section_owner')->references(['id', 'clinical_document_id', 'practice_id', 'patient_id'])->on('clinical_document_sections')->restrictOnDelete();
            $t->string('source_section', 120);
            $t->char('source_signature', 8);
            $t->char('source_digest', 64);
            $t->string('term', 120);
            $t->unsignedSmallInteger('occurrence_index');
            $t->unsignedSmallInteger('start_offset');
            $t->unsignedSmallInteger('end_offset');
            $t->string('explanation', 400);
            $t->string('locale', 5);
            $t->string('review_status', 20);
            $t->string('origin', 10);
            $t->timestamps();
            $t->index(['practice_id', 'patient_id', 'source_type', 'source_public_id'], 'annotation_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_literacy_annotations');
        Schema::dropIfExists('clinical_document_sections');
        Schema::dropIfExists('clinical_documents');
    }
};
