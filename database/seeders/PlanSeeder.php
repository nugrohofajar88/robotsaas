<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'price' => 0,
                'limits' => ['max_channels' => 1, 'max_messages' => 500, 'ai_text_quota' => 200, 'ai_image_quota' => 10],
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 149000,
                'limits' => ['max_channels' => 5, 'max_messages' => 10000, 'ai_text_quota' => 5000, 'ai_image_quota' => 300],
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'price' => 499000,
                'limits' => ['max_channels' => null, 'max_messages' => null, 'ai_text_quota' => null, 'ai_image_quota' => null],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
