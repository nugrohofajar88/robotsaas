<?php

namespace App\Http\Controllers\Oauth;

use App\Http\Controllers\Controller;
use App\Models\ChannelConnection;
use App\Services\Meta\MetaOAuthService;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MetaOAuthController extends Controller
{
    public function __construct(
        protected MetaOAuthService $meta,
        protected Tenancy $tenancy,
    ) {}

    /** Mulai onboarding: arahkan klien ke dialog izin Facebook. */
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('meta_oauth_state', $state);

        return redirect()->away($this->meta->authorizeUrl($state));
    }

    /** Callback dari Facebook: validasi state → tukar token → simpan koneksi. */
    public function callback(Request $request): RedirectResponse
    {
        // Klien membatalkan / Facebook mengembalikan error.
        if ($request->filled('error')) {
            return redirect()->route('channels')
                ->with('status', 'Penyambungan dibatalkan: '.$request->string('error_description'));
        }

        // Anti-CSRF: state harus cocok dengan yang disimpan saat redirect.
        $expected = $request->session()->pull('meta_oauth_state');
        abort_unless($expected && hash_equals($expected, (string) $request->query('state')), 403, 'Invalid OAuth state');

        try {
            $userToken = $this->meta->exchangeCode((string) $request->query('code'));
            $long = $this->meta->longLivedToken($userToken);
            $pages = $this->meta->pages($long['token']);
        } catch (\Throwable $e) {
            Log::warning('meta.oauth.failed', ['error' => $e->getMessage()]);

            return redirect()->route('channels')
                ->with('status', 'Gagal menyambungkan akun. Coba lagi.');
        }

        $count = $this->storePages($pages, $long['expires_in']);

        return redirect()->route('channels')
            ->with('status', "Berhasil menyambungkan {$count} channel.");
    }

    /**
     * Simpan tiap Page (channel facebook) + akun IG terkait ke channel_connections
     * milik tenant aktif. tenant_id terisi otomatis via trait BelongsToTenant.
     *
     * @param  array<int, array<string, mixed>>  $pages
     */
    protected function storePages(array $pages, int $expiresIn): int
    {
        $expiresAt = now()->addSeconds($expiresIn);
        $count = 0;

        foreach ($pages as $page) {
            ChannelConnection::updateOrCreate(
                ['channel' => 'facebook', 'external_id' => $page['id']],
                [
                    'driver' => 'meta',
                    'access_token' => $page['access_token'],
                    'token_expires_at' => $expiresAt,
                    'meta' => ['name' => $page['name'] ?? null],
                    'is_active' => true,
                ],
            );
            $count++;

            $ig = $page['instagram_business_account'] ?? null;
            if ($ig && isset($ig['id'])) {
                ChannelConnection::updateOrCreate(
                    ['channel' => 'instagram', 'external_id' => $ig['id']],
                    [
                        'driver' => 'meta',
                        'access_token' => $page['access_token'], // IG publish pakai Page token
                        'token_expires_at' => $expiresAt,
                        'meta' => ['username' => $ig['username'] ?? null, 'page_id' => $page['id']],
                        'is_active' => true,
                    ],
                );
                $count++;
            }
        }

        return $count;
    }
}
