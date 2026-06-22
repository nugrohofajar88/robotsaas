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
        $conversations = Conversation::with(['contact', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get();

        return view('inbox.index', [
            'conversations' => $conversations,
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

    public function show(int $conversation)
    {
        // Lookup eksplisit → global scope tenant aktif berlaku (isolasi; 404 lintas tenant).
        $conv = Conversation::with('contact')->findOrFail($conversation);
        $conv->update(['unread' => 0]);

        return view('inbox.show', [
            'conv' => $conv,
            'messages' => $conv->messages()->orderBy('id')->get(),
        ]);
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
