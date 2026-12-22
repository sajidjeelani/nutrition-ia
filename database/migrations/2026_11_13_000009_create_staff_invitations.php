<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Additive: production staff onboarding by single-use invitation. Only the token hash is stored. */
    public function up(): void
    {
        if (Schema::hasTable('staff_invitations')) {
            return;
        }
        Schema::create('staff_invitations', function (Blueprint $t) {
            $t->id();
            $t->uuid('public_id')->unique();
            $t->foreignId('practice_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('email', 180);
            $t->string('role', 20);
            $t->string('profession', 180)->nullable();
            $t->string('registration_number', 80)->nullable();
            $t->string('locale', 5);
            $t->char('token_hash', 64)->unique();
            $t->string('status', 20)->default('pending');
            $t->string('delivery', 20);
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->foreignId('accepted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['practice_id', 'status']);
            $t->index(['email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_invitations');
    }
};
