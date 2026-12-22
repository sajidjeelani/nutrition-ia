<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DataRightsRequest extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['explanation' => 'encrypted', 'decision_notes' => 'encrypted', 'requested_at' => 'datetime', 'identity_verified_at' => 'datetime', 'reviewed_at' => 'datetime', 'completed_at' => 'datetime', 'closed_at' => 'datetime', 'version' => 'integer'];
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

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function events()
    {
        return $this->hasMany(DataRightsEvent::class)->orderBy('id');
    }

    public function exports()
    {
        return $this->hasMany(PrivacyExport::class);
    }
}
