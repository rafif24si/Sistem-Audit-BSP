import { useState, useEffect } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import { Users, CheckCircle2, XCircle, Clock, Check, X, MessageSquare } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import { formatDate } from '@/Utils/dateHelper';

export default function MeetingAttendanceList({
    meetingId = null,
    meetingStatus = null,
    attendances = [],
    inviteesList = [],
    compact = false,
}) {
    const currentUser = usePage().props.auth?.user;
    const [submittingStatus, setSubmittingStatus] = useState(null);
    const [showDeclineForm, setShowDeclineForm] = useState(false);
    const [declineReason, setDeclineReason] = useState('');
    const { processing, errors, transform, patch, clearErrors } = useForm({ status: '', decline_reason: '' });

    useEffect(() => {
        clearErrors();
        setShowDeclineForm(false);
    }, [meetingId]);

    const userEmails = [currentUser?.email, currentUser?.employee?.email]
        .filter(Boolean)
        .map((e) => String(e).trim().toLowerCase());

    const items =
        Array.isArray(attendances) && attendances.length > 0
            ? attendances.map((att) => {
                  const normalizedEmail = String(att.email || '').trim().toLowerCase();
                  return {
                      key: att.id,
                      name: att.name || att.email || 'Peserta Undangan',
                      email: att.name ? att.email : null,
                      status: att.status || 'pending',
                      declineReason: att.decline_reason || null,
                      respondedAt: att.responded_at,
                      isCurrentUser: Boolean(normalizedEmail && userEmails.includes(normalizedEmail)),
                  };
              })
            : (Array.isArray(inviteesList) ? inviteesList : []).map((inv, idx) => ({
                  key: `inv-${idx}`,
                  name: inv,
                  email: null,
                  status: 'pending',
                  declineReason: null,
                  respondedAt: null,
                  isCurrentUser: false,
              }));

    const myAttendance = items.find((i) => i.isCurrentUser);
    const canRespondInApp = Boolean(meetingId && myAttendance && meetingStatus === 'Terjadwal');

    const attendingCount = items.filter((i) => i.status === 'attending').length;
    const declinedCount = items.filter((i) => i.status === 'declined').length;
    const pendingCount = items.filter((i) => i.status === 'pending').length;

    const submitRsvp = (nextStatus, reason = '') => {
        if (!canRespondInApp || processing) return;
        setSubmittingStatus(nextStatus);
        transform(() => ({
            status: nextStatus,
            decline_reason: nextStatus === 'declined' ? reason.trim() : null,
        }));
        patch(route('meetings.rsvp-self', meetingId), {
            preserveScroll: true,
            onSuccess: () => setShowDeclineForm(false),
            onFinish: () => setSubmittingStatus(null),
        });
    };

    const handleOpenDeclineForm = () => {
        setDeclineReason(myAttendance?.declineReason || '');
        setShowDeclineForm(true);
    };

    return (
        <div className="space-y-3">
            {/* In-App RSVP Action Card for Logged-in Invited Participant */}
            {canRespondInApp && (
                <div className="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 space-y-2">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-[11px] font-bold text-emerald-950">Konfirmasi Kehadiran Anda</span>
                        <StatusBadge status={myAttendance.status} type="rsvp_status" />
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            disabled={processing}
                            onClick={() => submitRsvp('attending')}
                            className={`inline-flex items-center justify-center rounded-lg px-3 py-1.5 text-xs font-semibold transition border ${
                                myAttendance.status === 'attending'
                                    ? 'bg-emerald-700 text-white border-emerald-700 shadow-xs'
                                    : 'bg-white text-emerald-800 border-emerald-300 hover:bg-emerald-100'
                            } disabled:opacity-60`}
                        >
                            <Check className="w-3.5 h-3.5 me-1" />
                            {submittingStatus === 'attending' ? 'Menyimpan...' : 'Saya Hadir'}
                        </button>
                        <button
                            type="button"
                            disabled={processing}
                            onClick={handleOpenDeclineForm}
                            className={`inline-flex items-center justify-center rounded-lg px-3 py-1.5 text-xs font-semibold transition border ${
                                myAttendance.status === 'declined' || showDeclineForm
                                    ? 'bg-red-600 text-white border-red-600 shadow-xs'
                                    : 'bg-white text-red-700 border-red-300 hover:bg-red-50'
                            } disabled:opacity-60`}
                        >
                            <X className="w-3.5 h-3.5 me-1" />
                            Tidak Hadir
                        </button>
                    </div>

                    {showDeclineForm && (
                        <div className="pt-2 border-t border-slate-200 space-y-2">
                            <label className="block text-[11px] font-semibold text-gray-700">
                                Keterangan Berhalangan Hadir / Perwakilan (Opsional)
                            </label>
                            <textarea
                                rows={2}
                                maxLength={500}
                                value={declineReason}
                                onChange={(e) => setDeclineReason(e.target.value)}
                                placeholder="Contoh: Dinas luar, kehadiran diwakilkan oleh..."
                                className="w-full rounded-lg border-gray-300 text-xs focus:border-emerald-600 focus:ring-emerald-600 bg-white"
                            />
                            {errors.decline_reason && (
                                <p className="text-[11px] text-red-600">{errors.decline_reason}</p>
                            )}
                            <div className="flex items-center justify-end gap-1.5">
                                <button
                                    type="button"
                                    onClick={() => { clearErrors(); setShowDeclineForm(false); }}
                                    className="px-2.5 py-1 text-[11px] font-medium text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => submitRsvp('declined', declineReason)}
                                    className="px-3 py-1 text-[11px] font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] disabled:opacity-60"
                                >
                                    {submittingStatus === 'declined' ? 'Menyimpan...' : 'Simpan Keterangan'}
                                </button>
                            </div>
                        </div>
                    )}
                </div>
            )}

            {/* Summary Pills */}
            <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                <span className="inline-flex items-center px-2 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <CheckCircle2 className="w-3 h-3 me-1 text-emerald-600" />
                    Hadir: {attendingCount}
                </span>
                <span className="inline-flex items-center px-2 py-0.5 rounded-full font-semibold bg-red-50 text-red-800 border border-red-200">
                    <XCircle className="w-3 h-3 me-1 text-red-600" />
                    Tidak Hadir: {declinedCount}
                </span>
                <span className="inline-flex items-center px-2 py-0.5 rounded-full font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                    <Clock className="w-3 h-3 me-1 text-amber-600" />
                    Menunggu: {pendingCount}
                </span>
            </div>

            {items.length === 0 ? (
                <p className="text-xs text-gray-400 italic flex items-center gap-1.5">
                    <Users className="h-3.5 w-3.5" />
                    Belum ada peserta undangan tercatat.
                </p>
            ) : (
                <ul className={`divide-y divide-gray-100 overflow-y-auto text-xs ${compact ? 'max-h-48' : 'max-h-72'}`}>
                    {items.map((item) => (
                        <li
                            key={item.key}
                            className={`py-2 space-y-1 ${item.isCurrentUser ? 'bg-emerald-50/40 -mx-2 px-2 rounded-lg' : ''}`}
                        >
                            <div className="flex items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <div className="font-medium text-gray-900 truncate flex items-center gap-1.5">
                                        <span className="truncate">{item.name}</span>
                                        {item.isCurrentUser && (
                                            <span className="shrink-0 text-[10px] font-bold text-emerald-800 bg-emerald-100 px-1.5 py-0.5 rounded">
                                                Anda
                                            </span>
                                        )}
                                    </div>
                                    {(item.email || item.respondedAt) && (
                                        <div className="text-[10px] text-gray-500 truncate">
                                            {item.email}
                                            {item.email && item.respondedAt ? ' • ' : ''}
                                            {item.respondedAt ? `Konfirmasi: ${formatDate(item.respondedAt)}` : ''}
                                        </div>
                                    )}
                                </div>
                                <div className="shrink-0">
                                    <StatusBadge status={item.status} type="rsvp_status" />
                                </div>
                            </div>
                            {item.status === 'declined' && item.declineReason && (
                                <div className="flex items-start gap-1.5 rounded-md bg-slate-50 border border-slate-200 px-2 py-1 text-[11px] text-slate-700">
                                    <MessageSquare className="w-3 h-3 mt-0.5 shrink-0 text-slate-400" />
                                    <span className="leading-snug">
                                        <strong className="text-slate-800">Keterangan:</strong> {item.declineReason}
                                    </span>
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
