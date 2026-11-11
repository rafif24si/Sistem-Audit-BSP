export default function ExecutiveNotulenView({ meeting }) {
    const hasAnyContent = meeting.minutes_attendees || meeting.minutes_basis || meeting.minutes_opening || meeting.minutes_directions || meeting.minutes_responses || meeting.minutes_decisions || meeting.discussion_points || meeting.decisions;

    if (!hasAnyContent) {
        return (
            <div className="p-8 text-center text-sm text-gray-400 bg-slate-50 border border-slate-200 rounded-xl">
                Belum ada catatan E-Notulen yang diisi untuk agenda rapat ini.
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {meeting.sub_agenda && (
                <div className="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <span className="text-[11px] font-bold uppercase tracking-wider text-gray-400 block mb-1">
                        Sub Agenda Pembahasan:
                    </span>
                    <p className="text-sm font-semibold text-gray-900">{meeting.sub_agenda}</p>
                </div>
            )}

            {/* 1. Peserta Rapat */}
            <div className="border border-gray-100 rounded-xl p-4 bg-white shadow-2xs">
                <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-800 mb-1.5 flex items-center justify-between">
                    <span>1. Peserta Rapat</span>
                </h4>
                <div className="text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                    {meeting.minutes_attendees || 'Rapat dihadiri oleh Dewan Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir.'}
                </div>
            </div>

            {/* 2. Dasar Pelaksanaan Rapat */}
            <div className="border border-gray-100 rounded-xl p-4 bg-white shadow-2xs">
                <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-800 mb-1.5 flex items-center justify-between">
                    <span>2. Dasar Pelaksanaan Rapat</span>
                </h4>
                <div className="text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                    {meeting.minutes_basis || '-'}
                </div>
            </div>

            {/* 3. Pembukaan */}
            <div className="border border-gray-100 rounded-xl p-4 bg-white shadow-2xs">
                <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-800 mb-1.5 flex items-center justify-between">
                    <span>3. Pembukaan</span>
                </h4>
                <div className="text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                    {meeting.minutes_opening || '-'}
                </div>
            </div>

            {/* 4. Arahan Direktur/GM & Paparan Manajer */}
            <div className="border border-gray-100 rounded-xl p-4 bg-white shadow-2xs">
                <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-800 mb-1.5 flex items-center justify-between">
                    <span>4. Arahan Direktur, General Manager dan Paparan Manajer Finance & ICT serta Manajer SPRM</span>
                </h4>
                <div className="text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                    {meeting.minutes_directions || meeting.discussion_points || '-'}
                </div>
            </div>

            {/* 5. Tanggapan dan Arahan Dewan Komisaris */}
            <div className="border border-gray-100 rounded-xl p-4 bg-white shadow-2xs">
                <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-800 mb-1.5 flex items-center justify-between">
                    <span>5. Tanggapan dan Arahan Dewan Komisaris</span>
                </h4>
                <div className="text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                    {meeting.minutes_responses || '-'}
                </div>
            </div>

            {/* 6. Keputusan Rapat */}
            <div className="border border-emerald-200 bg-emerald-50/40 rounded-xl p-4 shadow-2xs">
                <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-900 mb-1.5 flex items-center justify-between">
                    <span>6. Keputusan Rapat</span>
                </h4>
                <div className="text-sm text-gray-900 font-medium whitespace-pre-line leading-relaxed">
                    {meeting.minutes_decisions || meeting.decisions || '-'}
                </div>
            </div>

            {/* Preview Blok Tanda Tangan */}
            <div className="pt-4 border-t border-gray-100">
                <p className="text-xs text-gray-500 mb-4 italic text-center">
                    PT Bumi Siak Pusako — Pengesahan Dokumen Risalah Notulen Rapat
                </p>
                <div className="grid grid-cols-2 gap-4 text-center text-xs">
                    <div className="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                        <div className="h-10"></div>
                        <div className="font-bold text-gray-900 underline">Heriyanto</div>
                        <div className="text-gray-500 font-medium">Komisaris</div>
                    </div>
                    <div className="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                        <div className="h-10"></div>
                        <div className="font-bold text-gray-900 underline">Robi Junipa</div>
                        <div className="text-gray-500 font-medium">Direktur</div>
                    </div>
                </div>
            </div>
        </div>
    );
}

