import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import DocumentModal from '@/Components/Documents/DocumentModal';
import DocumentDetailModal from '@/Components/Documents/DocumentDetailModal';
import DocumentTableRow from '@/Components/Documents/DocumentTableRow';
import { Plus, FileText } from 'lucide-react';

export default function Index({ documents, departments = [], documentTypes = [], availableYears = [], filters = {} }) {
    const { permissions = [] } = usePage().props.auth;
    const canCreate = permissions.includes('create_sop');
    const canEdit = permissions.includes('update_sop');
    const canDelete = permissions.includes('delete_sop');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isDetailModalOpen, setIsDetailModalOpen] = useState(false);
    const [selectedDoc, setSelectedDoc] = useState(null);
    const [selectedDetailDoc, setSelectedDetailDoc] = useState(null);
    const [search, setSearch] = useState(filters.search || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');
    const [deptFilter, setDeptFilter] = useState(filters.department_id || '');
    const [typeFilter, setTypeFilter] = useState(filters.document_type_id || filters.document_type || '');

    const activeTab = filters.tab || 'active';
    const hasActiveFilters = Boolean(search || yearFilter || deptFilter || typeFilter);

    const buildCleanParams = (overrides = {}) => {
        const raw = {
            tab: activeTab,
            search,
            year: yearFilter,
            department_id: deptFilter,
            document_type_id: typeFilter,
            ...overrides,
        };
        return Object.fromEntries(
            Object.entries(raw).filter(([, val]) => val !== '' && val !== null && val !== undefined)
        );
    };

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('documents.index'), buildCleanParams(newFilters), { preserveState: true, replace: true });
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setDeptFilter('');
        setTypeFilter('');
        router.get(route('documents.index'), { tab: activeTab }, { preserveState: true, replace: true });
    };

    const handleTabChange = (tabName) => {
        setYearFilter('');
        router.get(
            route('documents.index'),
            buildCleanParams({ tab: tabName, year: '' }),
            { preserveState: true, replace: true }
        );
    };

    const handleDelete = (doc) => {
        if (confirm(`Yakin ingin menghapus dokumen ${doc.document_number} ke arsip sampah?`)) {
            router.delete(route('documents.destroy', doc.id));
        }
    };

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-28' },
        { key: 'number', label: 'Nomor & Versi' },
        { key: 'title', label: 'Judul Dokumen' },
        { key: 'dept_type', label: 'Departemen & Tipe' },
        { key: 'confidentiality', label: 'Kerahasiaan' },
        { key: 'status', label: 'Status' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Dokumen Master SOP & Pedoman</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Lemari digital manual, SOP, work instruction, dan formulir terstandarisasi PT BSP</p>
                    </div>
                    {canCreate && (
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
            <Head title="Dokumen Master SOP - Dewan Komisaris PT BSP" />

            <div className="border-b border-gray-200 mb-6 bg-white rounded-t-xl px-4 pt-2 shadow-sm">
                <nav className="flex space-x-6 overflow-x-auto">
                    <button
                        type="button"
                        onClick={() => handleTabChange('active')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap focus:outline-none transition-colors ${
                            activeTab === 'active' ? 'border-emerald-700 text-emerald-800' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Dokumen Terkendali (Aktif)
                    </button>
                    <button
                        type="button"
                        onClick={() => handleTabChange('expired')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap focus:outline-none transition-colors ${
                            activeTab === 'expired' ? 'border-red-600 text-red-700' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Arsip Kadaluarsa (Retensi 3 Thn)
                    </button>
                    <button
                        type="button"
                        onClick={() => handleTabChange('all')}
                        className={`py-3 px-1 border-b-2 text-sm font-semibold whitespace-nowrap focus:outline-none transition-colors ${
                            activeTab === 'all' ? 'border-gray-800 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700'
                        }`}
                    >
                        Seluruh Dokumen
                    </button>
                </nav>
            </div>

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari nomor dokumen atau judul..."
                hasActiveFilters={hasActiveFilters}
                onReset={handleReset}
            >
                <FilterSelect
                    value={yearFilter}
                    onChange={(e) => { setYearFilter(e.target.value); handleFilterChange({ year: e.target.value }); }}
                >
                    <option value="">Semua Tahun</option>
                    {availableYears.map((yr) => (
                        <option key={yr} value={yr}>Tahun {yr}</option>
                    ))}
                </FilterSelect>

                <FilterSelect
                    value={deptFilter}
                    onChange={(e) => { setDeptFilter(e.target.value); handleFilterChange({ department_id: e.target.value }); }}
                >
                    <option value="">Semua Departemen</option>
                    {departments.map((d) => (
                        <option key={d.id} value={d.id}>{d.code} - {d.name}</option>
                    ))}
                </FilterSelect>

                <FilterSelect
                    value={typeFilter}
                    onChange={(e) => { setTypeFilter(e.target.value); handleFilterChange({ document_type_id: e.target.value }); }}
                >
                    <option value="">Semua Tipe Dokumen</option>
                    {documentTypes.map((t) => (
                        <option key={t.id} value={t.id}>{t.code} - {t.name}</option>
                    ))}
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={documents.data.length === 0}
                emptyIcon={FileText}
                emptyTitle="Belum ada dokumen master tercatat"
                paginationLinks={documents.links}
            >
                {documents.data.map((doc) => (
                    <DocumentTableRow
                        key={doc.id}
                        doc={doc}
                        canEdit={canEdit}
                        canDelete={canDelete}
                        onDetail={(item) => { setSelectedDetailDoc(item); setIsDetailModalOpen(true); }}
                        onEdit={(item) => { setSelectedDoc(item); setIsModalOpen(true); }}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <DocumentModal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                document={selectedDoc}
                departments={departments}
                documentTypes={documentTypes}
            />

            <DocumentDetailModal
                isOpen={isDetailModalOpen}
                onClose={() => setIsDetailModalOpen(false)}
                document={selectedDetailDoc}
            />
        </AuthenticatedLayout>
    );
}
