import { useState } from 'react';
import { router } from '@inertiajs/react';
import KpiModal from '@/Components/Dashboard/KpiModal';
import KpiProgressModal from '@/Components/Dashboard/KpiProgressModal';
import KpiReportSummaryModal from '@/Components/Dashboard/KpiReportSummaryModal';
import { Target, Plus, Edit2, Trash2, Award, TrendingUp, AlertCircle, CheckCircle2, Download, BarChart3 } from 'lucide-react';

export default function KpiSection({ kpis = [], canManage = false, kpiCategories = [], kpiPeriods = [], selectedPeriodId = null }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedKpi, setSelectedKpi] = useState(null);
    const [isProgressModalOpen, setIsProgressModalOpen] = useState(false);
    const [selectedProgressKpi, setSelectedProgressKpi] = useState(null);
    const [isReportOpen, setIsReportOpen] = useState(false);

    const activePeriod = kpiPeriods.find((p) => String(p.id) === String(selectedPeriodId)) || kpiPeriods.find((p) => p.is_active);

    const handleCreate = () => { setSelectedKpi(null); setIsModalOpen(true); };
    const handleEdit = (kpi) => { setSelectedKpi(kpi); setIsModalOpen(true); };
    const handleOpenProgress = (kpi) => { setSelectedProgressKpi(kpi); setIsProgressModalOpen(true); };

    const handleDelete = (kpi) => {
        if (confirm(`Yakin ingin menghapus indikator kinerja '${kpi.title}'?`)) {
            router.delete(route('kpis.destroy', kpi.id));
        }
    };

    const handlePeriodChange = (e) => {
        const val = e.target.value;
        const periodObj = kpiPeriods.find((p) => String(p.id) === String(val));
        const targetUrl = route().current('kpis.index') ? route('kpis.index') : (route().has('kpis.index') ? route('kpis.index') : route('dashboard'));
        router.get(targetUrl, {
            kpi_period_id: val,
            year: periodObj?.year || undefined,
        }, { preserveState: true, replace: true });
    };

    const getStatusBadge = (status) => {
        if (status === 'Tercapai') return { bg: 'bg-emerald-50 text-emerald-700 border-emerald-200', icon: CheckCircle2, bar: 'bg-emerald-600' };
        if (status === 'Dalam Proses') return { bg: 'bg-blue-50 text-blue-700 border-blue-200', icon: TrendingUp, bar: 'bg-blue-600' };
        if (status === 'Perlu Perhatian') return { bg: 'bg-amber-50 text-amber-700 border-amber-200', icon: AlertCircle, bar: 'bg-amber-500' };
        return { bg: 'bg-rose-50 text-rose-700 border-rose-200', icon: AlertCircle, bar: 'bg-rose-500' };
    };

    return (
        <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-5 border-b border-gray-100 gap-3">
                <div className="flex items-center space-x-3">
                    <div className="h-10 w-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <Target className="h-5 w-5" />
                    </div>
                    <div>
                        <h3 className="text-base font-bold text-gray-900 leading-tight">
                            Indikator Kinerja Kunci (KPI) Satuan Pengawasan Intern
                        </h3>
                        <p className="text-xs text-gray-500 mt-0.5">
                            Pencatatan target & realisasi capaian pengawasan audit tahunan secara fleksibel
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {kpiPeriods.length > 0 && (
                        <select
                            value={selectedPeriodId || ''}
                            onChange={handlePeriodChange}
                            className="rounded-lg border-gray-300 text-xs font-semibold text-gray-700 py-1.5 focus:border-emerald-600 focus:ring-emerald-600"
                            title="Filter Tahun Periode KPI"
                        >
                            {kpiPeriods.map((p) => (
                                <option key={p.id} value={p.id}>
                                    Tahun {p.year} {p.is_active ? '(Aktif)' : ''}
                                </option>
                            ))}
                        </select>
                    )}
                    <button
                        type="button"
                        onClick={() => setIsReportOpen(true)}
                        className="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-2xs hover:bg-gray-50 transition"
                        title="Buka Ringkasan Laporan KPI"
                    >
                        <BarChart3 className="h-3.5 w-3.5 me-1 text-emerald-700" />
                        Report Summary
                    </button>
                    {canManage && (
                        <button
                            onClick={handleCreate}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-3 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#123b20] transition"
                        >
                            <Plus className="h-3.5 w-3.5 me-1" />
                            Tambah Target KPI
                        </button>
                    )}
                </div>
            </div>

            {kpis.length === 0 ? (
                <div className="py-10 text-center text-gray-400">
                    <Award className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                    <p className="text-sm font-medium">Belum ada indikator kinerja (KPI) yang tercatat.</p>
                    {canManage && (
                        <p className="text-xs text-gray-400 mt-1">
                            Klik tombol "Tambah Target KPI" di atas untuk menambahkan indikator baru.
                        </p>
                    )}
                </div>
            ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                    {kpis.map((kpi) => {
                        const style = getStatusBadge(kpi.status);
                        const StatusIcon = style.icon;
                        const pct = Math.min(Math.max(kpi.achievement_percentage || 0, 0), 100);

                        return (
                            <div
                                key={kpi.id}
                                className="relative rounded-xl border border-gray-150 bg-slate-50/60 p-4 hover:shadow-sm hover:border-gray-300 transition duration-150 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-2">
                                        <div className="flex items-center space-x-1.5 flex-wrap gap-y-1">
                                            <span className="text-[10px] font-bold text-gray-500 bg-white border border-gray-200 px-2 py-0.5 rounded-md">
                                                {kpi.category}
                                            </span>
                                            <span className={`text-[10px] font-semibold px-2 py-0.5 rounded border ${
                                                kpi.polarity === 'negative'
                                                    ? 'bg-purple-50 text-purple-700 border-purple-200'
                                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            }`}>
                                                {kpi.polarity === 'negative' ? 'Negatif (Min)' : 'Positif (Maks)'}
                                            </span>
                                            <span className="text-[10px] text-gray-400 font-medium">
                                                {kpi.kpi_period?.year ? `Tahun ${kpi.kpi_period.year}` : (kpi.period || '')}
                                            </span>
                                        </div>
                                        <div className="flex items-center space-x-1">
                                            <span className={`inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border ${style.bg}`}>
                                                <StatusIcon className="h-3 w-3 me-1" />
                                                {kpi.status}
                                            </span>
                                            {canManage && (
                                                <div className="flex items-center ms-1">
                                                    <button
                                                        onClick={() => handleEdit(kpi)}
                                                        className="p-1 text-gray-400 hover:text-blue-600 rounded hover:bg-white"
                                                        title="Sesuaikan Parameter KPI"
                                                    >
                                                        <Edit2 className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        onClick={() => handleDelete(kpi)}
                                                        className="p-1 text-gray-400 hover:text-red-600 rounded hover:bg-white"
                                                        title="Hapus KPI"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    <h4 className="text-sm font-bold text-gray-900 leading-snug">
                                        {kpi.title}
                                    </h4>

                                    {kpi.notes && (
                                        <p className="text-[11px] text-gray-500 mt-1.5 italic line-clamp-2">
                                            "{kpi.notes}"
                                        </p>
                                    )}
                                </div>

                                <div className="mt-4 pt-3 border-t border-gray-200/60">
                                    <div className="flex items-center justify-between text-xs mb-1.5">
                                        <span className="text-gray-500">
                                            Realisasi: <strong className="text-gray-900">{kpi.realization_value} {kpi.unit}</strong>
                                        </span>
                                        <span className="text-gray-500">
                                            Target: <strong className="text-gray-800">{kpi.target_value} {kpi.unit}</strong> ({kpi.achievement_percentage}%)
                                        </span>
                                    </div>
                                    <div className="h-2 w-full rounded-full bg-gray-200 overflow-hidden mb-3">
                                        <div
                                            className={`h-full rounded-full transition-all duration-500 ${style.bar}`}
                                            style={{ width: `${pct}%` }}
                                        />
                                    </div>

                                    <div className="flex items-center justify-between pt-1">
                                        {kpi.evidence_path ? (
                                            <a
                                                href={route('kpis.evidence', kpi.id)}
                                                className="inline-flex items-center text-xs font-semibold text-emerald-700 hover:text-emerald-900 underline"
                                                title="Unduh Berkas Bukti Capaian"
                                            >
                                                <Download className="h-3.5 w-3.5 me-1" /> Unduh Bukti
                                            </a>
                                        ) : (
                                            <span className="text-[11px] text-gray-400 italic">Belum ada bukti</span>
                                        )}

                                        {canManage && (
                                            <button
                                                type="button"
                                                onClick={() => handleOpenProgress(kpi)}
                                                className="inline-flex items-center text-xs font-semibold px-2.5 py-1 bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 transition shadow-2xs"
                                                title="Catat Realisasi & Bukti Kinerja Terbaru"
                                            >
                                                <TrendingUp className="h-3 w-3 me-1" />
                                                Update Progres
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            <KpiModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                kpi={selectedKpi}
                kpiCategories={kpiCategories}
                kpiPeriods={kpiPeriods}
            />

            <KpiProgressModal
                isOpen={isProgressModalOpen}
                onClose={() => setIsProgressModalOpen(false)}
                kpi={selectedProgressKpi}
            />

            <KpiReportSummaryModal
                isOpen={isReportOpen}
                onClose={() => setIsReportOpen(false)}
                kpis={kpis}
                periodYear={activePeriod?.year}
                periodId={activePeriod?.id}
            />
        </div>
    );
}
