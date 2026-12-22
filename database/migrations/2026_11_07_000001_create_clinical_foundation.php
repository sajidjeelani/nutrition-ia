<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practices', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->string('name');
            $t->string('slug', 120)->unique();
            $t->string('default_locale', 5)->default('fr');
            $t->string('timezone')->default('Europe/Paris');
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });
        Schema::create('practitioners', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->foreignId('practice_id')->constrained()->restrictOnDelete();
            $t->string('display_name');
            $t->string('profession');
            $t->string('registration_number')->nullable();
            $t->string('locale', 5)->default('fr');
            $t->string('status', 20)->default('active');
            $t->timestamps();
            $t->unique(['id', 'practice_id']);
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('practice_id')->constrained()->restrictOnDelete();
            $t->string('first_name', 80);
            $t->string('last_name', 80);
            $t->date('date_of_birth')->nullable();
            $t->string('email', 150)->nullable();
            $t->string('phone', 35)->nullable();
            $t->string('preferred_language', 5)->default('fr');
            $t->string('status', 20)->default('active');
            $t->string('external_reference', 100)->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->unique(['id', 'practice_id']);
            $t->index(['practice_id', 'status', 'last_name', 'first_name'], 'patient_directory');
        });
        Schema::create('consultations', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('practice_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('practitioner_id');
            $t->foreign(['patient_id', 'practice_id'])->references(['id', 'practice_id'])->on('patients')->restrictOnDelete();
            $t->foreign(['practitioner_id', 'practice_id'])->references(['id', 'practice_id'])->on('practitioners')->restrictOnDelete();
            $t->string('status', 20)->default('draft');
            $t->text('reason_for_visit')->nullable();
            $t->text('preparation_notes')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('ended_at')->nullable();
            $t->string('consultation_language', 5)->nullable();
            $t->timestamp('saved_at')->nullable();
            $t->timestamps();
            $t->index(['practice_id', 'status', 'started_at']);
            $t->index(['patient_id', 'started_at']);
            $t->index('practitioner_id');
        });
        Schema::create('consultation_transcripts', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->foreignId('consultation_id')->unique()->constrained()->restrictOnDelete();
            $t->longText('content');
            $t->string('language', 5)->nullable();
            $t->timestamps();
        });
        Schema::create('consultation_documentations', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->foreignId('consultation_id')->unique()->constrained()->restrictOnDelete();
            $t->json('content');
            $t->json('review');
            $t->string('status', 20)->default('draft');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['consultation_documentations', 'consultation_transcripts', 'consultations', 'patients', 'practitioners', 'practices'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
