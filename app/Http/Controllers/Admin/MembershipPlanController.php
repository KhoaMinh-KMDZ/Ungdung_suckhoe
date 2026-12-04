<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workout\SaveMembershipPlanRequest;
use App\Models\MembershipPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class MembershipPlanController extends Controller
{
    public function index(): View
    {
        $plans = MembershipPlan::query()
            ->withCount('subscriptions')
            ->orderBy('price')
            ->orderBy('id')
            ->paginate(10);

        return view('admin.membership-plans.index', compact('plans'));
    }

    public function create(): View
    {
        $plan = new MembershipPlan([
            'price' => 0,
            'duration_days' => 0,
            'is_active' => true,
        ]);

        return view('admin.membership-plans.form', compact('plan'));
    }

    public function store(SaveMembershipPlanRequest $request): RedirectResponse
    {
        MembershipPlan::create($request->validated());

        return to_route('admin.membership-plans.index')
            ->with('success', 'Đã thêm gói hội viên.');
    }

    public function edit(MembershipPlan $membershipPlan): View
    {
        return view('admin.membership-plans.form', ['plan' => $membershipPlan]);
    }

    public function update(
        SaveMembershipPlanRequest $request,
        MembershipPlan $membershipPlan
    ): RedirectResponse {
        $membershipPlan->update($request->validated());

        return to_route('admin.membership-plans.index')
            ->with('success', 'Đã cập nhật gói hội viên.');
    }

    public function destroy(MembershipPlan $membershipPlan): RedirectResponse
    {
        $membershipPlan->update(['is_active' => false]);

        return to_route('admin.membership-plans.index')
            ->with('success', 'Đã ẩn gói hội viên.');
    }
}