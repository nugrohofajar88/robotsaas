@extends('layouts.app')
@section('content')
<div class="bg-white rounded-xl shadow p-8 max-w-md mx-auto mt-12">
    <h1 class="text-xl font-semibold mb-6">Masuk</h1>

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="/login" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm mb-1">Email</label>
            <input name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Password</label>
            <input name="password" type="password" required
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember"> Ingat saya
        </label>
        <button class="w-full bg-slate-900 text-white rounded py-2 font-medium">Masuk</button>
    </form>

    <p class="text-sm text-slate-500 mt-4">Belum punya akun?
        <a href="/register" class="text-slate-900 underline">Daftar</a></p>
</div>
@endsection
