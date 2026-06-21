@extends('layouts.app')
@section('content')
<div class="mb-lg">
    <h1 class="text-headline-lg font-bold flex items-center gap-2"><span class="material-symbols-outlined text-tertiary">shield_person</span> Admin · Tenants</h1>
    <p class="text-body-md text-on-surface-variant">Kelola semua workspace & onboarding WhatsApp.</p>
</div>

<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 divide-y divide-outline-variant/20">
    @forelse ($tenants as $t)
        <a href="{{ route('admin.tenant', $t->id) }}" class="flex items-center justify-between px-lg py-4 hover:bg-surface-container-low transition-colors">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-tertiary/10 text-tertiary flex items-center justify-center font-bold">{{ strtoupper(mb_substr($t->name, 0, 1)) }}</div>
                <div>
                    <div class="font-semibold">{{ $t->name }} <span class="text-[11px] text-on-surface-variant">/{{ $t->slug }}</span></div>
                    <div class="text-[11px] text-on-surface-variant capitalize">{{ $t->status }}</div>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-body-sm text-on-surface-variant">{{ $t->channel_connections_count }} channel</span>
                <span class="material-symbols-outlined text-outline">chevron_right</span>
            </div>
        </a>
    @empty
        <p class="text-body-sm text-on-surface-variant px-lg py-6 text-center">Belum ada tenant.</p>
    @endforelse
</div>
@endsection
