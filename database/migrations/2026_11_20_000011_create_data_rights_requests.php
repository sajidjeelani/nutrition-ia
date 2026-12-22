<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_rights_requests', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->foreign(['patient_id', 'practice_id'], 'rights_patient_owner')->references(['id', 'practice_id'])->on('patients')->restrictOnDelete();
            $t->unique(['id', 'practice_id', 'patient_id'], 'rights_owner');
            foreach (['requesting_user_id', 'verified_by_user_id', 'assigned_to_user_id', 'reviewed_by_user_id'] as $column) {
                $t->foreignId($column)->nullable()->constrained('users')->restrictOnDelete();
            }
            $t->string('type', 30);
            $t->string('status', 40)->default('submitted');
            $t->string('source', 20)->default('patient_portal');
            $t->text('explanation')->nullable();
            $t->string('decision', 30)->nullable();
            $t->string('decision_reason_code', 40)->nullable();
            $t->text('decision_notes')->nullable();
            $t->string('completion_reference', 120)->nullable();
            foreach (['requested_at', 'identity_verified_at', 'reviewed_at', 'completed_at', 'closed_at'] as $column) {
                $t->timestamp($column)->nullable();
            }
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['practice_id', 'status', 'requested_at'], 'rights_queue');
        });
        Schema::create('data_rights_events', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->unsignedBigInteger('data_rights_request_id');
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->foreign(['data_rights_request_id', 'practice_id', 'patient_id'], 'rights_event_owner')->references(['id', 'practice_id', 'patient_id'])->on('data_rights_requests')->restrictOnDelete();
            $t->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $t->string('action', 40);
            $t->string('from_status', 40)->nullable();
            $t->string('to_status', 40);
            $t->string('reason_code', 40)->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('privacy_exports', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->unsignedBigInteger('data_rights_request_id');
            $t->unsignedBigInteger('practice_id');
            $t->unsignedBigInteger('patient_id');
            $t->foreign(['data_rights_request_id', 'practice_id', 'patient_id'], 'privacy_export_owner')->references(['id', 'practice_id', 'patient_id'])->on('data_rights_requests')->restrictOnDelete();
            $t->foreignId('generated_by_user_id')->constrained('users')->restrictOnDelete();
            $t->json('categories');
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('pruned_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Privacy evidence rollback requires an explicit retention/recovery review.');
    }
};
