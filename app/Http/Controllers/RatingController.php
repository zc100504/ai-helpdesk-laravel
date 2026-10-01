<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

/**
 * Villager satisfaction rating for a resolved ticket.
 */
class RatingController extends Controller
{
    public function store(Request $request, Ticket $ticket)
    {
        // Only the ticket owner can rate. Tickets have no user_id —
        // ownership is by phone, same rule as MyReportsController.
        // An empty phone must never match (null === null).
        $phone = auth()->user()->phone;
        if (!$phone || $ticket->user_phone !== $phone) {
            abort(403);
        }

        $validated = $request->validate([
            'rating'         => 'required|integer|min:1|max:5',
            'rating_comment' => 'nullable|string|max:500',
        ]);

        if (!$ticket->canBeRated()) {
            return back()->with('error', $ticket->rated_at
                ? 'You have already rated this ticket.'
                : 'You can only rate resolved tickets.');
        }

        // Conditional update so a double-submit can't rate twice
        $updated = Ticket::whereKey($ticket->id)
            ->whereNull('rated_at')
            ->update([
                'rating'         => $validated['rating'],
                'rating_comment' => trim(strip_tags($validated['rating_comment'] ?? '')) ?: null,
                'rated_at'       => now(),
            ]);

        if (!$updated) {
            return back()->with('error', 'You have already rated this ticket.');
        }

        return back()->with('success', 'Thank you for your feedback!');
    }
}
