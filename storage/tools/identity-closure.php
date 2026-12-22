<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Schema};
$file=storage_path('app/private/phase1e3-closure-baseline.json');
$snapshot=[];
foreach (Schema::getTableListing(DB::connection()->getDatabaseName(),false) as $table) {
    if (in_array($table,['audit_events','sessions','cache','cache_locks','password_reset_tokens','migrations','jobs','failed_jobs','job_batches'])) continue;
    $columns=Schema::getColumnListing($table);
    if ($table==='users') $columns=array_values(array_diff($columns,['password','remember_token','two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at','two_factor_recovery_acknowledged_at','email_verified_at','updated_at','last_login_at']));
    $rows=DB::table($table)->select($columns)->cursor()->map(fn($r)=>hash('sha256',json_encode((array)$r)))->sort()->values()->all();
    $snapshot[$table]=['count'=>count($rows),'hash'=>hash('sha256',json_encode($rows))];
}
if (($argv[1]??'')==='baseline') {
    if (file_exists($file)) throw new RuntimeException('Closure baseline already exists; refusing overwrite');
    file_put_contents($file,json_encode($snapshot,JSON_PRETTY_PRINT));
    echo 'Closure-only baseline stored (not original pre-migration baseline): '.count($snapshot).' tables. Hashes/counts only.'.PHP_EOL;
} elseif (file_exists($file)) {
    $before=json_decode(file_get_contents($file),true);
    $changed=array_keys(array_filter($snapshot,fn($value,$key)=>($before[$key]??null)!==$value,ARRAY_FILTER_USE_BOTH));
    echo $changed?'Changed non-security data tables: '.implode(', ',$changed).PHP_EOL:'PASS: closure baseline identities, ownership and clinical data unchanged.'.PHP_EOL;
}
$u=App\Models\User::where('email','practitioner.qa@example.test')->firstOrFail();
echo 'QA practitioner recovery codes remaining: '.count($u->recoveryCodes()).PHP_EOL;
echo 'QA practitioner recovery-state fingerprint: '.hash('sha256',(string)$u->two_factor_recovery_codes).PHP_EOL;
