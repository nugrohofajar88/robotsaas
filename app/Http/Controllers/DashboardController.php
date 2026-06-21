<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Post;
use App\Support\Tenancy;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Tenancy $tenancy)
    {
        // Deret lead 7 hari terakhir (Sen..Min relatif).
        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $series[] = [
                'label' => ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][$day->dayOfWeek],
                'count' => Contact::whereDate('created_at', $day->toDateString())->count(),
            ];
        }
        $max = max(1, max(array_column($series, 'count')));

        return view('dashboard', [
            'user' => $request->user(),
            'tenant' => $tenancy->current(),
            'stats' => [
                'leads' => Contact::count(),
                'chats' => Conversation::where('unread', '>', 0)->count(),
                'posts' => Post::count(),
            ],
            'activities' => Conversation::with('contact', 'latestMessage')
                ->orderByDesc('last_message_at')->limit(4)->get(),
            'series' => $series,
            'seriesMax' => $max,
            'weekLeads' => Contact::where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }
}
