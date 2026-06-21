@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Admin · Tenants</h1>
    <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
</div>

<div class="bg-white rounded-xl shadow divide-y divide-slate-100">
    @forelse ($tenants as $t)
        <a href="{{ route('admin.tenant', $t->id) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
            <div>
                <div class="font-medium">{{ $t->name }} <span class="text-xs text-slate-400">/{{ $t->slug }}</span></div>
                <div class="text-xs text-slate-500 capitalize">{{ $t->status }}</div>
            </div>
            <div class="text-sm text-slate-500">{{ $t->channel_connections_count }} channel</div>
        </a>
    @empty
        <p class="text-sm text-slate-500 px-5 py-6">Belum ada tenant.</p>
    @endforelse
</div>
@endsection
