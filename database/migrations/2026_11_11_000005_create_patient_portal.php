<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->string('portal_status', 20)->default('disabled');
        });
        Schema::create('patient_portal_invitations', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->id();
            $t->uuid('public_id')->unique();
            $t->foreignId('practice_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('patient_id');
            $t->foreign(['patient_id', 'practice_id'], 'portal_invitation_patient')->references(['id', 'practice_id'])->on('patients')->restrictOnDelete();
            $t->string('email', 180);
            $t->char('token_hash', 64)->unique();
            $t->string('status', 20)->default('pending');
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_portal_invitations');
        Schema::table('patients', function (Blueprint $t) {
            $t->dropConstrainedForeignId('user_id');
            $t->dropColumn('portal_status');
        });
    }
};
