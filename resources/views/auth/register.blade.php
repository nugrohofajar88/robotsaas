@extends('layouts.app')
@section('content')
<div class="bg-white rounded-xl shadow p-8 max-w-md mx-auto mt-12">
    <h1 class="text-xl font-semibold mb-1">Buat akun</h1>
    <p class="text-sm text-slate-500 mb-6">Mulai workspace SaaS kamu (trial 14 hari).</p>

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="/register" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm mb-1">Nama</label>
            <input name="name" value="{{ old('name') }}" required autofocus
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Nama bisnis <span class="text-slate-400">(opsional)</span></label>
            <input name="company" value="{{ old('company') }}"
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Email</label>
            <input name="email" type="email" value="{{ old('email') }}" required
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Password</label>
            <input name="password" type="password" required
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Konfirmasi password</label>
            <input name="password_confirmation" type="password" required
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <button class="w-full bg-slate-900 text-white rounded py-2 font-medium">Daftar</button>
    </form>

    <p class="text-sm text-slate-500 mt-4">Sudah punya akun?
        <a href="/login" class="text-slate-900 underline">Masuk</a></p>
</div>
@endsection
