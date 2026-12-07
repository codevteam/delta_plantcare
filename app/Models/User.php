<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'mobile', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, CanResetPassword;

    public function plants()
    {
        return $this->hasMany(Plant::class);
    }

    public function fertilizers()
    {
        return $this->hasMany(Fertilizer::class);
    }

    public function settings()
    {
        return $this->hasOne(UserSetting::class);
    }

    public function careTasks()
    {
        return $this->hasMany(CareTask::class);
    }

    public function careRules()
    {
        return $this->hasMany(CareRule::class);
    }

    public function syncDevices()
    {
        return $this->hasMany(SyncDevice::class);
    }

    public function syncOperations()
    {
        return $this->hasMany(SyncOperation::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
