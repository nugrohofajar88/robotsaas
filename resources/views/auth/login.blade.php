@extends('layouts.guest')
@section('content')
<div class="bg-surface-container-lowest rounded-xl card-shadow p-xl">
    <h1 class="text-headline-md font-bold mb-base">Selamat Datang Kembali</h1>
    <p class="text-body-sm text-on-surface-variant mb-lg">Masuk ke akun Anda untuk mengelola bisnis.</p>

    @if ($errors->any())
        <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="/login" class="space-y-md">
        @csrf
        <div>
            <label class="block text-label-md font-semibold mb-base">Email</label>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-xl">mail</span>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="nama@perusahaan.com"
                       class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
            </div>
        </div>
        <div>
            <label class="block text-label-md font-semibold mb-base">Kata Sandi</label>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-xl">lock</span>
                <input name="password" type="password" required placeholder="Masukkan kata sandi"
                       class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
            </div>
        </div>
        <label class="flex items-center gap-2 text-body-sm text-on-surface-variant">
            <input type="checkbox" name="remember" class="rounded text-primary"> Ingat saya
        </label>
        <button class="w-full bg-primary text-on-primary rounded-lg py-3 font-semibold hover:opacity-90 transition-opacity">
            Masuk →
        </button>
    </form>

    <p class="text-body-sm text-on-surface-variant mt-lg text-center">Belum punya akun?
        <a href="/register" class="text-primary font-semibold">Daftar gratis</a></p>
</div>
@endsection
