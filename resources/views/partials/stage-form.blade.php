{{-- Selector pindah stage. Props: $conv --}}
<form method="POST" action="{{ route('inbox.stage', $conv->id) }}" class="inline">
    @csrf
    <select name="stage" onchange="this.form.submit()"
            class="text-label-sm font-semibold rounded-lg border border-outline-variant px-2 py-1 bg-surface-container-low text-on-surface-variant focus:ring-2 focus:ring-primary/30 outline-none capitalize">
        @foreach (\App\Models\Conversation::STAGES as $s)
            <option value="{{ $s }}" @selected($conv->stage === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
</form>
