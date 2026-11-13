import { X, FileText, ArrowDownLeft, ArrowUpRight, Download, Calendar, User, Shield, CheckCircle2, Clock } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import { formatDate } from '@/Utils/dateHelper';

export default function LetterDetailModal({ isOpen, onClose, letter = null }) {
    if (!isOpen || !letter) return null;

    const isInternal = letter.scope === 'internal';

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                {/* Header */}
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <FileText className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Detail Lengkap {isInternal ? 'Surat Internal' : 'Surat Eksternal'}</h3>
                            <p className="text-xs text-emerald-200">
                                {letter.letter_number} • {letter.direction === 'incoming' ? 'Surat Masuk' : 'Surat Keluar'}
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
                <div className="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    {/* Status, Arah & Klasifikasi Dokumen Terstruktur */}
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 bg-slate-50/90 rounded-xl border border-slate-200">
                        {/* 1. Cakupan Surat */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Cakupan Surat</span>
                            <div>
                                {isInternal ? (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">
                                        Internal SPI
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-100 text-purple-800">
                                        Surat Eksternal
                                    </span>
                                )}
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {isInternal ? 'Antar bagian PT BSP' : 'Korespondensi pihak luar'}
                            </p>
                        </div>

                        {/* 2. Arah Dokumen */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Arah Dokumen</span>
                            <div>
                                {letter.direction === 'incoming' ? (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                        <ArrowDownLeft className="h-3 w-3 me-1" /> Surat Masuk
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">
                                        <ArrowUpRight className="h-3 w-3 me-1" /> Surat Keluar
                                    </span>
                                )}
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {letter.direction === 'incoming' ? 'Diterima oleh SPI PT BSP' : 'Diterbitkan keluar oleh SPI'}
                            </p>
                        </div>

                        {/* 3. Tingkat Kerahasiaan */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Kerahasiaan</span>
                            <div>
                                <StatusBadge status={letter.confidentiality} type="confidentiality" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {letter.confidentiality === 'Biasa' && 'Informasi terbuka umum'}
                                {letter.confidentiality === 'Terbatas' && 'Terbatas SPI & auditee'}
                                {letter.confidentiality === 'Rahasia' && 'Akses pejabat berwenang'}
                                {letter.confidentiality === 'Sangat Rahasia' && 'Klasifikasi audit tertinggi'}
                                {!['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'].includes(letter.confidentiality) && 'Tingkat akses dokumen'}
                            </p>
                        </div>

                        {/* 4. Status Persetujuan */}
                        <div className="space-y-1">
                            <span className="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Status Approval</span>
                            <div>
                                <StatusBadge status={letter.approval_status} type="approval_status" />
                            </div>
                            <p className="text-[10px] text-gray-500 leading-tight">
                                {letter.direction === 'incoming'
                                    ? 'Tercatat sah dalam arsip'
                                    : letter.approval_status === 'approved'
                                        ? 'Disahkan Pimpinan SPI'
                                        : letter.approval_status === 'pending_approval' || letter.approval_status === 'pending'
                                            ? 'Menunggu review Manager'
                                            : 'Perlu revisi arahan'}
                            </p>
                        </div>
                    </div>

                    {/* Metadata Grid */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Nomor Surat Resmi:</span>
                            <p className="font-mono font-bold text-gray-900 mt-0.5 text-sm">{letter.letter_number}</p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Tanggal Diterbitkan:</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <Calendar className="h-3.5 w-3.5 me-1 text-gray-500" />
                                {formatDate(letter.letter_date)}
                            </p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Asal Pengirim:</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <User className="h-3.5 w-3.5 me-1 text-gray-400" />
                                {letter.sender}
                            </p>
                        </div>
                        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <span className="text-gray-500 font-medium">Tujuan Penerima:</span>
                            <p className="font-semibold text-gray-900 mt-0.5 flex items-center">
                                <User className="h-3.5 w-3.5 me-1 text-gray-400" />
                                {letter.recipient}
                                {letter.recipient_department && ` (${letter.recipient_department.name})`}
                            </p>
                        </div>
                    </div>

                    {/* Perihal Lengkap (Full Subject, No Truncation) */}
                    <div>
                        <span className="text-xs font-semibold text-gray-700">Perihal Lengkap Surat:</span>
                        <div className="mt-1 p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-200/80 text-gray-900 text-xs sm:text-sm font-medium leading-relaxed whitespace-pre-wrap">
                            {letter.subject}
                        </div>
                    </div>

                    {/* Dokumen Lampiran */}
                    {letter.file_path && (
                        <div className="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-lg">
                            <div className="flex items-center space-x-2 text-xs">
                                <FileText className="h-4 w-4 text-emerald-700" />
                                <span className="font-medium text-gray-800">Lampiran Dokumen Surat</span>
                            </div>
                            <a
                                href={route('letters.download', letter.id)}
                                className="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-white bg-emerald-700 rounded-lg hover:bg-emerald-800 transition-colors shadow-2xs"
                            >
                                <Download className="h-3.5 w-3.5 me-1.5" />
                                Unduh Lampiran
                            </a>
                        </div>
                    )}

                    {/* Informasi Follow-up / Tindak Lanjut (Jika Surat Eksternal) */}
                    {!isInternal && letter.followup_status && letter.followup_status !== 'not_required' && (
                        <div className="p-3.5 bg-slate-50 rounded-xl border border-slate-200 text-xs space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-gray-800 flex items-center">
                                    <Clock className="h-3.5 w-3.5 me-1 text-gray-500" />
                                    Status Tindak Lanjut (Follow-Up):
                                </span>
                                <StatusBadge status={letter.followup_status} type="followup_status" />
                            </div>
                            {letter.followup_due_date && (
                                <p className="text-gray-600">
                                    Batas Waktu: <span className="font-semibold text-rose-700">{formatDate(letter.followup_due_date)}</span>
                                </p>
                            )}
                            {letter.followup_notes && (
                                <div>
                                    <span className="text-gray-500 font-medium">Catatan Tindak Lanjut:</span>
                                    <p className="mt-0.5 text-gray-900 whitespace-pre-wrap">{letter.followup_notes}</p>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Informasi Approval (Jika ada catatan approval) */}
                    {letter.approval_notes && (
                        <div className="p-3.5 bg-amber-50/60 rounded-xl border border-amber-200 text-xs">
                            <div className="flex items-center text-amber-900 font-bold mb-1">
                                <CheckCircle2 className="h-3.5 w-3.5 me-1 text-amber-700" />
                                Catatan Persetujuan (Approval):
                            </div>
                            <p className="text-amber-950 whitespace-pre-wrap">{letter.approval_notes}</p>
                            {letter.approver && (
                                <p className="text-[11px] text-amber-800 mt-1 font-medium">
                                    Oleh: {letter.approver.name}
                                </p>
                            )}
                        </div>
                    )}
                </div>

                {/* Footer */}
                <div className="flex items-center justify-end px-6 py-3.5 bg-gray-50 border-t border-gray-100">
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

