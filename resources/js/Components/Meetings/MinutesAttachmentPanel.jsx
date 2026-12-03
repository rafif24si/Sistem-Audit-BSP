import { useEffect, useState } from 'react';
import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import { FileCheck2, Download, Upload, RefreshCw, X, CheckCircle2 } from 'lucide-react';

export default function MinutesAttachmentPanel({
    meeting,
    canEdit = false,
    data,
    setData,
    errors,
    onQuickUploadSubmit,
    processing = false,
}) {
    const [isReplacing, setIsReplacing] = useState(false);

    const storedPath = meeting?.minutes_attachment_path || '';
    const hasStoredFile = Boolean(storedPath);
    const storedFileName = storedPath ? storedPath.split('/').pop() : '';
    const storedExt = storedFileName.includes('.')
        ? storedFileName.split('.').pop().toUpperCase()
        : 'PDF';
    const isLegacyHashName = /^[A-Za-z0-9]{40}\.[A-Za-z0-9]+$/.test(storedFileName);
    const fallbackCleanTitle = (meeting?.title || 'Rapat')
        .trim()
        .replace(/[^A-Za-z0-9._\-\s()]+/g, '')
        .replace(/\s+/g, '_');
    const displayFileName = isLegacyHashName
        ? `Notulen_${fallbackCleanTitle || 'Rapat'}.${storedExt.toLowerCase()}`
        : storedFileName;

    useEffect(() => {
        if (!data?.minutes_attachment) {
            setIsReplacing(false);
        }
    }, [meeting?.minutes_attachment_path]);

    const handleCancelReplace = () => {
        setData('minutes_attachment', null);
        setIsReplacing(false);
    };

    return (
        <div className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 sm:p-5 space-y-3">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div className="flex items-start space-x-3">
                    <div className="p-2.5 rounded-xl bg-emerald-100 text-[#194f2b] shrink-0">
                        <FileCheck2 className="h-5 w-5" />
                    </div>
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <h4 className="text-sm font-bold text-gray-900">Dokumen File Notulen Fisik</h4>
                            {hasStoredFile && (
                                <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <CheckCircle2 className="h-3 w-3 me-1" />
                                    File Tersimpan ({storedExt})
                                </span>
                            )}
                        </div>
                        {hasStoredFile ? (
                            <div className="mt-1 space-y-0.5">
                                <p className="text-xs font-mono font-semibold text-gray-800 break-all">
                                    {displayFileName}
                                </p>
                                <p className="text-[11px] text-gray-600">
                                    Berkas notulen resmi sudah tersimpan aman di penyimpanan privat sistem.
                                </p>
                            </div>
                        ) : (
                            <p className="text-xs text-gray-600 mt-0.5">
                                Unggah file scan/PDF notulen bertanda tangan (maks. 10MB).
                            </p>
                        )}
                    </div>
                </div>

                {hasStoredFile && (
                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        <a
                            href={route('meetings.minutes-attachment', meeting.id)}
                            className="inline-flex items-center justify-center rounded-lg bg-[#194f2b] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#123b20] transition"
                        >
                            <Download className="h-4 w-4 me-1.5" />
                            Unduh File
                        </a>
                        {canEdit && (
                            <button
                                type="button"
                                onClick={() => (isReplacing ? handleCancelReplace() : setIsReplacing(true))}
                                className="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition"
                            >
                                {isReplacing ? (
                                    <>
                                        <X className="h-3.5 w-3.5 me-1" />
                                        Batal Ganti
                                    </>
                                ) : (
                                    <>
                                        <RefreshCw className="h-3.5 w-3.5 me-1" />
                                        Ganti File
                                    </>
                                )}
                            </button>
                        )}
                    </div>
                )}
            </div>

            {canEdit && (!hasStoredFile || isReplacing) && (
                <div className="pt-3 border-t border-emerald-200/70 space-y-2.5">
                    <InputLabel
                        htmlFor="minutes_attachment"
                        value={hasStoredFile
                            ? 'Pilih File Pengganti (PDF / DOC / DOCX, maks. 10MB)'
                            : 'Pilih File Notulen Fisik (PDF / DOC / DOCX, maks. 10MB)'}
                        className="text-xs font-semibold text-gray-700"
                    />

                    <div className="flex flex-col sm:flex-row sm:items-center gap-2.5">
                        <input
                            id="minutes_attachment"
                            type="file"
                            accept=".pdf,.doc,.docx"
                            onChange={(e) => {
                                const file = e.target.files[0] || null;
                                setData((prev) => ({
                                    ...prev,
                                    minutes_attachment: file,
                                    remove_minutes_attachment: false,
                                }));
                            }}
                            className="block w-full text-xs text-gray-700 bg-white border border-gray-300 rounded-lg p-1.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[#194f2b] file:text-white hover:file:bg-[#123b20]"
                        />

                        {onQuickUploadSubmit && data?.minutes_attachment && (
                            <button
                                type="button"
                                onClick={onQuickUploadSubmit}
                                disabled={processing}
                                className="inline-flex items-center justify-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white hover:bg-[#123b20] disabled:opacity-75 whitespace-nowrap shrink-0"
                            >
                                <Upload className="h-3.5 w-3.5 me-1.5" />
                                {processing ? 'Mengunggah...' : 'Simpan File Baru'}
                            </button>
                        )}
                    </div>

                    {data?.minutes_attachment && (
                        <p className="text-[11px] text-emerald-700 font-medium">
                            Siap mengganti file menjadi: {data.minutes_attachment.name}
                        </p>
                    )}
                    <InputError message={errors?.minutes_attachment} className="mt-1" />
                </div>
            )}
        </div>
    );
}
