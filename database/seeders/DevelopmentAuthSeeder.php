<?php

namespace Database\Seeders;

use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DevelopmentAuthSeeder extends Seeder
{
    public const EMAIL = 'camille.bernard@example.test';

    public const PASSWORD = 'Seve-Local-2026!'; // FOR LOCAL DEVELOPMENT ONLY. Never used in production.

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Development authentication seed is local/testing only.');
        }
        DB::transaction(function () {
            $p = Practitioner::where('display_name', config('clinical.development_practitioner'))->whereHas('practice', fn ($q) => $q->where('slug', config('clinical.development_practice')))->firstOrFail();
            $u = User::firstOrCreate(['email' => self::EMAIL], ['name' => $p->display_name, 'password' => self::PASSWORD, 'locale' => $p->locale]);
            $m = PracticeMembership::firstOrNew(['practice_id' => $p->practice_id, 'user_id' => $u->id]);
            if (! $m->exists) {
                $m->role = 'owner';
                $m->status = 'active';
                $m->joined_at = now();
                $m->save();
            }
            if ($p->user_id && $p->user_id !== $u->id) {
                throw new \RuntimeException('Existing practitioner linkage cannot be reassigned.');
            }
            if (! $p->user_id) {
                $p->user_id = $u->id;
                $p->save();
            }
        });
    }
}
