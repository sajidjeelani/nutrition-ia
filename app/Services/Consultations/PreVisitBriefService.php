<?php
namespace App\Services\Consultations;

final class PreVisitBriefService
{
    public function forStoredPatient(\App\Models\Patient $patient): array
    {
        $previous=$patient->consultations()->where('practice_id',$patient->practice_id)->whereNotNull('saved_at')->with('documentation')->latest('started_at')->first();
        $content=$previous?->documentation?->content??[];
        $plan=$patient->nutritionPlans()->where('practice_id',$patient->practice_id)->where('status','approved')->latest('approved_at')->with('goals')->first();
        $checkins=[];
        if($plan){foreach(['mealCheckIns'=>'meal','goalCheckIns'=>'goal','dailyCheckIns'=>'daily'] as $relation=>$type){foreach($plan->$relation()->where('practice_id',$patient->practice_id)->where('patient_id',$patient->id)->orderByDesc('check_in_date')->orderByDesc('id')->limit(30)->get() as $row){$checkins[]=['type'=>$type,'date'=>$row->check_in_date->format('Y-m-d'),'status'=>$row->status,'note'=>$row->note];}}}
        return ['plan'=>$plan,'checkins'=>$checkins,'consultation'=>$previous,'follow_up'=>$content['follow_up']??$content['soap']['plan']??$content['adime']['monitoring_evaluation']??null,'goals'=>$content['nutrition_goals']??null];
    }

    public const SECTIONS = ['previous_consultation','previous_plan','open_goals','measurements','checkins','comments','follow_up'];

    public function forPatient(string $patientId, string $locale): array
    {
        $fixture = config('previsit-preview.'.$patientId);
        $sections = array_fill_keys(self::SECTIONS, []);
        $brief = ['patient_id'=>$patientId,'previous_visit'=>null,'previous_plan'=>null,'sections'=>$sections,'review_today'=>[],
            'counts'=>['recorded'=>0,'completed'=>0,'partial'=>0,'skipped'=>0,'open_goals'=>0]];
        if (!$fixture) return $brief;
        $text = fn(string $key) => trans('previsit.fixture.'.$key, [], $locale);
        $entry = fn(string $value,string $type,string $id,?string $date=null) => ['value'=>$value,'source_type'=>$type,'source_id'=>$id,'date'=>$date];
        $visit=$fixture['previous_visit']; $brief['previous_visit']=$visit['date'];
        foreach (['summary_key','outcome_key'] as $key) $sections['previous_consultation'][]=$entry($text($visit[$key]),'previous_consultation',$visit['id'],$visit['date']);
        $plan=$fixture['plan'];
        if ($plan['approved']) {
            $brief['previous_plan']=['plan_title'=>$text($plan['plan_title_key']),'plan_summary'=>$text($plan['plan_summary_key']),'primary_goals'=>implode("\n",array_map(fn($goal)=>$text($goal['key']),$plan['goals'])),
                'meal_days'=>array_map(fn($day)=>['day'=>$day['day'],'meals'=>array_map(fn($meal)=>['meal_type'=>$meal['meal_type'],'title'=>$text($meal['title_key']),'description'=>null,'ingredients'=>array_map(fn($ingredient)=>['name'=>$text($ingredient['name_key']),'amount'=>$ingredient['amount'],'unit'=>$ingredient['unit']],$meal['ingredients']),'portion_guidance'=>$meal['portion_guidance'],'preparation_steps'=>$meal['preparation_steps'],'notes'=>$meal['notes']],$day['meals'])],$plan['meal_days'])];
            $sections['previous_plan'][]=$entry($brief['previous_plan']['plan_title'],'previous_plan',$plan['id']);
            $sections['previous_plan'][]=$entry($brief['previous_plan']['plan_summary'],'previous_plan',$plan['id']);
            foreach ($plan['goals'] as $goal) {
                $latest=null;
                foreach ($fixture['engagement'] as $snapshot) foreach ($snapshot['goals'] as $checkin) if ($checkin['goal_id']===$goal['id']) $latest=$checkin+['source_id'=>$snapshot['id'],'date'=>$snapshot['date']];
                $status=trans('engagement.goal_statuses.'.($latest['status']??'unmarked'),[],$locale);
                $item=$entry($text($goal['key']),'previous_plan',$goal['id']);$item['status']=$status;$item['status_source']=$latest;
                $sections['open_goals'][]=$item;
                if (($latest['status']??'unmarked')!=='on_track') $brief['review_today'][]=$item;
            }
            $brief['counts']['open_goals']=count($sections['open_goals']);
        }
        foreach ($fixture['measurements'] as $measurement) {
            $item=$entry($measurement['value'].' '.$measurement['unit'],'measurement',$measurement['id'],$measurement['date']);
            $item['type']=$measurement['type'];$sections['measurements'][]=$item;
        }
        foreach ($fixture['engagement'] as $snapshot) {
            foreach ($snapshot['meals'] as $index=>$meal) {
                $sourceMeal=$plan['meal_days'][0]['meals'][$index]??null;
                if (!$sourceMeal || $meal['status']==='not_yet') continue;
                ++$brief['counts']['recorded']; ++$brief['counts'][$meal['status']];
                $item=$entry(trans('nutrition_plan.meal_types.'.$sourceMeal['meal_type'],[],$locale).' — '.trans('engagement.meal_statuses.'.$meal['status'],[],$locale),'patient_checkin',$snapshot['id'],$snapshot['date']);
                $sections['checkins'][]=$item;
                if ($meal['note_key']) $sections['comments'][]=$entry($text($meal['note_key']),'patient_comment',$snapshot['id'],$snapshot['date']);
            }
            if ($snapshot['daily']['status']!=='unmarked') $sections['checkins'][]=$entry(trans('previsit.daily',[],$locale).' — '.trans('engagement.daily_statuses.'.$snapshot['daily']['status'],[],$locale),'patient_checkin',$snapshot['id'],$snapshot['date']);
            if ($snapshot['daily']['note_key']) $sections['comments'][]=$entry($text($snapshot['daily']['note_key']),'patient_comment',$snapshot['id'],$snapshot['date']);
        }
        foreach (array_merge($fixture['follow_up_items'],$fixture['unresolved']) as $item) {
            if ($item['status']!=='open') continue;
            $record=$entry($text($item['key']),'practitioner_follow_up',$item['id']);$sections['follow_up'][]=$record;$brief['review_today'][]=$record;
        }
        $brief['sections']=$sections;
        return $brief;
    }

    // Server resolves only allowlisted selections from its own fixture, never browser-supplied history text.
    public function selected(string $patientId,string $locale,array $keys): array
    {
        return array_intersect_key($this->forPatient($patientId,$locale)['sections'],array_flip(array_intersect(self::SECTIONS,$keys)));
    }
}
