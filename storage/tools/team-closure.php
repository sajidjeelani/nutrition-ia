<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Schema};
$path=storage_path('app/private/phase1e4-browser-baseline-20261116.json');
$tables=['users','practices','practitioners','practice_memberships','patients','consultations','nutrition_plans','nutrition_plan_days','nutrition_plan_meals','nutrition_plan_ingredients','nutrition_goals','clinical_documents','meal_check_ins','goal_check_ins','daily_check_ins'];
if (($argv[1]??'')==='baseline') {
    if (is_file($path)) throw new RuntimeException('Baseline exists; refusing overwrite');
    $snapshot=[];
    foreach ($tables as $table) {
        $columns=Schema::getColumnListing($table);
        if ($table==='users') $columns=array_values(array_diff($columns,['password','remember_token','two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at','two_factor_recovery_acknowledged_at','email_verified_at','updated_at','last_login_at']));
        $rows=[];
        foreach (DB::table($table)->select($columns)->cursor() as $row) $rows[$row->id]=hash('sha256',json_encode((array)$row));
        $snapshot[$table]=['columns'=>$columns,'rows'=>$rows];
    }
    file_put_contents($path,json_encode($snapshot,JSON_THROW_ON_ERROR));
    echo 'Current browser-QA baseline captured; original IDs and hashes only, historical baselines untouched.'.PHP_EOL;
} elseif (is_file($path)) {
    $changed=[];
    foreach (json_decode(file_get_contents($path),true) as $table=>$data) {
        foreach ($data['rows'] as $id=>$hash) {
            $row=DB::table($table)->select($data['columns'])->where('id',$id)->first();
            if (!$row || !hash_equals($hash,hash('sha256',json_encode((array)$row)))) $changed[]=$table.':'.$id;
        }
    }
    echo $changed?'Changed pre-existing rows: '.implode(', ',$changed).PHP_EOL:'PASS: all pre-existing baseline identities, memberships and clinical rows preserved.'.PHP_EOL;
}
foreach (DB::table('staff_invitations')->where('email','like','%closure%20261116@example.test')->orderBy('id')->get(['id','email','role','status','delivery','practice_id','accepted_user_id','expires_at','token_hash']) as $i) {
    $uid=$i->accepted_user_id;
    echo json_encode(['invitation_id'=>$i->id,'email'=>$i->email,'role'=>$i->role,'status'=>$i->status,'delivery'=>$i->delivery,'practice_id'=>$i->practice_id,'hash_only_format'=>(bool)preg_match('/^[a-f0-9]{64}$/D',$i->token_hash),'expiry'=>$i->expires_at,'users_for_email'=>DB::table('users')->where('email',$i->email)->count(),'memberships'=>$uid?DB::table('practice_memberships')->where('user_id',$uid)->count():0,'profiles'=>$uid?DB::table('practitioners')->where('user_id',$uid)->count():0,'membership_matches_practice_role'=>$uid?DB::table('practice_memberships')->where('user_id',$uid)->where('practice_id',$i->practice_id)->where('role',$i->role)->where('status','active')->count()===1:false,'profile_matches_practice'=>$uid?DB::table('practitioners')->where('user_id',$uid)->where('practice_id',$i->practice_id)->where('status','active')->count()===1:false,'verified'=>$uid?(bool)DB::table('users')->where('id',$uid)->value('email_verified_at'):false,'mfa_confirmed'=>$uid?(bool)DB::table('users')->where('id',$uid)->value('two_factor_confirmed_at'):false,'recovery_acknowledged'=>$uid?(bool)DB::table('users')->where('id',$uid)->value('two_factor_recovery_acknowledged_at'):false],JSON_THROW_ON_ERROR).PHP_EOL;
}
foreach (['team.invitation_created','team.invitation_revoked','team.invitation_accepted'] as $action) echo $action.': '.DB::table('audit_events')->where('action',$action)->count().PHP_EOL;
$other=DB::table('patients')->where('practice_id','!=',1)->first(['practice_id','public_id']);
echo 'Existing other-practice patient fixture: '.json_encode($other,JSON_THROW_ON_ERROR).PHP_EOL;
