import { Calendar, MapPin, Video, Users, Download, Shield, ExternalLink } from 'lucide-react';
import { formatDate, formatTime } from '@/Utils/dateHelper';
import MeetingAttendanceList from '@/Components/Meetings/MeetingAttendanceList';

export default function MeetingInfoSidebar({ meeting, inviteesList }) {
    return (
        <div className="space-y-6">
            <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 space-y-4">
                <h3 className="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Informasi Agenda</h3>
                <div>
                    {meeting.letter_number && (
                        <p className="text-[11px] font-mono font-semibold text-emerald-700 mb-0.5">
                            No. Surat: {meeting.letter_number}
                        </p>
                    )}
                    <h4 className="text-sm font-bold text-gray-900">{meeting.title}</h4>
                    {meeting.sub_agenda && (
                        <p className="text-xs text-gray-500 mt-0.5 leading-relaxed">
                            Sub Agenda: {meeting.sub_agenda}
                        </p>
                    )}
                    <p className="text-xs text-emerald-800 font-medium mt-0.5">{meeting.meeting_type}</p>
                </div>
                <div className="space-y-3 text-xs text-gray-600">
                    <div className="flex items-center">
                        <Calendar className="h-4 w-4 me-2 text-gray-400 shrink-0" />
                        <span>
                            {formatDate(meeting.meeting_date_start)}
                            {meeting.meeting_date_end && meeting.meeting_date_end !== meeting.meeting_date_start ? ` s/d ${formatDate(meeting.meeting_date_end)}` : ''}
                            {meeting.start_time
                                ? ` (${formatTime(meeting.start_time)} - ${meeting.end_time ? formatTime(meeting.end_time) : 'Selesai'} WIB)`
                                : ' (Arsip Pelaksanaan)'}
                        </span>
                    </div>
                    <div className="flex items-start">
                        {meeting.meeting_mode === 'Online' ? (
                            <Video className="h-4 w-4 me-2 text-blue-500 shrink-0 mt-0.5" />
                        ) : (
                            <MapPin className="h-4 w-4 me-2 text-emerald-600 shrink-0 mt-0.5" />
                        )}
                        <div>
                            <div className="font-semibold text-gray-800 flex flex-wrap items-center gap-1.5">
                                <span>
                                    Mode: {meeting.meeting_mode || 'Offline'} &bull; {meeting.platform || (meeting.meeting_mode === 'Online' ? 'Zoom' : 'Tatap Muka')}
                                </span>
                                {meeting.is_past_archive && (
                                    <span className="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                        Arsip Rapat Lampau
                                    </span>
                                )}
                            </div>
                            <div className="text-gray-500 mt-0.5 break-all">
                                {meeting.meeting_mode === 'Online' && /^https?:\/\//i.test(meeting.location || '') ? (
                                    <a
                                        href={meeting.location}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="text-blue-600 underline hover:text-blue-800 inline-flex items-center"
                                    >
                                        {meeting.location}
                                        <ExternalLink className="h-3 w-3 ms-1" />
                                    </a>
                                ) : (
                                    meeting.location || (meeting.is_past_archive ? 'Lokasi dicatat pada dokumen notulen' : '-')
                                )}
                            </div>
                        </div>
                    </div>
                    <div className="flex items-center">
                        <Shield className="h-4 w-4 me-2 text-gray-400 shrink-0" />
                        <span>Penyelenggara: {meeting.creator?.name || 'Komisaris PT BSP'}</span>
                    </div>
                </div>

                {meeting.attachment_path && (
                    <div className="pt-2">
                        <a
                            href={route('meetings.download', meeting.id)}
                            className="inline-flex w-full items-center justify-center rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 border border-emerald-200 transition"
                        >
                            <Download className="h-4 w-4 me-1.5" />
                            Unduh Lampiran Materi 
                        </a>
                    </div>
                )}
            </div>

            {!meeting.is_past_archive && (
                <div className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 space-y-3">
                    <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div className="flex items-center space-x-2">
                            <Users className="h-4 w-4 text-emerald-600" />
                            <h3 className="text-sm font-bold text-gray-900">
                                Status Kehadiran RSVP ({meeting.attendances?.length || inviteesList.length})
                            </h3>
                        </div>
                    </div>
                    <MeetingAttendanceList
                        meetingId={meeting.id}
                        meetingStatus={meeting.status}
                        attendances={meeting.attendances || []}
                        inviteesList={inviteesList}
                    />
                </div>
            )}
        </div>
    );
}

