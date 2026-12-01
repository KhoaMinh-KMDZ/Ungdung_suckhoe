<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Http\Requests\Health\FilterWeightLogsRequest;
use App\Http\Requests\Health\StoreWeightLogRequest;
use App\Models\WeightLog;
use App\Services\HealthProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WeightLogController extends Controller
{
    public function __construct(private HealthProfileService $profiles) {}

    public function index(FilterWeightLogsRequest $request): View
    {
        $user = $request->user();
        $profile = $user->healthProfile()->first();
        $recent = $user->weightLogs()->latest('log_date')->limit(2)->pluck('weight_kg');
        $query = $user->weightLogs()->latest('log_date');

        if ($from = $request->validated('from')) {
            $query->where('log_date', '>=', $from);
        }

        if ($to = $request->validated('to')) {
            $query->where('log_date', '<=', $to);
        }

        return view('health.weights', [
            'profile' => $profile,
            'weights' => (clone $query)->paginate(10),
            'chartLogs' => $query->limit(90)->get(['log_date', 'weight_kg'])->reverse()->values(),
            'existingDates' => $user->weightLogs()->toBase()->pluck('log_date'),
            'summary' => [
                'latest_weight' => $recent->first(),
                'delta' => $recent->count() === 2 ? round((float) $recent[0] - (float) $recent[1], 1) : null,
                'target_weight' => $profile?->target_weight_kg,
            ],
        ]);
    }

    public function store(StoreWeightLogRequest $request): RedirectResponse
    {
        $this->profiles->recordWeight($request->user(), $request->validated());

        return redirect()->route('health.weights.index')->with('success', __('khoa_health.weights.saved', [], 'vi'));
    }

    public function destroy(Request $request, WeightLog $weightLog): RedirectResponse
    {
        Gate::authorize('delete', $weightLog);
        $this->profiles->deleteWeight($request->user(), $weightLog);

        return redirect()->route('health.weights.index')->with('success', __('khoa_health.weights.deleted', [], 'vi'));
    }
}
