<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StaffController extends Controller
{
    // Department list shared by create + edit (dropdown and validation)
    public const DEPARTMENTS = [
        'Kasi Pelayanan',
        'Kasi Kesejahteraan',
        'Kasi Pemerintahan',
        'Sekretaris Desa',
        'Kepala Desa',
    ];

    // Account roles managed here — admins and villagers are not staff
    private const ROLES = [
        'pic',
        'kepala_desa',
    ];

    public const KEPALA_DEPARTMENT = 'Kepala Desa';

    public function index()
    {
        $staff = User::whereIn('role', self::ROLES)
                     // Active first, inactive at the bottom (the view
                     // groups by department and keeps this order)
                     ->orderByRaw('deactivated_at IS NULL DESC')
                     ->orderByDesc('created_at')
                     ->get();

        return view('admin.staff.index', [
            'staff'     => $staff,
            'openCount' => $this->openCount(),
        ]);
    }

    public function create()
    {
        return view('admin.staff.create', [
            'departments'   => self::DEPARTMENTS,
            'openCount'     => $this->openCount(),
            'currentKepala' => $this->activeKepalaDesa(null),
        ]);
    }

    public function store(Request $request)
    {
        $replaced = null;
        $validated = $this->validateStaff($request, [
            'phone'    => 'required|string|unique:users',
            // Required: staff sign in at /admin/login by email only
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
        ], function (Validator $validator) use ($request, &$replaced) {
            $replaced = $this->checkOneKepalaDesa($validator, $request, null);
        });

        $user = DB::transaction(function () use ($validated, $replaced) {
            $user = User::create([
                'name'       => $validated['name'],
                'phone'      => $validated['phone'],
                'email'      => $validated['email'],
                'department' => $validated['department'],
                'role'       => $validated['role'],
                'password'   => Hash::make($validated['password']),
            ]);

            AuditLog::log(
                'staff.created',
                $user,
                [],
                ['name' => $user->name, 'role' => $user->role, 'department' => $user->department]
            );

            $this->retireKepalaDesa($replaced, $user);

            return $user;
        });

        return redirect()
            ->route('admin.staff.index')
            ->with('success',
                   'Akun ' . $validated['name'] .
                   ' berhasil dibuat.' . $this->replacedNote($replaced));
    }

    /**
     * Accounts are never hard-deleted — deactivating keeps the ticket,
     * audit and resolution history attached to the person.
     */
    public function deactivate(User $user)
    {
        $this->ensureStaff($user);

        if (! $user->isActive()) {
            return back()->with('info', "{$user->name} sudah nonaktif.");
        }

        if ($this->isLastKepalaDesa($user)) {
            return back()->with('error',
                'Kepala Desa satu-satunya yang aktif tidak bisa dinonaktifkan — laporan Darurat tidak akan punya penerima.');
        }

        $user->setActive(false);

        AuditLog::log(
            'staff.deactivated',
            $user,
            ['active' => true],
            ['active' => false, 'name' => $user->name, 'role' => $user->role, 'department' => $user->department]
        );

        return back()->with('success',
            "{$user->name} dinonaktifkan dan dikeluarkan. Ia tidak bisa masuk lagi dan tidak menerima notifikasi.");
    }

    public function reactivate(User $user)
    {
        $this->ensureStaff($user);

        if ($user->isActive()) {
            return back()->with('info', "{$user->name} sudah aktif.");
        }

        // Only one active Kepala Desa (UAT OBS-3)
        if ($user->role === 'kepala_desa' && ($current = $this->activeKepalaDesa($user))) {
            return back()->with('error',
                "Sudah ada Kepala Desa aktif ({$current->name}). Hanya boleh satu Kepala Desa aktif — "
                . "ubah peran {$user->name} menjadi Staf PIC dulu, atau tambahkan Kepala Desa baru dengan pilihan \"Gantikan\".");
        }

        $user->setActive(true);

        AuditLog::log(
            'staff.reactivated',
            $user,
            ['active' => false],
            ['active' => true, 'name' => $user->name, 'role' => $user->role, 'department' => $user->department]
        );

        return back()->with('success', "{$user->name} diaktifkan kembali — ia bisa masuk lagi.");
    }

    public function edit(User $user)
    {
        $this->ensureStaff($user);

        return view('admin.staff.edit', [
            'user'          => $user,
            'departments'   => self::DEPARTMENTS,
            'openCount'     => $this->openCount(),
            // Only relevant when an active non-Kepala account becomes Kepala Desa
            'currentKepala' => $user->isActive() && $user->role !== 'kepala_desa'
                ? $this->activeKepalaDesa($user)
                : null,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureStaff($user);

        $replaced = null;
        $validated = $this->validateStaff($request, [
            'phone'    => ['required', 'string', Rule::unique('users', 'phone')->ignore($user->id)],
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
        ], function (Validator $validator) use ($request, $user, &$replaced) {
            if ($request->input('role') !== 'kepala_desa' && $this->isLastKepalaDesa($user)) {
                $validator->errors()->add('role',
                    'Ini satu-satunya Kepala Desa — tambahkan Kepala Desa baru dengan pilihan "Gantikan" untuk menggantinya.');
            }
            $replaced = $this->checkOneKepalaDesa($validator, $request, $user);
        });

        $tracked = ['name', 'phone', 'email', 'department', 'role'];
        $before  = $user->only($tracked);

        $user->fill([
            'name'       => $validated['name'],
            'phone'      => $validated['phone'],
            'email'      => $validated['email'],
            'department' => $validated['department'],
            'role'       => $validated['role'],
        ]);

        $passwordChanged = filled($validated['password'] ?? null);
        if ($passwordChanged) {
            $user->password = $validated['password']; // 'hashed' cast hashes it
        }

        // Only the fields that actually changed go into the audit log
        $changed = array_keys($user->getDirty());
        $changedFields = array_values(array_intersect($tracked, $changed));

        if (!$changedFields && !$passwordChanged) {
            return redirect()
                ->route('admin.staff.index')
                ->with('success', 'Tidak ada perubahan pada data ' . $user->name . '.');
        }

        DB::transaction(function () use ($user, $passwordChanged, $changedFields, $before, $replaced) {
            $user->save();

            // A new password or role must take effect now, not when the
            // staff member next logs in — sign them out everywhere.
            if ($passwordChanged || in_array('role', $changedFields, true)) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            AuditLog::log(
                'staff.updated',
                $user,
                array_intersect_key($before, array_flip($changedFields)),
                $user->only($changedFields) + ($passwordChanged ? ['password_changed' => true] : [])
            );

            $this->retireKepalaDesa($replaced, $user);
        });

        $departmentChanged = in_array('department', $changedFields, true);

        return redirect()
            ->route('admin.staff.index')
            ->with('success',
                'Data ' . $user->name . ' diperbarui.' .
                ($departmentChanged
                    ? " Sekarang di {$user->department} — daftar laporannya ikut berubah."
                    : '') .
                ($passwordChanged ? ' Kata sandi diganti; ia sudah dikeluarkan.' : '') .
                $this->replacedNote($replaced));
    }

    /**
     * Admin-set password, e.g. when the staff member can't reach their
     * email for the forgot password flow. Separate error bag so its errors
     * don't show on the main edit form's password field.
     */
    public function resetPassword(Request $request, User $user)
    {
        $this->ensureStaff($user);

        $request->validateWithBag('resetPassword', [
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->password = $request->password; // 'hashed' cast hashes it
        // Rotating the remember token kills "remember me" cookies too
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Sign them out everywhere
        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::log(
            'staff.password_reset',
            $user,
            [],
            ['reset_by' => auth()->user()->name]
        );

        return back()->with('success',
            "Kata sandi {$user->name} berhasil diatur ulang. "
            . 'Ia sudah dikeluarkan dari semua perangkat.');
    }

    // ── Helpers ──────────────────────────────

    /**
     * Shared validation for create + update. Role and department must
     * agree: Kepala Desa ⇔ the "Kepala Desa" department (PIC dashboards
     * route by role for Kepala Desa and by department for everyone else,
     * so a mismatch leaves the account seeing the wrong tickets).
     * A Kepala Desa's department is filled in here (the form doesn't ask
     * for it — UAT OBS-8); a PIC can't pick the Kepala Desa department.
     */
    private function validateStaff(Request $request, array $rules, ?\Closure $extra = null): array
    {
        if ($request->input('role') === 'kepala_desa') {
            $request->merge(['department' => self::KEPALA_DEPARTMENT]);
        }

        $validator = validator($request->all(), [
            'name'       => 'required|string|max:255',
            'department' => ['required', Rule::in(self::DEPARTMENTS)],
            'role'       => ['required', Rule::in(self::ROLES)],
        ] + $rules);

        $validator->after(function (Validator $validator) use ($request, $extra) {
            $isKepalaRole = $request->input('role') === 'kepala_desa';
            $isKepalaDept = $request->input('department') === self::KEPALA_DEPARTMENT;
            if ($isKepalaRole !== $isKepalaDept) {
                $validator->errors()->add('department', $isKepalaRole
                    ? 'Akun Kepala Desa harus berada di bagian Kepala Desa.'
                    : 'Hanya peran Kepala Desa yang boleh berada di bagian Kepala Desa.');
            }
            if ($extra) {
                $extra($validator);
            }
        });

        return $validator->validate();
    }

    /** Edit/delete is limited to staff accounts — never admins or villagers. */
    private function ensureStaff(User $user): void
    {
        if (!in_array($user->role, self::ROLES, true)) {
            abort(403, 'Akun ini bukan akun staf.');
        }
    }

    /**
     * Only ONE active Kepala Desa (UAT OBS-3, 2026-11-22): Darurat
     * escalations and overdue warnings go to every active Kepala Desa.
     *
     * When the form makes an ACTIVE account Kepala Desa while someone else
     * already is: refused, unless the admin ticked "Gantikan" — then that
     * other account is returned, to be deactivated in the same transaction
     * (a handover; deactivating the last Kepala Desa first is not allowed).
     * Inactive accounts are checked on reactivation instead.
     */
    private function checkOneKepalaDesa(Validator $validator, Request $request, ?User $user): ?User
    {
        $becomesKepala = $request->input('role') === 'kepala_desa'
            && ($user === null || $user->isActive())
            && ! ($user?->role === 'kepala_desa'); // already Kepala Desa: nothing changes

        if (! $becomesKepala || ! ($current = $this->activeKepalaDesa($user))) {
            return null;
        }

        if (! $request->boolean('replace_kepala')) {
            $validator->errors()->add('role',
                "Sudah ada Kepala Desa aktif ({$current->name}). Hanya boleh satu — "
                . 'centang "Gantikan" untuk menonaktifkan akun lama.');
            return null;
        }

        return $current;
    }

    /** The active Kepala Desa other than $except (null = none). */
    private function activeKepalaDesa(?User $except): ?User
    {
        return User::active()
            ->where('role', 'kepala_desa')
            ->when($except, fn ($q) => $q->where('id', '!=', $except->id))
            ->first();
    }

    /** Handover: deactivate the previous Kepala Desa, audited. */
    private function retireKepalaDesa(?User $previous, User $successor): void
    {
        if (! $previous) {
            return;
        }

        $previous->setActive(false);

        AuditLog::log(
            'staff.deactivated',
            $previous,
            ['active' => true],
            ['active' => false, 'name' => $previous->name, 'role' => $previous->role,
             'department' => $previous->department, 'replaced_by' => $successor->name]
        );
    }

    private function replacedNote(?User $replaced): string
    {
        return $replaced
            ? " {$replaced->name} (Kepala Desa sebelumnya) dinonaktifkan dan dikeluarkan."
            : '';
    }

    /** The only ACTIVE Kepala Desa — Darurat escalations need one. */
    private function isLastKepalaDesa(User $user): bool
    {
        return $user->role === 'kepala_desa'
            && $user->isActive()
            && User::active()->where('role', 'kepala_desa')->count() <= 1;
    }

    private function openCount(): int
    {
        return Ticket::where('status', 'open')->count();
    }
}
