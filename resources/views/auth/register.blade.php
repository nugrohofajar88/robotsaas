@extends('layouts.guest')
@section('content')
<div class="bg-surface-container-lowest rounded-xl card-shadow p-xl">
    <h1 class="text-headline-md font-bold mb-base">Buat Akun</h1>
    <p class="text-body-sm text-on-surface-variant mb-lg">Mulai workspace bisnismu — gratis, trial 14 hari.</p>

    @if ($errors->any())
        <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="/register" class="space-y-md">
        @csrf
        <div>
            <label class="block text-label-md font-semibold mb-base">Nama</label>
            <input name="name" value="{{ old('name') }}" required autofocus
                   class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
        </div>
        <div>
            <label class="block text-label-md font-semibold mb-base">Nama bisnis <span class="text-outline font-normal">(opsional)</span></label>
            <input name="company" value="{{ old('company') }}"
                   class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
        </div>
        <div>
            <label class="block text-label-md font-semibold mb-base">Email</label>
            <input name="email" type="email" value="{{ old('email') }}" required
                   class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
        </div>
        <div class="grid grid-cols-2 gap-md">
            <div>
                <label class="block text-label-md font-semibold mb-base">Password</label>
                <input name="password" type="password" required
                       class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
            </div>
            <div>
                <label class="block text-label-md font-semibold mb-base">Konfirmasi</label>
                <input name="password_confirmation" type="password" required
                       class="w-full px-4 py-3 bg-surface-container-low border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none">
            </div>
        </div>
        <button class="w-full bg-primary text-on-primary rounded-lg py-3 font-semibold hover:opacity-90 transition-opacity">
            Daftar gratis →
        </button>
    </form>

    <p class="text-body-sm text-on-surface-variant mt-lg text-center">Sudah punya akun?
        <a href="/login" class="text-primary font-semibold">Masuk</a></p>
</div>
@endsection
