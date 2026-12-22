<?php

namespace App\Services\Operations;

use Illuminate\Database\Connection;
use Illuminate\Support\Str;

/** Synthetic rows only. Called solely after RecoveryRehearsal has created an empty guarded QA database. */
final class RecoveryFixture
{
    public function seed(Connection $db): void
    {
        RecoveryRehearsal::validateName($db->getDatabaseName(), config('database.connections.mysql.database'));
        $db->transaction(function () use ($db) {
            $insert = function (string $table, array $data) use ($db) {
                return $db->table($table)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            };
            $uuid = fn () => (string) Str::uuid();
            $practice = $insert('practices', ['name' => 'Recovery QA fictional practice', 'slug' => 'recovery-qa']);
            // Unusable password: no persistent access credential is created by this rehearsal.
            $user = $insert('users', ['public_id' => $uuid(), 'name' => 'Fictional recovery practitioner', 'email' => 'recovery@example.test', 'password' => '!unusable-recovery-fixture']);
            $insert('practice_memberships', ['public_id' => $uuid(), 'practice_id' => $practice, 'user_id' => $user, 'role' => 'owner']);
            $practitioner = $insert('practitioners', ['practice_id' => $practice, 'user_id' => $user, 'display_name' => 'Fictional practitioner', 'profession' => 'QA']);
            $patient = $insert('patients', ['public_id' => (string) Str::ulid(), 'practice_id' => $practice, 'first_name' => 'Fictional', 'last_name' => 'Recovery']);
            $owner = ['practice_id' => $practice, 'patient_id' => $patient];
            $consultation = $insert('consultations', $owner + ['public_id' => (string) Str::ulid(), 'practitioner_id' => $practitioner, 'reason_for_visit' => 'Synthetic recovery verification']);
            $insert('consultation_transcripts', ['consultation_id' => $consultation, 'content' => 'Fictional recovery transcript']);
            $insert('consultation_documentations', ['consultation_id' => $consultation, 'content' => '{}', 'review' => '{}']);
            $plan = $insert('nutrition_plans', $owner + ['public_id' => $uuid(), 'consultation_id' => $consultation, 'practitioner_id' => $practitioner, 'content' => '{"plan_title":"Fictional recovery plan"}', 'locale' => 'fr']);
            $child = $owner + ['nutrition_plan_id' => $plan];
            $day = $insert('nutrition_plan_days', $child + ['public_id' => $uuid(), 'day_number' => 1]);
            $meal = $insert('nutrition_plan_meals', $child + ['public_id' => $uuid(), 'nutrition_plan_day_id' => $day, 'position' => 0, 'content' => '{"title":"Fictional oats"}', 'review_reasons' => '[]']);
            $insert('nutrition_plan_ingredients', $child + ['public_id' => $uuid(), 'nutrition_plan_meal_id' => $meal, 'position' => 0, 'name' => 'Oats', 'amount' => 40, 'unit' => 'g']);
            $goal = $insert('nutrition_goals', $child + ['public_id' => $uuid(), 'position' => 0, 'content' => 'Fictional breakfast goal']);
            $checkin = $child + ['check_in_date' => now()->toDateString(), 'note' => 'Fictional recovery comment'];
            $insert('meal_check_ins', $checkin + ['nutrition_plan_meal_id' => $meal, 'status' => 'completed']);
            $insert('goal_check_ins', $checkin + ['nutrition_goal_id' => $goal, 'status' => 'working']);
            $insert('daily_check_ins', $checkin + ['status' => 'okay']);
            $document = $insert('clinical_documents', $owner + ['public_id' => $uuid(), 'consultation_id' => $consultation, 'practitioner_id' => $practitioner, 'template_id' => 'qa', 'document_type' => 'letter', 'locale' => 'fr', 'title' => 'Fictional recovery letter']);
            $insert('clinical_document_sections', $owner + ['public_id' => $uuid(), 'clinical_document_id' => $document, 'section_key' => 'summary', 'heading' => 'Summary', 'content' => 'Fictional recovery content', 'position' => 0]);
            $insert('health_literacy_annotations', $owner + ['public_id' => $uuid(), 'created_by_practitioner_id' => $practitioner, 'source_type' => 'plan', 'source_public_id' => $db->table('nutrition_plans')->value('public_id'), 'nutrition_plan_id' => $plan, 'source_section' => 'primary_goals', 'source_signature' => '12345678', 'source_digest' => hash('sha256', 'fictional'), 'term' => 'breakfast', 'occurrence_index' => 0, 'start_offset' => 0, 'end_offset' => 9, 'explanation' => 'Fictional explanation', 'locale' => 'fr', 'review_status' => 'approved', 'origin' => 'manual']);
            $insert('staff_invitations', ['public_id' => $uuid(), 'practice_id' => $practice, 'name' => 'Fictional invitee', 'email' => 'invitee@example.test', 'role' => 'practitioner', 'locale' => 'fr', 'token_hash' => hash('sha256', random_bytes(32)), 'delivery' => 'disabled', 'expires_at' => now()->addHour(), 'invited_by_user_id' => $user]);
            $insert('patient_portal_invitations', $owner + ['public_id' => $uuid(), 'email' => 'patient@example.test', 'token_hash' => hash('sha256', random_bytes(32)), 'expires_at' => now()->addHour(), 'created_by_user_id' => $user]);
            $insert('trusted_devices', ['user_id' => $user, 'token_hash' => hash('sha256', random_bytes(32)), 'agent_hash' => hash('sha256', 'QA'), 'security_stamp' => hash('sha256', 'QA'), 'browser_summary' => 'QA', 'expires_at' => now()->addHour()]);
            $insert('consultation_consents', $owner + ['public_id' => $uuid(), 'consultation_id' => $consultation, 'recorded_by_user_id' => $user, 'status' => 'confirmed', 'recorded_at' => now()]);
            $db->table('audit_events')->insert($owner + ['id' => (string) Str::ulid(), 'occurred_at' => now(), 'actor_user_id' => $user, 'actor_type' => 'staff', 'action' => 'operations.recovery_fixture', 'event_key' => hash('sha256', random_bytes(32)), 'created_at' => now()]);
        });
    }
}
