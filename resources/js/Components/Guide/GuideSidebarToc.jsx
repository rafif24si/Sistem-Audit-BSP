import { ListTree } from 'lucide-react';

export default function GuideSidebarToc({ containers = [], activeId, onJumpTo }) {
    return (
        <aside className="hidden lg:block lg:col-span-4 xl:col-span-3 print:hidden">
            <div className="sticky top-24 bg-white rounded-2xl border border-gray-200/90 shadow-sm p-4">
                <div className="flex items-center space-x-2 pb-3 mb-3 border-b border-gray-100">
                    <ListTree className="h-4 w-4 text-[#194f2b]" />
                    <h2 className="text-xs font-bold uppercase tracking-wider text-gray-700">
                        Daftar Isi Panduan
                    </h2>
                </div>

                {containers.length === 0 ? (
                    <p className="text-xs text-gray-400 italic py-4 text-center">
                        Tidak ada bab yang cocok.
                    </p>
                ) : (
                    <nav className="space-y-1 max-h-[65vh] overflow-y-auto pr-1">
                        {containers.map((item, idx) => {
                            const isActive = activeId === item.id;
                            return (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => onJumpTo(item.id)}
                                    className={`w-full text-left px-3 py-2 rounded-xl text-xs transition flex items-start gap-2.5 border ${
                                        isActive
                                            ? 'bg-emerald-50 text-[#194f2b] border-emerald-300 font-bold shadow-2xs'
                                            : 'border-transparent text-gray-600 hover:bg-slate-50 hover:text-gray-900'
                                    }`}
                                >
                                    <span
                                        className={`inline-flex items-center justify-center min-w-[22px] h-5 rounded-md text-[10px] font-bold shrink-0 mt-0.5 ${
                                            isActive
                                                ? 'bg-[#194f2b] text-white'
                                                : 'bg-slate-100 text-gray-600'
                                        }`}
                                    >
                                        {idx + 1}
                                    </span>
                                    <span className="leading-snug">{item.title}</span>
                                </button>
                            );
                        })}
                    </nav>
                )}
            </div>
        </aside>
    );
}
