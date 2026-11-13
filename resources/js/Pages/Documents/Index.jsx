import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import DocumentModal from '@/Components/Documents/DocumentModal';
import DocumentDetailModal from '@/Components/Documents/DocumentDetailModal';
import DocumentTableRow from '@/Components/Documents/DocumentTableRow';
import { Plus, Search, FileText } from 'lucide-react';

export default function Index({ documents, departments, documentTypes = [], filters }) {
    const { user } = usePage().props.auth;
    const isSuperAdmin = user?.role === 'super_admin';
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isDetailModalOpen, setIsDetailModalOpen] = useState(false);
    const [selectedDoc, setSelectedDoc] = useState(null);
    const [selectedDetailDoc, setSelectedDetailDoc] = useState(null);
    const [search, setSearch] = useState(filters.search || '');
    const [deptFilter, setDeptFilter] = useState(filters.department_id || '');
    const [typeFilter, setTypeFilter] = useState(filters.document_type_id || filters.document_type || '');

    const activeTab = filters.tab || 'active';

    const handleFilterChange = (newFilters = {}) => {
        router.get(
            route('documents.index'),
            {
                tab: activeTab,
                search: newFilters.search !== undefined ? newFilters.search : search,
                department_id: newFilters.department_id !== undefined ? newFilters.department_id : deptFilter,
                document_type_id: newFilters.document_type_id !== undefined ? newFilters.document_type_id : typeFilter,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleTabChange = (tabName) => {
        router.get(route('documents.index'), { ...filters, tab: tabName }, { preserveState: true });
    };

    const handleDelete = (doc) => {
        if (confirm(`Yakin ingin menghapus dokumen ${doc.document_number} ke arsip sampah?`)) {
            router.delete(route('documents.destroy', doc.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Dokumen Master SOP & Pedoman</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Lemari digital manual, SOP, work instruction, dan formulir terstandarisasi PT BSP</p>
                    </div>
                    {isSuperAdmin && (
                        <button
                            onClick={() => { setSelectedDoc(null); setIsModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Tambah Dokumen
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Dokumen Master SOP - SPI PT BSP" />

            {/* Tabs */}
            <div className="border-b border-gray-200 mb-6 bg-white rounded-t-xl px-4 pt-2 shadow-sm">
                <nav className="flex space-x-6">
                    <button
                        onClick={() => handleTabChange('active')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold transition-colors ${
                            activeTab === 'active' ? 'border-emerald-700 text-emerald-800' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Dokumen Terkendali (Aktif)
                    </button>
                    <button
                        onClick={() => handleTabChange('expired')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold transition-colors ${
                            activeTab === 'expired' ? 'border-red-600 text-red-700' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Arsip Kadaluarsa (Retensi 3 Thn)
                    </button>
                    <button
                        onClick={() => handleTabChange('all')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold transition-colors ${
                            activeTab === 'all' ? 'border-gray-800 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Seluruh Dokumen
                    </button>
                </nav>
            </div>

            {/* Filters Card */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div className="relative sm:col-span-2">
                        <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleFilterChange({ search })}
                            placeholder="Cari nomor dokumen atau judul..."
                            className="w-full pl-9 rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        />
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
                    <div>
                        <select
                            value={typeFilter}
                            onChange={(e) => { setTypeFilter(e.target.value); handleFilterChange({ document_type_id: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Tipe Dokumen</option>
                            {documentTypes.map((t) => (
                                <option key={t.id} value={t.id}>{t.code} - {t.name}</option>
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
                                <th className="px-6 py-3.5">Nomor & Versi</th>
                                <th className="px-6 py-3.5">Judul Dokumen</th>
                                <th className="px-6 py-3.5">Departemen & Tipe</th>
                                <th className="px-6 py-3.5">Kerahasiaan</th>
                                <th className="px-6 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {documents.data.length === 0 ? (
                                <tr>
                                    <td colSpan="6" className="py-12 text-center text-gray-400">
                                        <FileText className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada dokumen master tercatat
                                    </td>
                                </tr>
                            ) : (
                                documents.data.map((doc) => (
                                    <DocumentTableRow
                                        key={doc.id}
                                        doc={doc}
                                        isSuperAdmin={isSuperAdmin}
                                        onDetail={(item) => { setSelectedDetailDoc(item); setIsDetailModalOpen(true); }}
                                        onEdit={(item) => { setSelectedDoc(item); setIsModalOpen(true); }}
                                        onDelete={handleDelete}
                                    />
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={documents.links} />
            </div>

            {/* Document Modal */}
            <DocumentModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                document={selectedDoc}
                departments={departments}
                documentTypes={documentTypes}
            />

            {/* Document Detail Modal */}
            <DocumentDetailModal
                isOpen={isDetailModalOpen}
                onClose={() => setIsDetailModalOpen(false)}
                document={selectedDetailDoc}
            />
        </AuthenticatedLayout>
    );
}
