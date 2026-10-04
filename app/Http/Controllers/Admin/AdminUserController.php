<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Villager account management (/admin/users). Staff accounts (pic,
 * kepala_desa, admin) are managed exclusively through StaffController —
 * every action here rejects non-villagers.
 */
class AdminUserController extends Controller
{
    private const TRACKED = ['name', 'phone', 'email'];

    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));

        // Escape LIKE wildcards so "%" or "_" in the search box match literally
        $like = '%' . addcslashes($search, '%_\\') . '%';

        $users = User::query()
            ->where('role', 'villager')
            ->when($search !== '', fn ($q) => $q->where(fn ($q2) => $q2
                ->where('name', 'ilike', $like)
                ->orWhere('phone', 'ilike', $like)
                ->orWhere('email', 'ilike', $like)))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users'     => $users,
            'search'    => $search,
            'openCount' => $this->openCount(),
        ]);
    }

    public function edit(User $user)
    {
        if ($user->role !== 'villager') {
            return redirect()
                ->route('admin.staff.index')
                ->with('info', 'Staff accounts are managed through Manage Staff.');
        }

        return view('admin.users.edit', [
            'user'      => $user,
            'openCount' => $this->openCount(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureVillager($user);

        // Phone OR email — phone is what links My Reports to tickets, but
        // an email-only villager can still log in
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => ['required_without:email', 'nullable', 'string', 'max:20',
                        Rule::unique('users', 'phone')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255',
                        Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'phone.required_without' => 'Enter a phone number or an email — the villager needs one to log in.',
        ]);

        $before   = $user->only(self::TRACKED);
        $oldPhone = $user->phone;

        $user->fill([
            'name'  => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
        ]);

        // Only the fields that actually changed go into the audit log
        $changed = array_values(array_intersect(self::TRACKED, array_keys($user->getDirty())));

        if (! $changed) {
            return redirect()
                ->route('admin.users.edit', $user)
                ->with('success', 'No changes made to ' . $user->name . '.');
        }

        $movedTickets = 0;
        DB::transaction(function () use ($user, $oldPhone, &$movedTickets) {
            $user->save();

            // Villagers own tickets via user_phone (no user_id on tickets) —
            // carry their history over so My Reports keeps showing it.
            if ($user->wasChanged('phone') && filled($oldPhone) && filled($user->phone)) {
                $movedTickets = Ticket::where('user_phone', $oldPhone)
                    ->update(['user_phone' => $user->phone]);
            }
        });

        AuditLog::log(
            'user.updated',
            $user,
            array_intersect_key($before, array_flip($changed)),
            $user->only($changed) + ($movedTickets ? ['tickets_relinked' => $movedTickets] : [])
        );

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', 'Villager updated successfully.' .
                ($movedTickets ? " {$movedTickets} ticket(s) moved to the new phone number." : ''));
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->ensureVillager($user);

        // Separate error bag so these errors don't land on the basic info form
        $request->validateWithBag('resetPassword', [
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->password = $request->password; // 'hashed' cast hashes it
        // Rotating the remember token kills "remember me" cookies too
        $user->setRememberToken(Str::random(60));
        $user->save();

        // End every active session
        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::log(
            'user.password_reset',
            $user,
            [],
            [
                'reset_by'   => Auth::user()->name,
                'user_role'  => $user->role,
                'user_phone' => $user->phone,
            ]
        );

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', "Password for {$user->name} reset successfully. All active sessions ended.");
    }

    public function destroy(User $user)
    {
        $this->ensureVillager($user);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $name = $user->name;

        AuditLog::log('user.deleted', $user, $user->only(['name', 'phone', 'email', 'role']), []);

        // FKs to users are ON DELETE SET NULL; villager tickets are linked
        // by phone, so they stay (visible to staff) after the account goes.
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "{$name} deleted.");
    }

    // ── Helpers ──────────────────────────────

    /** Every write action is villager-only — staff go through StaffController. */
    private function ensureVillager(User $user): void
    {
        if ($user->role !== 'villager') {
            abort(403, 'Staff accounts are managed through Manage Staff.');
        }
    }

    private function openCount(): int
    {
        return Ticket::where('status', 'open')->count();
    }
}
