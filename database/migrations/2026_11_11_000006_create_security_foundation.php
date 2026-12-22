<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->ulid('id')->primary();
            $t->timestamp('occurred_at');
            $t->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('actor_type', 20);
            $t->foreignId('practice_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('patient_id')->nullable();
            $t->foreign(['patient_id', 'practice_id'], 'audit_patient_owner')->references(['id', 'practice_id'])->on('patients')->restrictOnDelete();
            $t->string('action', 80);
            $t->string('resource_type', 40)->nullable();
            $t->string('resource_public_id', 80)->nullable();
            $t->uuid('request_id')->nullable();
            $t->char('ip_hash', 64)->nullable();
            $t->string('user_agent_summary', 20)->nullable();
            $t->json('metadata')->nullable();
            $t->char('event_key', 64)->unique();
            $t->timestamp('created_at');
            $t->index(['practice_id', 'occurred_at']);
            $t->index(['practice_id', 'action', 'occurred_at']);
            $t->index('request_id');
        });
        Schema::create('consultation_consents', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('consultation_id');
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->foreign(['consultation_id', 'practice_id', 'patient_id'], 'consent_consultation_owner')->references(['id', 'practice_id', 'patient_id'])->on('consultations')->restrictOnDelete();
            $t->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $t->string('consent_type', 30)->default('audio_recording');
            $t->string('status', 20);
            $t->timestamp('recorded_at');
            $t->timestamp('withdrawn_at')->nullable();
            $t->string('notes', 250)->nullable();
            $t->timestamps();
            $t->index(['consultation_id', 'consent_type', 'id'], 'consent_current');
        });
        Schema::table('patient_portal_invitations', fn (Blueprint $t) => $t->char('token_hash', 64)->nullable()->change());
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_consents');
        Schema::dropIfExists('audit_events');
        // Pruned invitation hashes cannot be reconstructed. Keep the safe nullable column.
    }
};
