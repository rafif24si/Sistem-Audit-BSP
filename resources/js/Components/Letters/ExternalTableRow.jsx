import { usePage } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate } from '@/Utils/dateHelper';
import { CheckSquare, CheckCircle2, ArrowDownLeft, ArrowUpRight, Copy } from 'lucide-react';

export default function ExternalTableRow({
    letter,
    canManage = false,
    canEdit,
    canDelete,
    canApprove,
    canFollowUp,
    onDetail,
    onApproval,
    onFollowUp,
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
                    {canFollowUp && (
                        <button
                            type="button"
                            onClick={() => onFollowUp(letter)}
                            className="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 rounded-md border border-emerald-200 hover:bg-emerald-100 transition-colors shadow-2xs whitespace-nowrap"
                            title="Perbarui Status Follow-Up"
                        >
                            <CheckCircle2 className="h-3.5 w-3.5 me-1 text-emerald-600" />
                            Tindak Lanjut
                        </button>
                    )}
                </ActionButtons>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="font-mono font-medium text-emerald-950 text-xs">{letter.letter_number}</div>
                <div className="flex items-center mt-1 text-[11px] text-gray-500">
                    {letter.direction === 'incoming' ? (
                        <span className="inline-flex items-center font-semibold text-blue-700">
                            <ArrowDownLeft className="h-3 w-3 me-0.5 text-blue-500" /> Masuk
                        </span>
                    ) : letter.direction === 'cc' ? (
                        <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-semibold text-[10px]">
                            <Copy className="h-2.5 w-2.5 me-0.5" /> Tembusan
                        </span>
                    ) : (
                        <span className="inline-flex items-center font-semibold text-emerald-700">
                            <ArrowUpRight className="h-3 w-3 me-0.5 text-emerald-500" /> Keluar
                        </span>
                    )}
                    <span className="mx-1.5 text-gray-300">•</span>
                    <span>{formatDate(letter.letter_date)}</span>
                </div>
            </td>
            <td className="px-6 py-4">
                <div className="font-semibold text-gray-900 text-xs line-clamp-2 max-w-sm">{letter.subject}</div>
                {letter.recipient_department && (
                    <div className="text-[11px] text-emerald-800 font-medium mt-0.5">
                        Dept: {letter.recipient_department.code}
                    </div>
                )}
            </td>
            <td className="px-6 py-4 text-xs whitespace-nowrap">
                <div><span className="text-gray-400">Dari:</span> <span className="font-medium text-gray-800">{letter.sender}</span></div>
                <div className="mt-0.5"><span className="text-gray-400">Kepada:</span> <span className="font-medium text-gray-800">{letter.recipient}</span></div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={letter.followup_status} type="followup_status" />
                {letter.followup_due_date && (
                    <div className="text-[10px] text-gray-400 mt-0.5">
                        Tenggat: {formatDate(letter.followup_due_date)}
                    </div>
                )}
            </td>
            <td className="px-6 py-4 text-xs text-gray-600 max-w-xs">
                {letter.followup_notes ? (
                    <span className="line-clamp-2" title={letter.followup_notes}>{letter.followup_notes}</span>
                ) : (
                    <span className="text-gray-400 italic">Belum ada catatan</span>
                )}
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
