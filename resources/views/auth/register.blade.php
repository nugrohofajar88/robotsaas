<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <style>
        @keyframes float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
        .animate-float { animation: float 3s ease-in-out infinite; }
    </style>
</head>
<body class="text-on-surface min-h-screen flex items-center justify-center p-md bg-gradient-to-br from-surface-container-low to-surface">
@php $startStep = $errors->any() ? 2 : 1; @endphp
<div class="w-full max-w-5xl bg-surface-container-lowest rounded-2xl card-shadow grid md:grid-cols-2 overflow-hidden border border-outline-variant/30">
    {{-- Brand panel --}}
    <div class="hidden md:flex flex-col justify-between p-xl bg-gradient-to-br from-primary-container/15 via-surface-container-low to-surface">
        <div>
            <div class="flex items-center gap-3 mb-2xl">
                <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center shadow-lg shadow-primary/20 animate-float">
                    <span class="material-symbols-outlined text-on-primary text-[28px]" style="font-variation-settings:'FILL' 1;">smart_toy</span>
                </div>
                <div>
                    <div class="font-bold text-lg leading-tight">RobotSaaS</div>
                    <div class="text-label-sm text-primary font-semibold tracking-wider uppercase">Auth Portal</div>
                </div>
            </div>
            <h1 class="text-headline-lg font-bold leading-tight">Kelola WhatsApp & sosial media bisnismu dengan AI.</h1>
        </div>
        <ul class="space-y-md my-xl">
            @foreach ([
                ['WhatsApp CRM + AI', 'Balas chat pelanggan otomatis, paham katalog produkmu.'],
                ['Posting otomatis', 'Buat caption & gambar AI, langsung tayang ke Facebook & Instagram.'],
                ['Aman & teratur', 'Data tiap bisnis terisolasi, rapi dalam satu dashboard.'],
            ] as [$t, $d])
                <li class="flex gap-3">
                    <span class="material-symbols-outlined text-primary shrink-0" style="font-variation-settings:'FILL' 1;">check_circle</span>
                    <div>
                        <p class="font-semibold">{{ $t }}</p>
                        <p class="text-body-sm text-on-surface-variant">{{ $d }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="text-label-sm text-on-surface-variant">© 2026 RobotSaaS · SME CRM Solution</p>
    </div>

    {{-- Form panel --}}
    <div class="p-xl">
        <h2 class="text-headline-md font-bold mb-lg">Buat akun & workspace Anda</h2>

        {{-- Stepper --}}
        <div class="flex items-center gap-2 mb-lg" id="stepper">
            <div class="flex items-center gap-2" data-dot="1">
                <span class="step-dot w-6 h-6 rounded-full bg-primary text-on-primary flex items-center justify-center text-xs font-bold">1</span>
                <span class="step-label text-label-md font-semibold text-primary">Bisnis</span>
            </div>
            <div class="flex-1 h-px bg-outline-variant/50"></div>
            <div class="flex items-center gap-2" data-dot="2">
                <span class="step-dot w-6 h-6 rounded-full bg-surface-container-high text-on-surface-variant flex items-center justify-center text-xs font-bold">2</span>
                <span class="step-label text-label-md font-semibold text-on-surface-variant">Pemilik</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="/register" class="space-y-md">
            @csrf

            {{-- Step 1: Bisnis --}}
            <div data-step="1" class="space-y-md">
                <div>
                    <label class="text-label-md font-semibold">Nama bisnis / brand</label>
                    <input name="company" value="{{ old('company') }}" required placeholder="Cth: Warung Kopi Kita"
                           class="w-full mt-1 h-12 px-4 bg-surface-container-low border border-outline-variant rounded-lg focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
                    <p class="text-[12px] text-on-surface-variant mt-1">Jadi nama workspace-mu. Bisa diubah nanti.</p>
                </div>
                <button type="button" data-next class="w-full h-12 bg-primary text-on-primary rounded-lg font-semibold flex items-center justify-center gap-2 hover:opacity-90">
                    Lanjut <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
            </div>

            {{-- Step 2: Pemilik --}}
            <div data-step="2" class="space-y-md hidden">
                <div>
                    <label class="text-label-md font-semibold">Nama pemilik / admin</label>
                    <input name="name" value="{{ old('name') }}" placeholder="Nama lengkap"
                           class="w-full mt-1 h-12 px-4 bg-surface-container-low border border-outline-variant rounded-lg focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
                </div>
                <div>
                    <label class="text-label-md font-semibold">Email</label>
                    <input name="email" type="email" value="{{ old('email') }}"
                           class="w-full mt-1 h-12 px-4 bg-surface-container-low border border-outline-variant rounded-lg focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
                </div>
                <div class="grid grid-cols-2 gap-md">
                    <div>
                        <label class="text-label-md font-semibold">Kata sandi</label>
                        <input name="password" type="password"
                               class="w-full mt-1 h-12 px-4 bg-surface-container-low border border-outline-variant rounded-lg focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
                    </div>
                    <div>
                        <label class="text-label-md font-semibold">Konfirmasi</label>
                        <input name="password_confirmation" type="password"
                               class="w-full mt-1 h-12 px-4 bg-surface-container-low border border-outline-variant rounded-lg focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
                    </div>
                </div>
                <p class="text-body-sm text-on-surface-variant">Dengan mendaftar, Anda menyetujui Syarat & Ketentuan dan Kebijakan Privasi kami.</p>
                <div class="flex items-center justify-between pt-1">
                    <button type="button" data-back class="text-on-surface-variant font-semibold text-body-sm">← Kembali</button>
                    <button type="submit" class="h-12 px-6 bg-primary text-on-primary rounded-lg font-semibold">Daftar & masuk</button>
                </div>
            </div>
        </form>

        <p class="mt-lg text-body-sm text-on-surface-variant">Sudah punya akun? <a href="/login" class="text-primary font-bold hover:underline">Masuk</a></p>
    </div>
</div>

<script>
    (function () {
        const steps = document.querySelectorAll('[data-step]');
        const dots = document.querySelectorAll('#stepper [data-dot]');
        function show(n) {
            steps.forEach(s => s.classList.toggle('hidden', s.dataset.step != n));
            dots.forEach(d => {
                const active = d.dataset.dot <= n;
                d.querySelector('.step-dot').className = 'step-dot w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold ' +
                    (active ? 'bg-primary text-on-primary' : 'bg-surface-container-high text-on-surface-variant');
                d.querySelector('.step-label').classList.toggle('text-primary', active);
                d.querySelector('.step-label').classList.toggle('text-on-surface-variant', !active);
            });
        }
        document.querySelector('[data-next]').addEventListener('click', () => {
            const biz = document.querySelector('[name=company]');
            if (!biz.value.trim()) { biz.reportValidity(); return; }
            show(2);
        });
        document.querySelector('[data-back]').addEventListener('click', () => show(1));
        show({{ $startStep }});
    })();
</script>
</body>
</html>
