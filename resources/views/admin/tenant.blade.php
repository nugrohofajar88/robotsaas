@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <a href="{{ route('admin.tenants') }}" class="text-sm text-slate-600 underline">← Tenants</a>
        <h1 class="text-2xl font-semibold mt-1">{{ $tenant->name }}</h1>
    </div>
</div>

{{-- Koneksi tersambung --}}
<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="font-medium mb-4">Channel tersambung ({{ $connections->count() }})</h2>
    @forelse ($connections as $c)
        <div class="flex items-center justify-between border-b border-slate-100 py-3 last:border-0">
            <div>
                <span class="text-xs px-2 py-0.5 rounded bg-slate-100 capitalize">{{ $c->channel }}</span>
                <span class="ml-2 font-medium">{{ $c->meta['phone'] ?? $c->meta['name'] ?? $c->meta['username'] ?? $c->external_id }}</span>
                <span class="ml-2 text-xs text-slate-400">{{ $c->driver }} · {{ $c->external_id }}</span>
            </div>
            <form method="POST" action="{{ route('admin.connection.destroy', $c->id) }}"
                  onsubmit="return confirm('Hapus koneksi ini?')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 underline">Hapus</button>
            </form>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada koneksi.</p>
    @endforelse
</div>

{{-- Form sambungkan WhatsApp (Model A) --}}
<div class="bg-white rounded-xl shadow p-6">
    <h2 class="font-medium mb-1">💬 Sambungkan WhatsApp</h2>
    <p class="text-sm text-slate-500 mb-4">
        Tambahkan device di Wablas/Fonnte (klien scan QR), set Webhook URL di sana, lalu isi di bawah.
        Webhook URL: <code class="bg-slate-100 px-1 rounded">{{ url('/api/webhooks/wablas') }}</code>
    </p>

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.tenant.whatsapp', $tenant->id) }}" class="grid grid-cols-2 gap-4">
        @csrf
        <div>
            <label class="block text-sm mb-1">Provider</label>
            <select name="provider" class="w-full rounded border-slate-300 border px-3 py-2">
                <option value="wablas">Wablas</option>
                <option value="fonnte">Fonnte</option>
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Device ID</label>
            <input name="device" value="{{ old('device') }}" required class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div class="col-span-2">
            <label class="block text-sm mb-1">Token</label>
            <input name="token" value="{{ old('token') }}" required class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Secret <span class="text-slate-400">(Wablas, opsional)</span></label>
            <input name="secret" value="{{ old('secret') }}" class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Nomor WA <span class="text-slate-400">(opsional)</span></label>
            <input name="phone" value="{{ old('phone') }}" placeholder="628xxx" class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div class="col-span-2">
            <label class="block text-sm mb-1">Base URL <span class="text-slate-400">(opsional, mis. https://sgp.wablas.com)</span></label>
            <input name="base" value="{{ old('base') }}" class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div class="col-span-2">
            <button class="bg-slate-900 text-white rounded px-4 py-2 font-medium">Sambungkan</button>
        </div>
    </form>
</div>
@endsection
