<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses ke area /admin untuk email yang terdaftar di config admin.emails.
 * Tidak men-set tenant aktif → model domain ter-query lintas tenant (admin
 * memang perlu melihat semua tenant).
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $emails = (array) config('admin.emails');

        abort_unless($user && in_array(strtolower($user->email), $emails, true), 403);

        return $next($request);
    }

    /** Apakah user adalah admin platform (untuk menampilkan tautan di UI). */
    public static function isAdmin(?object $user): bool
    {
        return $user && in_array(strtolower($user->email), (array) config('admin.emails'), true);
    }
}
