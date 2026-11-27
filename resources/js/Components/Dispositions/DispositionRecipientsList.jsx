import { Users, CheckCircle2 } from 'lucide-react';
import StatusBadge from '@/Components/StatusBadge';
import { formatDate } from '@/Utils/dateHelper';

export default function DispositionRecipientsList({ disposition }) {
    const recipients =
        Array.isArray(disposition?.recipients) && disposition.recipients.length > 0
            ? disposition.recipients
            : disposition?.recipient
              ? [
                    {
                        id: `legacy-${disposition.id}`,
                        user_id: disposition.to_user_id,
                        user: disposition.recipient,
                        status: disposition.status,
                        completion_notes: disposition.completion_notes,
                        completed_at: disposition.completed_at,
                    },
                ]
              : [];

    return (
        <div className="bg-slate-50 p-3 rounded-lg border border-slate-200 sm:col-span-2">
            <div className="flex items-center justify-between mb-2">
                <span className="text-gray-500 font-medium flex items-center text-xs">
                    <Users className="h-3.5 w-3.5 me-1.5 text-emerald-700" />
                    Diteruskan Kepada ({recipients.length} Tujuan):
                </span>
            </div>

            {recipients.length === 0 ? (
                <p className="text-xs text-gray-400 italic">Belum ada penerima disposisi.</p>
            ) : (
                <div className="space-y-2 max-h-48 overflow-y-auto pr-1">
                    {recipients.map((rec, idx) => (
                        <div
                            key={rec.id || idx}
                            className="bg-white rounded-lg border border-slate-200/90 p-2.5 text-xs"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <div className="min-w-0">
                                    <span className="font-semibold text-emerald-950">
                                        {idx + 1}. {rec.user?.name || '-'}
                                    </span>
                                    {rec.user?.department && (
                                        <span className="ms-1.5 text-[10px] text-gray-500">
                                            ({rec.user.department.code} - {rec.user.department.name})
                                        </span>
                                    )}
                                </div>
                                <StatusBadge status={rec.status || disposition.status} type="disposition_status" />
                            </div>
                            {rec.completion_notes && (
                                <div className="mt-1.5 pt-1.5 border-t border-slate-100 text-[11px] text-emerald-800 flex items-start gap-1.5">
                                    <CheckCircle2 className="h-3.5 w-3.5 shrink-0 mt-0.5 text-emerald-600" />
                                    <div>
                                        <span className="whitespace-pre-wrap">{rec.completion_notes}</span>
                                        {rec.completed_at && (
                                            <span className="block text-[10px] text-gray-500 mt-0.5">
                                                Selesai: {formatDate(rec.completed_at)}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
