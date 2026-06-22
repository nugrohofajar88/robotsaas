{{-- Form pengajuan WhatsApp. Props: $waRequest (nullable) --}}
<form method="POST" action="{{ route('channels.wa-request') }}" class="space-y-md mt-md">
    @csrf
    <div>
        <label class="text-label-md font-semibold">Nomor WhatsApp</label>
        <input name="phone" value="{{ old('phone', $waRequest->phone ?? '') }}" required placeholder="0812xxxxxxx"
               class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5 focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
    </div>
    <div>
        <label class="text-label-md font-semibold">Alamat</label>
        <textarea name="address" rows="2" required placeholder="Alamat lengkap bisnis"
                  class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">{{ old('address', $waRequest->address ?? '') }}</textarea>
    </div>
    <div>
        <label class="text-label-md font-semibold">Catatan <span class="text-outline font-normal">(opsional)</span></label>
        <input name="note" value="{{ old('note', $waRequest->note ?? '') }}" placeholder="mis. nomor khusus CS"
               class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
    </div>
    <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold">Kirim Permintaan</button>
</form>
