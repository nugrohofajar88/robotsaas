<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PipelineController extends Controller
{
    public function index()
    {
        // Kelompokkan percakapan per stage (ter-scope tenant aktif).
        $byStage = Conversation::with(['contact', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get()
            ->groupBy('stage');

        return view('pipeline.index', [
            'stages' => Conversation::STAGES,
            'byStage' => $byStage,
        ]);
    }

    public function updateStage(Request $request, int $conversation): RedirectResponse
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(Conversation::STAGES)],
        ]);

        Conversation::findOrFail($conversation)->update(['stage' => $data['stage']]);

        return back()->with('status', 'Tahap diperbarui.');
    }
}
