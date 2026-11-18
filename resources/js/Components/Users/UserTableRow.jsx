import { Edit, Trash2, RotateCcw } from 'lucide-react';

export default function UserTableRow({ user, currentUser, roles = [], onEdit, onDelete, onRestore }) {
    const isTrashed = !!user.deleted_at;
    const roleObj = roles.find((r) => r.code === user.role);
    const roleName = roleObj?.name || user.role;
    const userDept = user.employee?.department || user.department;
    const userPosition = user.employee?.position || user.position;

    const getRoleBadge = (roleCode, name) => {
        switch (roleCode) {
            case 'super_admin':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-100 text-purple-800">{name}</span>;
            case 'manager_spi':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">{name}</span>;
            case 'auditor':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">{name}</span>;
            case 'auditee':
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">{name}</span>;
            default:
                return <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-800">{name}</span>;
        }
    };

    return (
        <tr className={isTrashed ? 'bg-red-50/60 hover:bg-red-100/60 transition-colors' : 'hover:bg-slate-50/80 transition-colors'}>
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <div className="inline-flex items-center space-x-2">
                    {isTrashed ? (
                        <button
                            onClick={() => onRestore(user)}
                            className="p-1.5 text-emerald-600 hover:bg-emerald-100 rounded-lg"
                            title="Aktifkan Kembali Pengguna"
                        >
                            <RotateCcw className="h-4 w-4" />
                        </button>
                    ) : (
                        <>
                            <button
                                onClick={() => onEdit(user)}
                                className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"
                                title="Ubah Pengguna"
                            >
                                <Edit className="h-4 w-4" />
                            </button>
                            {user.id !== currentUser.id && (
                                <button
                                    onClick={() => onDelete(user)}
                                    className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg"
                                    title="Hapus / Nonaktifkan Pengguna"
                                >
                                    <Trash2 className="h-4 w-4" />
                                </button>
                            )}
                        </>
                    )}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="flex items-center space-x-2">
                    <span className={`font-semibold ${isTrashed ? 'text-red-700' : 'text-gray-900'}`}>
                        {user.name}
                    </span>
                    {isTrashed && (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-800 border border-red-300">
                            Nonaktif
                        </span>
                    )}
                </div>
                <div className={`text-xs font-mono mt-0.5 ${isTrashed ? 'text-red-400' : 'text-gray-500'}`}>{user.email}</div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="flex flex-col items-start gap-1">
                    {getRoleBadge(user.role, roleName)}
                    {userPosition && (
                        <span className="text-[11px] text-gray-600 font-medium">
                            {userPosition}
                        </span>
                    )}
                    {user.is_pjs_active || user.pjs_role ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            PJS {user.pjs_role === 'manager_spi' ? 'Manager SPI' : (user.pjs_role || 'Manager SPI')}
                        </span>
                    ) : null}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                {userDept ? (
                    <span className="font-medium text-gray-700">
                        {userDept.code} - <span className="text-xs text-gray-500">{userDept.name}</span>
                    </span>
                ) : (
                    <span className="text-xs text-gray-400 italic">Pusat / Semua</span>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                {new Date(user.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' })}
            </td>
        </tr>
    );
}
