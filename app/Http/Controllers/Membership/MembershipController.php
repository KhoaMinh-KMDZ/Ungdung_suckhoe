<?php

namespace App\Http\Controllers\Membership;

use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MembershipController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isCoach = $user->role === User::ROLE_COACH;

        $coachPlan = $isCoach
            ? MembershipPlan::query()->where('name', 'Coach/PT')->where('is_active', true)->first()
            : null;

        $plans = MembershipPlan::query()
            ->where('is_active', true)
            ->where('name', '!=', 'Coach/PT')
            ->orderBy('price')
            ->orderBy('id')
            ->get();

        $current = $user->subscriptions()
            ->currentPremium()
            ->with('plan')
            ->first();

        $history = $user->subscriptions()
            ->with('plan')
            ->latest('id')
            ->paginate(10);

        return view('membership.index', compact('plans', 'current', 'history', 'isCoach', 'coachPlan'));
    }

    public function activate(Request $request, MembershipPlan $membershipPlan): RedirectResponse
    {
        if ($request->user()->role === User::ROLE_COACH) {
            return redirect()->route('membership.index')->with('success', 'Tài khoản Coach/PT đã có sẵn gói đặc quyền riêng.');
        }

        $data = $request->validate(['request_id' => ['required', 'uuid']]);

        $created = DB::transaction(function () use ($request, $membershipPlan, $data): bool {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);

            $key = $user->id . ':' . $membershipPlan->id . ':' . $data['request_id'];
            $code = 'SIM-' . substr(hash('sha256', $key), 0, 32);

            if ($user->subscriptions()->where('transaction_code', $code)->exists()) {
                return false;
            }

            $plan = MembershipPlan::query()->lockForUpdate()->findOrFail($membershipPlan->id);
            abort_unless($plan->is_active && $plan->isPremium(), 404);

            $start = today();
            $end = $start->copy()->addDays($plan->duration_days - 1);

            $active = $user->subscriptions()->where('status', 'active');

            (clone $active)->where('end_date', '<', $start->toDateString())
                ->update(['status' => 'expired']);

            $active->update(['status' => 'cancelled']);

            $user->subscriptions()->create([
                'membership_plan_id' => $plan->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'amount' => $plan->price,
                'transaction_code' => $code,
                'status' => 'active',
            ]);

            return true;
        }, 3);

        return redirect()->route('membership.index')->with(
            'success',
            $created ? 'Đã kích hoạt gói Premium bằng thanh toán mô phỏng.'
                : 'Giao dịch mô phỏng này đã được xử lý.'
        );
    }

    public function switchToFree(Request $request): RedirectResponse
    {
        if ($request->user()->role === User::ROLE_COACH) {
            return redirect()->route('membership.index')->with('success', 'Tài khoản Coach/PT sử dụng gói đặc quyền riêng.');
        }

        $switched = DB::transaction(function () use ($request): bool {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $today = today()->toDateString();

            $active = $user->subscriptions()->where('status', 'active');
            if (! (clone $active)->exists()) {
                return false;
            }

            (clone $active)->where('end_date', '<', $today)
                ->update(['status' => 'expired']);

            $active->update(['status' => 'cancelled']);

            return true;
        }, 3);

        return redirect()->route('membership.index')->with(
            'success',
            $switched
                ? 'Đã chuyển về gói Free.'
                : 'Bạn đang sử dụng gói Free.'
        );
    }
}
