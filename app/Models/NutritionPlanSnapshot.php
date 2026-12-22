<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class NutritionPlanSnapshot extends Model
{
    public $timestamps = false;

    protected $casts = [
        'payload' => 'array',
        'plan_version' => 'integer',
        'schema_version' => 'integer',
        'approved_at' => 'immutable_datetime',
    ];

    protected static function booted(): void
    {
        $immutable = static fn () => throw new LogicException('Approved nutrition snapshots are immutable.');
        static::updating($immutable);
        static::deleting($immutable);
    }
}
