{{-- Selector pindah stage. Props: $conv --}}
<form method="POST" action="{{ route('inbox.stage', $conv->id) }}" class="inline">
    @csrf
    <select name="stage" onchange="this.form.submit()"
            class="text-xs rounded border-slate-300 border px-2 py-1 bg-white">
        @foreach (\App\Models\Conversation::STAGES as $s)
            <option value="{{ $s }}" @selected($conv->stage === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
</form>
