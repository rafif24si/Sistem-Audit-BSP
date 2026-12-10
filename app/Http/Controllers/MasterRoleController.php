<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRoleRequest;
use App\Models\MasterRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MasterRoleController extends Controller
{
    /**
     * Display a listing of master roles.
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master peran.');
        }

        $search = $request->input('search');

        $query = MasterRole::withCount(['users' => function ($q) {
            $q->whereNull('deleted_at');
        }]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $roles = $query->orderBy('order_index')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('MasterData/Roles/Index', [
            'roles' => $roles,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly created master role in storage.
     */
    public function store(MasterRoleRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['access_scope'] = $data['access_scope'] ?? MasterRole::SCOPE_INTERNAL;
        $data['is_system'] = false;

        // Cek terlebih dahulu apakah ada peran terhapus (soft-deleted) dengan nama atau kode yang sama
        $trashedByName = MasterRole::onlyTrashed()->where('name', $data['name'])->first();
        $trashedByCode = ! empty($data['code'])
            ? MasterRole::onlyTrashed()->where('code', $data['code'])->first()
            : null;

        // Auto-generate kode unik peran (slug snake_case) jika tidak diisi manual
        if (empty($data['code'])) {
            if ($trashedByName) {
                $data['code'] = $trashedByName->code;
                $trashedByCode = $trashedByName;
            } else {
                $rawSlug = Str::slug($data['name'], '_') ?: 'role';
                $baseCode = rtrim(Str::limit($rawSlug, 50, ''), '_') ?: 'role';
                $code = $baseCode;
                $counter = 1;
                while (MasterRole::where('code', $code)->whereNull('deleted_at')->exists()) {
                    $suffix = "_{$counter}";
                    $trimmedBase = rtrim(Str::limit($rawSlug, max(1, 50 - strlen($suffix)), ''), '_') ?: 'role';
                    $code = "{$trimmedBase}{$suffix}";
                    $counter++;
                }
                $data['code'] = $code;
                $trashedByCode = MasterRole::onlyTrashed()->where('code', $data['code'])->first();
            }
        }

        if ($trashedByName && $trashedByCode && $trashedByName->id !== $trashedByCode->id) {
            return back()->withErrors([
                'name' => 'Nama dan kode peran bertabrakan dengan dua arsip peran terhapus yang berbeda.',
            ]);
        }

        // Auto-generate urutan tampilan di akhir
        if (!isset($data['order_index']) || $data['order_index'] === null) {
            $maxOrder = MasterRole::max('order_index') ?? 0;
            $data['order_index'] = $maxOrder + 1;
        }

        // Auto-restore jika sebelumnya dihapus secara soft-delete (berdasarkan code atau name)
        $trashed = $trashedByCode ?? $trashedByName;
        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);
            $role = $trashed;
        } else {
            $role = MasterRole::create($data);
        }

        ActivityLogger::log(
            'CREATE_MASTER_ROLE',
            "Menambahkan master peran (role) baru: {$role->name} ({$role->code})"
        );

        return redirect()->route('master-roles.index')
            ->with('success', "Peran '{$role->name}' berhasil ditambahkan ke data master.");
    }

    /**
     * Update the specified master role in storage.
     */
    public function update(MasterRoleRequest $request, MasterRole $masterRole): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        // Jika peran sistem bawaan (super_admin), lindungi kode, lingkup akses, dan status aktif
        if ($masterRole->is_system) {
            unset($data['code']);
            $data['is_active'] = true;
            $data['access_scope'] = MasterRole::SCOPE_INTERNAL;
        } else {
            if (empty($data['code'])) {
                $data['code'] = $masterRole->code;
            }
            $data['access_scope'] = $data['access_scope'] ?? ($masterRole->access_scope ?: MasterRole::SCOPE_INTERNAL);
        }

        if (!isset($data['order_index']) || $data['order_index'] === null) {
            $data['order_index'] = $masterRole->order_index;
        }

        $oldCode = $masterRole->code;
        $newCode = $data['code'] ?? $oldCode;

        if ($newCode !== $oldCode && MasterRole::onlyTrashed()->where('code', $newCode)->exists()) {
            return back()->withErrors([
                'code' => "Kode peran '{$newCode}' sudah tercatat dalam arsip data master yang dihapus.",
            ]);
        }

        if (isset($data['name']) && $data['name'] !== $masterRole->name && MasterRole::onlyTrashed()->where('name', $data['name'])->exists()) {
            return back()->withErrors([
                'name' => "Nama peran '{$data['name']}' sudah tercatat dalam arsip data master yang dihapus.",
            ]);
        }

        $fieldsToTrack = ['code', 'name', 'description', 'access_scope', 'is_active', 'order_index'];
        $oldValues = $masterRole->only($fieldsToTrack);

        DB::transaction(function () use ($masterRole, $data, $oldCode, $newCode) {
            $masterRole->update($data);

            // Cascade update users.role dan users.pjs_role bila kode peran non-sistem berubah
            if (! $masterRole->is_system && $oldCode !== $newCode) {
                User::withTrashed()->where('role', $oldCode)->update(['role' => $newCode]);
                User::withTrashed()->where('pjs_role', $oldCode)->update(['pjs_role' => $newCode]);
            }

            // Auto-revoke PJS pada seluruh user pemegang peran ini bila lingkup diubah menjadi department_only
            if ($masterRole->access_scope === MasterRole::SCOPE_DEPARTMENT_ONLY) {
                User::withTrashed()
                    ->where('role', $masterRole->code)
                    ->where(function ($q) {
                        $q->where('is_pjs', true)->orWhereNotNull('pjs_role');
                    })
                    ->update([
                        'is_pjs' => false,
                        'pjs_role' => null,
                        'pjs_start_date' => null,
                        'pjs_end_date' => null,
                    ]);
            }

            // Auto-revoke penugasan PJS yang menunjuk peran ini apabila peran dinonaktifkan atau diubah menjadi department_only
            if ($masterRole->access_scope === MasterRole::SCOPE_DEPARTMENT_ONLY || ! $masterRole->is_active) {
                User::withTrashed()
                    ->where('pjs_role', $masterRole->code)
                    ->update([
                        'is_pjs' => false,
                        'pjs_role' => null,
                        'pjs_start_date' => null,
                        'pjs_end_date' => null,
                    ]);
            }
        });

        $newValues = $masterRole->fresh()->only($fieldsToTrack);

        ActivityLogger::logChange(
            'UPDATE_MASTER_ROLE',
            "Memperbarui data master peran: {$masterRole->name}",
            $oldValues,
            $newValues
        );

        return redirect()->route('master-roles.index')
            ->with('success', "Peran '{$masterRole->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified master role from storage.
     */
    public function destroy(MasterRole $masterRole): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        if ($masterRole->is_system) {
            return redirect()->back()
                ->with('error', "Peran bawaan sistem '{$masterRole->name}' dilindungi dan tidak dapat dihapus.");
        }

        $activeUsersCount = User::where('role', $masterRole->code)->whereNull('deleted_at')->count();
        if ($activeUsersCount > 0) {
            return redirect()->back()
                ->with('error', "Peran '{$masterRole->name}' tidak dapat dihapus karena masih digunakan oleh {$activeUsersCount} akun pengguna aktif.");
        }

        $activePjsCount = User::where('pjs_role', $masterRole->code)
            ->where('is_pjs', true)
            ->whereNull('deleted_at')
            ->count();
        if ($activePjsCount > 0) {
            return redirect()->back()
                ->with('error', "Peran '{$masterRole->name}' tidak dapat dihapus karena sedang digunakan sebagai jabatan PJS oleh {$activePjsCount} akun pengguna aktif.");
        }

        $name = $masterRole->name;
        $code = $masterRole->code;

        $masterRole->delete();

        ActivityLogger::log(
            'DELETE_MASTER_ROLE',
            "Menghapus data master peran: {$name} ({$code})"
        );

        return redirect()->route('master-roles.index')
            ->with('success', "Peran '{$name}' berhasil dihapus dari data master.");
    }
}
