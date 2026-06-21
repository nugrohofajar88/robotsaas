@extends('layouts.guest')
@section('content')
<div class="w-full text-center mb-lg">
    <h1 class="text-headline-lg-mobile font-bold mb-xs">Selamat Datang Kembali</h1>
    <p class="text-body-md text-on-surface-variant">Masuk ke akun Anda untuk mengelola bisnis</p>
</div>

<div class="w-full bg-surface-container-lowest border border-outline-variant/30 rounded-xl p-lg card-shadow">
    @if ($errors->any())
        <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="/login" class="space-y-md">
        @csrf
        <div class="space-y-xs">
            <label class="text-label-md font-semibold text-on-surface-variant block ml-1">Alamat Email</label>
            <div class="relative group">
                <span class="material-symbols-outlined absolute inset-y-0 left-0 pl-md flex items-center text-outline text-[20px] pointer-events-none">mail</span>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="nama@tokoanda.com"
                       class="w-full h-12 pl-12 pr-md bg-surface-container-lowest border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
            </div>
        </div>
        <div class="space-y-xs">
            <div class="flex justify-between items-center px-1">
                <label class="text-label-md font-semibold text-on-surface-variant">Kata Sandi</label>
                <span class="text-label-md text-outline">Lupa Sandi?</span>
            </div>
            <div class="relative group">
                <span class="material-symbols-outlined absolute inset-y-0 left-0 pl-md flex items-center text-outline text-[20px] pointer-events-none">lock</span>
                <input id="pw" name="password" type="password" required placeholder="Masukkan kata sandi"
                       class="w-full h-12 pl-12 pr-12 bg-surface-container-lowest border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
                <button type="button" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.querySelector('span').textContent=p.type==='password'?'visibility':'visibility_off'"
                        class="absolute inset-y-0 right-0 pr-md flex items-center text-outline hover:text-on-surface">
                    <span class="material-symbols-outlined text-[20px]">visibility</span>
                </button>
            </div>
        </div>
        <label class="flex items-center gap-2 text-body-sm text-on-surface-variant px-1">
            <input type="checkbox" name="remember" class="rounded text-primary"> Ingat saya
        </label>
        <button class="w-full h-12 bg-primary text-on-primary rounded-lg font-semibold shadow-md shadow-primary/20 hover:opacity-90 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
            Masuk <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
        </button>
    </form>

    <div class="flex items-center my-lg">
        <div class="flex-1 h-px bg-outline-variant/50"></div>
        <span class="px-md text-label-md text-outline">Atau masuk dengan</span>
        <div class="flex-1 h-px bg-outline-variant/50"></div>
    </div>
    <button type="button" onclick="alert('Login dengan Google segera hadir.')"
            class="w-full h-12 bg-white border border-outline-variant rounded-lg font-semibold text-on-surface hover:bg-surface-container-low active:scale-[0.98] transition-all flex items-center justify-center gap-md">
        <span class="material-symbols-outlined text-[20px]">g_translate</span> Google
    </button>
</div>

<p class="mt-lg text-center text-body-md text-on-surface-variant">
    Belum punya akun? <a href="/register" class="text-primary font-bold hover:underline">Daftar gratis</a>
</p>
@endsection
