<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Standard Laravel failed-job storage, ready for future reviewed Redis workloads.
        if (! Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            });
        }
        // WAMP may default to MyISAM; resume a partial first DDL run without dropping data.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $engine = DB::selectOne('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', ['failed_jobs']);
            if (strtolower($engine->ENGINE) !== 'innodb') {
                DB::statement('ALTER TABLE `failed_jobs` ENGINE=InnoDB');
            }
        }
        if (! collect(Schema::getIndexes('failed_jobs'))->contains(fn ($index) => $index['unique'] && $index['columns'] === ['uuid'])) {
            Schema::table('failed_jobs', fn (Blueprint $table) => $table->unique('uuid'));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Failed-job evidence rollback requires an explicit retention/recovery review.');
    }
};
