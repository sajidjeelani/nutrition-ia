<?php

// Read-only, fictional consultation metadata; patient identities live in patient-preview.
$records = [];
foreach ((require __DIR__.'/patient-preview.php')['patients'] as $index => $patient) {
    foreach ([0, 28, 56] as $visit => $days) {
        $records[] = [
            'id' => $patient['id'].'-'.($visit + 1),
            'patient_id' => $patient['id'],
            'date' => date('Y-m-d', strtotime($patient['last_consultation'].' -'.$days.' days')),
            'duration' => 25 + ($index % 4) * 5,
            'type' => $visit === 2 ? 'initial' : 'followup',
            'mode' => $index % 2 ? 'remote' : 'inperson',
            'status' => ['awaiting', 'reviewed', 'approved', 'draft', 'inprogress'][($index + $visit) % 5],
        ];
    }
}
return ['records' => $records];
