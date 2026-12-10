import { useState, useEffect } from 'react';
import { useForm, router } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import { UserCheck, Calendar, AlertTriangle, ShieldCheck, UserX } from 'lucide-react';

const PJS_FALLBACK_LABELS = {
    komisaris: 'Komisaris',
    komite_audit: 'Komite Audit',
    manager: 'Manager',
    manager_spi: 'Manager',
};

export default function PjsAssignmentCard({ user, masterRoles = {}, activePjsRoles = {}, departmentScopedRoleCodes = [] }) {
    const isSuperAdmin = user?.role === 'super_admin';
    const isDepartmentScoped = Boolean(user?.is_department_scoped || user?.role === 'auditee');

    const resolvePjsLabel = (code) => {
        if (!code) return '-';
        if (code === 'manager_spi') return PJS_FALLBACK_LABELS.manager_spi;
        return masterRoles[code] || PJS_FALLBACK_LABELS[code] || code.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
    };

    const excludedPjsCodes = new Set([
        'super_admin',
        'auditee',
        'auditor',
        'manager_spi',
        'komisaris',
        'komite_audit',
        'manager',
        ...departmentScopedRoleCodes,
    ]);

    const pjsOptions = [
        { code: 'komisaris', label: activePjsRoles.komisaris || masterRoles.komisaris || 'Komisaris' },
        { code: 'komite_audit', label: activePjsRoles.komite_audit || masterRoles.komite_audit || 'Komite Audit' },
        { code: 'manager', label: activePjsRoles.manager || masterRoles.manager || 'Manager' },
        ...Object.entries(activePjsRoles)
            .filter(([code]) => !excludedPjsCodes.has(code))
            .map(([code, label]) => ({ code, label })),
    ];

    const normalizedInitialRole = user?.pjs_role === 'manager_spi' ? 'manager' : (user?.pjs_role || 'komisaris');

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        pjs_role: normalizedInitialRole,
        pjs_start_date: user?.pjs_start_date ? user.pjs_start_date.substring(0, 10) : new Date().toISOString().split('T')[0],
        pjs_end_date: user?.pjs_end_date ? user.pjs_end_date.substring(0, 10) : '',
    });

    useEffect(() => {
        clearErrors();
        if (user) {
            setData({
                pjs_role: user.pjs_role === 'manager_spi' ? 'manager' : (user.pjs_role || 'komisaris'),
                pjs_start_date: user.pjs_start_date ? user.pjs_start_date.substring(0, 10) : new Date().toISOString().split('T')[0],
                pjs_end_date: user.pjs_end_date ? user.pjs_end_date.substring(0, 10) : '',
            });
        }
    }, [user]);

    const today = new Date().toISOString().split('T')[0];
    const hasPjsAssignment = Boolean(user?.is_pjs && user?.pjs_role);
    const isActive = Boolean(user?.is_pjs_active);
    const isExpired = hasPjsAssignment && !isActive && Boolean(user?.pjs_end_date && today > user.pjs_end_date.substring(0, 10));
    const isScheduled = hasPjsAssignment && !isActive && Boolean(user?.pjs_start_date && today < user.pjs_start_date.substring(0, 10));

    const handleAssignPjs = (e) => {
        e.preventDefault();
        post(route('permissions.update-pjs', user.id), {
            preserveScroll: true,
        });
    };

    const handleRevokePjs = () => {
        if (confirm(`Yakin ingin mencabut penugasan PJS dari ${user.name}?`)) {
            router.delete(route('permissions.revoke-pjs', user.id), {
                preserveScroll: true,
            });
        }
    };

    if (isSuperAdmin) return null;

    if (isDepartmentScoped) {
        return (
            <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div className="flex items-start space-x-3 rounded-xl bg-amber-50/70 border border-amber-200 p-4">
                    <AlertTriangle className="h-5 w-5 text-amber-600 shrink-0 mt-0.5" />
                    <div>
                        <h3 className="text-sm font-bold text-gray-900">
                            Penugasan PJS Pimpinan Tidak Tersedia untuk Peran Terisolasi per Departemen
                        </h3>
                        <p className="text-xs text-gray-600 mt-1 leading-relaxed">
                            Demi prinsip pemisahan fungsi pengawasan (<em>Segregation of Duties</em>), pelimpahan wewenang PJS Pimpinan hanya dapat diberikan kepada personel dengan lingkup akses Internal Komisaris.
                        </p>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 space-y-4">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-100 gap-3">
                <div className="flex items-center space-x-2">
                    <UserCheck className="h-5 w-5 text-emerald-700" />
                    <div>
                        <h3 className="text-base font-bold text-gray-900">Penugasan PJS (Penanggung Jawab Sementara)</h3>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Melimpahkan wewenang manajerial dan persetujuan surat/disposisi dalam rentang waktu terikat
                        </p>
                    </div>
                </div>

                <div>
                    {isActive ? (
                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <ShieldCheck className="h-3.5 w-3.5 me-1 text-emerald-600" />
                            PJS AKTIF ({resolvePjsLabel(user.pjs_role)})
                        </span>
                    ) : isExpired ? (
                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                            <AlertTriangle className="h-3.5 w-3.5 me-1 text-rose-600" />
                            PJS KEDALUWARSA (Otomatis Gugur)
                        </span>
                    ) : isScheduled ? (
                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-300">
                            <Calendar className="h-3.5 w-3.5 me-1 text-blue-600" />
                            PJS TERJADWAL
                        </span>
                    ) : (
                        <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                            Tidak Ditugaskan PJS
                        </span>
                    )}
                </div>
            </div>

            <form onSubmit={handleAssignPjs} className="space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <InputLabel htmlFor="pjs_role" value="Jabatan PJS yang Ditugaskan" />
                        <select
                            id="pjs_role"
                            value={data.pjs_role}
                            onChange={(e) => setData('pjs_role', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-xs font-semibold"
                        >
                            {pjsOptions.map((opt) => (
                                <option key={opt.code} value={opt.code}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.pjs_role} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="pjs_start_date" value="Tanggal Mulai Tugas" />
                        <TextInput
                            id="pjs_start_date"
                            type="date"
                            value={data.pjs_start_date}
                            className="mt-1 block w-full text-xs"
                            onChange={(e) => setData('pjs_start_date', e.target.value)}
                            required
                        />
                        <InputError message={errors.pjs_start_date} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="pjs_end_date" value="Tanggal Selesai Tugas" />
                        <TextInput
                            id="pjs_end_date"
                            type="date"
                            value={data.pjs_end_date}
                            className="mt-1 block w-full text-xs"
                            onChange={(e) => setData('pjs_end_date', e.target.value)}
                            required
                        />
                        <InputError message={errors.pjs_end_date} className="mt-1" />
                    </div>
                </div>

                <div className="rounded-xl bg-emerald-50/70 border border-emerald-200 p-3 text-xs text-emerald-900 leading-relaxed">
                    <strong>Ketentuan Otoritas PJS:</strong> Pengguna yang ditugaskan sebagai PJS (<strong>Komisaris</strong>, <strong>Komite Audit</strong>, <strong>Manager</strong>, atau jabatan manajerial lainnya) akan mewarisi hak akses persetujuan surat keluar, penerbitan disposisi, dan pengelolaan rapat selama masa penugasan aktif. Setelah tanggal akhir terlewati, sistem secara otomatis menggugurkan seluruh hak akses PJS tersebut.
                </div>

                <div className="flex items-center justify-between pt-2">
                    {user?.pjs_role && (
                        <button
                            type="button"
                            onClick={handleRevokePjs}
                            className="inline-flex items-center text-xs font-semibold text-rose-700 hover:text-rose-900 hover:bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-200 transition"
                        >
                            <UserX className="h-3.5 w-3.5 me-1" />
                            Cabut Status PJS
                        </button>
                    )}
                    <div className="ms-auto">
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#123b20] transition disabled:opacity-75"
                        >
                            <UserCheck className="h-4 w-4 me-1.5" />
                            {processing ? 'Menyimpan PJS...' : 'Tetapkan Penugasan PJS'}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    );
}

