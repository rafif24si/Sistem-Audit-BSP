import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import UserModal from '@/Components/Users/UserModal';
import UserTableRow from '@/Components/Users/UserTableRow';
import { Plus, Search, Users as UsersIcon } from 'lucide-react';

export default function Index({ users = { data: [] }, departments = [], employees = [], roles = [], filters = {} }) {
    const currentUser = usePage().props.auth?.user || {};
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedUser, setSelectedUser] = useState(null);
    const [search, setSearch] = useState(filters?.search || '');
    const [roleFilter, setRoleFilter] = useState(filters?.role || '');
    const [deptFilter, setDeptFilter] = useState(filters?.department_id || '');
    const userList = users?.data || [];

    const handleFilterChange = (newFilters = {}) => {
        router.get(
            route('users.index'),
            {
                search: newFilters.search !== undefined ? newFilters.search : search,
                role: newFilters.role !== undefined ? newFilters.role : roleFilter,
                department_id: newFilters.department_id !== undefined ? newFilters.department_id : deptFilter,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleDelete = (targetUser) => {
        if (targetUser.id === currentUser.id) {
            alert('Anda tidak dapat menghapus akun Anda sendiri.');
            return;
        }
        if (confirm(`Yakin ingin menonaktifkan pengguna ${targetUser.name}?`)) {
            router.delete(route('users.destroy', targetUser.id));
        }
    };

    const handleRestore = (targetUser) => {
        if (confirm(`Aktifkan kembali akun pengguna ${targetUser.name}?`)) {
            router.patch(route('users.restore', targetUser.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Kelola Pengguna Sistem</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Otoritas Super Admin: Manajemen akun, penugasan peran, dan unit kerja PT BSP</p>
                    </div>
                    <button
                        onClick={() => { setSelectedUser(null); setIsModalOpen(true); }}
                        className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        Tambah Pengguna
                    </button>
                </div>
            }
        >
            <Head title="Kelola Pengguna - SPI PT BSP" />

            {/* Filter Bar */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div className="relative sm:col-span-2">
                        <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleFilterChange({ search })}
                            placeholder="Cari nama atau email pengguna..."
                            className="w-full pl-9 rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        />
                    </div>
                    <div>
                        <select
                            value={roleFilter}
                            onChange={(e) => { setRoleFilter(e.target.value); handleFilterChange({ role: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Peran (Role)</option>
                            {roles && roles.length > 0 ? (
                                roles.map((r) => (
                                    <option key={r.code} value={r.code}>{r.name}</option>
                                ))
                            ) : (
                                <>
                                    <option value="super_admin">Super Admin</option>
                                    <option value="manager_spi">Manager SPI</option>
                                    <option value="auditor">Auditor</option>
                                    <option value="auditee">Auditee</option>
                                </>
                            )}
                        </select>
                    </div>
                    <div>
                        <select
                            value={deptFilter}
                            onChange={(e) => { setDeptFilter(e.target.value); handleFilterChange({ department_id: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Departemen</option>
                            {departments.map((d) => (
                                <option key={d.id} value={d.id}>{d.code} - {d.name}</option>
                            ))}
                        </select>
                    </div>
                </div>
            </div>

            {/* Table */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase font-semibold text-gray-600">
                            <tr>
                                <th className="px-6 py-3.5 text-center w-28">Aksi</th>
                                <th className="px-6 py-3.5">Nama & Email</th>
                                <th className="px-6 py-3.5">Peran (Role)</th>
                                <th className="px-6 py-3.5">Unit Kerja / Departemen</th>
                                <th className="px-6 py-3.5">Terdaftar</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {userList.length === 0 ? (
                                <tr>
                                    <td colSpan="5" className="py-12 text-center text-gray-400">
                                        <UsersIcon className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada pengguna yang sesuai pencarian
                                    </td>
                                </tr>
                            ) : (
                                userList.map((u) => (
                                    <UserTableRow
                                        key={u.id}
                                        user={u}
                                        currentUser={currentUser}
                                        roles={roles}
                                        onEdit={(user) => { setSelectedUser(user); setIsModalOpen(true); }}
                                        onDelete={handleDelete}
                                        onRestore={handleRestore}
                                    />
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={users?.links || []} />
            </div>

            <UserModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                user={selectedUser}
                departments={departments}
                employees={employees}
                roles={roles}
            />
        </AuthenticatedLayout>
    );
}
