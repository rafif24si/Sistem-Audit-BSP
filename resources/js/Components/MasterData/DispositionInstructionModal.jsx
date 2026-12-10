import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import { X, CheckSquare } from 'lucide-react';

export default function DispositionInstructionModal({
    isOpen,
    onClose,
    instruction = null,
}) {
    const isEdit = !!instruction;

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        description: '',
        order_index: 0,
        is_active: true,
    });

    useEffect(() => {
        clearErrors();
        if (instruction) {
            setData({
                name: instruction.name || '',
                description: instruction.description || '',
                order_index: instruction.order_index ?? 0,
                is_active: instruction.is_active ?? true,
            });
        } else {
            reset();
            setData({
                name: '',
                description: '',
                order_index: 0,
                is_active: true,
            });
        }
    }, [instruction, isOpen]);

    if (!isOpen) return null;

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(route('disposition-instructions.update', instruction.id), {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
        } else {
            post(route('disposition-instructions.store'), {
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
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <CheckSquare className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">
                            {isEdit ? 'Ubah Instruksi Disposisi' : 'Tambah Instruksi Disposisi Baru'}
                        </h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4">
                    <div>
                        <InputLabel htmlFor="name" value="Nama Instruksi Pimpinan" />
                        <TextInput
                            id="name"
                            value={data.name}
                            placeholder="Contoh: Ditindaklanjuti, Untuk Diketahui, Dibalas..."
                            className="mt-1 block w-full"
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                        <InputError message={errors.name} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="description" value="Keterangan / Deskripsi Arahan (Opsional)" />
                        <textarea
                            id="description"
                            value={data.description}
                            placeholder="Penjelasan maksud arahan bagi staf pelaksana..."
                            rows={3}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            onChange={(e) => setData('description', e.target.value)}
                        />
                        <InputError message={errors.description} className="mt-1" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="order_index" value="Urutan Tampilan" />
                            <TextInput
                                id="order_index"
                                type="number"
                                value={data.order_index}
                                className="mt-1 block w-full"
                                onChange={(e) => setData('order_index', parseInt(e.target.value) || 0)}
                            />
                            <p className="text-[11px] text-gray-500 mt-1">Nomor urut terkecil tampil lebih awal.</p>
                            <InputError message={errors.order_index} className="mt-1" />
                        </div>

                        <div className="flex items-center sm:pt-6">
                            <label className="flex items-center cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={data.is_active}
                                    onChange={(e) => setData('is_active', e.target.checked)}
                                    className="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500 h-4 w-4"
                                />
                                <span className="ms-2 text-sm text-gray-700 font-medium">Status Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div className="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button
                            type="button"
                            onClick={onClose}
                            className="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-4 py-2 text-xs font-semibold text-white bg-[#194f2b] rounded-lg hover:bg-[#123b20] disabled:opacity-50"
                        >
                            {processing ? 'Menyimpan...' : 'Simpan Instruksi'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

