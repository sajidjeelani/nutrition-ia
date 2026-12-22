<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$user=DB::table('users')->where('email','lea.martin@example.test')->first(['id','status','email_verified_at','last_login_at']);
if (!$user) { echo 'Existing fictional patient account missing.'.PHP_EOL; exit(1); }
$patient=DB::table('patients')->where('user_id',$user->id)->first(['id','practice_id','portal_status']);
echo json_encode(['user_id'=>$user->id,'status'=>$user->status,'verified'=>(bool)$user->email_verified_at,'last_login_at'=>$user->last_login_at,'patient'=>$patient,'latest_login_audit'=>DB::table('audit_events')->where('actor_user_id',$user->id)->where('action','authentication.login_success')->max('occurred_at')],JSON_THROW_ON_ERROR).PHP_EOL;
