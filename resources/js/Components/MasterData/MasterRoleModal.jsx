import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import { X, Shield, Lock } from 'lucide-react';

export default function MasterRoleModal({ isOpen, onClose, role = null }) {
    const isEdit = !!role;
    const isSystem = !!role?.is_system;

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        description: '',
        is_active: true,
    });

    useEffect(() => {
        clearErrors();
        if (role) {
            setData({
                name: role.name || '',
                description: role.description || '',
                is_active: role.is_active ?? true,
            });
        } else {
            reset();
            setData({
                name: '',
                description: '',
                is_active: true,
            });
        }
    }, [role, isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(route('master-roles.update', role.id), {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
        } else {
            post(route('master-roles.store'), {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                {/* Header */}
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <Shield className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">
                            {isEdit ? 'Ubah Data Master Peran' : 'Tambah Master Peran Baru'}
                        </h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4">
                    {isSystem && (
                        <div className="flex items-start gap-2 p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs">
                            <Lock className="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <span className="font-bold">Peran Bawaan Sistem:</span> Status keaktifan peran ini dilindungi demi menjaga kelancaran otorisasi akun pengguna.
                            </div>
                        </div>
                    )}

                    <div>
                        <InputLabel htmlFor="name" value="Nama Peran (Role)" />
                        <TextInput
                            id="name"
                            value={data.name}
                            placeholder="Contoh: Komisaris, Komite Audit, Manager"
                            className="mt-1 block w-full"
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                        <p className="text-[11px] text-gray-500 mt-1">
                            Cukup ketik nama peran. Sistem akan otomatis mengatur identitas dan urutannya.
                        </p>
                        <InputError message={errors.name} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="description" value="Deskripsi / Keterangan Peran (Opsional)" />
                        <textarea
                            id="description"
                            rows="3"
                            value={data.description}
                            placeholder="Tuliskan keterangan kewenangan atau fungsi peran ini..."
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            onChange={(e) => setData('description', e.target.value)}
                        />
                        <InputError message={errors.description} className="mt-1" />
                    </div>

                    <div className="pt-2">
                        <label className={`flex items-center space-x-2 text-sm ${isSystem ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}`}>
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                disabled={isSystem}
                                onChange={(e) => setData('is_active', e.target.checked)}
                                className="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                            />
                            <span className="text-gray-700 font-medium">Status Aktif (Tampilkan di pilihan registrasi)</span>
                        </label>
                        <InputError message={errors.is_active} className="mt-1" />
                    </div>

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-50"
                        >
                            {processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Tambah Peran'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
