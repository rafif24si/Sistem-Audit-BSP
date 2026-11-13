import StatusBadge from '@/Components/StatusBadge';
import { formatDate } from '@/Utils/dateHelper';
import { CheckSquare, CheckCircle2, Edit, Trash2, Eye, ArrowDownLeft, ArrowUpRight } from 'lucide-react';

export default function ExternalTableRow({
    letter,
    canManage,
    canApprove,
    canFollowUp,
    onDetail,
    onApproval,
    onFollowUp,
    onEdit,
    onDelete,
}) {
    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <div className="inline-flex items-center space-x-1.5">
                    {canApprove && letter.direction === 'outgoing' && letter.approval_status === 'pending_approval' && (
                        <button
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
                            onClick={() => onFollowUp(letter)}
                            className="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 rounded-md border border-emerald-200 hover:bg-emerald-100 transition-colors shadow-2xs whitespace-nowrap"
                            title="Perbarui Status Follow-Up"
                        >
                            <CheckCircle2 className="h-3.5 w-3.5 me-1 text-emerald-600" />
                            Tindak Lanjut
                        </button>
                    )}

                    {/* 1. Tombol Lihat Detail (Icon Mata) */}
                    <button
                        onClick={() => onDetail(letter)}
                        className="p-1.5 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                        title="Lihat Detail Lengkap"
                    >
                        <Eye className="h-4 w-4" />
                    </button>

                    {/* 2. Tombol Ubah Surat */}
                    {canManage && (
                        <button
                            onClick={() => onEdit(letter)}
                            className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                            title="Ubah Surat"
                        >
                            <Edit className="h-4 w-4" />
                        </button>
                    )}

                    {/* 3. Tombol Hapus Surat */}
                    {canManage && (
                        <button
                            onClick={() => onDelete(letter)}
                            className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                            title="Hapus Surat"
                        >
                            <Trash2 className="h-4 w-4" />
                        </button>
                    )}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <div className="font-mono font-medium text-emerald-950 text-xs">{letter.letter_number}</div>
                <div className="flex items-center mt-1 text-[11px] text-gray-500">
                    {letter.direction === 'incoming' ? (
                        <span className="inline-flex items-center font-semibold text-blue-700">
                            <ArrowDownLeft className="h-3 w-3 me-0.5 text-blue-500" /> Masuk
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

