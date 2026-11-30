<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ToggleAccountRequest;
use App\Models\User;
use App\Services\AccountManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    public function __construct(private AccountManagementService $accounts) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = User::query();

        if ($filters['q'] !== '') {
            $pattern = '%'.strtr(Str::lower($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $users) use ($pattern): void {
                $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($filters['role'] !== '') {
            $query->where('role', $filters['role']);
        }

        if ($filters['status'] !== '') {
            $query->where('is_active', $filters['status'] === 'active');
        }

        $users = $query->orderBy('id')->paginate(10, ['id', 'name', 'email', 'role', 'is_active', 'avatar'])->withQueryString();
        $permissions = [];

        foreach ($users as $account) {
            $canManage = $this->accounts->canManage($request->user(), $account);
            $permissions[$account->id] = ['can_toggle_active' => $canManage, 'can_toggle_role' => $canManage];
        }

        return view('admin.users.index', [
            'users' => $users,
            'permissions' => $permissions,
            'filters' => $filters,
            'returnQuery' => $this->returnQuery($request),
        ]);
    }

    public function toggleStatus(ToggleAccountRequest $request, User $user): RedirectResponse
    {
        $expected = $request->validated('expected_active');
        $changed = $this->accounts->toggleStatus($request->user(), $user, $expected === null ? null : (int) $expected === 1);

        return $this->redirectAfterToggle($request, $changed, 'Đã cập nhật trạng thái tài khoản.');
    }

    public function toggleRole(ToggleAccountRequest $request, User $user): RedirectResponse
    {
        $changed = $this->accounts->toggleRole($request->user(), $user, $request->validated('expected_role'));

        return $this->redirectAfterToggle($request, $changed, 'Đã cập nhật vai trò tài khoản.');
    }

    /** @return array{q: string, role: string, status: string} */
    private function filters(Request $request): array
    {
        $q = $request->query('q');
        $role = $request->query('role');
        $status = $request->query('status');

        return [
            'q' => is_string($q) ? trim($q) : '',
            'role' => in_array($role, [User::ROLE_USER, User::ROLE_COACH, User::ROLE_ADMIN], true) ? $role : '',
            'status' => in_array($status, ['active', 'locked'], true) ? $status : '',
        ];
    }

    private function returnQuery(Request $request): array
    {
        $parameters = array_filter($this->filters($request), fn (string $value) => $value !== '');
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT);

        if ($page !== false && $page >= 1) {
            $parameters['page'] = $page;
        }

        return $parameters;
    }

    private function redirectAfterToggle(Request $request, bool $changed, string $successMessage): RedirectResponse
    {
        $response = redirect()->route('admin.users.index', $this->returnQuery($request));

        return $changed
            ? $response->with('success', $successMessage)
            : $response->with('warning', 'Thông tin tài khoản đã thay đổi. Vui lòng kiểm tra lại trước khi thao tác.');
    }
}
