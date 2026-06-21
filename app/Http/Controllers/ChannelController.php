<?php

namespace App\Http\Controllers;

use App\Models\ChannelConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function index(Request $request)
    {
        // Ter-scope otomatis ke tenant aktif via BelongsToTenant.
        $connections = ChannelConnection::orderBy('channel')->get();

        return view('channels', [
            'connections' => $connections,
            'metaConfigured' => filled(config('services.meta.app_id')),
        ]);
    }

    public function destroy(Request $request, int $connection): RedirectResponse
    {
        // Lookup eksplisit (bukan route-model binding) supaya global scope tenant
        // sudah aktif: koneksi milik tenant lain → findOrFail melempar 404.
        ChannelConnection::findOrFail($connection)->delete();

        return redirect()->route('channels')->with('status', 'Channel diputus.');
    }
}
