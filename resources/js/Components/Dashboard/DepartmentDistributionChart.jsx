import { useState } from 'react';
import { PieChart, Building2, Layers } from 'lucide-react';

export default function DepartmentDistributionChart({ data = [] }) {
    const [hoveredDept, setHoveredDept] = useState(null);

    const colors = [
        '#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#06b6d4',
        '#ec4899', '#6366f1', '#14b8a6', '#f97316', '#64748b'
    ];

    const totalCount = data.reduce((acc, d) => acc + d.count, 0);

    // Compute SVG Donut Segments
    let accumulatedAngle = 0;
    const size = 160;
    const radius = 60;
    const center = size / 2;
    const strokeWidth = 24;
    const circumference = 2 * Math.PI * radius;

    const segments = data.filter((d) => d.count > 0).map((d, idx) => {
        const pct = totalCount > 0 ? d.count / totalCount : 0;
        const strokeDasharray = `${pct * circumference} ${circumference}`;
        const strokeDashoffset = -accumulatedAngle * circumference;
        accumulatedAngle += pct;
        return {
            ...d,
            color: colors[idx % colors.length],
            strokeDasharray,
            strokeDashoffset,
        };
    });

    return (
        <div className="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col justify-between">
            {/* Header */}
            <div>
                <div className="flex items-center justify-between pb-4 border-b border-gray-100">
                    <div className="flex items-center space-x-2.5">
                        <div className="h-9 w-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                            <PieChart className="h-5 w-5" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-gray-900 leading-tight">
                                Distribusi Surat per Departemen
                            </h3>
                            <p className="text-[11px] text-gray-500">Penyebaran tujuan surat ke seluruh unit kerja</p>
                        </div>
                    </div>
                    <span className="text-xs font-semibold px-2 py-1 bg-slate-100 text-slate-700 rounded-lg">
                        {data.filter((d) => d.count > 0).length} Departemen
                    </span>
                </div>

                {/* Donut and Breakdown Row */}
                <div className="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center mt-4">
                    {/* SVG Donut */}
                    <div className="sm:col-span-5 flex flex-col items-center justify-center relative">
                        <svg width={size} height={size} viewBox={`0 0 ${size} ${size}`} className="rotate-[-90deg]">
                            {/* Empty background circle */}
                            <circle
                                cx={center}
                                cy={center}
                                r={radius}
                                fill="transparent"
                                stroke="#f1f5f9"
                                strokeWidth={strokeWidth}
                            />
                            {/* Donut Segments */}
                            {segments.map((seg) => {
                                const isHovered = hoveredDept?.id === seg.id;
                                return (
                                    <circle
                                        key={seg.id}
                                        cx={center}
                                        cy={center}
                                        r={radius}
                                        fill="transparent"
                                        stroke={seg.color}
                                        strokeWidth={isHovered ? strokeWidth + 4 : strokeWidth}
                                        strokeDasharray={seg.strokeDasharray}
                                        strokeDashoffset={seg.strokeDashoffset}
                                        className="transition-all duration-200 cursor-pointer"
                                        onMouseEnter={() => setHoveredDept(seg)}
                                        onMouseLeave={() => setHoveredDept(null)}
                                    />
                                );
                            })}
                        </svg>

                        {/* Center Count Badge */}
                        <div className="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span className="text-xl font-black text-gray-900 leading-none">
                                {hoveredDept ? hoveredDept.count : totalCount}
                            </span>
                            <span className="text-[10px] text-gray-500 uppercase font-semibold mt-0.5">
                                {hoveredDept ? hoveredDept.code : 'Surat'}
                            </span>
                        </div>
                    </div>

                    {/* Department Progress List */}
                    <div className="sm:col-span-7 space-y-2 max-h-52 overflow-y-auto pr-1">
                        {data.length === 0 || totalCount === 0 ? (
                            <div className="py-8 text-center text-gray-400 text-xs italic">
                                Belum ada data distribusi surat untuk filter yang dipilih.
                            </div>
                        ) : (
                            data.slice(0, 6).map((dept, idx) => {
                                const color = colors[idx % colors.length];
                                const isHovered = hoveredDept?.id === dept.id;
                                return (
                                    <div
                                        key={dept.id}
                                        onMouseEnter={() => setHoveredDept(dept)}
                                        onMouseLeave={() => setHoveredDept(null)}
                                        className={`p-2 rounded-xl transition-all cursor-pointer ${
                                            isHovered ? 'bg-slate-100 shadow-2xs' : 'hover:bg-slate-50'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between text-xs mb-1">
                                            <div className="flex items-center space-x-1.5 truncate pr-2">
                                                <span
                                                    className="w-2.5 h-2.5 rounded-full shrink-0"
                                                    style={{ backgroundColor: color }}
                                                />
                                                <span className="font-semibold text-gray-800 truncate" title={dept.name}>
                                                    {dept.code} - <span className="text-gray-500 font-normal">{dept.name}</span>
                                                </span>
                                            </div>
                                            <div className="flex items-center space-x-1 shrink-0">
                                                <span className="font-bold text-gray-900">{dept.count}</span>
                                                <span className="text-[10px] text-gray-400">({dept.percentage}%)</span>
                                            </div>
                                        </div>
                                        {/* Progress Bar */}
                                        <div className="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                            <div
                                                className="h-1.5 rounded-full transition-all duration-300"
                                                style={{
                                                    width: `${Math.min(dept.percentage, 100)}%`,
                                                    backgroundColor: color,
                                                }}
                                            />
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </div>
            </div>

            {/* Bottom summary note */}
            <div className="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <span className="truncate">
                    {hoveredDept ? (
                        <span className="text-emerald-800 font-medium">
                            Unit {hoveredDept.code}: <strong>{hoveredDept.count} surat</strong> ({hoveredDept.percentage}%)
                        </span>
                    ) : (
                        <span>Arahkan kursor untuk melihat persentase departemen</span>
                    )}
                </span>
                <span className="shrink-0 font-medium text-gray-700">Total: {totalCount} Dok</span>
            </div>
        </div>
    );
}

