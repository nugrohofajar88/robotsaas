<?php

namespace App\Actions;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registrasi self-service: membuat user, tenant baru (trial), menautkan user
 * sebagai owner, dan menetapkan tenant aktif. Satu transaksi.
 */
class RegisterTenant
{
    /**
     * @param  array{name:string,email:string,password:string,company?:string}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $companyName = $data['company'] ?? $data['name']."'s Workspace";

            $tenant = Tenant::create([
                'name' => $companyName,
                'slug' => $this->uniqueSlug($companyName),
                'status' => 'trial',
                'plan_id' => Plan::where('slug', 'free')->value('id'),
                'trial_ends_at' => now()->addDays(14),
            ]);

            $tenant->users()->attach($user, ['role' => 'owner']);

            $user->forceFill(['current_tenant_id' => $tenant->id])->save();

            return $user;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tenant';
        $slug = $base;
        $i = 1;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
