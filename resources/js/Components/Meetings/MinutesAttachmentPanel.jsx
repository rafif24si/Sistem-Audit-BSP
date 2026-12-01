import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import { FileCheck2, Download, Upload, Trash2 } from 'lucide-react';

export default function MinutesAttachmentPanel({
    meeting,
    canEdit = false,
    data,
    setData,
    errors,
    onQuickUploadSubmit,
    processing = false,
}) {
    const hasStoredFile = Boolean(meeting?.minutes_attachment_path);
    const isMarkedRemove = Boolean(data?.remove_minutes_attachment);

    return (
        <div className="mb-6 rounded-xl border border-sky-200 bg-sky-50/50 p-4 sm:p-5 space-y-3">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div className="flex items-start space-x-2.5">
                    <div className="p-2 rounded-lg bg-sky-100 text-sky-700 shrink-0">
                        <FileCheck2 className="h-5 w-5" />
                    </div>
                    <div>
                        <h4 className="text-sm font-bold text-gray-900">Dokumen File Notulen Fisik (PDF / Word)</h4>
                        <p className="text-xs text-gray-600 mt-0.5">
                            {hasStoredFile
                                ? 'File risalah/scan notulen resmi telah tersimpan di penyimpanan privat sistem.'
                                : 'Unggah file scan/PDF notulen bertanda tangan apabila tidak ingin mengetik manual, atau kombinasikan dengan 6 poin di bawah.'}
                        </p>
                    </div>
                </div>

                {hasStoredFile && !isMarkedRemove && (
                    <a
                        href={route('meetings.minutes-attachment', meeting.id)}
                        className="inline-flex items-center justify-center rounded-lg bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-sky-800 transition shrink-0"
                    >
                        <Download className="h-4 w-4 me-1.5" />
                        Unduh File Notulen
                    </a>
                )}
            </div>

            {canEdit && (
                <div className="pt-3 border-t border-sky-200/70 space-y-2.5">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <InputLabel
                            htmlFor="minutes_attachment"
                            value={hasStoredFile ? 'Ganti File Notulen Fisik (Opsional)' : 'Pilih File Notulen Fisik (PDF / DOC / DOCX, maks. 10MB)'}
                            className="text-xs font-semibold text-gray-700"
                        />
                        {hasStoredFile && (
                            <label className="inline-flex items-center text-xs text-red-700 font-medium cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    checked={isMarkedRemove}
                                    onChange={(e) => setData('remove_minutes_attachment', e.target.checked)}
                                    className="rounded border-gray-300 text-red-600 focus:ring-red-500 me-1.5"
                                />
                                <Trash2 className="h-3.5 w-3.5 me-1" />
                                Hapus file terlampir saat simpan
                            </label>
                        )}
                    </div>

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
                                    remove_minutes_attachment: file ? false : prev.remove_minutes_attachment,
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
                                {processing ? 'Memproses...' : 'Simpan File Notulen'}
                            </button>
                        )}
                    </div>

                    {data?.minutes_attachment && (
                        <p className="text-[11px] text-emerald-700 font-medium">
                            Siap diunggah: {data.minutes_attachment.name}
                        </p>
                    )}
                    <InputError message={errors?.minutes_attachment} className="mt-1" />
                </div>
            )}
        </div>
    );
}
