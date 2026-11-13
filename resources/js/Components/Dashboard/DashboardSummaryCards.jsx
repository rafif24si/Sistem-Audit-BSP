import { Mail, Send, CheckSquare, FileText, Calendar, Inbox } from 'lucide-react';

export default function DashboardSummaryCards({ stats = {} }) {
    const cards = [
        {
            title: 'Total Persuratan',
            value: stats.total_letters ?? 0,
            subtitle: 'Surat Masuk & Keluar',
            icon: Inbox,
            color: 'bg-emerald-50 text-emerald-800 border-emerald-200',
            iconBg: 'bg-emerald-600 text-white',
        },
        {
            title: 'Surat Masuk',
            value: stats.incoming_letters ?? 0,
            subtitle: 'Internal & Eksternal',
            icon: Mail,
            color: 'bg-blue-50 text-blue-800 border-blue-200',
            iconBg: 'bg-blue-600 text-white',
        },
        {
            title: 'Surat Keluar',
            value: stats.outgoing_letters ?? 0,
            subtitle: 'Internal & Eksternal',
            icon: Send,
            color: 'bg-indigo-50 text-indigo-800 border-indigo-200',
            iconBg: 'bg-indigo-600 text-white',
        },
        {
            title: 'Disposisi Aktif',
            value: stats.active_dispositions ?? 0,
            subtitle: 'Pending & Dalam Proses',
            icon: CheckSquare,
            color: 'bg-amber-50 text-amber-800 border-amber-200',
            iconBg: 'bg-amber-600 text-white',
        },
        {
            title: 'Dokumen Master',
            value: stats.controlled_documents ?? 0,
            subtitle: 'SOP, WI, Form Aktif',
            icon: FileText,
            color: 'bg-teal-50 text-teal-800 border-teal-200',
            iconBg: 'bg-teal-700 text-white',
        },
        {
            title: 'Jadwal Rapat',
            value: stats.upcoming_meetings ?? 0,
            subtitle: 'Rapat Terjadwal',
            icon: Calendar,
            color: 'bg-purple-50 text-purple-800 border-purple-200',
            iconBg: 'bg-purple-600 text-white',
        },
    ];

    return (
        <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
            {cards.map((c) => {
                const Icon = c.icon;
                return (
                    <div
                        key={c.title}
                        className={`rounded-2xl p-4 border shadow-2xs transition-all hover:shadow-sm ${c.color} bg-white`}
                    >
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                                {c.title}
                            </span>
                            <div className={`p-1.5 rounded-lg ${c.iconBg}`}>
                                <Icon className="h-3.5 w-3.5" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-gray-900 tracking-tight">{c.value}</div>
                        <div className="text-[10px] text-gray-500 mt-0.5 truncate">{c.subtitle}</div>
                    </div>
                );
            })}
        </div>
    );
}

