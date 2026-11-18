<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\MasterRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of users (Super Admin only).
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengakses kelola pengguna.');
        }

        $search = $request->input('search');
        $role = $request->input('role');
        $departmentId = $request->input('department_id');

        $query = User::withTrashed()->with(['department', 'employee.department']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        if ($departmentId) {
            $query->where(function ($q) use ($departmentId) {
                $q->whereHas('employee', function ($empQ) use ($departmentId) {
                    $empQ->where('department_id', $departmentId);
                })->orWhere(function ($userQ) use ($departmentId) {
                    $userQ->whereNull('employee_id')->where('department_id', $departmentId);
                });
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);
        $employees = Employee::with('department')->orderBy('name')->get(['id', 'name', 'email', 'department_id', 'position']);
        $roles = MasterRole::where('is_active', true)->orderBy('order_index')->get(['id', 'code', 'name', 'description', 'is_system']);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'departments' => $departments,
            'employees' => $employees,
            'roles' => $roles,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'department_id' => $departmentId,
            ],
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        if (!empty($data['employee_id'])) {
            $emp = Employee::find($data['employee_id']);
            if ($emp && $emp->department_id) {
                $data['department_id'] = $emp->department_id;
            }
        }

        $user = User::create($data);

        ActivityLogger::log(
            'CREATE_USER',
            "Mendaftarkan pengguna baru: {$user->name} ({$user->email}) dengan peran {$user->role}"
        );

        return redirect()->route('users.index')
            ->with('success', "Pengguna {$user->name} berhasil didaftarkan.");
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $oldValues = [
            'employee_id' => $user->employee_id,
            'name' => $user->name,
            'role' => $user->role,
            'department_id' => $user->department_id,
        ];

        $data = $request->validated();

        if (!empty($data['employee_id'])) {
            $emp = Employee::find($data['employee_id']);
            if ($emp && $emp->department_id) {
                $data['department_id'] = $emp->department_id;
            }
        }

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        $newValues = [
            'employee_id' => $user->employee_id,
            'name' => $user->name,
            'role' => $user->role,
            'department_id' => $user->department_id,
        ];

        ActivityLogger::logChange(
            'UPDATE_USER',
            "Memperbarui data akun pengguna: {$user->name} ({$user->email})",
            $oldValues,
            $newValues
        );

        return redirect()->back()
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Remove the specified user from storage (Soft Delete).
     */
    public function destroy(User $user): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        if ($user->id === Auth::id()) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang aktif.');
        }

        $userName = $user->name;
        $user->delete();

        ActivityLogger::log(
            'DELETE_USER',
            "Menonaktifkan / soft delete akun pengguna: {$userName}"
        );

        return redirect()->back()
            ->with('success', "Akun pengguna {$userName} berhasil dihapus.");
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore(int $id): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $user = User::withTrashed()->findOrFail($id);
        $user->restore();

        ActivityLogger::log(
            'RESTORE_USER',
            "Mengaktifkan kembali akun pengguna: {$user->name}"
        );

        return redirect()->back()
            ->with('success', "Akun pengguna {$user->name} berhasil diaktifkan kembali.");
    }
}
