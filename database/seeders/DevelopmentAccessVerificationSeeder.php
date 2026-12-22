<?php

namespace Database\Seeders;

use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DevelopmentAccessVerificationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Development verification seed is local/testing only.');
        }
        DB::transaction(function () {
            $practice = Practice::firstOrCreate(['slug' => 'fictional-isolated-auth-qa'], ['name' => 'Cabinet Horizon — fictional access QA', 'status' => 'active', 'default_locale' => 'en', 'timezone' => 'Europe/Paris']);
            $user = User::firstOrCreate(['email' => 'alex.horizon@example.test'], ['name' => 'Alex Horizon — fictional', 'password' => 'Horizon-Local-2026!', 'locale' => 'en']);
            $m = PracticeMembership::firstOrNew(['practice_id' => $practice->id, 'user_id' => $user->id]);
            if (! $m->exists) {
                $m->fill(['role' => 'practitioner', 'status' => 'active', 'joined_at' => now()])->save();
            }
            $p = Practitioner::firstOrNew(['practice_id' => $practice->id, 'user_id' => $user->id]);
            if (! $p->exists) {
                $p->fill(['display_name' => $user->name, 'profession' => 'Fictional dietitian', 'locale' => 'en', 'status' => 'active'])->save();
            }
        });
    }
}
