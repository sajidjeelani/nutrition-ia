<?php
namespace App\Services\Clinical;
use App\Models\{Consultation, ConsultationConsent};
use Illuminate\Support\Facades\{DB, Gate};
final class RecordingConsent
{
    public function current(Consultation $c): ?ConsultationConsent
    {
        return ConsultationConsent::where('consultation_id', $c->id)->where('practice_id', $c->practice_id)->where('patient_id', $c->patient_id)->where('consent_type', 'audio_recording')->orderByDesc('id')->first();
    }
    public function allowed(Consultation $c): bool
    {
        return ! in_array($c->status, ['completed', 'cancelled'], true) && $this->current($c)?->status === 'obtained';
    }
    public function change(Consultation $c, string $action): void
    {
        Gate::authorize('update', $c);
        DB::transaction(function () use ($c, $action) {
            $c = Consultation::whereKey($c->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($c->status, ['completed', 'cancelled'], true), 409);
            $current = $this->current($c);
            if ($action === 'withdraw') {
                if ($current?->status === 'obtained') $current->update(['status' => 'withdrawn', 'withdrawn_at' => now()]);
                return;
            }
            if ($current?->status !== 'obtained') ConsultationConsent::create([
                'consultation_id'=>$c->id, 'practice_id'=>$c->practice_id, 'patient_id'=>$c->patient_id,
                'recorded_by_user_id'=>auth()->id(), 'status'=>'obtained', 'consent_type'=>'audio_recording', 'recorded_at'=>now(),
            ]);
        });
    }
}
