import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import { Save } from 'lucide-react';

export default function ExecutiveNotulenForm({ data, setData, errors, processing, onSubmit }) {
    return (
        <form onSubmit={onSubmit} className="space-y-6">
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

            {/* Poin 1: Peserta Rapat */}
            <div className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2">
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="minutes_attendees" value="1. Peserta Rapat" className="font-bold text-gray-900" />
                    <span className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Poin 1</span>
                </div>
                <p className="text-[11px] text-gray-500">
                    Keterangan kehadiran pejabat, dewan komisaris, direksi, maupun tim terkait.
                </p>
                <textarea
                    id="minutes_attendees"
                    rows={3}
                    value={data.minutes_attendees}
                    onChange={(e) => setData('minutes_attendees', e.target.value)}
                    placeholder="Rapat dihadiri oleh Dewan Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir."
                    className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                    required
                />
                <InputError message={errors.minutes_attendees} className="mt-1" />
            </div>

            {/* Poin 2: Dasar Pelaksanaan Rapat */}
            <div className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2">
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="minutes_basis" value="2. Dasar Pelaksanaan Rapat" className="font-bold text-gray-900" />
                    <span className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Poin 2</span>
                </div>
                <p className="text-[11px] text-gray-500">
                    Dasar hukum pelaksanaan, surat undangan, program pengawasan, atau disposisi direksi.
                </p>
                <textarea
                    id="minutes_basis"
                    rows={3}
                    value={data.minutes_basis}
                    onChange={(e) => setData('minutes_basis', e.target.value)}
                    placeholder="Tuliskan dasar pelaksanaan rapat atau nomor surat undangan koordinasi..."
                    className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                    required
                />
                <InputError message={errors.minutes_basis} className="mt-1" />
            </div>

            {/* Poin 3: Pembukaan */}
            <div className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2">
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="minutes_opening" value="3. Pembukaan" className="font-bold text-gray-900" />
                    <span className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Poin 3</span>
                </div>
                <p className="text-[11px] text-gray-500">
                    Pengantar pembukaan dari pimpinan rapat sebelum masuk ke pembahasan inti.
                </p>
                <textarea
                    id="minutes_opening"
                    rows={3}
                    value={data.minutes_opening}
                    onChange={(e) => setData('minutes_opening', e.target.value)}
                    placeholder="Rangkuman pembukaan acara rapat..."
                    className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                    required
                />
                <InputError message={errors.minutes_opening} className="mt-1" />
            </div>

            {/* Poin 4: Arahan Direktur/GM & Paparan Manajer */}
            <div className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2">
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="minutes_directions" value="4. Arahan Direktur, General Manager dan Paparan Manajer Finance & ICT serta Manajer SPRM" className="font-bold text-gray-900" />
                    <span className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Poin 4</span>
                </div>
                <p className="text-[11px] text-gray-500">
                    Pokok arahan Direktur/GM dan materi pemaparan dari para manajer.
                </p>
                <textarea
                    id="minutes_directions"
                    rows={5}
                    value={data.minutes_directions}
                    onChange={(e) => setData('minutes_directions', e.target.value)}
                    placeholder="Tuliskan pokok arahan Direktur, General Manager, dan pemaparan manajer di sini..."
                    className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                    required
                />
                <InputError message={errors.minutes_directions} className="mt-1" />
            </div>

            {/* Poin 5: Tanggapan dan Arahan Dewan Komisaris */}
            <div className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2">
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="minutes_responses" value="5. Tanggapan dan Arahan Dewan Komisaris" className="font-bold text-gray-900" />
                    <span className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Poin 5</span>
                </div>
                <p className="text-[11px] text-gray-500">
                    Evaluasi, tanggapan pengawasan, dan arahan strategis dari Dewan Komisaris.
                </p>
                <textarea
                    id="minutes_responses"
                    rows={5}
                    value={data.minutes_responses}
                    onChange={(e) => setData('minutes_responses', e.target.value)}
                    placeholder="Tuliskan evaluasi, tanggapan, dan arahan Dewan Komisaris di sini..."
                    className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                    required
                />
                <InputError message={errors.minutes_responses} className="mt-1" />
            </div>

            {/* Poin 6: Keputusan Rapat */}
            <div className="rounded-xl border border-gray-200 bg-slate-50/50 p-4 space-y-2">
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="minutes_decisions" value="6. Keputusan Rapat" className="font-bold text-gray-900" />
                    <span className="text-[10px] font-semibold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Poin 6</span>
                </div>
                <p className="text-[11px] text-gray-500">
                    Kesepakatan dan butir keputusan resmi yang disahkan dalam rapat.
                </p>
                <textarea
                    id="minutes_decisions"
                    rows={5}
                    value={data.minutes_decisions}
                    onChange={(e) => setData('minutes_decisions', e.target.value)}
                    placeholder="Tuliskan butir-butir keputusan resmi rapat di sini..."
                    className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                    required
                />
                <InputError message={errors.minutes_decisions} className="mt-1" />
            </div>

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

