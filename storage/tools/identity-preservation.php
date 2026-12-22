<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\{DB,Schema};
$file=storage_path('app/private/phase1e3-preservation.json');
if (($argv[1]??'')==='before') {
    $snapshot=[];
    foreach(Schema::getTableListing(DB::connection()->getDatabaseName(), false) as $table) {
        if ($table==='migrations' || $table==='password_reset_tokens') continue;
        $columns=Schema::getColumnListing($table); $rows=DB::table($table)->select($columns)->cursor()->map(fn($r)=>hash('sha256',json_encode((array)$r)))->sort()->values()->all();
        $snapshot[$table]=['columns'=>$columns,'count'=>count($rows),'hash'=>hash('sha256',json_encode($rows))];
    }
    file_put_contents($file,json_encode($snapshot,JSON_PRETTY_PRINT));
    echo 'Baseline stored: '.count($snapshot).' tables, hashes only.'.PHP_EOL;
} else {
    $snapshot=json_decode(file_get_contents($file),true); $failed=[];
    foreach($snapshot as $table=>$expected) {
        $rows=DB::table($table)->select($expected['columns'])->cursor()->map(fn($r)=>hash('sha256',json_encode((array)$r)))->sort()->values()->all();
        if (count($rows)!==$expected['count'] || hash('sha256',json_encode($rows))!==$expected['hash']) $failed[]=$table;
    }
    echo $failed?'Changed original rows: '.implode(', ',$failed).PHP_EOL:'PASS: every original row and column preserved.'.PHP_EOL;
    exit($failed?1:0);
}
