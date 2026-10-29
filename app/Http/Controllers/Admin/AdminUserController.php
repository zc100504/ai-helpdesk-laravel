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
            // Active first, inactive at the bottom
            ->orderByRaw('deactivated_at IS NULL DESC')
            ->orderByDesc('created_at')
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
                ->with('info', 'Akun staf dikelola lewat Kelola Staf.');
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
            'phone.required_without' => 'Isi no. HP atau email — warga memerlukan salah satunya untuk masuk.',
        ]);

        $before   = $user->only(self::TRACKED);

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
                ->with('success', 'Tidak ada perubahan pada data ' . $user->name . '.');
        }

        // Tickets and chats belong to the account (user_id), so a phone
        // change needs nothing else moved
        $user->save();

        AuditLog::log(
            'user.updated',
            $user,
            array_intersect_key($before, array_flip($changed)),
            $user->only($changed)
        );

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', 'Data warga berhasil diperbarui.');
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
            ->with('success', "Kata sandi {$user->name} berhasil diatur ulang. Ia sudah dikeluarkan dari semua perangkat.");
    }

    /**
     * Accounts are never hard-deleted — the villager's tickets and chats
     * stay owned by the account, so reactivating restores everything.
     */
    public function deactivate(User $user)
    {
        $this->ensureVillager($user);

        if (! $user->isActive()) {
            return back()->with('info', "{$user->name} sudah nonaktif.");
        }

        $user->setActive(false);

        AuditLog::log('user.deactivated', $user,
            ['active' => true],
            ['active' => false] + $user->only(['name', 'phone', 'email']));

        return back()->with('success', "{$user->name} dinonaktifkan dan dikeluarkan. Ia tidak bisa masuk lagi.");
    }

    public function reactivate(User $user)
    {
        $this->ensureVillager($user);

        if ($user->isActive()) {
            return back()->with('info', "{$user->name} sudah aktif.");
        }

        $user->setActive(true);

        AuditLog::log('user.reactivated', $user,
            ['active' => false],
            ['active' => true] + $user->only(['name', 'phone', 'email']));

        return back()->with('success', "{$user->name} diaktifkan kembali — ia bisa masuk lagi.");
    }

    // ── Helpers ──────────────────────────────

    /** Every write action is villager-only — staff go through StaffController. */
    private function ensureVillager(User $user): void
    {
        if ($user->role !== 'villager') {
            abort(403, 'Akun staf dikelola lewat Kelola Staf.');
        }
    }

    private function openCount(): int
    {
        return Ticket::where('status', 'open')->count();
    }
}
