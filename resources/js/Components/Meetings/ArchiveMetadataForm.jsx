import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import { Save } from 'lucide-react';

export default function ArchiveMetadataForm({ data, setData, errors, processing, onSubmit }) {
    return (
        <form onSubmit={onSubmit} className="space-y-5 pt-2">
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_edit_letter_number" value="Nomor Surat" />
                    <TextInput
                        id="archive_edit_letter_number"
                        type="text"
                        value={data.letter_number || ''}
                        onChange={(e) => setData('letter_number', e.target.value)}
                        placeholder="Contoh: 012/DK-BSP/UND/XI/2024"
                        className="mt-1 w-full font-mono text-sm"
                    />
                    <InputError message={errors.letter_number} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="archive_edit_location" value="Tempat Pertemuan Rapat" />
                    <TextInput
                        id="archive_edit_location"
                        type="text"
                        value={data.location || ''}
                        onChange={(e) => setData('location', e.target.value)}
                        placeholder="Contoh: Ruang Rapat Komisaris Lt. 6"
                        className="mt-1 w-full text-sm"
                    />
                    <InputError message={errors.location} className="mt-1" />
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_edit_start_time" value="Waktu Mulai (Opsional)" />
                    <TextInput
                        id="archive_edit_start_time"
                        type="time"
                        value={data.start_time || ''}
                        onChange={(e) => setData('start_time', e.target.value)}
                        className="mt-1 w-full text-sm"
                    />
                    <InputError message={errors.start_time} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="archive_edit_end_time" value="Waktu Selesai (Opsional)" />
                    <TextInput
                        id="archive_edit_end_time"
                        type="time"
                        value={data.end_time || ''}
                        onChange={(e) => setData('end_time', e.target.value)}
                        className="mt-1 w-full text-sm"
                    />
                    <InputError message={errors.end_time} className="mt-1" />
                </div>
            </div>

            <div>
                <InputLabel htmlFor="archive_edit_sub_agenda" value="Sub Agenda Rapat (Opsional)" />
                <p className="text-[11px] text-gray-500 mb-1.5">
                    Keterangan ringkas sub-topik pembahasan arsip rapat.
                </p>
                <TextInput
                    id="archive_edit_sub_agenda"
                    type="text"
                    value={data.sub_agenda || ''}
                    onChange={(e) => setData('sub_agenda', e.target.value)}
                    placeholder="Contoh: Pembahasan Rencana Kerja & Anggaran Triwulan IV"
                    className="w-full text-sm"
                />
                <InputError message={errors.sub_agenda} className="mt-1" />
            </div>

            <div className="flex items-center justify-end pt-4 border-t border-gray-100">
                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex items-center justify-center rounded-lg bg-[#194f2b] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75 transition"
                >
                    <Save className="h-4 w-4 me-2" />
                    {processing ? 'Menyimpan...' : 'Simpan Informasi Arsip'}
                </button>
            </div>
        </form>
    );
}
