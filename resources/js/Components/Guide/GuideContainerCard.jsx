import { Link } from '@inertiajs/react';
import {
    LayoutDashboard, Target, FileText, Mail, Send, CheckSquare, Calendar,
    FileCheck2, Settings, HelpCircle, ArrowRight, ChevronDown, CheckCircle2,
    BookMarked, ListOrdered, Sparkles, MessageCircleQuestion,
} from 'lucide-react';

const ICON_MAP = {
    LayoutDashboard,
    Target,
    FileText,
    Mail,
    Send,
    CheckSquare,
    Calendar,
    FileCheck2,
    Settings,
    HelpCircle,
};

export default function GuideContainerCard({
    container,
    chapterNumber,
    isExpanded,
    onToggleExpand,
    canAccessModule = false,
}) {
    const Icon = ICON_MAP[container.iconName] || FileText;

    return (
        <section
            id={container.id}
            className="scroll-mt-24 bg-white rounded-2xl border border-gray-200/90 shadow-sm overflow-hidden break-inside-avoid-page print:shadow-none print:border-gray-300 print:mb-4"
        >
            {/* Card Header */}
            <div className="p-5 sm:p-6 bg-slate-50/80 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div className="flex items-start space-x-3.5 min-w-0">
                    <div className="p-2.5 rounded-xl bg-[#194f2b] text-white shadow-2xs shrink-0">
                        <Icon className="h-5 w-5" />
                    </div>
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-1.5 mb-1">
                            <span className="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-[#194f2b]">
                                Bab {chapterNumber}
                            </span>
                            {container.roles.map((roleLabel) => (
                                <span
                                    key={roleLabel}
                                    className="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-gray-600 border border-gray-200"
                                >
                                    {roleLabel}
                                </span>
                            ))}
                        </div>
                        <h3 className="text-base sm:text-lg font-bold text-gray-900 leading-snug">
                            {container.title}
                        </h3>
                        <p className="text-xs text-gray-500 mt-0.5 leading-relaxed">
                            {container.subtitle}
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-2 shrink-0 print:hidden">
                    {canAccessModule && container.routeName && (
                        <Link
                            href={route(container.routeName)}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#123b20] transition shadow-2xs"
                        >
                            <span>Buka Modul</span>
                            <ArrowRight className="h-3.5 w-3.5 ms-1.5" />
                        </Link>
                    )}
                    <button
                        type="button"
                        onClick={onToggleExpand}
                        className="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white p-1.5 text-gray-500 hover:bg-gray-100 transition"
                        title={isExpanded ? 'Ciutkan bab' : 'Buka rincian bab'}
                    >
                        <ChevronDown className={`h-4 w-4 transition-transform duration-150 ${isExpanded ? 'rotate-180' : ''}`} />
                    </button>
                </div>
            </div>

            {/* 4 Uniform Blocks Body */}
            <div className={`${isExpanded ? 'block' : 'hidden print:block'} p-5 sm:p-6 space-y-6`}>
                {/* Blok 1: Fungsi & Tujuan Modul */}
                <div className="rounded-xl bg-emerald-50/50 border border-emerald-200/70 p-4">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-[#194f2b] flex items-center mb-1.5">
                        <BookMarked className="h-4 w-4 me-1.5" />
                        1. Fungsi &amp; Tujuan Modul
                    </h4>
                    <p className="text-xs sm:text-sm text-gray-700 leading-relaxed">{container.purpose}</p>
                </div>

                {/* Blok 2: Alur Kerja Singkat */}
                <div>
                    <h4 className="text-xs font-bold uppercase tracking-wider text-gray-800 flex items-center mb-2.5">
                        <ListOrdered className="h-4 w-4 me-1.5 text-[#194f2b]" />
                        2. Alur Kerja Singkat
                    </h4>
                    <ol className="space-y-2">
                        {container.workflow.map((step, i) => (
                            <li key={i} className="flex items-start gap-3 text-xs sm:text-sm text-gray-700">
                                <span className="inline-flex items-center justify-center h-5 w-5 rounded-full bg-[#194f2b] text-white text-[11px] font-bold shrink-0 mt-0.5">
                                    {i + 1}
                                </span>
                                <span className="leading-relaxed">{step}</span>
                            </li>
                        ))}
                    </ol>
                </div>

                {/* Blok 3: Kamus Istilah & Arti Kolom Form */}
                <div>
                    <h4 className="text-xs font-bold uppercase tracking-wider text-gray-800 flex items-center mb-2.5">
                        <Sparkles className="h-4 w-4 me-1.5 text-[#194f2b]" />
                        3. Kamus Istilah &amp; Arti Kolom Form
                    </h4>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                        {container.glossary.map((entry) => (
                            <div
                                key={entry.term}
                                className="rounded-xl border border-gray-200 bg-slate-50/70 p-3.5"
                            >
                                <div className="text-xs font-bold text-[#194f2b]">{entry.term}</div>
                                <p className="text-xs text-gray-600 mt-1 leading-relaxed">{entry.definition}</p>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Blok 4: Output yang Dihasilkan */}
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h4 className="text-xs font-bold uppercase tracking-wider text-gray-800 flex items-center mb-2">
                        <CheckCircle2 className="h-4 w-4 me-1.5 text-emerald-700" />
                        4. Output yang Dihasilkan
                    </h4>
                    <ul className="space-y-1.5">
                        {container.outputs.map((out, i) => (
                            <li key={i} className="flex items-start gap-2 text-xs sm:text-sm text-gray-700">
                                <CheckCircle2 className="h-4 w-4 text-emerald-600 shrink-0 mt-0.5" />
                                <span className="leading-relaxed">{out}</span>
                            </li>
                        ))}
                    </ul>
                </div>

                {/* Optional FAQ section (Container 10) */}
                {Array.isArray(container.faqs) && container.faqs.length > 0 && (
                    <div className="pt-2 border-t border-gray-100">
                        <h4 className="text-xs font-bold uppercase tracking-wider text-gray-800 flex items-center mb-3">
                            <MessageCircleQuestion className="h-4 w-4 me-1.5 text-[#194f2b]" />
                            Tanya Jawab Praktis Sehari-Hari (FAQ)
                        </h4>
                        <div className="space-y-2.5">
                            {container.faqs.map((faq, i) => (
                                <div key={i} className="rounded-xl border border-emerald-200/70 bg-emerald-50/30 p-3.5">
                                    <div className="text-xs font-bold text-gray-900">T: {faq.question}</div>
                                    <p className="text-xs text-gray-600 mt-1 leading-relaxed">J: {faq.answer}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </section>
    );
}
