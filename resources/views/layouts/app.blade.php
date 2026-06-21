<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="text-on-surface">
@php
    $tenant = app(\App\Support\Tenancy::class)->current();
    $u = auth()->user();
    $isAdmin = \App\Http\Middleware\EnsureAdmin::isAdmin($u);
    $nav = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'on' => 'dashboard'],
        ['route' => 'inbox', 'label' => 'Inbox', 'icon' => 'inbox', 'on' => 'inbox*'],
        ['route' => 'pipeline', 'label' => 'Pipeline', 'icon' => 'account_tree', 'on' => 'pipeline'],
        ['route' => 'compose', 'label' => 'Compose', 'icon' => 'edit_note', 'on' => 'compose'],
        ['route' => 'products.index', 'label' => 'Produk', 'icon' => 'inventory_2', 'on' => ['products.*', 'categories.*']],
        ['route' => 'channels', 'label' => 'Channels', 'icon' => 'hub', 'on' => 'channels'],
        ['route' => 'settings', 'label' => 'Pengaturan', 'icon' => 'settings', 'on' => 'settings'],
    ];
    $trialDays = ($tenant && $tenant->trial_ends_at && $tenant->trial_ends_at->isFuture())
        ? (int) ceil(now()->floatDiffInDays($tenant->trial_ends_at)) : null;
@endphp

<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="hidden md:flex flex-col p-lg w-sidebar-width h-screen sticky left-0 top-0 bg-surface border-r border-outline-variant">
        <a href="{{ route('dashboard') }}" class="mb-xl px-2 block">
            <div class="text-2xl font-bold text-primary leading-tight">RobotSaaS</div>
            <div class="text-body-sm text-on-surface-variant">SME CRM Solution</div>
        </a>
        <nav class="flex-1 space-y-2 overflow-y-auto">
            @foreach ($nav as $item)
                @php $active = request()->routeIs($item['on']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-md rounded-lg px-4 py-3 transition-colors duration-200
                   {{ $active ? 'bg-primary-container/10 text-primary font-bold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-primary' }}">
                    <span class="material-symbols-outlined">{{ $item['icon'] }}</span>
                    <span class="text-label-md font-semibold">{{ $item['label'] }}</span>
                </a>
            @endforeach
            @if ($isAdmin)
                <a href="{{ route('admin.tenants') }}"
                   class="flex items-center gap-md rounded-lg px-4 py-3 transition-colors duration-200
                   {{ request()->routeIs('admin.*') ? 'bg-tertiary-container/10 text-tertiary font-bold' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-tertiary' }}">
                    <span class="material-symbols-outlined">shield_person</span>
                    <span class="text-label-md font-semibold">Admin</span>
                </a>
            @endif
        </nav>
        <div class="mt-auto space-y-4 pt-lg">
            <a href="{{ route('settings') }}" class="block w-full text-center py-3 px-4 bg-primary text-on-primary text-label-md font-semibold rounded-lg shadow-sm hover:opacity-90 transition-opacity">
                Upgrade Plan
            </a>
        </div>
    </aside>

    {{-- Main --}}
    <main class="flex-1 flex flex-col min-w-0">
        <header class="flex justify-between items-center px-lg py-md w-full sticky top-0 z-40 bg-surface-container-lowest shadow-sm border-b border-outline-variant">
            <div class="flex items-center gap-md flex-1">
                <div class="md:hidden text-headline-md font-bold text-primary">RobotSaaS</div>
                <div class="hidden md:flex relative w-full max-w-md">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">search</span>
                    <input class="w-full pl-10 pr-4 py-2 bg-surface-container-low border-none rounded-full focus:ring-2 focus:ring-primary/20 text-body-sm" placeholder="Cari…" type="text"/>
                </div>
            </div>
            <div class="flex items-center gap-md">
                @if ($trialDays !== null)
                    <span class="hidden sm:flex items-center gap-1 bg-primary-container/10 text-primary text-label-sm font-semibold px-3 py-1.5 rounded-full">
                        <span class="material-symbols-outlined text-base">workspace_premium</span> Trial {{ $trialDays }} hari
                    </span>
                @endif
                <div class="h-10 w-10 rounded-full bg-primary text-on-primary flex items-center justify-center font-bold">
                    {{ strtoupper(mb_substr($u->name ?? '?', 0, 1)) }}
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="p-2 text-on-surface-variant hover:bg-surface-container rounded-full transition-colors" title="Keluar">
                        <span class="material-symbols-outlined">logout</span>
                    </button>
                </form>
            </div>
        </header>

        @if (session('status'))
            <div class="mx-lg mt-md rounded-lg bg-primary-container/15 text-on-primary-container px-4 py-2 text-body-sm">{{ session('status') }}</div>
        @endif

        <div class="p-lg lg:p-xl max-w-container-max mx-auto w-full pb-24 md:pb-xl">
            @yield('content')
            {{ $slot ?? '' }}
        </div>
    </main>
</div>

{{-- Bottom nav (mobile) --}}
<nav class="fixed bottom-0 left-0 w-full z-40 flex justify-around items-center px-2 py-3 md:hidden bg-surface border-t border-outline-variant shadow-lg rounded-t-xl">
    @foreach (array_slice($nav, 0, 5) as $item)
        @php $active = request()->routeIs($item['on']); @endphp
        <a href="{{ route($item['route']) }}" class="flex flex-col items-center justify-center {{ $active ? 'text-primary' : 'text-on-surface-variant' }}">
            <span class="material-symbols-outlined">{{ $item['icon'] }}</span>
            <span class="text-label-sm">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
</body>
</html>
