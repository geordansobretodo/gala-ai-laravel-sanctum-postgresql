<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'sex',
    'gender',
    'birthdate',
    'phone',
    'address',
    'account_status',
    'avatar_path',
    'travel_preferences',
    'preferences_completed_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    protected $appends = ['age', 'avatar_url', 'needs_preferences_onboarding'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birthdate' => 'date:Y-m-d',
            'password' => 'hashed',
            'travel_preferences' => 'array',
            'preferences_completed_at' => 'datetime',
        ];
    }

    public function getNeedsPreferencesOnboardingAttribute(): bool
    {
        return $this->preferences_completed_at === null;
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birthdate ? Carbon::parse($this->birthdate)->age : null;
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar_path) {
            return url('storage/' . ltrim($this->avatar_path, '/'));
        }
        return url('images/gala/default.jpg');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_has_roles', 'user_id', 'role_id');
    }

    public function savedPlaces()
    {
        return $this->hasMany(SavedPlace::class);
    }
}
