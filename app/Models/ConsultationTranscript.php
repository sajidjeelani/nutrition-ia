<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsultationTranscript extends Model
{
    use HasFactory;

    protected $fillable = ['content', 'language'];

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }
}
