<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    public const UPDATED_AT = null;
    protected $guarded = ['id'];
    protected function casts(): array { return ['occurred_at' => 'datetime', 'metadata' => 'array']; }
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit events are append-only.'));
        static::deleting(fn () => throw new \LogicException('Audit events are append-only.'));
    }
    public function actor() { return $this->belongsTo(User::class, 'actor_user_id'); }
}
