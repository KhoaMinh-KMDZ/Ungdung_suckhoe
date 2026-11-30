<?php

namespace Database\Seeders;

use App\Services\HealthProfileService;
use Carbon\CarbonImmutable;

class WeightLogSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $profiles = app(HealthProfileService::class);
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
        $an = $this->demoUser(4, 'an@healthapp.test');
        $binh = $this->demoUser(5, 'binh@healthapp.test');

        for ($days = 0; $days < 7; $days++) {
            $profiles->recordWeight($an, [
                'log_date' => $today->subDays($days)->toDateString(),
                'weight_kg' => round(75 + $days * 0.2, 1),
            ]);
        }

        $profiles->recordWeight($binh, [
            'log_date' => $today->toDateString(),
            'weight_kg' => 52.0,
        ]);
        $profiles->recordWeight($binh, [
            'log_date' => $today->subDays(7)->toDateString(),
            'weight_kg' => 51.6,
        ]);
    }
}
