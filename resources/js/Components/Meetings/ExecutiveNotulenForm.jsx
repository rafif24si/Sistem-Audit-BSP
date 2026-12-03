import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import AdditionalMinutesPointsSection from '@/Components/Meetings/AdditionalMinutesPointsSection';
import { DEFAULT_MINUTES_POINT_TITLES } from '@/Components/Meetings/MinutesTableRow';
import { Save, RotateCcw, Pencil } from 'lucide-react';

const FIXED_POINTS = [
    {
        num: 1,
        key: 'attendees',
        field: 'minutes_attendees',
        rows: 3,
        description: 'Keterangan kehadiran pejabat, dewan komisaris, direksi, maupun tim terkait.',
        placeholder: 'Rapat dihadiri oleh Dewan Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir.',
        templateText: 'Rapat dihadiri oleh Dewan Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir.',
    },
    {
        num: 2,
        key: 'basis',
        field: 'minutes_basis',
        rows: 3,
        description: 'Dasar hukum pelaksanaan, surat undangan, program pengawasan, atau disposisi direksi.',
        placeholder: 'Tuliskan dasar pelaksanaan rapat atau nomor surat undangan koordinasi...',
    },
    {
        num: 3,
        key: 'opening',
        field: 'minutes_opening',
        rows: 3,
        description: 'Pengantar pembukaan dari pimpinan rapat sebelum masuk ke pembahasan inti.',
        placeholder: 'Rangkuman pembukaan acara rapat...',
    },
    {
        num: 4,
        key: 'directions',
        field: 'minutes_directions',
        rows: 5,
        description: 'Pokok arahan Direktur/GM dan materi pemaparan dari para manajer.',
        placeholder: 'Tuliskan pokok arahan Direktur, General Manager, dan pemaparan manajer di sini...',
    },
    {
        num: 5,
        key: 'responses',
        field: 'minutes_responses',
        rows: 5,
        description: 'Evaluasi, tanggapan pengawasan, dan arahan strategis dari Dewan Komisaris.',
        placeholder: 'Tuliskan evaluasi, tanggapan, dan arahan Dewan Komisaris di sini...',
    },
    {
        num: 6,
        key: 'decisions',
        field: 'minutes_decisions',
        rows: 5,
        description: 'Kesepakatan dan butir keputusan resmi yang disahkan dalam rapat.',
        placeholder: 'Tuliskan butir-butir keputusan resmi rapat di sini...',
    },
];

export default function ExecutiveNotulenForm({ data, setData, errors, processing, onSubmit, isPastArchive = false }) {
    const pointTitles = data.minutes_point_titles || DEFAULT_MINUTES_POINT_TITLES;

    const handleTitleChange = (key, value) => {
        setData('minutes_point_titles', {
            ...pointTitles,
            [key]: value,
        });
    };

    return (
        <form onSubmit={onSubmit} className="space-y-6">
            {/* Nomor Surat & Tempat Pertemuan */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="letter_number" value="Nomor Surat" />
                    <TextInput
                        id="letter_number"
                        type="text"
                        value={data.letter_number || ''}
                        onChange={(e) => setData('letter_number', e.target.value)}
                        placeholder="Contoh: 012/DK-BSP/UND/XI/2024"
                        className="mt-1 w-full font-mono text-sm"
                    />
                    <InputError message={errors.letter_number} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="location" value="Tempat Pertemuan Rapat" />
                    <TextInput
                        id="location"
                        type="text"
                        value={data.location || ''}
                        onChange={(e) => setData('location', e.target.value)}
                        placeholder="Contoh: Ruang Rapat Komisaris Lt. 6"
                        className="mt-1 w-full text-sm"
                    />
                    <InputError message={errors.location} className="mt-1" />
                </div>
            </div>

            {isPastArchive && (
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <InputLabel htmlFor="notulen_start_time" value="Waktu Mulai (Opsional)" />
                        <TextInput id="notulen_start_time" type="time" value={data.start_time || ''} onChange={(e) => setData('start_time', e.target.value)} className="mt-1 w-full text-sm" />
                        <InputError message={errors.start_time} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel htmlFor="notulen_end_time" value="Waktu Selesai (Opsional)" />
                        <TextInput id="notulen_end_time" type="time" value={data.end_time || ''} onChange={(e) => setData('end_time', e.target.value)} className="mt-1 w-full text-sm" />
                        <InputError message={errors.end_time} className="mt-1" />
                    </div>
                </div>
            )}

            {/* Sub Agenda */}
            <div>
                <InputLabel htmlFor="sub_agenda" value="Sub Agenda Rapat (Opsional)" />
                <p className="text-[11px] text-gray-500 mb-1.5">
                    Keterangan rincian sub-topik agenda pembahasan.
                </p>
                <TextInput
                    id="sub_agenda"
                    type="text"
                    value={data.sub_agenda || ''}
                    onChange={(e) => setData('sub_agenda', e.target.value)}
                    placeholder="Contoh: Pembahasan Rencana Kerja & Anggaran Triwulan IV"
                    className="w-full text-sm"
                />
                <InputError message={errors.sub_agenda} className="mt-1" />
            </div>

            {/* Poin 1 - 6 dengan Judul yang Dapat Diedit */}
            {FIXED_POINTS.map((point) => {
                const defaultTitle = DEFAULT_MINUTES_POINT_TITLES[point.key];
                const currentTitle = pointTitles[point.key] ?? defaultTitle;
                const isCustomTitle = currentTitle.trim() !== defaultTitle;

                return (
                    <div key={point.key} className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2.5">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="inline-flex items-center text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">
                                <Pencil className="h-3 w-3 me-1" />
                                Poin {point.num} &bull; Judul Dapat Diedit
                            </span>

                            <div className="flex items-center gap-2">
                                {isCustomTitle && (
                                    <button
                                        type="button"
                                        onClick={() => handleTitleChange(point.key, defaultTitle)}
                                        className="inline-flex items-center text-[10px] font-semibold text-gray-600 bg-white hover:bg-gray-100 border border-gray-300 px-2 py-0.5 rounded transition"
                                        title={`Kembalikan ke judul default: ${defaultTitle}`}
                                    >
                                        <RotateCcw className="h-3 w-3 me-1" />
                                        Reset Default
                                    </button>
                                )}
                                {point.templateText && (
                                    <button
                                        type="button"
                                        onClick={() => setData(point.field, point.templateText)}
                                        className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 hover:bg-emerald-200 px-2 py-0.5 rounded transition"
                                    >
                                        Isi Template Standar
                                    </button>
                                )}
                            </div>
                        </div>

                        <div>
                            <div className="flex items-center gap-2">
                                <span className="text-sm font-bold text-gray-900 shrink-0">{point.num}.</span>
                                <TextInput
                                    id={`point_title_${point.key}`}
                                    type="text"
                                    value={currentTitle}
                                    onChange={(e) => handleTitleChange(point.key, e.target.value)}
                                    placeholder={defaultTitle}
                                    className="w-full text-sm font-bold text-gray-900 bg-white"
                                />
                            </div>
                            <InputError message={errors[`minutes_point_titles.${point.key}`]} className="mt-1" />
                        </div>

                        <p className="text-[11px] text-gray-500">{point.description}</p>
                        <textarea
                            id={point.field}
                            rows={point.rows}
                            value={data[point.field]}
                            onChange={(e) => setData(point.field, e.target.value)}
                            placeholder={point.placeholder}
                            className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                        />
                        <InputError message={errors[point.field]} className="mt-1" />
                    </div>
                );
            })}

            {/* Poin Tambahan Dinamis (Poin 7, 8, dst.) */}
            <AdditionalMinutesPointsSection
                points={data.additional_minutes_points || []}
                onChange={(nextPoints) => setData('additional_minutes_points', nextPoints)}
                errors={errors}
            />

            {/* Tombol Simpan & Status */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-4 border-t border-gray-100">
                <div className="flex items-center space-x-2">
                    <InputLabel htmlFor="status" value="Status Rapat:" className="whitespace-nowrap" />
                    <select
                        id="status"
                        value={data.status}
                        onChange={(e) => setData('status', e.target.value)}
                        className="rounded-lg border-gray-300 text-xs shadow-sm focus:border-emerald-600 focus:ring-emerald-600"
                    >
                        <option value="Selesai">Selesai (Finalkan Notulen Eksekutif)</option>
                        <option value="Dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex items-center justify-center rounded-lg bg-[#194f2b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-75 transition"
                >
                    <Save className="h-4 w-4 me-2" />
                    {processing ? 'Menyimpan Notulen...' : 'Simpan E-Notulen Eksekutif'}
                </button>
            </div>
        </form>
    );
}
