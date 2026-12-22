<?php
// Structured preview templates; no patient records or permanent template storage.
$definitions = [
    'gp_progress_letter' => ['external', false, ['reason','summary','findings','goals','interventions','progress','monitoring']],
    'referral_response' => ['external', false, ['acknowledgement','reason','findings','interventions','agreed_plan','monitoring','communication']],
    'nutrition_care_plan' => ['patient', true, ['goals','considerations','agreed_plan','meal_strategy','monitoring','follow_up','guidance','practitioner_notes']],
    'consultation_summary' => ['internal', true, ['summary','findings','agreed_plan','monitoring']],
    'simple_consultation_summary' => ['patient', true, ['summary','extra_details']],
    'progress_note' => ['internal', false, ['changes','status','goals','measurements','interventions','monitoring','follow_up']],
];
$templates=[];
foreach ($definitions as $id=>[$recipient,$visible,$sections]) $templates[$id]=[
    'id'=>$id,'document_type'=>$id,'localized_name'=>'clinical_documents.types.'.$id.'.name',
    'description'=>'clinical_documents.types.'.$id.'.description','sections'=>$sections,
    'required_sections'=>[$sections[0]],'patient_visible'=>$visible,'recipient_type'=>$recipient,
];
// The streamlined stored document uses the consultation-summary type for patient access.
$templates['simple_consultation_summary']['document_type'] = 'consultation_summary';
$templates['simple_consultation_summary']['localized_name'] = 'simple_document.title';
$templates['simple_consultation_summary']['description'] = 'simple_document.title';
return $templates;
