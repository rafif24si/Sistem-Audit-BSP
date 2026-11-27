import { useState } from 'react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import { Search, X, Users, Check } from 'lucide-react';

export default function RecipientMultiSelect({
    staffUsers = [],
    selectedIds = [],
    onChange,
    error,
}) {
    const [search, setSearch] = useState('');

    const normalizedIds = selectedIds.map((id) => Number(id));

    const toggleUser = (userId) => {
        const numId = Number(userId);
        if (normalizedIds.includes(numId)) {
            onChange(normalizedIds.filter((id) => id !== numId));
        } else {
            onChange([...normalizedIds, numId]);
        }
    };

    const filteredUsers = staffUsers.filter((u) => {
        const q = search.toLowerCase().trim();
        if (!q) return true;
        return (
            (u.name || '').toLowerCase().includes(q) ||
            (u.role || '').toLowerCase().includes(q) ||
            (u.department?.name || '').toLowerCase().includes(q) ||
            (u.department?.code || '').toLowerCase().includes(q)
        );
    });

    const selectedUsers = staffUsers.filter((u) => normalizedIds.includes(Number(u.id)));

    const roleDisplay = {
        super_admin: 'Super Admin',
        manager_spi: 'Komisaris / Komite',
        auditor: 'Sekretariat',
        auditee: 'PIC Dept',
    };

    return (
        <div>
            <div className="flex items-center justify-between mb-1">
                <InputLabel value="Diteruskan Kepada (Tujuan Multi-Penerima)" />
                <div className="flex items-center gap-2">
                    <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <Users className="w-3 h-3 me-1" />
                        {normalizedIds.length} dipilih
                    </span>
                    {normalizedIds.length > 0 && (
                        <button
                            type="button"
                            onClick={() => onChange([])}
                            className="text-[11px] font-medium text-rose-600 hover:text-rose-800"
                        >
                            Kosongkan
                        </button>
                    )}
                </div>
            </div>

            {/* Selected chips */}
            {selectedUsers.length > 0 && (
                <div className="flex flex-wrap gap-1.5 mb-2 p-2 bg-emerald-50/70 rounded-lg border border-emerald-200">
                    {selectedUsers.map((u) => (
                        <span
                            key={u.id}
                            className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white text-emerald-900 border border-emerald-300 shadow-2xs"
                        >
                            {u.name}
                            {u.department?.code ? ` (${u.department.code})` : ''}
                            <button
                                type="button"
                                onClick={() => toggleUser(u.id)}
                                className="text-emerald-600 hover:text-rose-600"
                                title="Hapus penerima"
                            >
                                <X className="w-3 h-3" />
                            </button>
                        </span>
                    ))}
                </div>
            )}

            {/* Search & Checkbox list */}
            <div className="rounded-lg border border-gray-300 bg-white overflow-hidden">
                <div className="relative border-b border-gray-200 bg-slate-50/80">
                    <Search className="w-3.5 h-3.5 text-gray-400 absolute left-3 top-2.5" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama penerima atau departemen (bisa pilih lebih dari 1)..."
                        className="w-full pl-8 pr-3 py-2 text-xs bg-transparent border-0 focus:ring-0"
                    />
                </div>
                <div className="max-h-40 overflow-y-auto divide-y divide-gray-100">
                    {filteredUsers.length === 0 ? (
                        <p className="py-4 text-center text-xs text-gray-400 italic">
                            Tidak ada pengguna yang cocok.
                        </p>
                    ) : (
                        filteredUsers.map((u) => {
                            const checked = normalizedIds.includes(Number(u.id));
                            return (
                                <button
                                    key={u.id}
                                    type="button"
                                    onClick={() => toggleUser(u.id)}
                                    className={`w-full flex items-center justify-between px-3 py-2 text-left text-xs transition-colors ${
                                        checked
                                            ? 'bg-emerald-50/90 text-emerald-950 font-semibold'
                                            : 'hover:bg-slate-50 text-gray-700'
                                    }`}
                                >
                                    <div className="flex items-center space-x-2.5 min-w-0">
                                        <span
                                            className={`flex h-4 w-4 shrink-0 items-center justify-center rounded border ${
                                                checked
                                                    ? 'bg-[#194f2b] border-[#194f2b] text-white'
                                                    : 'border-gray-300 bg-white'
                                            }`}
                                        >
                                            {checked && <Check className="w-3 h-3" />}
                                        </span>
                                        <span className="truncate">{u.name}</span>
                                    </div>
                                    <span className="text-[10px] text-gray-500 shrink-0 ms-2">
                                        {roleDisplay[u.role] || u.role}
                                        {u.department?.code ? ` • ${u.department.code}` : ''}
                                    </span>
                                </button>
                            );
                        })
                    )}
                </div>
            </div>
            <InputError message={error} className="mt-1" />
        </div>
    );
}
