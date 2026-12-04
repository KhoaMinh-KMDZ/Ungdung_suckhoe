<?php

namespace App\Models;

use App\Services\AdminDashboardStats;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;


class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';

    public const ROLE_COACH = 'coach';

    public const ROLE_ADMIN = 'admin';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $attributes = [
        'role' => self::ROLE_USER,
        'is_active' => true,
    ];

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
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Mass update qua query builder không phát sự kiện Eloquent.
        static::created(self::invalidateAccountStatistics(...));
        static::deleted(self::invalidateAccountStatistics(...));
        static::updated(function (self $user): void {
            if ($user->wasChanged('role')) {
                self::invalidateAccountStatistics($user);
            }
        });
    }

    private static function invalidateAccountStatistics(self $user): void
    {
        $user->getConnection()->afterCommit(fn() => Cache::forget(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
    }

    public function healthProfile(): HasOne
    {
        return $this->hasOne(HealthProfile::class);
    }

    public function weightLogs(): HasMany
    {
        return $this->hasMany(WeightLog::class);
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class, 'user_id');
    }

    public function coachedWorkoutPlans(): HasMany
    {
        return $this->hasMany(WorkoutPlan::class, 'coach_id');
    }

    public function workoutEnrollments(): HasMany
    {
        return $this->hasMany(UserWorkoutPlan::class, 'user_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /**
     * Một người dùng có nhiều nhật ký ăn uống.
     */
    public function mealLogs(): HasMany
    {
        return $this->hasMany(MealLog::class);
    }

    /**
     * Một người dùng có nhiều nhật ký uống nước.
     */
    public function waterLogs(): HasMany
    {
        return $this->hasMany(WaterLog::class);
    }
}
