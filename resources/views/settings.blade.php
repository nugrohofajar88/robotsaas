@extends('layouts.app')
@section('content')
<div class="mb-lg">
    <h1 class="text-headline-lg font-bold">Pengaturan Brand & AI</h1>
    <p class="text-body-md text-on-surface-variant">Dipakai AI saat menulis caption & membalas chat. Kosongkan untuk default.</p>
</div>

<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg max-w-2xl">
    @if ($errors->any())
        <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings') }}" class="space-y-md">
        @csrf @method('PUT')
        <div>
            <label class="text-label-md font-semibold">Nama Brand</label>
            <input name="brand_name" value="{{ old('brand_name', $tenant->brand_name) }}" placeholder="{{ $tenant->name }}"
                   class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5 focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
            <p class="text-[12px] text-on-surface-variant mt-1">Default: nama workspace ({{ $tenant->name }}).</p>
        </div>
        <div>
            <label class="text-label-md font-semibold">Deskripsi Bisnis</label>
            <input name="brand_description" value="{{ old('brand_description', $tenant->brand_description) }}" placeholder="mis. toko fashion online di Indonesia"
                   class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
        </div>
        <div>
            <label class="text-label-md font-semibold">Persona Caption (tone)</label>
            <textarea name="brand_persona" rows="2" placeholder="mis. santai, ramah, sedikit humor"
                      class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">{{ old('brand_persona', $tenant->brand_persona) }}</textarea>
        </div>
        <div class="border-t border-outline-variant/30 pt-md">
            <label class="text-label-md font-semibold">Persona Chat (balasan WhatsApp)</label>
            <textarea name="chat_persona" rows="2" placeholder="mis. asisten CS ramah, jawab singkat, sapaan akrab"
                      class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">{{ old('chat_persona', $tenant->chat_persona) }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-body-sm bg-surface-container-low rounded-lg px-3 py-2.5">
            <input type="checkbox" name="ai_paused" value="1" class="rounded text-primary" {{ $tenant->ai_paused ? 'checked' : '' }}>
            ⏸️ Jeda auto-reply AI (pesan tetap tercatat, AI tidak membalas)
        </label>
        <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold">Simpan</button>
    </form>
</div>
@endsection
