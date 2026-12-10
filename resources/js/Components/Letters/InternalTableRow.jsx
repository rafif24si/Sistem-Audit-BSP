import { usePage } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate } from '@/Utils/dateHelper';
import { CheckSquare, ArrowDownLeft, ArrowUpRight, Copy } from 'lucide-react';

export default function InternalTableRow({
    letter,
    canManage = false,
    canEdit,
    canDelete,
    canApprove,
    onDetail,
    onApproval,
    onEdit,
    onDelete,
}) {
    const authUser = usePage().props.auth?.user;
    const isLockedOutgoing = letter.direction === 'outgoing' && letter.approval_status === 'approved' && authUser?.role !== 'super_admin';
    const allowEdit = (canEdit ?? canManage) && !isLockedOutgoing;
    const allowDelete = (canDelete ?? canManage) && !isLockedOutgoing;

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(letter)}
                    viewTitle="Lihat Detail Lengkap"
                    onEdit={allowEdit ? () => onEdit(letter) : undefined}
                    editTitle="Ubah Surat"
                    onDelete={allowDelete ? () => onDelete(letter) : undefined}
                    deleteTitle="Hapus Surat"
                >
                    {canApprove && letter.direction === 'outgoing' && letter.approval_status === 'pending_approval' && (
                        <button
                            type="button"
                            onClick={() => onApproval(letter)}
                            className="inline-flex items-center px-2 py-1 text-xs font-semibold text-amber-800 bg-amber-50 rounded-lg hover:bg-amber-100"
                            title="Review Persetujuan Surat"
                        >
                            <CheckSquare className="h-3.5 w-3.5 me-1" />
                            Approval
                        </button>
                    )}
                </ActionButtons>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="font-mono font-medium text-emerald-950 text-xs">{letter.letter_number}</div>
                <div className="flex items-center mt-1 text-[11px] text-gray-500">
                    {letter.direction === 'incoming' ? (
                        <span className="inline-flex items-center text-blue-600"><ArrowDownLeft className="h-3 w-3 me-0.5" /> Masuk</span>
                    ) : letter.direction === 'cc' ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold text-[10px]"><Copy className="h-2.5 w-2.5 me-0.5" /> Tembusan</span>
                    ) : (
                        <span className="inline-flex items-center text-emerald-600"><ArrowUpRight className="h-3 w-3 me-0.5" /> Keluar</span>
                    )}
                    <span className="ms-2 text-gray-400">{formatDate(letter.letter_date)}</span>
                </div>
            </td>
            <td className="px-6 py-4">
                <div className="font-semibold text-gray-900 text-xs line-clamp-1">{letter.subject}</div>
                <div className="flex items-center space-x-2 mt-1">
                    <span className="text-[10px] font-mono text-gray-400 uppercase">{letter.letter_type_code}</span>
                    <span className="text-gray-300">•</span>
                    <span className="text-xs text-emerald-800 font-medium">Dept: {letter.recipient_department?.code || '-'}</span>
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap text-xs">
                <div><span className="text-gray-400">Dari:</span> <span className="font-medium text-gray-800">{letter.sender}</span></div>
                <div className="mt-0.5"><span className="text-gray-400">Kepada:</span> <span className="font-medium text-gray-800">{letter.recipient}</span></div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={letter.confidentiality} type="confidentiality" />
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={letter.approval_status} type="approval_status" />
            </td>
        </tr>
    );
}
