import { Link } from '@inertiajs/react';
import StatusBadge from '@/Components/StatusBadge';
import ActionButtons from '@/Components/Common/ActionButtons';
import { formatDate, formatTime } from '@/Utils/dateHelper';
import { MapPin, Video, Users, FileText } from 'lucide-react';

export default function MeetingTableRow({
    meeting,
    canManage = false,
    canEdit,
    canDelete,
    onDetail,
    onEdit,
    onDelete,
}) {
    const allowEdit = canEdit ?? canManage;
    const allowDelete = canDelete ?? canManage;
    const inviteesList = Array.isArray(meeting.invitees) ? meeting.invitees : [];
    const attendances = Array.isArray(meeting.attendances) ? meeting.attendances : [];
    const attendingCount = attendances.filter((a) => a.status === 'attending').length;
    const declinedCount = attendances.filter((a) => a.status === 'declined').length;

    return (
        <tr className="hover:bg-slate-50/80 transition-colors">
            <td className="px-6 py-4 whitespace-nowrap text-center">
                <ActionButtons
                    onView={() => onDetail(meeting)}
                    viewTitle="Lihat Detail Rapat"
                    onEdit={allowEdit ? () => onEdit(meeting) : undefined}
                    editTitle="Ubah Rapat"
                    onDelete={allowDelete ? () => onDelete(meeting) : undefined}
                    deleteTitle="Hapus Rapat"
                >
                    <Link
                        href={route('meetings.show', meeting.id)}
                        className="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-white bg-emerald-700 rounded-lg hover:bg-emerald-800 shadow-2xs"
                        title="Buka / Catat E-Notulen"
                    >
                        <FileText className="h-3.5 w-3.5 me-1" />
                        E-Notulen
                    </Link>
                </ActionButtons>
            </td>
            <td className="px-6 py-4">
                <div className="font-bold text-gray-900 text-sm max-w-xs">{meeting.title}</div>
                <span className="inline-block mt-1 text-[11px] font-semibold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                    {meeting.meeting_type}
                </span>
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
                        : 'Waktu tidak tercatat'}
                </div>
            </td>
            <td className="px-6 py-4 text-xs">
                <div className="flex items-center space-x-1.5 mb-1">
                    <span
                        className={`inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold ${
                            meeting.meeting_mode === 'Online'
                                ? 'bg-blue-100 text-blue-800'
                                : 'bg-gray-100 text-gray-700'
                        }`}
                    >
                        {meeting.meeting_mode === 'Online' ? (
                            <>
                                <Video className="h-3 w-3 me-1 text-blue-600" />
                                Online ({meeting.platform || 'Zoom'})
                            </>
                        ) : (
                            <>
                                <MapPin className="h-3 w-3 me-1 text-gray-500" />
                                Offline (Tatap Muka)
                            </>
                        )}
                    </span>
                </div>
                <div className="text-gray-800 font-medium truncate max-w-xs" title={meeting.location || ''}>
                    {meeting.location || '-'}
                </div>
                <div className="flex items-center text-gray-500 mt-1">
                    <Users className="h-3.5 w-3.5 me-1 text-gray-400 shrink-0" />
                    <span>{attendances.length || inviteesList.length} Peserta Undangan</span>
                </div>
                {attendances.length > 0 && (
                    <div className="flex items-center gap-1.5 mt-1 text-[10px]">
                        <span className="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200">
                            Hadir: {attendingCount}
                        </span>
                        {declinedCount > 0 && (
                            <span className="px-1.5 py-0.5 rounded bg-red-50 text-red-700 font-semibold border border-red-200">
                                Tidak Hadir: {declinedCount}
                            </span>
                        )}
                    </div>
                )}
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={meeting.confidentiality} type="confidentiality" />
            </td>
            <td className="px-6 py-4 whitespace-nowrap">
                <StatusBadge status={meeting.status} type="meeting_status" />
            </td>
        </tr>
    );
}
