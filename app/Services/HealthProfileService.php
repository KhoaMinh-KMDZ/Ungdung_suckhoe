<?php

namespace App\Services;

use App\Models\HealthProfile;
use App\Models\User;
use App\Models\WeightLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class HealthProfileService
{
    public function __construct(private HealthCalculatorService $calculator) {}

    public function saveProfile(User $user, array $validated, ?UploadedFile $avatar): void
    {
        unset($validated['avatar']);
        $avatarPath = $avatar?->store('avatars', 'public');

        if ($avatarPath === false) {
            throw new RuntimeException(__('khoa_health.profile.avatar_storage_failed', [], 'vi'));
        }

        try {
            $previousAvatar = DB::transaction(function () use ($user, $validated, $avatarPath): ?string {
                $owner = $this->lockOwner($user);
                $profile = $owner->healthProfile()->lockForUpdate()->first() ?? new HealthProfile;
                $latestWeight = $this->latestLoggedWeight($owner);
                $weight = $latestWeight ?? ($validated['current_weight_kg'] ?? null);

                if ($weight === null) {
                    throw ValidationException::withMessages([
                        'current_weight_kg' => __('khoa_health.profile.current_weight_required', [], 'vi'),
                    ]);
                }

                $profile->fill($validated);
                $profile->current_weight_kg = $weight;
                $this->calculateMetrics($profile);
                $owner->healthProfile()->save($profile);

                if ($avatarPath === null) {
                    return null;
                }

                $previousAvatar = $owner->avatar;
                $owner->avatar = $avatarPath;
                $owner->save();

                return $previousAvatar;
            }, 3);
        } catch (Throwable $exception) {
            if ($avatarPath !== null) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $exception;
        }

        if ($previousAvatar && str_starts_with($previousAvatar, 'avatars/')) {
            Storage::disk('public')->delete($previousAvatar);
        }
    }

    public function recordWeight(User $user, array $validated): void
    {
        DB::transaction(function () use ($user, $validated): void {
            $owner = $this->lockOwner($user);
            $owner->weightLogs()->updateOrCreate(
                ['log_date' => $validated['log_date']],
                ['weight_kg' => $validated['weight_kg'], 'note' => $validated['note'] ?? null],
            );
            $this->syncFromWeightLogs($owner);
        }, 3);
    }

    public function deleteWeight(User $user, WeightLog $weightLog): void
    {
        DB::transaction(function () use ($user, $weightLog): void {
            $owner = $this->lockOwner($user);
            $owner->weightLogs()->findOrFail($weightLog->getKey())->delete();
            $this->syncFromWeightLogs($owner);
        }, 3);
    }

    private function lockOwner(User $user): User
    {
        // Tuần tự hóa cả lần tạo hồ sơ đầu tiên khi chưa có dòng hồ sơ để khóa.
        return User::query()->lockForUpdate()->findOrFail($user->getKey());
    }

    private function latestLoggedWeight(User $user): ?string
    {
        return $user->weightLogs()->latest('log_date')->first(['weight_kg'])?->weight_kg;
    }

    private function syncFromWeightLogs(User $user): void
    {
        $profile = $user->healthProfile()->lockForUpdate()->first();

        if ($profile === null) {
            return;
        }

        $weight = $this->latestLoggedWeight($user);

        if ($weight === null || $weight === $profile->current_weight_kg) {
            return;
        }

        $profile->current_weight_kg = $weight;
        $this->calculateMetrics($profile);
        $profile->save();
    }

    private function calculateMetrics(HealthProfile $profile): void
    {
        $profile->forceFill($this->calculator->calculate(
            (float) $profile->height_cm,
            (float) $profile->current_weight_kg,
            $profile->birth_date,
            $profile->gender,
            $profile->activity_level,
            $profile->goal,
        ));
    }
}
