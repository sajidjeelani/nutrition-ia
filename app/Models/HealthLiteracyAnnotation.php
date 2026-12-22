<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class HealthLiteracyAnnotation extends Model
{
    protected $fillable = ['source_section', 'source_signature', 'source_digest', 'term', 'occurrence_index', 'start_offset', 'end_offset', 'explanation', 'locale', 'review_status', 'origin'];

    protected function casts(): array
    {
        return ['occurrence_index' => 'integer', 'start_offset' => 'integer', 'end_offset' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function document()
    {
        return $this->belongsTo(ClinicalDocument::class, 'clinical_document_id');
    }

    public function plan()
    {
        return $this->belongsTo(NutritionPlan::class, 'nutrition_plan_id');
    }

    public function section()
    {
        return $this->belongsTo(ClinicalDocumentSection::class, 'clinical_document_section_id');
    }

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class, 'created_by_practitioner_id');
    }
}
