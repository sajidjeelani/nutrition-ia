<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$state=DB::table('users')->where('email','practitioner.qa@example.test')->selectRaw('id, two_factor_confirmed_at IS NOT NULL AS confirmed, two_factor_recovery_acknowledged_at IS NOT NULL AS acknowledged, email_verified_at IS NOT NULL AS verified')->first();
echo json_encode($state,JSON_THROW_ON_ERROR).PHP_EOL;
foreach(['security.mfa_enrollment_started','security.mfa_enabled','security.mfa_recovery_used','security.mfa_recovery_regenerated','authentication.password_reset_completed','account.email_verified','authentication.login_success'] as $action) echo $action.': '.DB::table('audit_events')->where('actor_user_id',$state->id)->where('action',$action)->count().PHP_EOL;
echo 'Latest successful login audit: '.DB::table('audit_events')->where('actor_user_id',$state->id)->where('action','authentication.login_success')->max('occurred_at').PHP_EOL;
