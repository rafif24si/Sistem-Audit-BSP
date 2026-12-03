import { Search, RotateCcw } from 'lucide-react';

export function FilterSelect({ value, onChange, children, title, className = '' }) {
    return (
        <select
            value={value}
            onChange={onChange}
            title={title}
            className={`w-full sm:w-auto sm:max-w-[210px] truncate rounded-lg border-gray-300 text-sm py-2 focus:border-[#194f2b] focus:ring-[#194f2b] ${className}`}
        >
            {children}
        </select>
    );
}

export default function FilterBar({
    search = '',
    onSearchChange,
    onSearchSubmit,
    searchPlaceholder = 'Cari data...',
    hasActiveFilters = false,
    onReset,
    children,
    className = 'mb-6',
}) {
    const handleKeyDown = (e) => {
        if (e.key === 'Enter' && onSearchSubmit) {
            e.preventDefault();
            onSearchSubmit(search);
        }
    };

    return (
        <div className={`bg-white p-4 rounded-xl shadow-sm border border-gray-100 ${className}`}>
            <div className="flex flex-col lg:flex-row lg:flex-wrap lg:items-center gap-3">
                {onSearchChange && (
                    <div className="relative flex-1 min-w-[200px]">
                        <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400 pointer-events-none" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => onSearchChange(e.target.value)}
                            onKeyDown={handleKeyDown}
                            placeholder={searchPlaceholder}
                            className="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 text-sm focus:border-[#194f2b] focus:ring-[#194f2b]"
                        />
                    </div>
                )}

                {children && (
                    <div className="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
                        {children}
                    </div>
                )}

                {hasActiveFilters && onReset && (
                    <div className="flex-shrink-0">
                        <button
                            type="button"
                            onClick={onReset}
                            className="w-full lg:w-auto inline-flex items-center justify-center rounded-lg border border-gray-200 bg-slate-50 px-3 py-2 text-xs font-medium text-gray-600 hover:bg-slate-100 transition whitespace-nowrap"
                            title="Reset Filter"
                        >
                            <RotateCcw className="h-3 w-3 me-1.5 text-gray-500" />
                            Reset
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}
