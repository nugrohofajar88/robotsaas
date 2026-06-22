<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\Whatsapp\GatewayFactory;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InboxController extends Controller
{
    public function index(Tenancy $tenancy)
    {
        return $this->render(null, $tenancy);
    }

    /** Render layar inbox dua-panel; $selected = percakapan terpilih (boleh null). */
    private function render(?Conversation $selected, Tenancy $tenancy)
    {
        return view('inbox.index', [
            'conversations' => Conversation::with(['contact', 'latestMessage'])
                ->orderByDesc('last_message_at')->get(),
            'selected' => $selected,
            'messages' => $selected ? $selected->messages()->orderBy('id')->get() : collect(),
            'aiPaused' => (bool) $tenancy->current()?->ai_paused,
        ]);
    }

    public function togglePause(Tenancy $tenancy): RedirectResponse
    {
        $tenant = $tenancy->current();
        $tenant->update(['ai_paused' => ! $tenant->ai_paused]);

        return back()->with('status', $tenant->ai_paused
            ? 'AI dijeda — pesan tetap masuk, AI tidak membalas.'
            : 'AI diaktifkan kembali.');
    }

    public function show(int $conversation, Tenancy $tenancy)
    {
        // Lookup eksplisit → global scope tenant aktif berlaku (isolasi; 404 lintas tenant).
        $conv = Conversation::with('contact')->findOrFail($conversation);
        $conv->update(['unread' => 0]);

        return $this->render($conv, $tenancy);
    }

    public function reply(Request $request, int $conversation, GatewayFactory $gateways): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        $conv = Conversation::with('contact')->findOrFail($conversation);

        $gateway = $gateways->forActiveTenant();
        if ($gateway === null) {
            return back()->with('status', 'WhatsApp belum tersambung.');
        }

        $mid = $gateway->sendMessage($conv->contact->phone, $data['body']);
        if ($mid === null) {
            return back()->with('status', 'Gagal mengirim pesan.');
        }

        $conv->messages()->create([
            'direction' => 'out', 'sender' => 'operator',
            'body' => $data['body'], 'type' => 'text', 'wa_message_id' => $mid,
        ]);
        $conv->update(['last_message_at' => now()]);

        return back();
    }

    public function toggleAi(int $conversation): RedirectResponse
    {
        $conv = Conversation::findOrFail($conversation);
        $conv->update(['ai_enabled' => ! $conv->ai_enabled]);

        return back()->with('status', $conv->ai_enabled ? 'AI diaktifkan.' : 'AI dimatikan (ambil alih manual).');
    }
}
