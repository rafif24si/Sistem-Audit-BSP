import { useState } from 'react';
import { useForm, Link, Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import StatusBadge from '@/Components/StatusBadge';
import MeetingInfoSidebar from '@/Components/Meetings/MeetingInfoSidebar';
import ExecutiveNotulenForm from '@/Components/Meetings/ExecutiveNotulenForm';
import ExecutiveNotulenView from '@/Components/Meetings/ExecutiveNotulenView';
import { ArrowLeft, FileDown, CheckCircle2, Lock } from 'lucide-react';

export default function Show({ meeting, canEditNotulen, canChangeStatus }) {
    const inviteesList = Array.isArray(meeting.invitees) ? meeting.invitees : [];
    const [isUpdatingStatus, setIsUpdatingStatus] = useState(false);

    const { data, setData, patch, processing, errors } = useForm({
        sub_agenda: meeting.sub_agenda || '',
        minutes_attendees: meeting.minutes_attendees || 'Rapat dihadiri oleh Dewan Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir.',
        minutes_basis: meeting.minutes_basis || '',
        minutes_opening: meeting.minutes_opening || '',
        minutes_directions: meeting.minutes_directions || meeting.discussion_points || '',
        minutes_responses: meeting.minutes_responses || '',
        minutes_decisions: meeting.minutes_decisions || meeting.decisions || '',
        status: meeting.status === 'Selesai' ? 'Selesai' : meeting.status,
    });

    const submit = (e) => {
        e.preventDefault();
        patch(route('meetings.update-minutes', meeting.id));
    };

    const handleMarkCompleted = () => {
        if (confirm(`Ubah status rapat '${meeting.title}' menjadi 'Selesai' untuk membuka E-Notulen?`)) {
            setIsUpdatingStatus(true);
            router.patch(route('meetings.update-status', meeting.id), { status: 'Selesai' }, {
                onFinish: () => setIsUpdatingStatus(false),
            });
        }
    };

    const isSelesai = meeting.status === 'Selesai';
    const isDibatalkan = meeting.status === 'Dibatalkan';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div className="flex items-center space-x-3">
                        <Link
                            href={route('meetings.index')}
                            className="p-2 text-gray-500 hover:text-gray-900 rounded-lg hover:bg-gray-100 transition"
                        >
                            <ArrowLeft className="h-5 w-5" />
                        </Link>
                        <div>
                            <h2 className="text-xl font-bold text-gray-900 leading-tight">Risalah E-Notulen Rapat</h2>
                            <p className="text-xs text-gray-500 mt-0.5">{meeting.meeting_type} &bull; Dewan Komisaris PT Bumi Siak Pusako</p>
                        </div>
                    </div>
                    <div className="flex items-center space-x-2.5">
                        <StatusBadge status={meeting.confidentiality} type="confidentiality" />
                        <StatusBadge status={meeting.status} type="meeting_status" />
                        {isSelesai && (
                            <a
                                href={route('meetings.pdf', meeting.id)}
                                className="inline-flex items-center rounded-lg bg-[#c5221f] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#a51b18] transition focus:ring-2 focus:ring-red-500 focus:outline-none"
                                title="Unduh Risalah Notulen PDF Ber-Kop Resmi PT BSP"
                            >
                                <FileDown className="h-4 w-4 me-1.5" />
                                <span>Unduh PDF</span>
                            </a>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`E-Notulen: ${meeting.title} - Dewan Komisaris PT BSP`} />

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <MeetingInfoSidebar meeting={meeting} inviteesList={inviteesList} />

                {/* Right column: E-Notulen Editor / Viewer / Locked State */}
                <div className="lg:col-span-2">
                    <div className="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-gray-100">
                        <div className="border-b border-gray-100 pb-4 mb-6">
                            <h3 className="text-lg font-bold text-gray-900">Catatan E-Notulen Digital (Level Eksekutif)</h3>
                            <p className="text-xs text-gray-500 mt-0.5">Hasil resmi musyawarah 6 poin notulen Dewan Komisaris, Direksi, dan Komite Audit PT BSP</p>
                        </div>

                        {!isSelesai ? (
                            <div className="space-y-4">
                                <div className="rounded-xl border border-amber-200 bg-amber-50/70 p-6 text-center space-y-3">
                                    <div className="mx-auto w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center text-amber-700">
                                        <Lock className="w-6 h-6" />
                                    </div>
                                    <div>
                                        <h4 className="text-sm font-bold text-gray-900">Form E-Notulen Terkunci</h4>
                                        <p className="text-xs text-gray-600 mt-1 max-w-md mx-auto">
                                            Pengisian butir pembahasan dan keputusan rapat hanya dapat diakses setelah agenda rapat selesai diselenggarakan (status <strong>Selesai</strong>).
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
                            </div>
                        ) : canEditNotulen ? (
                            <ExecutiveNotulenForm
                                data={data}
                                setData={setData}
                                errors={errors}
                                processing={processing}
                                onSubmit={submit}
                            />
                        ) : (
                            <ExecutiveNotulenView meeting={meeting} />
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
