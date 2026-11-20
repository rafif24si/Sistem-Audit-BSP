import Pagination from '@/Components/Pagination';
import { FileText } from 'lucide-react';

export default function DataTable({
    columns = [],
    isEmpty = false,
    emptyIcon: EmptyIcon = FileText,
    emptyTitle = 'Belum ada data tercatat',
    emptySubtitle = '',
    paginationLinks = [],
    children,
}) {
    return (
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div className="overflow-x-auto">
                <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase font-semibold text-gray-600 tracking-wider">
                        <tr>
                            {columns.map((col, idx) => (
                                <th
                                    key={col.key || idx}
                                    className={`px-6 py-3.5 ${col.className || ''}`}
                                >
                                    {col.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100 bg-white">
                        {isEmpty ? (
                            <tr>
                                <td
                                    colSpan={columns.length || 1}
                                    className="py-12 text-center text-gray-400"
                                >
                                    <EmptyIcon className="mx-auto h-8 w-8 text-gray-300 mb-2" />
                                    <p className="text-sm font-medium text-gray-500">{emptyTitle}</p>
                                    {emptySubtitle && (
                                        <p className="text-xs text-gray-400 mt-1">{emptySubtitle}</p>
                                    )}
                                </td>
                            </tr>
                        ) : (
                            children
                        )}
                    </tbody>
                </table>
            </div>
            <Pagination links={paginationLinks} />
        </div>
    );
}
