<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\HealthProfileFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthProfile extends Model
{
    /** @use HasFactory<HealthProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'height_cm',
        'target_weight_kg',
        'birth_date',
        'gender',
        'activity_level',
        'goal',
        'water_goal_ml',
    ];

    protected function casts(): array
    {
        return [
            'height_cm' => 'decimal:1',
            'current_weight_kg' => 'decimal:1',
            'target_weight_kg' => 'decimal:1',
            'birth_date' => 'immutable_date',
            'water_goal_ml' => 'integer',
            'bmi' => 'decimal:1',
            'bmr' => 'decimal:1',
            'tdee' => 'decimal:1',
            'target_calories' => 'decimal:1',
        ];
    }

    protected function birthDate(): Attribute
    {
        return Attribute::set(fn (string|DateTimeInterface $date) => CarbonImmutable::parse($date)->toDateString());
    }

    public function calorieTargetForDisplay(): ?float
    {
        $target = (float) $this->target_calories;
        $adultCutoff = CarbonImmutable::today('Asia/Ho_Chi_Minh')->subYearsNoOverflow(18)->toDateString();

        // Giới hạn hiển thị của FitTrack, không thay công thức hoặc snapshot.
        if ($this->birth_date === null || $this->birth_date->toDateString() > $adultCutoff
            || $target < max(1000, (float) $this->bmr)) {
            return null;
        }

        return $target;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
