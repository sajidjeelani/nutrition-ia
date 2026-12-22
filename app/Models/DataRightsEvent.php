<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataRightsEvent extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Privacy history is append-only.'));
        static::deleting(fn () => throw new \LogicException('Privacy history is append-only.'));
    }

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
