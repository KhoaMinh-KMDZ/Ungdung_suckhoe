<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Http\Requests\Health\SaveHealthProfileRequest;
use App\Services\HealthCalculatorService;
use App\Services\HealthProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HealthProfileController extends Controller
{
    public function __construct(
        private HealthProfileService $profiles,
        private HealthCalculatorService $calculator,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $profile = $user->healthProfile()->first();
        $latestLog = $user->weightLogs()->latest('log_date')->first(['log_date', 'weight_kg']);

        return view('health.profile', [
            'user' => $user,
            'profile' => $profile,
            'latestLog' => $latestLog,
            'metrics' => $profile?->bmi === null ? [] : [
                'bmi_label' => $this->calculator->classifyBmi((float) $profile->bmi),
            ],
        ]);
    }

    public function update(SaveHealthProfileRequest $request): RedirectResponse
    {
        $this->profiles->saveProfile($request->user(), $request->validated(), $request->file('avatar'));

        return redirect()->route('health.profile.edit')->with('success', __('khoa_health.profile.saved', [], 'vi'));
    }
}
