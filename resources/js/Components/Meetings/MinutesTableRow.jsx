import { Link } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate, formatTime } from '@/Utils/dateHelper';
import { FileText, FileDown, Paperclip } from 'lucide-react';

export const DEFAULT_MINUTES_POINT_TITLES = {
    attendees: 'Peserta Rapat',
    basis: 'Dasar Pelaksanaan Rapat',
    opening: 'Pembukaan',
    directions: 'Arahan Direktur, General Manager dan Paparan Manajer Finance & ICT serta Manajer SPRM',
    responses: 'Tanggapan dan Arahan Dewan Komisaris',
    decisions: 'Keputusan Rapat',
};

export const resolvePointTitle = (meeting, key) => {
    const custom = meeting?.minutes_point_titles?.[key];
    return typeof custom === 'string' && custom.trim() !== ''
        ? custom.trim()
        : (DEFAULT_MINUTES_POINT_TITLES[key] || '');
};

export const hasManualMinutesContent = (meeting) => Boolean(
    meeting?.minutes_attendees ||
    meeting?.minutes_basis ||
    meeting?.minutes_opening ||
    meeting?.minutes_directions ||
    meeting?.minutes_responses ||
    meeting?.minutes_decisions ||
    meeting?.discussion_points ||
    meeting?.decisions ||
    (Array.isArray(meeting?.additional_minutes_points) && meeting.additional_minutes_points.length > 0)
);

export default function MinutesTableRow({
    meeting,
    canManage,
    onDetail,
    onDelete,
}) {
    const hasFile = Boolean(meeting.minutes_attachment_path);
    const hasManual = hasManualMinutesContent(meeting);

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(meeting)}
                    viewTitle="Lihat Detail Rapat & Risalah"
                    onDelete={canManage ? () => onDelete(meeting) : undefined}
                    deleteTitle="Hapus Arsip Rapat"
                >
                    <Link
                        href={route('meetings.show', meeting.id)}
                        className="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] shadow-2xs"
                        title="Buka Halaman E-Notulen"
                    >
                        <FileText className="h-3.5 w-3.5 me-1" />
                        Buka
                    </Link>

                    {hasFile && (
                        <a
                            href={route('meetings.minutes-attachment', meeting.id)}
                            className="inline-flex items-center p-1.5 text-sky-700 hover:bg-sky-50 rounded-lg transition-colors"
                            title="Unduh File Notulen Fisik (PDF/Word)"
                        >
                            <Paperclip className="h-4 w-4" />
                        </a>
                    )}

                    {hasManual && (
                        <a
                            href={route('meetings.pdf', meeting.id)}
                            className="inline-flex items-center p-1.5 text-[#c5221f] hover:bg-red-50 rounded-lg transition-colors"
                            title="Unduh PDF Resmi E-Notulen 6 Poin"
                        >
                            <FileDown className="h-4 w-4" />
                        </a>
                    )}
                </ActionButtons>
            </td>

            <td className="px-6 py-4">
                {meeting.letter_number && (
                    <div className="text-[11px] font-mono font-semibold text-emerald-800 mb-0.5">
                        {meeting.letter_number}
                    </div>
                )}
                <div className="font-bold text-gray-900 text-sm max-w-sm">{meeting.title}</div>
                <div className="flex flex-wrap items-center gap-1.5 mt-1.5">
                    <span className="inline-block text-[11px] font-semibold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                        {meeting.meeting_type}
                    </span>
                    <StatusBadge
                        status={meeting.is_past_archive ? 'past_archive' : 'scheduled'}
                        type="minutes_source"
                    />
                </div>
            </td>

            <td className="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                <div className="font-semibold text-gray-800">
                    {formatDate(meeting.meeting_date_start)}
                    {meeting.meeting_date_end && meeting.meeting_date_end !== meeting.meeting_date_start
                        ? ` s/d ${formatDate(meeting.meeting_date_end)}`
                        : ''}
                </div>
                <div className="mt-0.5 text-gray-500">
                    {meeting.start_time
                        ? `${formatTime(meeting.start_time)} - ${meeting.end_time ? formatTime(meeting.end_time) : 'Selesai'} WIB`
                        : 'Arsip Tanpa Jam Khusus'}
                </div>
                {meeting.location && (
                    <div className="mt-0.5 text-[11px] text-gray-500 truncate max-w-[200px]" title={meeting.location}>
                        {meeting.location}
                    </div>
                )}
            </td>

            <td className="px-6 py-4 whitespace-nowrap">
                <div className="flex flex-wrap items-center gap-1.5">
                    {hasFile && <StatusBadge status="file_attachment" type="minutes_method" />}
                    {hasManual && <StatusBadge status="manual_6_points" type="minutes_method" />}
                    {!hasFile && !hasManual && <StatusBadge status="empty_minutes" type="minutes_method" />}
                </div>
            </td>

            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={meeting.confidentiality} type="confidentiality" />
            </td>
        </tr>
    );
}
