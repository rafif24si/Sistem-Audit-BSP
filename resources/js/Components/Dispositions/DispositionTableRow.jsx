import StatusBadge from '@/Components/StatusBadge';
import { formatDate } from '@/Utils/dateHelper';
import { CheckCircle2, Edit, Trash2, ArrowDownLeft, ArrowUpRight, Eye } from 'lucide-react';

export default function DispositionTableRow({
    disp,
    user,
    canManage,
    onDetail,
    onComplete,
    onEdit,
    onDelete,
}) {
    const isRecipient = user?.id === disp.to_user_id;
    const isSender = (user?.id === disp.from_user_id || user?.role === 'super_admin') && canManage;

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <div className="inline-flex items-center space-x-1.5">
                    {/* 1. Button Tindak Lanjut */}
                    {(isRecipient || isSender) && (
                        <button
                            onClick={() => onComplete(disp)}
                            className="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 rounded-md border border-emerald-200 hover:bg-emerald-100 transition-colors shadow-2xs whitespace-nowrap"
                            title="Laporkan Tindak Lanjut"
                        >
                            <CheckCircle2 className="h-3.5 w-3.5 me-1 text-emerald-600" />
                            Tindak Lanjut
                        </button>
                    )}

                    {/* 2. Tombol Lihat Detail (Icon Mata) */}
                    <button
                        onClick={() => onDetail(disp)}
                        className="p-1.5 text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                        title="Lihat Detail Lengkap"
                    >
                        <Eye className="h-4 w-4" />
                    </button>

                    {/* 3. Tombol Ubah Disposisi (Icon Pensil) */}
                    {isSender && (
                        <button
                            onClick={() => onEdit(disp)}
                            className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                            title="Ubah Disposisi"
                        >
                            <Edit className="h-4 w-4" />
                        </button>
                    )}

                    {/* 4. Tombol Hapus Disposisi (Icon Sampah) */}
                    {isSender && (
                        <button
                            onClick={() => onDelete(disp)}
                            className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                            title="Hapus Disposisi"
                        >
                            <Trash2 className="h-4 w-4" />
                        </button>
                    )}
                </div>
            </td>
            <td className="px-6 py-4">
                <div className="font-mono font-bold text-xs text-emerald-950">
                    {disp.letter?.letter_number || '-'}
                </div>
                <div className="font-semibold text-gray-900 text-xs max-w-xs mt-0.5 line-clamp-2">
                    {disp.letter?.subject || '-'}
                </div>
                {disp.letter && (
                    <div className="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                        {/* Lingkup Surat: Internal vs Eksternal */}
                        {disp.letter.scope === 'internal' ? (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Surat Internal
                            </span>
                        ) : (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                Surat Eksternal
                            </span>
                        )}

                        {/* Arah Surat: Masuk vs Keluar */}
                        {disp.letter.direction === 'incoming' ? (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                <ArrowDownLeft className="h-3 w-3 me-0.5 text-blue-600" /> Surat Masuk
                            </span>
                        ) : (
                            <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <ArrowUpRight className="h-3 w-3 me-0.5 text-amber-600" /> Surat Keluar
                            </span>
                        )}
                    </div>
                )}
            </td>
            <td className="px-6 py-4">
                <div className="font-bold text-emerald-900 text-xs">{disp.instruction}</div>
                <p className="text-xs text-gray-600 mt-1 max-w-xs line-clamp-2">{disp.notes || 'Tanpa catatan tambahan'}</p>
                {disp.completion_notes && (
                    <div className="mt-1.5 rounded bg-emerald-50 p-1.5 text-[11px] text-emerald-800 border border-emerald-200">
                        <span className="font-semibold">Laporan:</span> {disp.completion_notes}
                    </div>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap text-xs">
                <div><span className="text-gray-400">Dari:</span> <span className="font-medium text-gray-800">{disp.sender?.name}</span></div>
                <div className="mt-1"><span className="text-gray-400">Kepada:</span> <span className="font-medium text-emerald-800">{disp.recipient?.name}</span></div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={disp.urgency} type="urgency" />
                <div className="text-xs text-gray-600 mt-1">Tenggat: <span className="font-semibold">{formatDate(disp.due_date)}</span></div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={disp.status} type="disposition_status" />
            </td>
        </tr>
    );
}

