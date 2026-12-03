import { useState } from 'react';
import { useForm, usePage, Link, Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import StatusBadge from '@/Components/StatusBadge';
import MeetingInfoSidebar from '@/Components/Meetings/MeetingInfoSidebar';
import MinutesAttachmentPanel from '@/Components/Meetings/MinutesAttachmentPanel';
import ArchiveMetadataForm from '@/Components/Meetings/ArchiveMetadataForm';
import ExecutiveNotulenForm from '@/Components/Meetings/ExecutiveNotulenForm';
import ExecutiveNotulenView from '@/Components/Meetings/ExecutiveNotulenView';
import {
    DEFAULT_MINUTES_POINT_TITLES,
    hasManualMinutesContent,
} from '@/Components/Meetings/MinutesTableRow';
import { ArrowLeft, FileDown, CheckCircle2, Lock } from 'lucide-react';

export default function Show({ meeting, canEditNotulen, canChangeStatus }) {
    const { url } = usePage();
    const inviteesList = Array.isArray(meeting.invitees) ? meeting.invitees : [];
    const [isUpdatingStatus, setIsUpdatingStatus] = useState(false);

    const initialPointTitles = {
        ...DEFAULT_MINUTES_POINT_TITLES,
        ...(meeting.minutes_point_titles || {}),
    };

    const { data, setData, post, processing, errors } = useForm({
        _method: 'PATCH',
        letter_number: meeting.letter_number || '',
        location: meeting.location || '',
        start_time: meeting.start_time ? String(meeting.start_time).substring(0, 5) : '',
        end_time: meeting.end_time ? String(meeting.end_time).substring(0, 5) : '',
        sub_agenda: meeting.sub_agenda || '',
        minutes_attendees: meeting.minutes_attendees || '',
        minutes_basis: meeting.minutes_basis || '',
        minutes_opening: meeting.minutes_opening || '',
        minutes_directions: meeting.minutes_directions || meeting.discussion_points || '',
        minutes_responses: meeting.minutes_responses || '',
        minutes_decisions: meeting.minutes_decisions || meeting.decisions || '',
        minutes_point_titles: initialPointTitles,
        additional_minutes_points: Array.isArray(meeting.additional_minutes_points)
            ? meeting.additional_minutes_points
            : [],
        sync_additional_points: true,
        minutes_attachment: null,
        remove_minutes_attachment: false,
        status: 'Selesai',
    });

    const submitMinutes = (e) => {
        if (e && e.preventDefault) e.preventDefault();
        post(route('meetings.update-minutes', meeting.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setData((prev) => ({
                    ...prev,
                    minutes_attachment: null,
                    remove_minutes_attachment: false,
                }));
            },
        });
    };

    const handleMarkCompleted = () => {
        if (confirm(`Ubah status rapat '${meeting.title}' menjadi 'Selesai' untuk membuka E-Notulen?`)) {
            setIsUpdatingStatus(true);
            router.patch(route('meetings.update-status', meeting.id), { status: 'Selesai' }, {
                onSuccess: () => setData('status', 'Selesai'),
                onFinish: () => setIsUpdatingStatus(false),
            });
        }
    };

    const isSelesai = meeting.status === 'Selesai';
    const isDibatalkan = meeting.status === 'Dibatalkan';
    const isPastArchive = Boolean(meeting.is_past_archive);
    const hasFileAttachment = Boolean(meeting.minutes_attachment_path);
    const hasManualContent = hasManualMinutesContent(meeting);
    const isFileOnlyArchive = isPastArchive && hasFileAttachment && !hasManualContent;
    const isMinutesContext = url.startsWith('/minutes') || isPastArchive;
    const backHref = isMinutesContext ? route('minutes.index') : route('meetings.index');

    const sectionTitle = isFileOnlyArchive
        ? 'Arsip Dokumen File Notulen Rapat Lampau'
        : isPastArchive
            ? 'Arsip E-Notulen Rapat Lampau (Catatan Poin Digital)'
            : 'Catatan E-Notulen Digital (6 Poin Eksekutif)';

    const sectionSubtitle = isFileOnlyArchive
        ? 'Berkas notulen fisik yang telah diunggah tersimpan di bawah ini beserta informasi surat rapat'
        : isPastArchive
            ? 'Catat dan simpan poin-poin risalah rapat lampau untuk menghasilkan dokumen PDF E-Notulen resmi'
            : 'Catat dan simpan poin-poin hasil pembahasan rapat untuk menghasilkan dokumen PDF E-Notulen resmi';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div className="flex items-center space-x-3">
                        <Link
                            href={backHref}
                            className="p-2 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100 transition"
                        >
                            <ArrowLeft className="h-5 w-5" />
                        </Link>
                        <div>
                            <h2 className="text-xl font-bold text-gray-900 leading-tight">Risalah E-Notulen Rapat</h2>
                            <p className="text-xs text-gray-500 mt-0.5">{meeting.meeting_type} &bull; Dewan Komisaris PT Bumi Siak Pusako</p>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {isPastArchive && <StatusBadge status="past_archive" type="minutes_source" />}
                        <StatusBadge status={meeting.confidentiality} type="confidentiality" />
                        <StatusBadge status={meeting.status} type="meeting_status" />
                        {isSelesai && !isFileOnlyArchive && (
                            hasManualContent ? (
                                <a
                                    href={route('meetings.pdf', meeting.id)}
                                    className="inline-flex items-center rounded-lg bg-[#c5221f] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#a51b18] transition"
                                >
                                    <FileDown className="h-4 w-4 me-1.5" />
                                    <span>Unduh PDF E-Notulen</span>
                                </a>
                            ) : (
                                <span
                                    title="Isi minimal 1 poin notulen lalu klik Simpan E-Notulen Eksekutif untuk mengaktifkan unduhan PDF"
                                    className="inline-flex items-center rounded-lg bg-gray-100 border border-gray-200 px-3.5 py-2 text-xs font-semibold text-gray-400 cursor-not-allowed select-none"
                                >
                                    <FileDown className="h-4 w-4 me-1.5" />
                                    <span>Unduh PDF (Simpan Poin Dulu)</span>
                                </span>
                            )
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`E-Notulen: ${meeting.title} - Dewan Komisaris PT BSP`} />

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <MeetingInfoSidebar meeting={meeting} inviteesList={inviteesList} />

                <div className="lg:col-span-2">
                    <div className="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-gray-100">
                        <div className="border-b border-gray-100 pb-4 mb-6">
                            <h3 className="text-lg font-bold text-gray-900">{sectionTitle}</h3>
                            <p className="text-xs text-gray-500 mt-0.5">{sectionSubtitle}</p>
                        </div>

                        {!isSelesai ? (
                            <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-6 text-center space-y-3">
                                <div className="mx-auto w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center text-amber-700">
                                    <Lock className="w-6 h-6" />
                                </div>
                                <div>
                                    <h4 className="text-sm font-bold text-gray-900">Form E-Notulen Terkunci</h4>
                                    <p className="text-xs text-gray-600 mt-1 max-w-md mx-auto">
                                        Pengisian catatan 6 poin E-Notulen rapat hanya dapat diakses setelah agenda rapat berstatus <strong>Selesai</strong>.
                                    </p>
                                </div>
                                {canChangeStatus && !isDibatalkan && (
                                    <div className="pt-2">
                                        <button
                                            type="button"
                                            onClick={handleMarkCompleted}
                                            disabled={isUpdatingStatus}
                                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#123b20] transition disabled:opacity-75"
                                        >
                                            <CheckCircle2 className="w-4 h-4 me-1.5" />
                                            {isUpdatingStatus ? 'Memperbarui...' : 'Tandai Rapat Selesai & Buka E-Notulen'}
                                        </button>
                                    </div>
                                )}
                            </div>
                        ) : (
                            <>
                                {isPastArchive && hasFileAttachment && (
                                    <MinutesAttachmentPanel
                                        meeting={meeting}
                                        canEdit={canEditNotulen}
                                        data={data}
                                        setData={setData}
                                        errors={errors}
                                        onQuickUploadSubmit={submitMinutes}
                                        processing={processing}
                                    />
                                )}
                                {isFileOnlyArchive ? (
                                    canEditNotulen && (
                                        <ArchiveMetadataForm
                                            data={data}
                                            setData={setData}
                                            errors={errors}
                                            processing={processing}
                                            onSubmit={submitMinutes}
                                        />
                                    )
                                ) : canEditNotulen ? (
                                    <ExecutiveNotulenForm
                                        data={data}
                                        setData={setData}
                                        errors={errors}
                                        processing={processing}
                                        onSubmit={submitMinutes}
                                        isPastArchive={isPastArchive}
                                    />
                                ) : (
                                    <ExecutiveNotulenView meeting={meeting} />
                                )}
                            </>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
