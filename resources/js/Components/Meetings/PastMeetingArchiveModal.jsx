import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import ArchiveInputModeSection from '@/Components/Meetings/ArchiveInputModeSection';
import { X, Archive, Info } from 'lucide-react';

export default function PastMeetingArchiveModal({ isOpen, onClose, meetingTypes = [], meetingRooms = [] }) {
    const defaultType = meetingTypes[0]?.name || 'Rapat Komite Audit';

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        title: '',
        letter_number: '',
        location: '',
        meeting_date_start: '',
        meeting_date_end: '',
        meeting_type: defaultType,
        confidentiality: 'Terbatas',
        input_mode: 'upload',
        minutes_attachment: null,
    });

    useEffect(() => {
        if (isOpen) {
            clearErrors();
            reset();
            setData('meeting_type', meetingTypes[0]?.name || 'Rapat Komite Audit');
        }
    }, [isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        post(route('minutes.archive.store'), {
            forceFormData: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2.5">
                        <Archive className="h-5 w-5 text-emerald-300" />
                        <div>
                            <h3 className="text-base font-bold">Catat / Unggah Notulen Rapat Lalu</h3>
                            <p className="text-xs text-emerald-200">Pengarsipan historis tanpa mengirim email undangan maupun RSVP</p>
                        </div>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10" title="Tutup">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                    <div className="flex items-start space-x-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-900">
                        <Info className="h-4 w-4 text-emerald-700 shrink-0 mt-0.5" />
                        <span>
                            Arsip rapat lampau langsung berstatus <strong>Selesai</strong> dan tidak akan mengirimkan email undangan/RSVP ke peserta.
                        </span>
                    </div>

                    <div>
                        <InputLabel htmlFor="archive_title" value="Judul / Agenda Rapat" />
                        <TextInput
                            id="archive_title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Contoh: Rapat Evaluasi Kinerja Keuangan Tahun Buku 2024"
                            className="mt-1 block w-full"
                            required
                        />
                        <InputError message={errors.title} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="archive_letter_number" value="Nomor Surat" />
                            <TextInput
                                id="archive_letter_number"
                                value={data.letter_number}
                                onChange={(e) => setData('letter_number', e.target.value)}
                                placeholder="Contoh: 012/DK-BSP/UND/XI/2024"
                                className="mt-1 block w-full font-mono text-sm"
                            />
                            <InputError message={errors.letter_number} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="archive_location" value="Tempat Pertemuan Rapat" />
                            <TextInput
                                id="archive_location"
                                list="archive-room-suggestions"
                                value={data.location}
                                onChange={(e) => setData('location', e.target.value)}
                                placeholder="Contoh: Ruang Rapat Komisaris Lt. 6 / Hotel Pangeran"
                                className="mt-1 block w-full"
                            />
                            <datalist id="archive-room-suggestions">
                                {meetingRooms.map((room) => (
                                    <option key={room.id || room.name} value={room.name} />
                                ))}
                            </datalist>
                            <InputError message={errors.location} className="mt-1" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="archive_date_start" value="Tanggal Pelaksanaan (Mulai)" />
                            <TextInput
                                id="archive_date_start"
                                type="date"
                                value={data.meeting_date_start}
                                onChange={(e) => setData('meeting_date_start', e.target.value)}
                                className="mt-1 block w-full"
                                required
                            />
                            <InputError message={errors.meeting_date_start} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="archive_date_end" value="Tanggal Selesai (Opsional)" />
                            <TextInput
                                id="archive_date_end"
                                type="date"
                                value={data.meeting_date_end}
                                min={data.meeting_date_start || undefined}
                                onChange={(e) => setData('meeting_date_end', e.target.value)}
                                className="mt-1 block w-full"
                            />
                            <InputError message={errors.meeting_date_end} className="mt-1" />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="archive_meeting_type" value="Jenis Rapat" />
                            <select
                                id="archive_meeting_type"
                                value={data.meeting_type}
                                onChange={(e) => setData('meeting_type', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                {meetingTypes.length > 0 ? (
                                    meetingTypes.map((mt) => (
                                        <option key={mt.id || mt.name} value={mt.name}>{mt.name}</option>
                                    ))
                                ) : (
                                    <>
                                        <option value="Rapat Komite Audit">Rapat Komite Audit</option>
                                        <option value="Rapat Pleno Komisaris">Rapat Pleno Komisaris</option>
                                        <option value="Entry Meeting">Entry Meeting</option>
                                        <option value="Exit Meeting">Exit Meeting</option>
                                    </>
                                )}
                            </select>
                            <InputError message={errors.meeting_type} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="archive_confidentiality" value="Klasifikasi Kerahasiaan" />
                            <select
                                id="archive_confidentiality"
                                value={data.confidentiality}
                                onChange={(e) => setData('confidentiality', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                <option value="Biasa">Biasa</option>
                                <option value="Terbatas">Terbatas</option>
                                <option value="Rahasia">Rahasia</option>
                            </select>
                            <p className="mt-1 text-[11px] text-gray-500 leading-snug">
                                {data.confidentiality === 'Biasa' && 'Terbuka untuk seluruh unit kerja termasuk PIC Departemen.'}
                                {data.confidentiality === 'Rahasia' && 'Eksklusif Dewan Komisaris, Komite Audit & Staf Sekretariat (watermark RAHASIA).'}
                                {(data.confidentiality === 'Terbatas' || !['Biasa', 'Rahasia'].includes(data.confidentiality)) && 'Khusus internal Dewan Komisaris, Sekretariat & peserta terdaftar.'}
                            </p>
                            <InputError message={errors.confidentiality} className="mt-1" />
                        </div>
                    </div>

                    <ArchiveInputModeSection data={data} setData={setData} errors={errors} />

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center px-5 py-2 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] disabled:opacity-75"
                        >
                            {processing ? 'Memproses...' : data.input_mode === 'manual' ? 'Simpan & Buka Editor 6 Poin' : 'Simpan Arsip Notulen'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
