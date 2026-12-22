<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    use \Illuminate\Notifications\Notifiable, \Laravel\Fortify\TwoFactorAuthenticatable;

    protected $fillable = ['name', 'email', 'password', 'locale'];

    protected $attributes = ['status' => 'active', 'locale' => 'fr'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'two_factor_confirmed_at'=>'datetime', 'two_factor_recovery_acknowledged_at'=>'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function ($u) {
            $u->public_id ??= (string) Str::uuid();
        });
        static::saving(function ($u) {
            $u->email = Str::lower(trim($u->email));
        });
    }

    public function patient() { return $this->hasOne(Patient::class); }

    public function sendEmailVerificationNotification(): void
    {
        if (!app(\App\Services\Access\AccountIdentity::class)->eligible($this,false)) return;
        $url=app(\App\Services\Access\AccountLinks::class)->url('identity.verify.fulfill', ['locale'=>$this->locale,'id'=>$this->id,'hash'=>sha1($this->getEmailForVerification())],true);
        app(\App\Services\Access\AccountMail::class)->send($this,'verify',$url);
    }

    public function sendPasswordResetNotification($token): void
    {
        $identity=app(\App\Services\Access\AccountIdentity::class);
        $patient=$identity->eligible($this,true);
        if (!$patient && !$identity->eligible($this,false)) return;
        $url=app(\App\Services\Access\AccountLinks::class)->url($patient?'patient.password.reset':'identity.password.reset',['locale'=>$this->locale,'token'=>$token,'email'=>$this->email]);
        app(\App\Services\Access\AccountMail::class)->send($this,'reset',$url);
    }

    public function memberships()
    {
        return $this->hasMany(PracticeMembership::class);
    }

    public function practitioners()
    {
        return $this->hasMany(Practitioner::class);
    }
}
