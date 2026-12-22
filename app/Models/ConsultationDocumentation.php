<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsultationDocumentation extends Model
{
    use HasFactory;

    protected $fillable = ['content', 'review', 'status'];

    protected function casts(): array
    {
        return ['content' => 'array', 'review' => 'array'];
    }

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }
}
