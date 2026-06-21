@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Pengaturan Brand</h1>
    <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
</div>

<div class="bg-white rounded-xl shadow p-6">
    <p class="text-sm text-slate-500 mb-5">Dipakai oleh AI saat menulis caption. Kosongkan untuk pakai default.</p>

    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings') }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-sm mb-1">Nama Brand</label>
            <input name="brand_name" value="{{ old('brand_name', $tenant->brand_name) }}"
                   placeholder="{{ $tenant->name }}"
                   class="w-full rounded border-slate-300 border px-3 py-2">
            <p class="text-xs text-slate-400 mt-1">Default: nama workspace ({{ $tenant->name }}).</p>
        </div>
        <div>
            <label class="block text-sm mb-1">Deskripsi Bisnis</label>
            <input name="brand_description" value="{{ old('brand_description', $tenant->brand_description) }}"
                   placeholder="mis. toko fashion online di Indonesia"
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Persona / Gaya (tone)</label>
            <textarea name="brand_persona" rows="3"
                      placeholder="mis. santai, ramah, sedikit humor; sapaan akrab ke pelanggan"
                      class="w-full rounded border-slate-300 border px-3 py-2">{{ old('brand_persona', $tenant->brand_persona) }}</textarea>
            <p class="text-xs text-slate-400 mt-1">Mengarahkan nada tulisan caption AI.</p>
        </div>

        <div class="border-t border-slate-100 pt-4">
            <label class="block text-sm mb-1">Persona Chat (balasan WhatsApp)</label>
            <textarea name="chat_persona" rows="3"
                      placeholder="mis. asisten CS ramah, sopan, jawab singkat, sapaan akrab"
                      class="w-full rounded border-slate-300 border px-3 py-2">{{ old('chat_persona', $tenant->chat_persona) }}</textarea>
            <p class="text-xs text-slate-400 mt-1">Dipakai saat AI membalas pesan WhatsApp masuk.</p>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="ai_paused" value="1" {{ $tenant->ai_paused ? 'checked' : '' }}>
            ⏸️ Jeda auto-reply AI (pesan tetap tercatat, tapi AI tidak membalas)
        </label>

        <button class="bg-slate-900 text-white rounded px-4 py-2 font-medium">Simpan</button>
    </form>
</div>
@endsection
