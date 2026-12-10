import { usePage } from '@inertiajs/react';
import { X, FileText, Download, Calendar, User, Clock, AlertCircle, CheckCircle2, FileDown } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import DispositionRecipientsList from '@/Components/Dispositions/DispositionRecipientsList';
import { formatDate } from '@/Utils/dateHelper';

export default function DispositionDetailModal({ isOpen, onClose, disposition = null }) {
    const auth = usePage().props.auth || {};
    if (!isOpen || !disposition) return null;

    const letter = disposition.letter;
    const authUser = auth.user;
    const perms = auth.permissions || [];
    const readPerm = letter?.scope === 'external' ? 'read_letters_external' : 'read_letters_internal';
    const hasLetterRead = authUser?.role === 'super_admin' || perms.includes(readPerm);
    const isDeptScoped = Boolean(authUser?.is_department_scoped && !authUser?.is_pjs_active);
    const isVisibleDeptLetter = !isDeptScoped || (
        letter?.recipient_department_id != null &&
        Number(letter.recipient_department_id) === Number(authUser?.department_id) &&
        (['incoming', 'cc'].includes(letter.direction) || letter.approval_status === 'approved')
    );
    const canDownloadLetter = Boolean(letter?.file_path && hasLetterRead && isVisibleDeptLetter);

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                {/* Header */}
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <FileText className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Detail Lengkap Lembar Disposisi</h3>
                            <p className="text-xs text-emerald-200">
                                {letter?.letter_number || 'Tanpa Nomor Surat'} • Sifat: {disposition.urgency}
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={onClose}
                        className="rounded-lg p-1.5 text-emerald-200 hover:bg-white/10 hover:text-white transition-colors"
                        title="Tutup"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                {/* Content */}
                <div className="p-6 space-y-6 max-h-[75vh] overflow-y-auto">
                    {/* Status & Klasifikasi Disposisi Terstruktur */}
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 bg-slate-50/90 rounded-xl border border-slate-200">
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Cakupan Surat</span>
                            <div>
                                {letter?.scope === 'internal' ? (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">
                                        Internal PT BSP
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-100 text-purple-800">
                                        Surat Eksternal
                                    </span>
                                )}
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {letter?.scope === 'internal' ? 'Antar bagian PT BSP' : 'Korespondensi pihak luar'}
                            </p>
                        </div>

                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Arah Dokumen</span>
                            <div>
                                <StatusBadge status={letter?.direction || 'incoming'} type="direction" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {letter?.direction === 'incoming'
                                    ? 'Diterima Komisaris'
                                    : letter?.direction === 'cc'
                                        ? 'Tembusan untuk diketahui'
                                        : 'Diterbitkan Komisaris'}
                            </p>
                        </div>

                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Sifat Surat</span>
                            <div>
                                <StatusBadge status={disposition.urgency} type="urgency" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {disposition.urgency === 'Biasa' && 'Penanganan standar normal'}
                                {disposition.urgency === 'Segera' && 'Prioritas percepatan'}
                                {disposition.urgency === 'Rahasia' && 'Penanganan terbatas & rahasia'}
                                {!['Biasa', 'Segera', 'Rahasia'].includes(disposition.urgency) && 'Sifat disposisi'}
                            </p>
                        </div>

                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Status Disposisi</span>
                            <div>
                                <StatusBadge status={disposition.status} type="disposition_status" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {disposition.status === 'completed'
                                    ? 'Tuntas dilaksanakan'
                                    : disposition.status === 'in_progress'
                                        ? 'Sedang ditindaklanjuti'
                                        : 'Menunggu respon penerima'}
                            </p>
                        </div>
                    </div>

                    {/* Section 1: Informasi Surat Terkait */}
                    <div>
                        <div className="flex items-center justify-between pb-2 border-b border-gray-200">
                            <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-900 flex items-center">
                                <FileText className="h-4 w-4 me-1.5 text-emerald-700" />
                                Informasi Surat Terkait
                            </h4>
                        </div>

                        <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Nomor Surat Resmi:</span>
                                <p className="font-mono font-bold text-gray-900 mt-0.5 text-sm">{letter?.letter_number || '-'}</p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Tanggal Diterbitkan:</span>
                                <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                    <Calendar className="h-3.5 w-3.5 me-1 text-gray-500" />
                                    {formatDate(letter?.letter_date)}
                                </p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Dari / Pengirim:</span>
                                <p className="font-semibold text-gray-900 mt-0.5">{letter?.sender || '-'}</p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Kepada / Penerima:</span>
                                <p className="font-semibold text-gray-900 mt-0.5">{letter?.recipient || '-'}</p>
                            </div>
                        </div>

                        <div className="mt-3">
                            <span className="text-xs font-semibold text-gray-700">Perihal Lengkap Surat:</span>
                            <div className="mt-1 p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-200/80 text-gray-900 text-xs sm:text-sm font-medium leading-relaxed whitespace-pre-wrap">
                                {letter?.subject || 'Tanpa perihal.'}
                            </div>
                        </div>

                        {canDownloadLetter && (
                            <div className="mt-3 flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                <div className="flex items-center space-x-2 text-xs">
                                    <FileText className="h-4 w-4 text-emerald-700" />
                                    <span className="font-medium text-gray-800">Lampiran Dokumen Surat</span>
                                </div>
                                <a
                                    href={route('letters.download', letter.id)}
                                    className="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-white bg-emerald-700 rounded-lg hover:bg-emerald-800 transition-colors shadow-2xs"
                                >
                                    <Download className="h-3.5 w-3.5 me-1.5" />
                                    Unduh Dokumen
                                </a>
                            </div>
                        )}
                    </div>

                    {/* Section 2: Instruksi & Lembar Disposisi */}
                    <div className="pt-2">
                        <div className="flex items-center justify-between pb-2 border-b border-gray-200">
                            <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-900 flex items-center">
                                <AlertCircle className="h-4 w-4 me-1.5 text-emerald-700" />
                                Pendelegasian &amp; Instruksi Disposisi
                            </h4>
                        </div>

                        <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Pemberi Instruksi:</span>
                                <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                    <User className="h-3.5 w-3.5 me-1 text-gray-400" />
                                    {disposition.sender?.name || '-'}
                                </p>
                            </div>
                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                <span className="text-gray-500 font-medium">Batas Waktu / Tenggat:</span>
                                <p className="font-semibold text-rose-700 mt-0.5 flex items-center">
                                    <Clock className="h-3.5 w-3.5 me-1 text-rose-500" />
                                    {formatDate(disposition.due_date)}
                                </p>
                            </div>
                            <DispositionRecipientsList disposition={disposition} />
                        </div>

                        <div className="mt-3">
                            <span className="text-xs font-semibold text-gray-700">Instruksi Komisaris PT Bumi Siak Pusako:</span>
                            <div className="mt-1 p-3 bg-emerald-800 text-white rounded-lg font-bold text-xs sm:text-sm">
                                {disposition.instruction}
                            </div>
                        </div>

                        <div className="mt-3">
                            <span className="text-xs font-semibold text-gray-700">Catatan / Arahan Tambahan:</span>
                            <div className="mt-1 p-3 bg-slate-50 rounded-lg border border-slate-200 text-gray-800 text-xs leading-relaxed whitespace-pre-wrap">
                                {disposition.notes || 'Tidak ada catatan tambahan dari pimpinan.'}
                            </div>
                        </div>

                        {disposition.completion_notes && (
                            <div className="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-xs">
                                <div className="flex items-center text-emerald-900 font-bold mb-1">
                                    <CheckCircle2 className="h-4 w-4 me-1.5 text-emerald-700" />
                                    Laporan Penyelesaian Terakhir:
                                </div>
                                <p className="text-gray-900 whitespace-pre-wrap leading-relaxed mt-1">
                                    {disposition.completion_notes}
                                </p>
                                {disposition.completed_at && (
                                    <div className="text-[11px] text-emerald-700 font-semibold mt-2">
                                        Diselesaikan pada: {formatDate(disposition.completed_at)}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {/* Footer */}
                <div className="flex items-center justify-between px-6 py-3.5 bg-gray-50 border-t border-gray-100">
                    <a
                        href={route('dispositions.pdf', disposition.id)}
                        className="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-[#c5221f] rounded-lg hover:bg-[#a51b18] transition shadow-2xs"
                        title="Unduh Lembar Disposisi Resmi (PDF)"
                    >
                        <FileDown className="h-4 w-4 me-1.5" />
                        Unduh PDF Lembar Disposisi
                    </a>
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg shadow-2xs hover:bg-gray-50 transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    );
}
