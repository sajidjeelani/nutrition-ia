<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ClinicalDocument extends Model
{
    protected $fillable = ['template_id', 'template_snapshot', 'document_type', 'locale', 'title', 'document_date', 'recipient_name', 'recipient_role', 'recipient_practice', 'recipient_address', 'recipient_email', 'closing', 'internal_practitioner_note', 'patient_copy', 'include_patient', 'review_state'];

    protected function casts(): array
    {
        return ['template_snapshot' => 'array', 'review_state' => 'array', 'patient_copy' => 'boolean', 'include_patient' => 'boolean', 'version' => 'integer', 'document_date' => 'date', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function sections()
    {
        return $this->hasMany(ClinicalDocumentSection::class)->orderBy('position');
    }

    public function annotations()
    {
        return $this->hasMany(HealthLiteracyAnnotation::class);
    }
}
