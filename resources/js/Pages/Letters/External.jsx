import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import FilterBar, { FilterSelect } from '@/Components/Common/FilterBar';
import DataTable from '@/Components/Common/DataTable';
import LetterModal from '@/Components/Letters/LetterModal';
import FollowUpModal from '@/Components/Letters/FollowUpModal';
import ApprovalModal from '@/Components/Letters/ApprovalModal';
import LetterDetailModal from '@/Components/Letters/LetterDetailModal';
import ExternalTableRow from '@/Components/Letters/ExternalTableRow';
import { Plus, Send } from 'lucide-react';

export default function External({ letters, departments = [], employees = [], senderSuggestions = [], recipientSuggestions = [], availableYears = [], filters = {} }) {
    const { user, permissions = [] } = usePage().props.auth;
    const isDeptScoped = Boolean(user?.is_department_scoped || user?.role === 'auditee');
    const canCreate = permissions.includes('create_letters_external');
    const canUpdatePerm = permissions.includes('update_letters_external');
    const canEdit = canUpdatePerm && (!isDeptScoped || canCreate);
    const canDelete = permissions.includes('delete_letters_external');
    const canApprove = permissions.includes('approve_letter');

    const [isLetterModalOpen, setIsLetterModalOpen] = useState(false);
    const [isFollowUpModalOpen, setIsFollowUpModalOpen] = useState(false);
    const [isApprovalOpen, setIsApprovalOpen] = useState(false);
    const [isDetailOpen, setIsDetailOpen] = useState(false);
    const [selectedLetter, setSelectedLetter] = useState(null);
    const [selectedDetailLetter, setSelectedDetailLetter] = useState(null);
    const [search, setSearch] = useState(filters.search || '');
    const [followupFilter, setFollowupFilter] = useState(filters.followup_status || '');
    const [directionFilter, setDirectionFilter] = useState(filters.direction || '');
    const [yearFilter, setYearFilter] = useState(filters.year || '');

    const hasActiveFilters = Boolean(search || yearFilter || followupFilter || directionFilter);

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('letters.external'), {
            search: newFilters.search !== undefined ? newFilters.search : search,
            followup_status: newFilters.followup_status !== undefined ? newFilters.followup_status : followupFilter,
            direction: newFilters.direction !== undefined ? newFilters.direction : directionFilter,
            year: newFilters.year !== undefined ? newFilters.year : yearFilter,
        }, { preserveState: true, replace: true });
    };

    const handleReset = () => {
        setSearch('');
        setYearFilter('');
        setFollowupFilter('');
        setDirectionFilter('');
        router.get(route('letters.external'), {}, { preserveState: true, replace: true });
    };

    const handleDelete = (letter) => {
        if (confirm(`Hapus surat eksternal nomor ${letter.letter_number}?`)) router.delete(route('letters.destroy', letter.id));
    };

    const canFollowUp = (letter) =>
        canUpdatePerm
        && letter.approval_status === 'approved'
        && (!isDeptScoped || user?.is_pjs_active || letter.recipient_department_id === user.department_id);

    const columns = [
        { key: 'actions', label: 'Aksi', className: 'text-center w-28' },
        { key: 'number', label: 'Nomor & Arah' },
        { key: 'subject', label: 'Perihal & Dept' },
        { key: 'parties', label: 'Pengirim & Tujuan' },
        { key: 'followup', label: 'Status Follow-Up' },
        { key: 'notes', label: 'Catatan Tindak Lanjut' },
        { key: 'confidentiality', label: 'Kerahasiaan' },
        { key: 'approval', label: 'Status Approval' },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Surat Eksternal &amp; Tindak Lanjut</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Pelacakan korespondensi pihak eksternal, tembusan, komite audit, dan pemantauan tindak lanjut</p>
                    </div>
                    {canCreate && (
                        <button
                            onClick={() => { setSelectedLetter(null); setIsLetterModalOpen(true); }}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20]"
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            Catat Surat Eksternal
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Surat Eksternal & Follow-Up - Komisaris PT BSP" />

            <FilterBar
                search={search}
                onSearchChange={setSearch}
                onSearchSubmit={(val) => handleFilterChange({ search: val })}
                searchPlaceholder="Cari perihal, nomor surat, instansi..."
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
                    value={followupFilter}
                    onChange={(e) => { setFollowupFilter(e.target.value); handleFilterChange({ followup_status: e.target.value }); }}
                >
                    <option value="">Semua Follow-Up</option>
                    <option value="pending">Belum Tindak Lanjut (Pending)</option>
                    <option value="in_progress">Dalam Proses (In Progress)</option>
                    <option value="completed">Selesai (Completed)</option>
                    <option value="not_required">Tidak Perlu</option>
                </FilterSelect>

                <FilterSelect
                    value={directionFilter}
                    onChange={(e) => { setDirectionFilter(e.target.value); handleFilterChange({ direction: e.target.value }); }}
                >
                    <option value="">Semua Arah</option>
                    <option value="incoming">Surat Masuk</option>
                    <option value="outgoing">Surat Keluar</option>
                    <option value="cc">Surat Tembusan (CC)</option>
                </FilterSelect>
            </FilterBar>

            <DataTable
                columns={columns}
                isEmpty={letters.data.length === 0}
                emptyIcon={Send}
                emptyTitle="Belum ada surat eksternal tercatat"
                paginationLinks={letters.links}
            >
                {letters.data.map((l) => (
                    <ExternalTableRow
                        key={l.id}
                        letter={l}
                        canEdit={canEdit}
                        canDelete={canDelete}
                        canApprove={canApprove}
                        canFollowUp={canFollowUp(l)}
                        onDetail={(item) => { setSelectedDetailLetter(item); setIsDetailOpen(true); }}
                        onApproval={(item) => { setSelectedLetter(item); setIsApprovalOpen(true); }}
                        onFollowUp={(item) => { setSelectedLetter(item); setIsFollowUpModalOpen(true); }}
                        onEdit={(item) => { setSelectedLetter(item); setIsLetterModalOpen(true); }}
                        onDelete={handleDelete}
                    />
                ))}
            </DataTable>

            <LetterModal
                isOpen={isLetterModalOpen}
                onClose={() => setIsLetterModalOpen(false)}
                letter={selectedLetter}
                defaultScope="external"
                departments={departments}
                employees={employees}
                senderSuggestions={senderSuggestions}
                recipientSuggestions={recipientSuggestions}
            />
            <FollowUpModal isOpen={isFollowUpModalOpen} onClose={() => setIsFollowUpModalOpen(false)} letter={selectedLetter} />
            <ApprovalModal isOpen={isApprovalOpen} onClose={() => setIsApprovalOpen(false)} letter={selectedLetter} />
            <LetterDetailModal isOpen={isDetailOpen} onClose={() => setIsDetailOpen(false)} letter={selectedDetailLetter} />
        </AuthenticatedLayout>
    );
}
