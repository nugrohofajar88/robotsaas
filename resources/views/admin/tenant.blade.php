@extends('layouts.app')
@section('content')
<div class="flex items-center gap-3 mb-lg">
    <a href="{{ route('admin.tenants') }}" class="p-2 hover:bg-surface-container rounded-full text-on-surface-variant"><span class="material-symbols-outlined">arrow_back</span></a>
    <h1 class="text-headline-lg font-bold">{{ $tenant->name }}</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-lg">
    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg">
        <h2 class="text-title-lg font-semibold mb-md">Channel tersambung ({{ $connections->count() }})</h2>
        <div class="divide-y divide-outline-variant/20">
            @forelse ($connections as $c)
                <div class="flex items-center justify-between py-3">
                    <div class="min-w-0">
                        <span class="px-2 py-0.5 bg-surface-variant rounded-full text-[11px] capitalize font-semibold">{{ $c->channel }}</span>
                        <span class="ml-2 font-semibold">{{ $c->meta['phone'] ?? $c->meta['name'] ?? $c->meta['username'] ?? $c->external_id }}</span>
                        <div class="text-[11px] text-on-surface-variant">{{ $c->driver }} · {{ $c->external_id }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.connection.destroy', $c->id) }}" onsubmit="return confirm('Hapus koneksi ini?')">
                        @csrf @method('DELETE')
                        <button class="text-error font-semibold text-body-sm">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="text-body-sm text-on-surface-variant py-2">Belum ada koneksi.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg">
        <h2 class="text-title-lg font-semibold mb-1 flex items-center gap-2"><span class="material-symbols-outlined text-primary">chat</span> Sambungkan WhatsApp</h2>
        <p class="text-body-sm text-on-surface-variant mb-md">Webhook URL: <code class="bg-surface-container-high px-1.5 py-0.5 rounded text-[12px]">{{ url('/api/webhooks/wablas') }}</code></p>

        @foreach ($waRequests as $req)
            <div class="mb-md rounded-lg bg-tertiary-container/15 px-4 py-3 text-body-sm">
                <p class="font-semibold text-on-tertiary-container flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">pending_actions</span> Permintaan klien</p>
                <p class="mt-1">Nomor: <b>{{ $req->phone }}</b></p>
                <p>Alamat: {{ $req->address }}</p>
                @if ($req->note)<p>Catatan: {{ $req->note }}</p>@endif
            </div>
        @endforeach

        @if ($errors->any())
            <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.tenant.whatsapp', $tenant->id) }}" class="grid grid-cols-2 gap-md">
            @csrf
            <div>
                <label class="text-label-sm font-semibold">Provider</label>
                <select name="provider" class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2"><option value="wablas">Wablas</option><option value="fonnte">Fonnte</option></select>
            </div>
            <div>
                <label class="text-label-sm font-semibold">Device ID</label>
                <input name="device" value="{{ old('device') }}" required class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2">
            </div>
            <div class="col-span-2">
                <label class="text-label-sm font-semibold">Token</label>
                <input name="token" value="{{ old('token') }}" required class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2">
            </div>
            <div>
                <label class="text-label-sm font-semibold">Secret <span class="text-outline font-normal">(opsional)</span></label>
                <input name="secret" value="{{ old('secret') }}" class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2">
            </div>
            <div>
                <label class="text-label-sm font-semibold">Nomor WA</label>
                <input name="phone" value="{{ old('phone') }}" placeholder="628xxx" class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2">
            </div>
            <div class="col-span-2">
                <label class="text-label-sm font-semibold">Base URL <span class="text-outline font-normal">(opsional)</span></label>
                <input name="base" value="{{ old('base') }}" placeholder="https://sgp.wablas.com" class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2">
            </div>
            <div class="col-span-2">
                <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold">Sambungkan</button>
            </div>
        </form>
    </div>
</div>
@endsection
