<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

/**
 * Villager satisfaction rating for a resolved ticket.
 * Flashes are ['en' => .., 'id' => ..] (partials/flash-text), validation
 * messages follow the UI locale — same as ProfileController.
 */
class RatingController extends Controller
{
    private const ALREADY_RATED = ['en' => 'You have already rated this report.', 'id' => 'Anda sudah memberi nilai untuk laporan ini.'];

    public function store(Request $request, Ticket $ticket)
    {
        // Only the ticket owner can rate — same rule as MyReportsController
        if (!$ticket->isOwnedBy(auth()->user())) {
            abort(403);
        }

        $t = fn ($en, $id) => app()->getLocale() === 'en' ? $en : $id;

        $validated = $request->validate([
            'rating'         => 'required|integer|min:1|max:5',
            'rating_comment' => 'nullable|string|max:500',
        ], [
            'rating.*'           => $t('Choose a rating from 1 to 5 stars.', 'Pilih nilai 1 sampai 5 bintang.'),
            'rating_comment.max' => $t('Comment can be at most 500 characters.', 'Komentar maksimal 500 karakter.'),
        ]);

        if (!$ticket->canBeRated()) {
            return back()->with('error', $ticket->rated_at
                ? self::ALREADY_RATED
                : ['en' => 'You can only rate a report once it is resolved.', 'id' => 'Laporan hanya bisa dinilai setelah selesai.']);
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
            return back()->with('error', self::ALREADY_RATED);
        }

        return back()->with('success', ['en' => 'Thank you for your feedback!', 'id' => 'Terima kasih atas penilaian Anda!']);
    }
}
