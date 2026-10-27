<?php
namespace App\Http\Controllers;
use App\Models\Ticket;

class MyReportsController extends Controller
{
    public function index()
    {
        // Tickets belong to the account (user_id) — a phone/email change
        // never affects them
        $tickets = Ticket::where('user_id', auth()->id())
            ->with(['mlPrediction', 'resolvedBy'])
            ->latest()
            ->get();

        return view('villager.my-reports',
                    compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        // Security: villager can only see
        // their own tickets
        if (!$ticket->isOwnedBy(auth()->user())) {
            abort(403);
        }

        $ticket->load([
            'mlPrediction',
            'conversation.messages',
            'resolvedBy',
        ]);

        return view('villager.ticket-status',
                    compact('ticket'));
    }
}
