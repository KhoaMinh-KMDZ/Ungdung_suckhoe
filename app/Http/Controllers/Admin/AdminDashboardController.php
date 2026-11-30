<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminDashboardStats;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(AdminDashboardStats $stats): View
    {
        return view('admin.dashboard', [
            'stats' => $stats->get(),
            'recentUsers' => User::query()->latest('id')->limit(5)->get(['id', 'name', 'email', 'role', 'is_active']),
            'premiumEnabled' => false,
        ]);
    }
}
