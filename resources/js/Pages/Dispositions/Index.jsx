import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import DispositionModal from '@/Components/Dispositions/DispositionModal';
import CompleteDispositionModal from '@/Components/Dispositions/CompleteDispositionModal';
import DispositionDetailModal from '@/Components/Dispositions/DispositionDetailModal';
import DispositionTableRow from '@/Components/Dispositions/DispositionTableRow';
import { Plus, Search, CheckSquare } from 'lucide-react';

export default function Index({ dispositions, incomingLetters, staffUsers, dispositionInstructions = [], availableYears = [], filters }) {
    const user = usePage().props.auth.user;
    const canManage = ['super_admin', 'manager_spi'].includes(user?.role);
    const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
    const [isCompleteModalOpen, setIsCompleteModalOpen] = useState(false);
    const [isDetailModalOpen, setIsDetailModalOpen] = useState(false);
    const [selectedDisposition, setSelectedDisposition] = useState(null);
    const [selectedDetailDisposition, setSelectedDetailDisposition] = useState(null);

    const [search, setSearch] = useState(filters.search || '');
    const [urgencyFilter, setUrgencyFilter] = useState(filters.urgency || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');
    const activeTab = filters.tab || (canManage ? 'all' : 'received');

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('dispositions.index'), {
            tab: activeTab,
            search: newFilters.search !== undefined ? newFilters.search : search,
            urgency: newFilters.urgency !== undefined ? newFilters.urgency : urgencyFilter,
            status: newFilters.status !== undefined ? newFilters.status : statusFilter,
            year: newFilters.year !== undefined ? newFilters.year : yearFilter,
        }, { preserveState: true, replace: true });
    };

    const handleDelete = (disp) => {
        if (confirm('Apakah Anda yakin ingin menghapus lembar disposisi ini?')) router.delete(route('dispositions.destroy', disp.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Lembar Disposisi Digital</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Pendelegasian instruksi dan tindak lanjut pimpinan audit pada surat masuk SPI PT BSP</p>
                    </div>
                    {canManage && (
                        <button
                            onClick={() => { setSelectedDisposition(null); setIsCreateModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Terbitkan Disposisi
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Lembar Disposisi - SPI PT BSP" />

            {canManage && (
                <div className="border-b border-gray-200 mb-6 bg-white rounded-t-xl px-4 pt-2 shadow-sm">
                    <nav className="flex space-x-6">
                        {[
                            { id: 'all', label: 'Semua Disposisi', color: 'border-emerald-700 text-emerald-800' },
                            { id: 'received', label: 'Tugas Saya (Disposisi Masuk)', color: 'border-blue-600 text-blue-700' },
                            { id: 'given', label: 'Instruksi Saya (Disposisi Keluar)', color: 'border-purple-600 text-purple-700' }
                        ].map((t) => (
                            <button
                                key={t.id}
                                onClick={() => router.get(route('dispositions.index'), { ...filters, tab: t.id }, { preserveState: true })}
                                className={`py-3 px-1 border-b-2 text-sm font-semibold transition-colors ${activeTab === t.id ? t.color : 'border-transparent text-gray-500 hover:text-gray-700'}`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </nav>
                </div>
            )}

            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div className="relative lg:col-span-2">
                        <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleFilterChange({ search })}
                            placeholder="Cari perihal, nomor surat, penerima, atau arahan..."
                            className="w-full pl-9 rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        />
                    </div>
                    <div>
                        <select
                            value={yearFilter}
                            onChange={(e) => { setYearFilter(e.target.value); handleFilterChange({ year: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Tahun</option>
                            {availableYears.map((yr) => (
                                <option key={yr} value={yr}>Tahun {yr}</option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <select
                            value={urgencyFilter}
                            onChange={(e) => { setUrgencyFilter(e.target.value); handleFilterChange({ urgency: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Derajat</option>
                            <option value="Biasa">Biasa</option>
                            <option value="Segera">Segera</option>
                            <option value="Kilat">Kilat</option>
                        </select>
                    </div>
                    <div>
                        <select
                            value={statusFilter}
                            onChange={(e) => { setStatusFilter(e.target.value); handleFilterChange({ status: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Belum Diproses</option>
                            <option value="in_progress">Dalam Proses</option>
                            <option value="completed">Selesai</option>
                        </select>
                    </div>
                </div>
            </div>

            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase font-semibold text-gray-600">
                            <tr>
                                <th className="px-6 py-3.5 text-center whitespace-nowrap">Aksi</th>
                                <th className="px-6 py-3.5">Surat Terkait</th>
                                <th className="px-6 py-3.5">Instruksi & Catatan</th>
                                <th className="px-6 py-3.5">Pemberi & Penerima</th>
                                <th className="px-6 py-3.5">Derajat</th>
                                <th className="px-6 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {dispositions.data.length === 0 ? (
                                <tr>
                                    <td colSpan="6" className="py-12 text-center text-gray-400">
                                        <CheckSquare className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada lembar disposisi tercatat
                                    </td>
                                </tr>
                            ) : (
                                dispositions.data.map((disp) => (
                                    <DispositionTableRow
                                        key={disp.id}
                                        disp={disp}
                                        user={user}
                                        canManage={canManage}
                                        onDetail={(d) => { setSelectedDetailDisposition(d); setIsDetailModalOpen(true); }}
                                        onComplete={(d) => { setSelectedDisposition(d); setIsCompleteModalOpen(true); }}
                                        onEdit={(d) => { setSelectedDisposition(d); setIsCreateModalOpen(true); }}
                                        onDelete={handleDelete}
                                    />
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={dispositions.links} />
            </div>

            <DispositionModal
                isOpen={isCreateModalOpen}
                onClose={() => setIsCreateModalOpen(false)}
                disposition={selectedDisposition}
                incomingLetters={incomingLetters}
                staffUsers={staffUsers}
                dispositionInstructions={dispositionInstructions}
            />

            <CompleteDispositionModal
                isOpen={isCompleteModalOpen}
                onClose={() => setIsCompleteModalOpen(false)}
                disposition={selectedDisposition}
            />

            <DispositionDetailModal
                isOpen={isDetailModalOpen}
                onClose={() => setIsDetailModalOpen(false)}
                disposition={selectedDetailDisposition}
            />
        </AuthenticatedLayout>
    );
}
