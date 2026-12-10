<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments.
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master departemen.');
        }

        $search = $request->input('search');

        $query = Department::withCount(['users', 'masterDocuments']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $departments = $query->orderBy('name')->paginate(10)->withQueryString();

        return Inertia::render('MasterData/Departments/Index', [
            'departments' => $departments,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created department.
     */
    public function store(DepartmentRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak menambah data master.');
        }

        $data = $request->validated();
        $trashed = Department::onlyTrashed()->where('code', $data['code'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $department = $trashed;
        } else {
            $department = Department::create($data);
        }

        ActivityLogger::log(
            'CREATE_DEPARTMENT',
            "Menambahkan master departemen: {$department->code} - {$department->name}"
        );

        return redirect()->route('departments.index')
            ->with('success', "Departemen {$department->code} berhasil ditambahkan.");
    }

    /**
     * Update the specified department.
     */
    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak memperbarui data master.');
        }

        $data = $request->validated();
        if (isset($data['code']) && $data['code'] !== $department->code) {
            if (Department::onlyTrashed()->where('code', $data['code'])->exists()) {
                return back()->withErrors([
                    'code' => "Kode departemen '{$data['code']}' sudah tercatat dalam arsip data master yang dihapus.",
                ]);
            }
        }
        $department->update($data);

        ActivityLogger::log(
            'UPDATE_DEPARTMENT',
            "Memperbarui master departemen: {$department->code} - {$department->name}"
        );

        return redirect()->back()
            ->with('success', "Data departemen {$department->code} berhasil diperbarui.");
    }

    /**
     * Remove the specified department.
     */
    public function destroy(Department $department): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak menghapus data master.');
        }

        $inUseUsers = \App\Models\User::where('department_id', $department->id)->count();
        $inUseEmployees = \App\Models\Employee::where('department_id', $department->id)->count();
        $inUseDocs = \App\Models\MasterDocument::where('department_id', $department->id)->count();
        $inUseLetters = \App\Models\Letter::where('recipient_department_id', $department->id)->count();

        if (($inUseUsers + $inUseEmployees + $inUseDocs + $inUseLetters) > 0) {
            return redirect()->back()
                ->with('error', "Departemen '{$department->code}' tidak dapat dihapus karena masih digunakan oleh data aktif (pengguna/pegawai/dokumen/surat).");
        }

        $code = $department->code;
        $name = $department->name;
        $department->delete();

        ActivityLogger::log(
            'DELETE_DEPARTMENT',
            "Menghapus master departemen: {$code} - {$name}"
        );

        return redirect()->back()
            ->with('success', "Departemen {$code} berhasil dihapus.");
    }
}

