<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::whereIn('role',
                               ['pic', 'kepala_desa'])
                     ->orderBy('department')
                     ->orderBy('name')
                     ->get();
        return view('admin.staff.index',
                    compact('staff'));
    }

    public function create()
    {
        $departments = [
            'Kasi Pelayanan',
            'Kasi Pemerintahan',
            'Kasi Kesejahteraan',
            'Sekretaris Desa',
            'Kepala Desa',
        ];
        return view('admin.staff.create',
                    compact('departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'phone'      => 'required|string|unique:users',
            'email'      => 'nullable|email|unique:users',
            'department' => 'required|string',
            'role'       => 'required|in:pic,kepala_desa',
            'password'   => 'required|min:8|confirmed',
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'phone'      => $validated['phone'],
            'email'      => $validated['email'] ?? null,
            'department' => $validated['department'],
            'role'       => $validated['role'],
            'password'   => Hash::make($validated['password']),
        ]);

        \App\Models\AuditLog::log(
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
        if ($user->role === 'admin') {
            return back()->with('error',
                'Cannot delete admin accounts.');
        }

        \App\Models\AuditLog::log(
            'staff.deleted',
            $user,
            ['name' => $user->name, 'role' => $user->role, 'department' => $user->department],
            []
        );

        $user->delete();
        return back()->with('success',
            'Staff account removed.');
    }
}
