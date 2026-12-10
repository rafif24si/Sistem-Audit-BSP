import { hasManualMinutesContent, resolvePointTitle } from '@/Components/Meetings/MinutesTableRow';

export default function ExecutiveNotulenView({ meeting, komisarisName = 'Komisaris', directorName = 'Direktur' }) {
    const resolvedKomisarisName =
        komisarisName && komisarisName.trim().toLowerCase() !== 'komisaris'
            ? komisarisName
            : '..........................................';
    const resolvedDirectorName =
        directorName && directorName.trim().toLowerCase() !== 'direktur'
            ? directorName
            : '..........................................';
    const hasAnyContent = hasManualMinutesContent(meeting);
    const additionalPoints = Array.isArray(meeting.additional_minutes_points)
        ? meeting.additional_minutes_points
        : [];

    if (!hasAnyContent) {
        return (
            <div className="p-8 text-center text-sm text-gray-500 bg-slate-50 border border-slate-200 rounded-xl">
                {meeting.minutes_attachment_path
                    ? 'Risalah rapat tersedia dalam bentuk Dokumen File Notulen Fisik pada panel di atas (tanpa isian teks 6 poin manual).'
                    : 'Belum ada catatan E-Notulen yang diisi untuk agenda rapat ini.'}
            </div>
        );
    }

    const fixedSections = [
        {
            num: 1,
            key: 'attendees',
            value: meeting.minutes_attendees || 'Rapat dihadiri oleh Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir.',
        },
        { num: 2, key: 'basis', value: meeting.minutes_basis || '-' },
        { num: 3, key: 'opening', value: meeting.minutes_opening || '-' },
        { num: 4, key: 'directions', value: meeting.minutes_directions || meeting.discussion_points || '-' },
        { num: 5, key: 'responses', value: meeting.minutes_responses || '-' },
        { num: 6, key: 'decisions', value: meeting.minutes_decisions || meeting.decisions || '-', highlight: true },
    ];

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

            {fixedSections.map((sec) => (
                <div
                    key={sec.key}
                    className={
                        sec.highlight
                            ? 'border border-emerald-200 bg-emerald-50/40 rounded-xl p-4 shadow-2xs'
                            : 'border border-gray-100 rounded-xl p-4 bg-white shadow-2xs'
                    }
                >
                    <h4 className={`text-xs font-bold uppercase tracking-wider mb-1.5 ${sec.highlight ? 'text-emerald-900' : 'text-emerald-800'}`}>
                        {sec.num}. {resolvePointTitle(meeting, sec.key)}
                    </h4>
                    <div className={`text-sm whitespace-pre-line leading-relaxed ${sec.highlight ? 'text-gray-900 font-medium' : 'text-gray-800'}`}>
                        {sec.value}
                    </div>
                </div>
            ))}

            {additionalPoints.map((extra, index) => (
                <div key={`view-extra-${index}`} className="border border-emerald-200/70 rounded-xl p-4 bg-emerald-50/20 shadow-2xs">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-emerald-800 mb-1.5">
                        {7 + index}. {extra.title || 'Pembahasan Tambahan'}
                    </h4>
                    <div className="text-sm text-gray-800 whitespace-pre-line leading-relaxed">
                        {extra.content || '-'}
                    </div>
                </div>
            ))}

            {/* Preview Blok Tanda Tangan */}
            <div className="pt-4 border-t border-gray-100">
                <p className="text-xs text-gray-500 mb-4 italic text-center">
                    PT Bumi Siak Pusako — Pengesahan Dokumen Risalah Notulen Rapat
                </p>
                <div className="grid grid-cols-2 gap-4 text-center text-xs">
                    <div className="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                        <div className="h-10"></div>
                        <div className="font-bold text-gray-900 underline">{resolvedKomisarisName}</div>
                        <div className="text-gray-500 font-medium">Komisaris</div>
                    </div>
                    <div className="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                        <div className="h-10"></div>
                        <div className="font-bold text-gray-900 underline">{resolvedDirectorName}</div>
                        <div className="text-gray-500 font-medium">Direktur</div>
                    </div>
                </div>
            </div>
        </div>
    );
}
