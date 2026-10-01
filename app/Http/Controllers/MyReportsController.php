<?php
namespace App\Http\Controllers;
use App\Models\Ticket;

class MyReportsController extends Controller
{
    public function index()
    {
        // Match tickets by phone number
        // since villager may not have email
        $phone = auth()->user()->phone;

        $tickets = Ticket::where('user_phone', $phone)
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
        // (an empty phone must never match a phone-less ticket)
        $phone = auth()->user()->phone;
        if (!$phone || $ticket->user_phone !== $phone) {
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
