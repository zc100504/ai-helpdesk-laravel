<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ticket;
use Illuminate\Http\Request;

/**
 * Admin links a ticket to a villager account by hand (admin ticket page →
 * Villager Account card), for tickets the walk-in lookup or the
 * registration claim missed — e.g. the villager registered with a different
 * phone than the one given at the counter. Ownership = tickets.user_id.
 */
class TicketAccountController extends Controller
{
    public function link(Request $request, Ticket $ticket)
    {
        $validated = $request->validateWithBag('linkAccount', [
            'account_phone' => 'required|string|max:20',
        ]);

        $villager = AdminCreateTicketController::villagerByPhone($validated['account_phone']);

        if (! $villager) {
            return back()
                ->withErrors(['account_phone' => 'Tidak ada akun warga dengan no. HP ini.'], 'linkAccount')
                ->withInput();
        }

        $oldUserId = $ticket->user_id;
        $ticket->update(['user_id' => $villager->id]);

        // The chat behind the ticket is theirs too (if no one owns it yet)
        $ticket->conversation()->whereNull('user_id')->update(['user_id' => $villager->id]);

        AuditLog::log('ticket.account_linked', $ticket,
            ['user_id' => $oldUserId],
            ['user_id' => $villager->id, 'villager' => $villager->name]);

        return back()->with('success', "Laporan ditautkan ke akun {$villager->name} — sekarang muncul di Laporan Saya miliknya.");
    }

    public function unlink(Ticket $ticket)
    {
        $oldUserId = $ticket->user_id;

        if ($oldUserId === null) {
            return back();
        }

        $ticket->update(['user_id' => null]);

        AuditLog::log('ticket.account_unlinked', $ticket, ['user_id' => $oldUserId], ['user_id' => null]);

        return back()->with('success', 'Tautan laporan dilepas — laporan tidak lagi muncul di Laporan Saya milik warga tersebut.');
    }
}
