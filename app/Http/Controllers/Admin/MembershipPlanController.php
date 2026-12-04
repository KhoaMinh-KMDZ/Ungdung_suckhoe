<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workout\SaveMembershipPlanRequest;
use App\Models\MembershipPlan;
use App\Models\User;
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

        $coachCount = User::query()
            ->where('role', User::ROLE_COACH)
            ->where('is_active', true)
            ->count();

        return view('admin.membership-plans.index', compact('plans', 'coachCount'));
    }

    public function create(): RedirectResponse
    {
        return to_route('admin.membership-plans.index')
            ->with('error', 'Chức năng thêm gói hội viên mới hiện đang được khóa.');
    }

    public function store(SaveMembershipPlanRequest $request): RedirectResponse
    {
        return to_route('admin.membership-plans.index')
            ->with('error', 'Chức năng thêm gói hội viên mới hiện đang được khóa.');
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