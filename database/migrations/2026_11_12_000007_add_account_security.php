<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['two_factor_secret', 'two_factor_recovery_codes'] as $column) {
            if (! Schema::hasColumn('users', $column)) Schema::table('users', fn(Blueprint $t) => $t->text($column)->nullable());
        }
        foreach (['two_factor_confirmed_at', 'two_factor_recovery_acknowledged_at'] as $column) {
            if (! Schema::hasColumn('users', $column)) Schema::table('users', fn(Blueprint $t) => $t->timestamp($column)->nullable());
        }
        if (! Schema::hasTable('password_reset_tokens')) Schema::create('password_reset_tokens', function(Blueprint $t) {
            $t->string('email',180)->primary(); $t->string('token'); $t->timestamp('created_at')->nullable();
        });
    }
    public function down(): void {
        // Deliberately preserve security/recovery data. Rollback requires a reviewed recovery plan.
        throw new \RuntimeException('Account security rollback requires explicit review.');
    }
};
