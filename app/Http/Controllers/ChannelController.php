<?php

namespace App\Http\Controllers;

use App\Models\ChannelConnection;
use App\Models\WhatsappRequest;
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
            'hasWhatsapp' => $connections->firstWhere('channel', 'whatsapp') !== null,
            'waRequest' => WhatsappRequest::latest()->first(),
        ]);
    }

    public function destroy(Request $request, int $connection): RedirectResponse
    {
        // Lookup eksplisit (bukan route-model binding) supaya global scope tenant
        // sudah aktif: koneksi milik tenant lain → findOrFail melempar 404.
        ChannelConnection::findOrFail($connection)->delete();

        return redirect()->route('channels')->with('status', 'Channel diputus.');
    }

    /** Klien mengajukan nomor WhatsApp + alamat untuk disambungkan admin. */
    public function requestWhatsapp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        // Satu permintaan aktif per tenant: perbarui yang pending bila ada.
        $existing = WhatsappRequest::where('status', 'pending')->first();
        if ($existing) {
            $existing->update($data);
        } else {
            WhatsappRequest::create($data + ['status' => 'pending']);
        }

        return redirect()->route('channels')->with('status', 'Permintaan WhatsApp terkirim. Admin akan menyambungkan.');
    }
}
