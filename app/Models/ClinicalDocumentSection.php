<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ClinicalDocumentSection extends Model
{
    protected $fillable = ['section_key', 'heading', 'content', 'position', 'review_status', 'needs_changes', 'patient_visible', 'source_references', 'warnings'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'needs_changes' => 'boolean', 'patient_visible' => 'boolean', 'source_references' => 'array', 'warnings' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function document()
    {
        return $this->belongsTo(ClinicalDocument::class, 'clinical_document_id');
    }
}
