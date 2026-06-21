<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <style>
        @keyframes float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
        .animate-float { animation: float 3s ease-in-out infinite; }
    </style>
</head>
<body class="text-on-surface min-h-screen relative overflow-x-hidden">
    {{-- Background blobs --}}
    <div class="absolute inset-0 -z-10 overflow-hidden bg-gradient-to-b from-surface-container-low to-surface">
        <div class="absolute -top-[10%] -left-[10%] w-[55%] h-[40%] bg-primary-container/20 rounded-full blur-[90px]"></div>
        <div class="absolute bottom-[0%] -right-[10%] w-[55%] h-[40%] bg-secondary-container/20 rounded-full blur-[90px]"></div>
    </div>

    <div class="min-h-screen flex flex-col items-center justify-center px-md py-xl w-full max-w-md mx-auto">
        {{-- Logo --}}
        <div class="flex flex-col items-center mb-xl">
            <div class="w-16 h-16 bg-primary rounded-xl flex items-center justify-center shadow-lg shadow-primary/20 mb-md animate-float">
                <span class="material-symbols-outlined text-on-primary text-[40px]" style="font-variation-settings:'FILL' 1;">smart_toy</span>
            </div>
            <h2 class="text-headline-md font-bold text-primary tracking-tight">RobotSaaS</h2>
        </div>

        @yield('content')
        {{ $slot ?? '' }}

        <div class="mt-xl flex items-center gap-sm text-outline text-label-sm">
            <span class="material-symbols-outlined text-[16px]">language</span> Bahasa Indonesia
        </div>
    </div>
</body>
</html>
