import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import RecipientMultiSelect from '@/Components/Dispositions/RecipientMultiSelect';
import { getTodayLocalDate } from '@/Utils/dateHelper';
import { X, Send } from 'lucide-react';

export default function DispositionModal({
    isOpen,
    onClose,
    disposition = null,
    incomingLetters = [],
    staffUsers = [],
    dispositionInstructions = [],
}) {
    const isEdit = !!disposition;
    const defaultInstruction = dispositionInstructions[0]?.name || 'Untuk Ditindaklanjuti';

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        letter_id: incomingLetters[0]?.id || '',
        recipient_ids: [],
        urgency: 'Biasa',
        instruction: defaultInstruction,
        due_date: getTodayLocalDate(7),
        notes: '',
    });

    useEffect(() => {
        clearErrors();
        const initialInstruction = dispositionInstructions[0]?.name || 'Untuk Ditindaklanjuti';
        if (disposition) {
            const existingRecipientIds =
                Array.isArray(disposition.recipients) && disposition.recipients.length > 0
                    ? disposition.recipients.map((r) => Number(r.user_id))
                    : disposition.to_user_id
                      ? [Number(disposition.to_user_id)]
                      : [];

            setData({
                letter_id: disposition.letter_id || '',
                recipient_ids: existingRecipientIds,
                urgency: disposition.urgency === 'Kilat' ? 'Rahasia' : (disposition.urgency || 'Biasa'),
                instruction: disposition.instruction || initialInstruction,
                due_date: disposition.due_date ? disposition.due_date.substring(0, 10) : '',
                notes: disposition.notes || '',
            });
        } else {
            reset();
            setData({
                letter_id: incomingLetters[0]?.id || '',
                recipient_ids: [],
                urgency: 'Biasa',
                instruction: initialInstruction,
                due_date: getTodayLocalDate(7),
                notes: '',
            });
        }
    }, [disposition, isOpen, dispositionInstructions]);

    if (!isOpen) return null;

    const getDirectionLabel = (dir) => {
        if (dir === 'incoming') return 'Masuk';
        if (dir === 'cc') return 'Tembusan';
        return 'Keluar';
    };

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(route('dispositions.update', disposition.id), {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
        } else {
            post(route('dispositions.store'), {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div className="relative w-full max-w-xl rounded-2xl bg-white shadow-2xl my-8 overflow-hidden">
                <div className="flex items-center justify-between border-b border-gray-100 bg-[#194f2b] px-6 py-4 text-white">
                    <div className="flex items-center space-x-2">
                        <Send className="h-5 w-5 text-emerald-300" />
                        <h3 className="text-base font-bold">
                            {isEdit ? 'Ubah Lembar Disposisi' : 'Terbitkan Lembar Disposisi Digital'}
                        </h3>
                    </div>
                    <button onClick={onClose} className="rounded-lg p-1 text-emerald-200 hover:bg-white/10">
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <form onSubmit={submit} className="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                    <div>
                        <InputLabel htmlFor="letter_id" value="Pilih Surat yang Didisposisikan" />
                        <select
                            id="letter_id"
                            value={data.letter_id}
                            disabled={isEdit}
                            onChange={(e) => setData('letter_id', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm disabled:bg-gray-100"
                        >
                            {disposition?.letter && !incomingLetters.some((l) => Number(l.id) === Number(disposition.letter.id)) && (
                                <option value={disposition.letter.id}>
                                    [{disposition.letter.scope === 'internal' ? 'Internal' : 'Eksternal'} - {getDirectionLabel(disposition.letter.direction)}] {disposition.letter.letter_number} — {disposition.letter.subject} ({disposition.letter.sender})
                                </option>
                            )}
                            {incomingLetters.length === 0 && !disposition?.letter ? (
                                <option value="">Tidak ada surat tercatat</option>
                            ) : (
                                incomingLetters.map((l) => (
                                    <option key={l.id} value={l.id}>
                                        [{l.scope === 'internal' ? 'Internal' : 'Eksternal'} - {getDirectionLabel(l.direction)}] {l.letter_number} — {l.subject} ({l.sender})
                                    </option>
                                ))
                            )}
                        </select>
                        <InputError message={errors.letter_id} className="mt-1" />
                    </div>

                    <RecipientMultiSelect
                        staffUsers={staffUsers}
                        existingRecipients={disposition?.recipients || []}
                        selectedIds={data.recipient_ids}
                        onChange={(ids) => setData('recipient_ids', ids)}
                        error={errors.recipient_ids || errors.to_user_id || Object.entries(errors).find(([k]) => k.startsWith('recipient_ids.'))?.[1]}
                    />

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="urgency" value="Sifat Surat" />
                            <select
                                id="urgency"
                                value={data.urgency}
                                onChange={(e) => setData('urgency', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                <option value="Biasa">Biasa</option>
                                <option value="Segera">Segera</option>
                                <option value="Rahasia">Rahasia</option>
                            </select>
                            <InputError message={errors.urgency} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="instruction" value="Instruksi Pimpinan" />
                            <select
                                id="instruction"
                                value={data.instruction}
                                onChange={(e) => setData('instruction', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            >
                                {disposition?.instruction && dispositionInstructions.length > 0 && !dispositionInstructions.some((i) => i.name === disposition.instruction) && (
                                    <option value={disposition.instruction}>{disposition.instruction} (Nonaktif)</option>
                                )}
                                {dispositionInstructions.length > 0 ? (
                                    dispositionInstructions.map((inst) => (
                                        <option key={inst.id} value={inst.name}>
                                            {inst.name}
                                        </option>
                                    ))
                                ) : (
                                    <>
                                        <option value="Untuk Ditindaklanjuti">Untuk Ditindaklanjuti</option>
                                        <option value="Untuk Diketahui">Untuk Diketahui</option>
                                        <option value="Untuk Dibalas">Untuk Dibalas</option>
                                        <option value="Untuk Dikoordinasikan">Untuk Dikoordinasikan</option>
                                        <option value="Dipelajari">Dipelajari</option>
                                        <option value="Diarsipkan">Diarsipkan</option>
                                    </>
                                )}
                            </select>
                            <InputError message={errors.instruction} className="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="due_date" value="Tenggat Waktu Penyelesaian" />
                        <TextInput
                            id="due_date"
                            type="date"
                            value={data.due_date}
                            className="mt-1 block w-full"
                            onChange={(e) => setData('due_date', e.target.value)}
                            required
                        />
                        <InputError message={errors.due_date} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="notes" value="Catatan Tambahan / Arahan Khusus" />
                        <textarea
                            id="notes"
                            rows={3}
                            value={data.notes}
                            placeholder="Tuliskan arahan spesifik Komisaris / Pimpinan untuk penerima disposisi..."
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                        <InputError message={errors.notes} className="mt-1" />
                    </div>

                    <div className="flex items-center justify-end space-x-3 pt-3 border-t border-gray-100">
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing || data.recipient_ids.length === 0}
                            className="rounded-lg bg-[#194f2b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#123b20] disabled:opacity-50"
                        >
                            {processing ? 'Memproses...' : (isEdit ? 'Simpan Perubahan' : 'Terbitkan Disposisi')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
