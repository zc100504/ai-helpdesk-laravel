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
                     ->orderBy('department')
                     ->orderBy('name')
                     ->get();

        return view('admin.staff.index', [
            'staff'     => $staff,
            'openCount' => $this->openCount(),
        ]);
    }

    public function create()
    {
        return view('admin.staff.create', [
            'departments' => self::DEPARTMENTS,
            'openCount'   => $this->openCount(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateStaff($request, [
            'phone'    => 'required|string|unique:users',
            'email'    => 'nullable|email|unique:users',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'phone'      => $validated['phone'],
            'email'      => $validated['email'] ?? null,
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

        return redirect()
            ->route('admin.staff.index')
            ->with('success',
                   $validated['name'] .
                   ' account created.');
    }

    public function destroy(User $user)
    {
        $this->ensureStaff($user);

        if ($this->isLastKepalaDesa($user)) {
            return back()->with('error',
                'Cannot remove the only Kepala Desa — Darurat escalations would have no recipient.');
        }

        AuditLog::log(
            'staff.deleted',
            $user,
            ['name' => $user->name, 'role' => $user->role, 'department' => $user->department],
            []
        );

        $user->delete();
        return back()->with('success',
            'Staff account removed.');
    }

    public function edit(User $user)
    {
        $this->ensureStaff($user);

        return view('admin.staff.edit', [
            'user'        => $user,
            'departments' => self::DEPARTMENTS,
            'openCount'   => $this->openCount(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureStaff($user);

        $validated = $this->validateStaff($request, [
            'phone'    => ['required', 'string', Rule::unique('users', 'phone')->ignore($user->id)],
            'email'    => ['nullable', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
        ], function (Validator $validator) use ($request, $user) {
            if ($request->input('role') !== 'kepala_desa' && $this->isLastKepalaDesa($user)) {
                $validator->errors()->add('role',
                    'This is the only Kepala Desa — add another before changing this role.');
            }
        });

        $tracked = ['name', 'phone', 'email', 'department', 'role'];
        $before  = $user->only($tracked);

        $user->fill([
            'name'       => $validated['name'],
            'phone'      => $validated['phone'],
            'email'      => $validated['email'] ?? null,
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
                ->with('success', 'No changes made to ' . $user->name . '.');
        }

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

        $departmentChanged = in_array('department', $changedFields, true);

        return redirect()
            ->route('admin.staff.index')
            ->with('success',
                $user->name . ' updated.' .
                ($departmentChanged
                    ? " Now in {$user->department} — their ticket queue has changed."
                    : '') .
                ($passwordChanged ? ' Password changed; they have been signed out.' : ''));
    }

    /**
     * Admin-set password, e.g. for phone-only accounts that can't use the
     * email-based forgot password flow. Separate error bag so its errors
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
            "Password for {$user->name} has been reset successfully. "
            . 'They have been signed out of all devices.');
    }

    // ── Helpers ──────────────────────────────

    /**
     * Shared validation for create + update. Role and department must
     * agree: Kepala Desa ⇔ the "Kepala Desa" department (PIC dashboards
     * route by role for Kepala Desa and by department for everyone else,
     * so a mismatch leaves the account seeing the wrong tickets).
     */
    private function validateStaff(Request $request, array $rules, ?\Closure $extra = null): array
    {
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
                    ? 'Kepala Desa accounts must be in the Kepala Desa department.'
                    : 'Only the Kepala Desa role can be in the Kepala Desa department.');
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
            abort(403, 'This account is not a staff account.');
        }
    }

    private function isLastKepalaDesa(User $user): bool
    {
        return $user->role === 'kepala_desa'
            && User::where('role', 'kepala_desa')->count() <= 1;
    }

    private function openCount(): int
    {
        return Ticket::where('status', 'open')->count();
    }
}
