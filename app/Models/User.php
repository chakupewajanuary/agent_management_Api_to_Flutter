<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */

    use HasFactory;

    protected $fillable = [
        'fullname',
        'username',
        'phone',
        'email',
        'password',
        'role',
        'status'
    ];

    public function agent()
    {
        return $this->hasOne(Agent::class);
    }

    public function assistant()
    {
        return $this->hasOne(Assistant::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'recorded_by');
    }

    public function dailyReconciliations()
    {
        return $this->hasMany(DailyReconciliation::class, 'recorded_by');
    }

    public function approvedReconciliations()
    {
        return $this->hasMany(DailyReconciliation::class, 'approved_by');
    }

    public function notifications()
{
    return $this->hasMany(Notification::class);
}


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
