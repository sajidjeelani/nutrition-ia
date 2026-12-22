<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PrivacyExport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['categories' => 'array', 'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'pruned_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::uuid());
    }

    public function getRouteKeyName()
    {
        return 'public_id';
    }
}
