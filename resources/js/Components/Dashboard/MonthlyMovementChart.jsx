import { useState } from 'react';
import { BarChart3, TrendingUp, Info } from 'lucide-react';

export default function MonthlyMovementChart({ data = [], year = '' }) {
    const [hoveredIndex, setHoveredIndex] = useState(null);

    // Find maximum value to scale SVG height
    const maxVal = Math.max(
        ...data.map((d) => Math.max(d.incoming || 0, d.outgoing || 0, d.cc || 0, d.total || 0)),
        5
    );
    const totalIncoming = data.reduce((acc, d) => acc + (d.incoming || 0), 0);
    const totalOutgoing = data.reduce((acc, d) => acc + (d.outgoing || 0), 0);
    const totalCc = data.reduce((acc, d) => acc + (d.cc || 0), 0);
    const totalAll = totalIncoming + totalOutgoing + totalCc;

    const chartHeight = 180;
    const chartWidth = 560;
    const paddingX = 40;
    const availableWidth = chartWidth - paddingX * 2;
    const barGroupWidth = availableWidth / data.length;

    return (
        <div className="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col justify-between">
            {/* Header & Legend */}
            <div>
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-100 gap-2">
                    <div className="flex items-center space-x-2.5">
                        <div className="h-9 w-9 rounded-xl bg-emerald-50 text-[#194f2b] flex items-center justify-center">
                            <BarChart3 className="h-5 w-5" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-gray-900 leading-tight">
                                Pergerakan Surat Masuk, Keluar & Tembusan {year ? `(${year})` : '(Semua Tahun)'}
                            </h3>
                            <p className="text-[11px] text-gray-500">Volume korespondensi internal & eksternal bulanan</p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-3 text-xs">
                        <div className="flex items-center space-x-1.5">
                            <span className="h-3 w-3 rounded-sm bg-emerald-600 inline-block" />
                            <span className="text-gray-600 font-medium">Masuk ({totalIncoming})</span>
                        </div>
                        <div className="flex items-center space-x-1.5">
                            <span className="h-3 w-3 rounded-sm bg-blue-600 inline-block" />
                            <span className="text-gray-600 font-medium">Keluar ({totalOutgoing})</span>
                        </div>
                        <div className="flex items-center space-x-1.5">
                            <span className="h-3 w-3 rounded-sm bg-indigo-500 inline-block" />
                            <span className="text-gray-600 font-medium">Tembusan ({totalCc})</span>
                        </div>
                    </div>
                </div>

                {/* SVG Bar Chart */}
                <div className="relative mt-4">
                    <svg
                        viewBox={`0 0 ${chartWidth} ${chartHeight + 35}`}
                        className="w-full h-56 overflow-visible"
                    >
                        {/* Background Grid Lines */}
                        {[0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                            const y = chartHeight - ratio * (chartHeight - 20) + 10;
                            const val = Math.round(ratio * maxVal);
                            return (
                                <g key={ratio}>
                                    <line
                                        x1={paddingX}
                                        y1={y}
                                        x2={chartWidth - 10}
                                        y2={y}
                                        stroke="#f1f5f9"
                                        strokeWidth="1"
                                        strokeDasharray="4 4"
                                    />
                                    <text
                                        x={paddingX - 8}
                                        y={y + 3}
                                        textAnchor="end"
                                        fontSize="9"
                                        fill="#94a3b8"
                                        fontWeight="500"
                                    >
                                        {val}
                                    </text>
                                </g>
                            );
                        })}

                        {/* Bars for Each Month */}
                        {data.map((d, idx) => {
                            const groupX = paddingX + idx * barGroupWidth;
                            const barWidth = Math.max((barGroupWidth - 14) / 3, 6);
                            const hIncoming = maxVal > 0 ? ((d.incoming || 0) / maxVal) * (chartHeight - 30) : 0;
                            const hOutgoing = maxVal > 0 ? ((d.outgoing || 0) / maxVal) * (chartHeight - 30) : 0;
                            const hCc = maxVal > 0 ? ((d.cc || 0) / maxVal) * (chartHeight - 30) : 0;
                            const yIncoming = chartHeight - hIncoming + 10;
                            const yOutgoing = chartHeight - hOutgoing + 10;
                            const yCc = chartHeight - hCc + 10;
                            const isHovered = hoveredIndex === idx;

                            return (
                                <g
                                    key={d.month}
                                    onMouseEnter={() => setHoveredIndex(idx)}
                                    onMouseLeave={() => setHoveredIndex(null)}
                                    className="cursor-pointer"
                                >
                                    {/* Hover Highlight Column */}
                                    {isHovered && (
                                        <rect
                                            x={groupX + 2}
                                            y={10}
                                            width={barGroupWidth - 4}
                                            height={chartHeight}
                                            fill="#f8fafc"
                                            rx="4"
                                        />
                                    )}

                                    {/* Surat Masuk Bar (Emerald) */}
                                    <rect
                                        x={groupX + 3}
                                        y={yIncoming}
                                        width={barWidth}
                                        height={Math.max(hIncoming, 2)}
                                        fill={isHovered ? '#059669' : '#10b981'}
                                        rx="2"
                                        className="transition-all duration-200"
                                    />

                                    {/* Surat Keluar Bar (Blue) */}
                                    <rect
                                        x={groupX + 5 + barWidth}
                                        y={yOutgoing}
                                        width={barWidth}
                                        height={Math.max(hOutgoing, 2)}
                                        fill={isHovered ? '#2563eb' : '#3b82f6'}
                                        rx="2"
                                        className="transition-all duration-200"
                                    />

                                    {/* Surat Tembusan Bar (Indigo) */}
                                    <rect
                                        x={groupX + 7 + barWidth * 2}
                                        y={yCc}
                                        width={barWidth}
                                        height={Math.max(hCc, 2)}
                                        fill={isHovered ? '#4f46e5' : '#6366f1'}
                                        rx="2"
                                        className="transition-all duration-200"
                                    />

                                    {/* Month Label */}
                                    <text
                                        x={groupX + barGroupWidth / 2}
                                        y={chartHeight + 25}
                                        textAnchor="middle"
                                        fontSize="10"
                                        fill={isHovered ? '#0f172a' : '#64748b'}
                                        fontWeight={isHovered ? 'bold' : 'normal'}
                                    >
                                        {d.month_name}
                                    </text>
                                </g>
                            );
                        })}
                    </svg>

                    {/* Tooltip on Hover */}
                    {hoveredIndex !== null && data[hoveredIndex] && (
                        <div
                            className="absolute top-2 left-1/2 -translate-x-1/2 pointer-events-none z-10 bg-slate-900/95 text-white px-3 py-2 rounded-xl text-xs shadow-xl border border-slate-700 backdrop-blur-xs flex items-center space-x-3"
                        >
                            <span className="font-bold text-emerald-300">
                                Bulan {data[hoveredIndex].month_name}:
                            </span>
                            <div className="flex items-center space-x-2">
                                <span className="inline-flex items-center">
                                    <span className="w-2 h-2 rounded-full bg-emerald-400 me-1" />
                                    Masuk: <strong>{data[hoveredIndex].incoming}</strong>
                                </span>
                                <span className="inline-flex items-center">
                                    <span className="w-2 h-2 rounded-full bg-blue-400 me-1" />
                                    Keluar: <strong>{data[hoveredIndex].outgoing}</strong>
                                </span>
                                <span className="inline-flex items-center">
                                    <span className="w-2 h-2 rounded-full bg-indigo-400 me-1" />
                                    Tembusan: <strong>{data[hoveredIndex].cc ?? 0}</strong>
                                </span>
                                <span className="text-gray-300 pl-1 border-l border-gray-700">
                                    Total: <strong>{data[hoveredIndex].total}</strong>
                                </span>
                            </div>
                        </div>
                    )}
                </div>
            </div>

            {/* Bottom summary note */}
            <div className="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                <div className="flex items-center space-x-1">
                    <TrendingUp className="h-3.5 w-3.5 text-emerald-600" />
                    <span>Akumulasi Surat: <strong>{totalAll} dokumen</strong></span>
                </div>
                <span>Rata-rata: <strong>{Math.round(totalAll / 12)} / bulan</strong></span>
            </div>
        </div>
    );
}

