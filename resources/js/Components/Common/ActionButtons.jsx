import { Eye, Edit, Trash2, Download, RotateCcw } from 'lucide-react';

export default function ActionButtons({
    onView,
    viewTitle = 'Lihat Detail Lengkap',
    onEdit,
    editTitle = 'Ubah Data',
    onDelete,
    deleteTitle = 'Hapus Data',
    downloadHref,
    onDownload,
    downloadTitle = 'Unduh Dokumen',
    onRestore,
    restoreTitle = 'Aktifkan Kembali',
    emptyFallback = null,
    children,
}) {
    const hasAnyAction = Boolean(
        children || onView || onEdit || onDelete || downloadHref || onDownload || onRestore
    );

    if (!hasAnyAction) {
        return emptyFallback;
    }

    return (
        <div className="inline-flex items-center space-x-1.5">
            {children}

            {onView && (
                <button
                    type="button"
                    onClick={onView}
                    className="p-1.5 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                    title={viewTitle}
                >
                    <Eye className="h-4 w-4" />
                </button>
            )}

            {downloadHref && (
                <a
                    href={downloadHref}
                    className="p-1.5 text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                    title={downloadTitle}
                >
                    <Download className="h-4 w-4" />
                </a>
            )}

            {!downloadHref && onDownload && (
                <button
                    type="button"
                    onClick={onDownload}
                    className="p-1.5 text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors"
                    title={downloadTitle}
                >
                    <Download className="h-4 w-4" />
                </button>
            )}

            {onRestore && (
                <button
                    type="button"
                    onClick={onRestore}
                    className="p-1.5 text-emerald-600 hover:bg-emerald-100 rounded-lg transition-colors"
                    title={restoreTitle}
                >
                    <RotateCcw className="h-4 w-4" />
                </button>
            )}

            {onEdit && (
                <button
                    type="button"
                    onClick={onEdit}
                    className="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                    title={editTitle}
                >
                    <Edit className="h-4 w-4" />
                </button>
            )}

            {onDelete && (
                <button
                    type="button"
                    onClick={onDelete}
                    className="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                    title={deleteTitle}
                >
                    <Trash2 className="h-4 w-4" />
                </button>
            )}
        </div>
    );
}
