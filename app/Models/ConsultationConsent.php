<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ConsultationConsent extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['recorded_at' => 'datetime', 'withdrawn_at' => 'datetime']; }
    protected static function booted(): void { static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid()); }
}
