<?php

namespace App\Services\Meta;

use Illuminate\Support\Facades\Http;

/**
 * Klien OAuth + Graph API level platform (satu Meta app untuk semua tenant).
 * Scope difokuskan ke PUBLISHING (posting) FB Page + Instagram — zona "hijau"
 * App Review. Permission messaging/komentar sengaja tidak diminta.
 */
class MetaOAuthService
{
    /** Izin yang diminta saat onboarding (posting-only). */
    public const SCOPES = [
        'pages_show_list',
        'pages_read_engagement',
        'pages_manage_posts',
        'business_management',
        'instagram_basic',
        'instagram_content_publish',
    ];

    private function version(): string
    {
        return (string) config('services.meta.graph_version', 'v21.0');
    }

    private function graph(): string
    {
        return 'https://graph.facebook.com/'.$this->version();
    }

    /** URL dialog izin Facebook untuk diarahkan ke klien. */
    public function authorizeUrl(string $state): string
    {
        $query = http_build_query([
            'client_id' => config('services.meta.app_id'),
            'redirect_uri' => config('services.meta.redirect_uri'),
            'state' => $state,
            'response_type' => 'code',
            'scope' => implode(',', self::SCOPES),
        ]);

        return 'https://www.facebook.com/'.$this->version().'/dialog/oauth?'.$query;
    }

    /** Tukar authorization code → user access token jangka pendek. */
    public function exchangeCode(string $code): string
    {
        $res = Http::get($this->graph().'/oauth/access_token', [
            'client_id' => config('services.meta.app_id'),
            'client_secret' => config('services.meta.app_secret'),
            'redirect_uri' => config('services.meta.redirect_uri'),
            'code' => $code,
        ])->throw()->json();

        return $res['access_token'];
    }

    /**
     * Tukar token jangka pendek → long-lived (~60 hari).
     *
     * @return array{token:string, expires_in:int}
     */
    public function longLivedToken(string $token): array
    {
        $res = Http::get($this->graph().'/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => config('services.meta.app_id'),
            'client_secret' => config('services.meta.app_secret'),
            'fb_exchange_token' => $token,
        ])->throw()->json();

        return [
            'token' => $res['access_token'],
            'expires_in' => (int) ($res['expires_in'] ?? 60 * 24 * 3600),
        ];
    }

    /**
     * Daftar Page yang dikelola klien + Page token + akun IG bisnis terkait.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pages(string $userToken): array
    {
        $res = Http::get($this->graph().'/me/accounts', [
            'access_token' => $userToken,
            'fields' => 'id,name,access_token,instagram_business_account{id,username}',
        ])->throw()->json();

        return $res['data'] ?? [];
    }
}
