<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->engine = 'InnoDB';
                $t->id();
                $t->uuid('public_id')->unique();
                $t->string('name', 120);
                $t->string('email', 180)->unique();
                $t->string('password');
                $t->string('locale', 10)->default('fr');
                $t->string('status', 20)->default('active');
                $t->timestamp('email_verified_at')->nullable();
                $t->rememberToken();
                $t->timestamp('last_login_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('practice_memberships')) {
            Schema::create('practice_memberships', function (Blueprint $t) {
                $t->engine = 'InnoDB';
                $t->id();
                $t->uuid('public_id')->unique();
                $t->foreignId('practice_id')->constrained()->restrictOnDelete();
                $t->foreignId('user_id')->constrained()->restrictOnDelete();
                $t->string('role', 20);
                $t->string('status', 20)->default('active');
                $t->timestamp('joined_at')->nullable();
                $t->timestamps();
                $t->unique(['practice_id', 'user_id']);
                $t->index(['user_id', 'status']);
            });
        }

        // MySQL DDL is not transactional. Resume a partially applied first run safely.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            foreach (['users', 'practice_memberships'] as $table) {
                $engine = DB::selectOne('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table]);
                if (strtolower($engine->ENGINE) !== 'innodb') {
                    DB::statement('ALTER TABLE `'.$table.'` ENGINE=InnoDB');
                }
            }
            foreach (['practice_id' => 'practices', 'user_id' => 'users'] as $column => $table) {
                if (! collect(Schema::getForeignKeys('practice_memberships'))->contains(fn ($fk) => $fk['columns'] === [$column])) {
                    Schema::table('practice_memberships', fn (Blueprint $t) => $t->foreign($column)->references('id')->on($table)->restrictOnDelete());
                }
            }
        }
        if (! Schema::hasColumn('practitioners', 'user_id')) {
            Schema::table('practitioners', fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable());
        }
        if (! collect(Schema::getIndexes('practitioners'))->contains(fn ($i) => $i['unique'] && $i['columns'] === ['practice_id', 'user_id'])) {
            Schema::table('practitioners', fn (Blueprint $t) => $t->unique(['practice_id', 'user_id']));
        }
        if (! collect(Schema::getForeignKeys('practitioners'))->contains(fn ($fk) => $fk['columns'] === ['user_id'])) {
            Schema::table('practitioners', fn (Blueprint $t) => $t->foreign('user_id')->references('id')->on('users')->restrictOnDelete());
        }
        if (! collect(Schema::getForeignKeys('practitioners'))->contains(fn ($fk) => $fk['name'] === 'practitioner_membership')) {
            Schema::table('practitioners', fn (Blueprint $t) => $t->foreign(['practice_id', 'user_id'], 'practitioner_membership')->references(['practice_id', 'user_id'])->on('practice_memberships')->restrictOnDelete());
        }

    }

    public function down(): void
    {
        Schema::table('practitioners', function (Blueprint $t) {
            $t->dropForeign('practitioner_membership');
            $t->dropUnique(['practice_id', 'user_id']);
            $t->dropConstrainedForeignId('user_id');
        });
        Schema::dropIfExists('practice_memberships');
        Schema::dropIfExists('users');
    }
};
