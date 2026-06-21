@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Dashboard</h1>
    <form method="POST" action="/logout">
        @csrf
        <button class="text-sm text-slate-600 underline">Keluar</button>
    </form>
</div>

<div class="bg-white rounded-xl shadow p-6 space-y-3">
    <p>Halo, <span class="font-medium">{{ $user->name }}</span> 👋</p>

    @if ($tenant)
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-sm">
            <div class="flex justify-between"><span class="text-slate-500">Workspace</span>
                <span class="font-medium">{{ $tenant->name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Status</span>
                <span class="font-medium capitalize">{{ $tenant->status }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Paket</span>
                <span class="font-medium">{{ $tenant->plan?->name ?? '—' }}</span></div>
            @if ($tenant->trial_ends_at)
                <div class="flex justify-between"><span class="text-slate-500">Trial berakhir</span>
                    <span class="font-medium">{{ $tenant->trial_ends_at->format('d M Y') }}</span></div>
            @endif
        </div>
        <p class="text-sm text-slate-500">Channel tersambung:
            {{ $tenant->channelConnections()->count() }}.
            <a href="{{ route('channels') }}" class="text-slate-900 underline">Kelola channel →</a>
        </p>
        <div class="flex gap-3 pt-2">
            <a href="{{ route('inbox') }}" class="bg-slate-900 text-white rounded px-4 py-2 text-sm">💬 Inbox</a>
            <a href="{{ route('pipeline') }}" class="border border-slate-300 rounded px-4 py-2 text-sm">📊 Pipeline</a>
            <a href="{{ route('compose') }}" class="bg-slate-900 text-white rounded px-4 py-2 text-sm">✍️ Compose / Posting</a>
            <a href="{{ route('products.index') }}" class="border border-slate-300 rounded px-4 py-2 text-sm">📦 Produk</a>
            <a href="{{ route('channels') }}" class="border border-slate-300 rounded px-4 py-2 text-sm">🔗 Channels</a>
            <a href="{{ route('settings') }}" class="border border-slate-300 rounded px-4 py-2 text-sm">⚙️ Brand</a>
            @if (\App\Http\Middleware\EnsureAdmin::isAdmin($user))
                <a href="{{ route('admin.tenants') }}" class="border border-amber-300 bg-amber-50 text-amber-700 rounded px-4 py-2 text-sm">🛠️ Admin</a>
            @endif
        </div>
    @else
        <p class="text-sm text-red-600">Tidak ada tenant aktif.</p>
    @endif
</div>
@endsection
