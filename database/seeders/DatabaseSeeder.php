<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        // Tenant demo + owner, untuk pengujian fondasi tenancy.
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'demo'],
            [
                'name' => 'Demo Tenant',
                'status' => 'active',
                'plan_id' => Plan::where('slug', 'pro')->value('id'),
            ]
        );

        $owner = User::firstOrCreate(
            ['email' => 'owner@demo.test'],
            ['name' => 'Demo Owner', 'password' => 'password', 'current_tenant_id' => $tenant->id]
        );

        $tenant->users()->syncWithoutDetaching([$owner->id => ['role' => 'owner']]);
    }
}
