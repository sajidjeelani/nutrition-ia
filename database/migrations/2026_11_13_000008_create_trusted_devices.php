<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trusted_devices')) {
            return;
        }
        // Only hashes are stored: the raw token lives solely in the browser's encrypted HTTP-only cookie.
        Schema::create('trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('token_hash', 64)->unique();
            $t->char('agent_hash', 64);
            $t->char('security_stamp', 64);
            $t->string('browser_summary', 20);
            $t->timestamp('expires_at');
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_devices');
    }
};
