<?php

namespace Database\Seeders;

use App\Models\MembershipPlan;

class MembershipPlanSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $plans = [
            [
                'name' => 'Free',
                'price' => 0,
                'duration_days' => 0,
                'description' => 'Giáo án miễn phí, nhật ký, dashboard cơ bản',
            ],
            [
                'name' => 'Premium Tháng',
                'price' => 99000,
                'duration_days' => 30,
                'description' => 'Mở khóa toàn bộ giáo án Premium trong 30 ngày',
            ],
            [
                'name' => 'Premium Năm',
                'price' => 990000,
                'duration_days' => 365,
                'description' => 'Mở khóa toàn bộ giáo án Premium trong 365 ngày',
            ],
        ];

        foreach ($plans as $plan) {
            MembershipPlan::firstOrCreate(['name' => $plan['name']], $plan);
        }
    }
}