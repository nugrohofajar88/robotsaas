<?php

namespace App\Http\Controllers;

use App\Models\ChannelConnection;
use App\Models\Tenant;
use App\Services\Whatsapp\WhatsappConnector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Area developer/platform (lintas tenant). Route TIDAK memakai middleware
 * 'tenant', jadi model domain ter-query tanpa scope (admin lihat semua).
 */
class AdminController extends Controller
{
    public function tenants()
    {
        $tenants = Tenant::withCount('channelConnections')->orderBy('name')->get();

        return view('admin.tenants', ['tenants' => $tenants]);
    }

    public function tenant(int $tenant)
    {
        $model = Tenant::findOrFail($tenant);

        return view('admin.tenant', [
            'tenant' => $model,
            'connections' => $model->channelConnections()->orderBy('channel')->get(),
            'waRequests' => $model->whatsappRequests()->where('status', 'pending')->latest()->get(),
        ]);
    }

    public function storeWhatsapp(Request $request, int $tenant, WhatsappConnector $connector): RedirectResponse
    {
        $model = Tenant::findOrFail($tenant);

        $data = $request->validate([
            'provider' => ['required', 'in:wablas,fonnte'],
            'device' => ['required', 'string', 'max:191'],
            'token' => ['required', 'string', 'max:500'],
            'secret' => ['nullable', 'string', 'max:500'],
            'base' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $connector->attach($model, $data);

        // Tutup permintaan pending tenant ini (sudah disambungkan).
        $model->whatsappRequests()->where('status', 'pending')->update(['status' => 'connected']);

        return redirect()->route('admin.tenant', $model->id)
            ->with('status', 'WhatsApp tersambung. Webhook URL: '.url('/api/webhooks/'.$data['provider']));
    }

    public function destroyConnection(int $connection): RedirectResponse
    {
        $conn = ChannelConnection::findOrFail($connection);
        $tenantId = $conn->tenant_id;
        $conn->delete();

        return redirect()->route('admin.tenant', $tenantId)->with('status', 'Koneksi dihapus.');
    }
}
