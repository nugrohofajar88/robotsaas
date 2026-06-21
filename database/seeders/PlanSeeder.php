<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Kuota per BULAN; null = tanpa batas.
        $plans = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'price' => 0,
                'limits' => ['posts' => 30, 'images' => 30, 'wa_replies' => 50],
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 149000,
                'limits' => ['posts' => 300, 'images' => 300, 'wa_replies' => 1000],
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'price' => 499000,
                'limits' => ['posts' => null, 'images' => null, 'wa_replies' => null],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
