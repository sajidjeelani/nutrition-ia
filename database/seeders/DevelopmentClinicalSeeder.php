<?php

namespace Database\Seeders;

use App\Models\Practice;
use Illuminate\Database\Seeder;

final class DevelopmentClinicalSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Development seed is local/testing only.');
        }
        $practice = Practice::firstOrCreate(['slug' => config('clinical.development_practice')], ['name' => 'Sève', 'default_locale' => 'fr', 'timezone' => 'Europe/Paris', 'status' => 'active']);
        $practice->practitioners()->firstOrCreate(['display_name' => config('clinical.development_practitioner')], ['profession' => 'Diététicienne — exemple fictif', 'locale' => 'fr', 'status' => 'active']);
        $practice->patients()->firstOrCreate(['external_reference' => 'fictional-lea'], ['first_name' => 'Léa', 'last_name' => 'Martin', 'email' => 'lea.martin@example.test', 'preferred_language' => 'fr', 'status' => 'active']);
    }
}
