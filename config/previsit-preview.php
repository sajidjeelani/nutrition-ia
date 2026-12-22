<?php
// Explicit fictional snapshot, not a persisted result from the engagement preview.
return ['lea-martin' => [
    'previous_visit' => ['id'=>'lea-martin-1','date'=>'2026-10-28','summary_key'=>'visit_summary','outcome_key'=>'visit_outcome'],
    'plan' => ['id'=>'fixture-plan-lea-1','approved'=>true,'plan_title_key'=>'plan_title','plan_summary_key'=>'plan_summary',
        'goals'=>[['id'=>'fixture-goal-1','key'=>'goal_breakfast','status'=>'on_track'],['id'=>'fixture-goal-2','key'=>'goal_protein','status'=>'working']],
        'meal_days'=>[['day'=>1,'meals'=>[['meal_type'=>'breakfast','title_key'=>'meal_title','ingredients'=>[['name_key'=>'oats','amount'=>null,'unit'=>null],['name_key'=>'yogurt','amount'=>null,'unit'=>null]],'portion_guidance'=>null,'preparation_steps'=>[],'notes'=>null]]]]],
    'measurements'=>[['id'=>'fixture-weight-1','date'=>'2026-10-28','type'=>'weight','value'=>64,'unit'=>'kg'],['id'=>'fixture-weight-0','date'=>'2026-09-30','type'=>'weight','value'=>65,'unit'=>'kg']],
    'engagement'=>[
        ['id'=>'fixture-checkin-1','date'=>'2026-10-29','meals'=>['0'=>['status'=>'completed','note_key'=>'meal_comment','photo'=>null]],'goals'=>[['goal_id'=>'fixture-goal-1','status'=>'on_track'],['goal_id'=>'fixture-goal-2','status'=>'working']],'daily'=>['status'=>'okay','note_key'=>'daily_comment']],
        ['id'=>'fixture-checkin-2','date'=>'2026-10-30','meals'=>['0'=>['status'=>'partial','note_key'=>null,'photo'=>null]],'goals'=>[],'daily'=>['status'=>'unmarked','note_key'=>null]],
        ['id'=>'fixture-checkin-3','date'=>'2026-10-31','meals'=>['0'=>['status'=>'completed','note_key'=>null,'photo'=>null]],'goals'=>[],'daily'=>['status'=>'unmarked','note_key'=>null]],
    ],
    'follow_up_items'=>[['id'=>'fixture-followup-1','key'=>'food_diary','status'=>'open'],['id'=>'fixture-followup-2','key'=>'discuss_breakfast','status'=>'open']],
    'unresolved'=>[['id'=>'fixture-open-1','key'=>'open_protein','status'=>'open']],
]];
