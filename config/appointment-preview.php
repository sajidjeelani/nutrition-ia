<?php

// Fictional display fixtures only. Patient identities remain in patient-preview.php.
$patients = (require __DIR__.'/patient-preview.php')['patients'];
$consultations = (require __DIR__.'/consultation-preview.php')['records'];
$records = [];
foreach ($consultations as $index => $consultation) {
    $records[] = [
        'id' => 'visit-'.$consultation['id'], 'patient_id' => $consultation['patient_id'],
        'consultation_id' => $consultation['id'], 'date' => $consultation['date'],
        'time' => $index % 2 ? '14:00' : '10:00', 'duration' => $consultation['duration'],
        'type' => $consultation['type'], 'mode' => $consultation['mode'], 'status' => 'completed',
        'reason' => 'followup', 'reminder' => 'none',
    ];
}
foreach ($patients as $patient) {
    if (!$patient['next_appointment']) continue;
    [$date, $time] = explode('T', $patient['next_appointment']);
    $records[] = [
        'id' => 'next-'.$patient['id'], 'patient_id' => $patient['id'], 'consultation_id' => null,
        'date' => $date, 'time' => $time, 'duration' => 45, 'type' => 'followup',
        'mode' => $patient['language'] === 'en' ? 'remote' : 'inperson',
        'status' => 'to_confirm', 'reason' => 'followup', 'reminder' => '24',
    ];
}
// Deliberate overlap and a busy day demonstrate layout and local warning behavior.
foreach ([
    ['overlap-lea', 'lea-martin', '2026-11-19', '11:15', 60, 'nutrition_review', 'remote', 'confirmed'],
    ['review-nora', 'nora-petit', '2026-11-19', '14:00', 60, 'nutrition_review', 'inperson', 'scheduled'],
    ['today-lea', 'lea-martin', '2026-11-03', '09:00', 30, 'followup', 'inperson', 'completed'],
    ['today-emma', 'emma-garnier', '2026-11-03', '10:00', 45, 'other', 'remote', 'cancelled'],
    ['today-alex', 'alex-moreau', '2026-11-03', '15:00', 30, 'followup', 'remote', 'no_show'],
] as [$id, $patient, $date, $time, $duration, $type, $mode, $status]) {
    $records[] = ['id' => $id, 'patient_id' => $patient, 'consultation_id' => null,
        'date' => $date, 'time' => $time, 'duration' => $duration, 'type' => $type,
        'mode' => $mode, 'status' => $status, 'reason' => 'followup', 'reminder' => 'none'];
}
return ['initial_date' => '2026-11-18', 'records' => $records];
