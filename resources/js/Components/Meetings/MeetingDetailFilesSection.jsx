import { usePage } from '@inertiajs/react';
import { FileText, FileDown, Download } from 'lucide-react';
import { hasManualMinutesContent } from '@/Components/Meetings/MinutesTableRow';

export default function MeetingDetailFilesSection({ meeting }) {
    const { user, permissions = [] } = usePage().props.auth || {};
    const canReadMinutes = user?.role === 'super_admin' || permissions.includes('read_minutes');
    const hasManual = canReadMinutes && meeting.status === 'Selesai' && hasManualMinutesContent(meeting);
    const hasMinutesFile = canReadMinutes && meeting.status === 'Selesai' && Boolean(meeting.minutes_attachment_path);
    const hasMaterialFile = Boolean(meeting.attachment_path);

    const storedPath = meeting.minutes_attachment_path || '';
    const storedFileName = storedPath ? storedPath.split('/').pop() : '';
    const storedExt = storedFileName.includes('.') ? storedFileName.split('.').pop() : 'pdf';
    const isLegacyHash = /^[A-Za-z0-9]{40}\.[A-Za-z0-9]+$/.test(storedFileName);
    const fallbackTitle = (meeting?.title || 'Rapat')
        .trim()
        .replace(/[^A-Za-z0-9._\-\s()]+/g, '')
        .replace(/\s+/g, '_');
    const displayMinutesFileName = isLegacyHash
        ? `Notulen_${fallbackTitle || 'Rapat'}.${storedExt.toLowerCase()}`
        : storedFileName;

    return (
        <div>
            <span className="text-xs font-semibold text-gray-700">Berkas Notulen &amp; Lampiran Rapat:</span>
            <div className="mt-1.5 space-y-2">
                {hasManual && (
                    <div className="flex items-center justify-between gap-3 p-3.5 bg-red-50/70 border border-red-200 rounded-xl">
                        <div className="flex items-center space-x-2 text-xs">
                            <FileDown className="h-4 w-4 text-[#c5221f] shrink-0" />
                            <div>
                                <div className="font-semibold text-gray-900">Dokumen PDF E-Notulen Resmi</div>
                                <div className="text-[11px] text-gray-500">Hasil ketikan poin risalah rapat</div>
                            </div>
                        </div>
                        <a
                            href={route('meetings.pdf', meeting.id)}
                            className="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-[#c5221f] rounded-lg hover:bg-[#a51b18] transition shadow-2xs shrink-0"
                        >
                            <FileDown className="h-3.5 w-3.5 me-1.5" />
                            Unduh PDF E-Notulen
                        </a>
                    </div>
                )}

                {hasMinutesFile && (
                    <div className="flex items-center justify-between gap-3 p-3.5 bg-sky-50/70 border border-sky-200 rounded-xl">
                        <div className="flex items-center space-x-2 text-xs min-w-0">
                            <FileText className="h-4 w-4 text-sky-800 shrink-0" />
                            <div className="min-w-0">
                                <div className="font-semibold text-gray-900">Dokumen File Notulen Fisik</div>
                                <div className="text-[11px] font-mono text-gray-600 truncate" title={displayMinutesFileName}>
                                    {displayMinutesFileName}
                                </div>
                            </div>
                        </div>
                        <a
                            href={route('meetings.minutes-attachment', meeting.id)}
                            className="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-sky-700 rounded-lg hover:bg-sky-800 transition shadow-2xs shrink-0"
                        >
                            <Download className="h-3.5 w-3.5 me-1.5" />
                            Unduh File Notulen
                        </a>
                    </div>
                )}

                {hasMaterialFile && (
                    <div className="flex items-center justify-between gap-3 p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl">
                        <div className="flex items-center space-x-2 text-xs">
                            <FileText className="h-4 w-4 text-emerald-800 shrink-0" />
                            <div>
                                <div className="font-semibold text-gray-900">Dokumen Lampiran Undangan / Materi</div>
                                <div className="text-[11px] text-gray-500">Materi paparan / daftar hadir / surat undangan</div>
                            </div>
                        </div>
                        <a
                            href={route('meetings.download', meeting.id)}
                            className="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-white bg-emerald-700 rounded-lg hover:bg-emerald-800 transition shadow-2xs shrink-0"
                        >
                            <Download className="h-3.5 w-3.5 me-1.5" />
                            Unduh Lampiran
                        </a>
                    </div>
                )}

                {!hasManual && !hasMinutesFile && !hasMaterialFile && (
                    <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-gray-400 italic">
                        Belum ada berkas E-Notulen maupun lampiran materi pada rapat ini.
                    </div>
                )}
            </div>
        </div>
    );
}
