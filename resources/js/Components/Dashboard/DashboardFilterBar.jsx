import { router, usePage } from '@inertiajs/react';
import { Filter, Building2, RotateCcw } from 'lucide-react';

export default function DashboardFilterBar({ filters = {}, availableYears = [], departments = [] }) {
    const authUser = usePage().props.auth?.user;
    const isDeptLocked = Boolean(authUser?.is_department_scoped && !authUser?.is_pjs_active);
    const lockedDept = departments.find((d) => Number(d.id) === Number(filters.department_id || authUser?.department_id));
    const months = [
        { value: '1', label: 'Januari' },
        { value: '2', label: 'Februari' },
        { value: '3', label: 'Maret' },
        { value: '4', label: 'April' },
        { value: '5', label: 'Mei' },
        { value: '6', label: 'Juni' },
        { value: '7', label: 'Juli' },
        { value: '8', label: 'Agustus' },
        { value: '9', label: 'September' },
        { value: '10', label: 'Oktober' },
        { value: '11', label: 'November' },
        { value: '12', label: 'Desember' },
    ];

    const handleFilterChange = (key, value) => {
        const nextFilters = {
            ...filters,
            [key]: value || undefined,
        };
        router.get(route('dashboard'), nextFilters, { preserveState: true, replace: true });
    };

    const handleReset = () => {
        router.get(route('dashboard'), {}, { preserveState: true, replace: true });
    };

    const hasActiveFilters = Boolean(filters.month || filters.year || (!isDeptLocked && filters.department_id));

    return (
        <div className="bg-white rounded-2xl p-4 shadow-sm border border-gray-100 mb-6">
            <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div className="flex items-center space-x-2 text-xs font-bold text-gray-700 uppercase tracking-wider">
                    <Filter className="h-4 w-4 text-emerald-700" />
                    <span>Filter Statistik Grafik:</span>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-3 lg:flex lg:items-center gap-2.5">
                    {/* Tahun Filter */}
                    <div className="relative">
                        <select
                            value={filters.year || ''}
                            onChange={(e) => handleFilterChange('year', e.target.value)}
                            className="w-full lg:w-40 rounded-lg border-gray-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-gray-700 focus:border-emerald-600 focus:ring-emerald-600"
                            title="Filter Berdasarkan Tahun"
                        >
                            <option value="">Semua Tahun</option>
                            {availableYears.map((yr) => (
                                <option key={yr} value={yr}>
                                    Tahun {yr}
                                </option>
                            ))}
                        </select>
                    </div>

                    {/* Bulan Filter */}
                    <div className="relative">
                        <select
                            value={filters.month || ''}
                            onChange={(e) => handleFilterChange('month', e.target.value)}
                            className="w-full lg:w-40 rounded-lg border-gray-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-gray-700 focus:border-emerald-600 focus:ring-emerald-600"
                            title="Filter Berdasarkan Bulan"
                        >
                            <option value="">Semua Bulan</option>
                            {months.map((m) => (
                                <option key={m.value} value={m.value}>
                                    {m.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    {/* Departemen Filter */}
                    <div className="relative">
                        {isDeptLocked ? (
                            <div
                                className="inline-flex w-full lg:w-56 items-center gap-1.5 rounded-lg border border-gray-200 bg-slate-50 py-1.5 px-3 text-xs font-semibold text-gray-600 cursor-not-allowed"
                                title="Statistik terkunci pada unit kerja Anda"
                            >
                                <Building2 className="h-3.5 w-3.5 text-emerald-700 shrink-0" />
                                <span className="truncate">
                                    {lockedDept ? `${lockedDept.code} - ${lockedDept.name}` : 'Unit Kerja Anda'}
                                </span>
                            </div>
                        ) : (
                            <select
                                value={filters.department_id || ''}
                                onChange={(e) => handleFilterChange('department_id', e.target.value)}
                                className="w-full lg:w-56 rounded-lg border-gray-300 py-1.5 pl-3 pr-8 text-xs font-semibold text-gray-700 focus:border-emerald-600 focus:ring-emerald-600"
                                title="Filter Berdasarkan Unit Kerja / Departemen"
                            >
                                <option value="">Semua Departemen</option>
                                {departments.map((dept) => (
                                    <option key={dept.id} value={dept.id}>
                                        {dept.code} - {dept.name}
                                    </option>
                                ))}
                            </select>
                        )}
                    </div>

                    {hasActiveFilters && (
                        <button
                            type="button"
                            onClick={handleReset}
                            className="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-gray-600 hover:bg-slate-100 transition"
                            title="Reset Filter"
                        >
                            <RotateCcw className="h-3 w-3 me-1 text-gray-500" />
                            Reset
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}

