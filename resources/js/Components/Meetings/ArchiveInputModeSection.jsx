import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import { Upload, FileText } from 'lucide-react';

export default function ArchiveInputModeSection({ data, setData, errors }) {
    return (
        <div className="space-y-4">
            <div>
                <InputLabel value="Metode Pengisian Notulen" />
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-1.5">
                    <button
                        type="button"
                        onClick={() => setData('input_mode', 'upload')}
                        className={`flex items-start space-x-2.5 p-3.5 rounded-xl border text-left transition ${
                            data.input_mode === 'upload'
                                ? 'border-[#194f2b] bg-emerald-50/70 ring-1 ring-[#194f2b]'
                                : 'border-gray-200 hover:bg-slate-50'
                        }`}
                    >
                        <Upload className={`h-4 w-4 mt-0.5 shrink-0 ${data.input_mode === 'upload' ? 'text-[#194f2b]' : 'text-gray-400'}`} />
                        <div>
                            <div className="text-xs font-bold text-gray-900">Unggah File Notulen</div>
                            <div className="text-[11px] text-gray-500 mt-0.5">Upload scan PDF / Word bertanda tangan</div>
                        </div>
                    </button>

                    <button
                        type="button"
                        onClick={() => {
                            setData((prev) => ({ ...prev, input_mode: 'manual', minutes_attachment: null }));
                        }}
                        className={`flex items-start space-x-2.5 p-3.5 rounded-xl border text-left transition ${
                            data.input_mode === 'manual'
                                ? 'border-[#194f2b] bg-emerald-50/70 ring-1 ring-[#194f2b]'
                                : 'border-gray-200 hover:bg-slate-50'
                        }`}
                    >
                        <FileText className={`h-4 w-4 mt-0.5 shrink-0 ${data.input_mode === 'manual' ? 'text-[#194f2b]' : 'text-gray-400'}`} />
                        <div>
                            <div className="text-xs font-bold text-gray-900">Ketik Manual 6 Poin</div>
                            <div className="text-[11px] text-gray-500 mt-0.5">Langsung isi 6 poin E-Notulen digital</div>
                        </div>
                    </button>
                </div>
                <InputError message={errors.input_mode} className="mt-1" />
            </div>

            {data.input_mode === 'upload' ? (
                <div className="rounded-xl border border-dashed border-gray-300 bg-slate-50 p-4">
                    <InputLabel htmlFor="minutes_attachment" value="Unggah Berkas Notulen Resmi (PDF / DOC / DOCX, maks. 10MB)" />
                    <input
                        id="minutes_attachment"
                        type="file"
                        accept=".pdf,.doc,.docx"
                        onChange={(e) => setData('minutes_attachment', e.target.files[0] || null)}
                        className="mt-2 block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#194f2b] file:text-white hover:file:bg-[#123b20]"
                        required
                    />
                    <InputError message={errors.minutes_attachment} className="mt-1.5" />
                </div>
            ) : (
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-gray-600">
                    Setelah disimpan, Anda akan langsung diarahkan ke halaman editor untuk mengetik <strong>6 poin E-Notulen</strong> dan mencetak PDF ber-kop resmi.
                </div>
            )}
        </div>
    );
}
