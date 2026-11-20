import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import Pagination from '@/Components/Pagination';
import LetterModal from '@/Components/Letters/LetterModal';
import FollowUpModal from '@/Components/Letters/FollowUpModal';
import ApprovalModal from '@/Components/Letters/ApprovalModal';
import LetterDetailModal from '@/Components/Letters/LetterDetailModal';
import ExternalTableRow from '@/Components/Letters/ExternalTableRow';
import { Plus, Search, Send } from 'lucide-react';

export default function External({ letters, departments = [], employees = [], senderSuggestions = [], recipientSuggestions = [], availableYears = [], filters }) {
    const { user } = usePage().props.auth;
    const canManage = ['super_admin', 'auditor'].includes(user?.role);
    const canApprove = ['super_admin', 'manager_spi'].includes(user?.role);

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

    const handleFilterChange = (newFilters = {}) => {
        router.get(route('letters.external'), {
            search: newFilters.search !== undefined ? newFilters.search : search,
            followup_status: newFilters.followup_status !== undefined ? newFilters.followup_status : followupFilter,
            direction: newFilters.direction !== undefined ? newFilters.direction : directionFilter,
            year: newFilters.year !== undefined ? newFilters.year : yearFilter,
        }, { preserveState: true, replace: true });
    };

    const handleDelete = (letter) => {
        if (confirm(`Hapus surat eksternal nomor ${letter.letter_number}?`)) router.delete(route('letters.destroy', letter.id));
    };

    const canFollowUp = (letter) => ['super_admin', 'manager_spi', 'auditor'].includes(user?.role) || (user?.role === 'auditee' && letter.recipient_department_id === user.department_id);

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 leading-tight">Surat Eksternal & Audit Follow-Up</h2>
                        <p className="text-xs text-gray-500 mt-0.5">Pelacakan korespondensi pihak eksternal, audit komite, dan pemantauan tindak lanjut</p>
                    </div>
                    {canManage && (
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
            <Head title="Surat Eksternal & Follow-Up - SPI PT BSP" />

            {/* Filter Bar */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div className="relative lg:col-span-2">
                        <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && handleFilterChange({ search })}
                            placeholder="Cari perihal, nomor surat, instansi..."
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
                            value={followupFilter}
                            onChange={(e) => { setFollowupFilter(e.target.value); handleFilterChange({ followup_status: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Follow-Up</option>
                            <option value="pending">Belum Tindak Lanjut (Pending)</option>
                            <option value="in_progress">Dalam Proses (In Progress)</option>
                            <option value="completed">Selesai (Completed)</option>
                            <option value="not_required">Tidak Perlu</option>
                        </select>
                    </div>
                    <div>
                        <select
                            value={directionFilter}
                            onChange={(e) => { setDirectionFilter(e.target.value); handleFilterChange({ direction: e.target.value }); }}
                            className="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                            <option value="">Semua Arah</option>
                            <option value="incoming">Surat Masuk</option>
                            <option value="outgoing">Surat Keluar</option>
                        </select>
                    </div>
                </div>
            </div>

            {/* Data Table */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase font-semibold text-gray-600">
                            <tr>
                                <th className="px-6 py-3.5 text-center w-28">Aksi</th>
                                <th className="px-6 py-3.5">Nomor & Arah</th>
                                <th className="px-6 py-3.5">Perihal & Dept</th>
                                <th className="px-6 py-3.5">Pengirim & Tujuan</th>
                                <th className="px-6 py-3.5">Status Follow-Up</th>
                                <th className="px-6 py-3.5">Catatan Tindak Lanjut</th>
                                <th className="px-6 py-3.5">Kerahasiaan</th>
                                <th className="px-6 py-3.5">Status Approval</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100 bg-white">
                            {letters.data.length === 0 ? (
                                <tr>
                                    <td colSpan="8" className="py-12 text-center text-gray-400">
                                        <Send className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                        Belum ada surat eksternal tercatat
                                    </td>
                                </tr>
                            ) : (
                                letters.data.map((l) => (
                                    <ExternalTableRow
                                        key={l.id}
                                        letter={l}
                                        canManage={canManage}
                                        canApprove={canApprove}
                                        canFollowUp={canFollowUp(l)}
                                        onDetail={(item) => { setSelectedDetailLetter(item); setIsDetailOpen(true); }}
                                        onApproval={(item) => { setSelectedLetter(item); setIsApprovalOpen(true); }}
                                        onFollowUp={(item) => { setSelectedLetter(item); setIsFollowUpModalOpen(true); }}
                                        onEdit={(item) => { setSelectedLetter(item); setIsLetterModalOpen(true); }}
                                        onDelete={handleDelete}
                                    />
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination links={letters.links} />
            </div>

            {/* Modals */}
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
