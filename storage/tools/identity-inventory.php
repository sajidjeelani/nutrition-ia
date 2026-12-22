<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
echo 'Database: '.DB::connection()->getDatabaseName().PHP_EOL;
DB::connection()->getPdo(); echo 'Connection: PASS'.PHP_EOL;
foreach (['practices','practitioners','users','practice_memberships','patients','consultations','nutrition_plans','clinical_documents','meal_check_ins','goal_check_ins','daily_check_ins','password_reset_tokens'] as $table) echo $table.': '.DB::table($table)->count().PHP_EOL;
echo 'Confirmed MFA users: '.DB::table('users')->whereNotNull('two_factor_confirmed_at')->count().PHP_EOL;
echo 'Pending MFA setup users: '.DB::table('users')->whereNotNull('two_factor_secret')->whereNull('two_factor_confirmed_at')->count().PHP_EOL;
echo 'Verified identities: '.DB::table('users')->whereNotNull('email_verified_at')->count().PHP_EOL;
echo 'Reset request audit: '.DB::table('audit_events')->where('action','authentication.password_reset_requested')->count().PHP_EOL;
echo 'Local mail success audit: '.DB::table('audit_events')->where('action','mail.security_notification_queued')->count().PHP_EOL;
