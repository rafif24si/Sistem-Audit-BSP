import StatusBadge from '@/Components/StatusBadge';
import { formatDate } from '@/Utils/dateHelper';
import { Edit, Trash2, Eye } from 'lucide-react';

export default function DocumentTableRow({
    doc,
    isSuperAdmin,
    onDetail,
    onEdit,
    onDelete,
}) {
    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <div className="inline-flex items-center space-x-1.5">
                    {/* 1. Tombol Lihat Detail (Icon Mata) */}
                    <button
                        onClick={() => onDetail(doc)}
                        className="p-1.5 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                        title="Lihat Detail Lengkap"
                    >
                        <Eye className="h-4 w-4" />
                    </button>

                    {/* 2. Tombol Ubah Dokumen */}
                    {isSuperAdmin && (
                        <button
                            onClick={() => onEdit(doc)}
                            className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                            title="Ubah Dokumen"
                        >
                            <Edit className="h-4 w-4" />
                        </button>
                    )}

                    {/* 3. Tombol Hapus Dokumen */}
                    {isSuperAdmin && (
                        <button
                            onClick={() => onDelete(doc)}
                            className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                            title="Hapus Dokumen"
                        >
                            <Trash2 className="h-4 w-4" />
                        </button>
                    )}
                </div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap font-mono font-medium text-emerald-950">
                {doc.document_number}
                <span className="ms-2 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-sans text-gray-600">
                    v{doc.version}
                </span>
            </td>
            <td className="px-6 py-4">
                <div className="font-semibold text-gray-900">{doc.title}</div>
                <div className="text-xs text-gray-500 mt-0.5">TMT: {formatDate(doc.effective_date)}</div>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <span className="font-semibold text-gray-700">{doc.department?.code}</span>
                <span className="ms-1.5 text-xs text-gray-500">
                    ({doc.document_type?.code || doc.document_type || '-'})
                </span>
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={doc.confidentiality} type="confidentiality" />
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={doc.control_status} type="control_status" />
            </td>
        </tr>
    );
}

