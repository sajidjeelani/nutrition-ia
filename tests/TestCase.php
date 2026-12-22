<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Simulate production only after supplying safe configuration; SQLite stays isolated. */
    protected function productionConfiguration(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['mfa.staff_required'=>true,'mfa.verified_email_required'=>true]);
        config(['app.debug'=>false,'app.url'=>'https://seve.example','session.secure'=>true,'session.http_only'=>true,'session.same_site'=>'lax','session.driver'=>'file','security.https_required'=>true,'security.development_routes'=>false,'security.invitation_sender'=>'disabled','security.provider_mock'=>false]);
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            foreach (\App\Models\User::where('email','like','%@example.test')->get() as $user) {
                \Illuminate\Support\Facades\DB::table('users')->where('id',$user->id)->update(['email'=>str_replace('@example.test','@production-fixture.invalid',$user->email)]);
            }
        }
        \Illuminate\Support\Facades\URL::forceScheme('https');
        \Illuminate\Support\Facades\URL::forceRootUrl('https://seve.example');
        $this->withServerVariables(['HTTPS'=>'on','SERVER_PORT'=>443,'HTTP_HOST'=>'seve.example','SERVER_NAME'=>'seve.example']);
        // A previously authenticated production fixture must satisfy the new identity gate.
        // This only prepares isolated test data; authorization and CSRF remain enabled.
        $actor=\Illuminate\Support\Facades\Auth::user();
        if ($actor && !$actor->patient()->exists()) {
            $actor->refresh()->forceFill([
                'email_verified_at'=>now(),
                'two_factor_secret'=>\Illuminate\Support\Facades\Crypt::encrypt(app(\Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider::class)->generateSecretKey()),
                'two_factor_recovery_codes'=>\Illuminate\Support\Facades\Crypt::encrypt('[]'),
                'two_factor_confirmed_at'=>now(),'two_factor_recovery_acknowledged_at'=>now(),
            ])->save();
            session()->put('security.mfa_stamp',app(\App\Services\Access\AccountIdentity::class)->stamp($actor));
        }
        $this->app->instance('env', 'production');
    }
}
