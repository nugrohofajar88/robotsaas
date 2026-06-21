<?php

namespace App\Http\Middleware;

use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Set tenant aktif dari user yang login (jalur dashboard).
 * Jalur webhook memakai middleware tersendiri (resolve dari payload channel).
 */
class SetTenantFromUser
{
    public function __construct(protected Tenancy $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            if ($tenant = $user->resolveTenant()) {
                $this->tenancy->set($tenant);
            }
        }

        return $next($request);
    }
}
