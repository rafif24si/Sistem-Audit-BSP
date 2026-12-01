import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import { PlusCircle, Trash2 } from 'lucide-react';

export default function AdditionalMinutesPointsSection({ points = [], onChange, errors = {} }) {
    const safePoints = Array.isArray(points) ? points : [];

    const handleAddPoint = () => {
        onChange([...safePoints, { title: '', content: '' }]);
    };

    const handleRemovePoint = (indexToRemove) => {
        onChange(safePoints.filter((_, idx) => idx !== indexToRemove));
    };

    const handleFieldChange = (index, field, value) => {
        const updated = safePoints.map((item, idx) => (
            idx === index ? { ...item, [field]: value } : item
        ));
        onChange(updated);
    };

    return (
        <div className="space-y-4">
            {safePoints.map((point, index) => {
                const pointNumber = 7 + index;
                return (
                    <div
                        key={`extra-point-${index}`}
                        className="rounded-xl border border-emerald-200/80 bg-emerald-50/30 p-4 space-y-3"
                    >
                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center space-x-2">
                                <span className="text-[10px] font-bold text-emerald-900 bg-emerald-100 px-2.5 py-0.5 rounded-full">
                                    Poin {pointNumber} (Tambahan)
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={() => handleRemovePoint(index)}
                                className="inline-flex items-center text-[11px] font-semibold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-2.5 py-1 rounded-lg transition"
                                title={`Hapus Poin ${pointNumber}`}
                            >
                                <Trash2 className="h-3.5 w-3.5 me-1" />
                                Hapus Poin
                            </button>
                        </div>

                        <div>
                            <InputLabel
                                htmlFor={`extra_point_title_${index}`}
                                value={`Judul Poin ${pointNumber}`}
                                className="text-xs font-bold text-gray-800"
                            />
                            <div className="flex items-center gap-2 mt-1">
                                <span className="text-sm font-bold text-gray-700 shrink-0">
                                    {pointNumber}.
                                </span>
                                <TextInput
                                    id={`extra_point_title_${index}`}
                                    type="text"
                                    value={point.title || ''}
                                    onChange={(e) => handleFieldChange(index, 'title', e.target.value)}
                                    placeholder={`Contoh: Rencana Tindak Lanjut / Pembahasan Khusus Poin ${pointNumber}`}
                                    className="w-full text-sm font-semibold"
                                />
                            </div>
                            <InputError message={errors[`additional_minutes_points.${index}.title`]} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel
                                htmlFor={`extra_point_content_${index}`}
                                value={`Isi Pembahasan Poin ${pointNumber}`}
                                className="text-xs font-semibold text-gray-700 mb-1"
                            />
                            <textarea
                                id={`extra_point_content_${index}`}
                                rows={4}
                                value={point.content || ''}
                                onChange={(e) => handleFieldChange(index, 'content', e.target.value)}
                                placeholder={`Tuliskan detail catatan pembahasan untuk poin ${pointNumber} di sini...`}
                                className="w-full rounded-xl border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 text-sm leading-relaxed"
                            />
                            <InputError message={errors[`additional_minutes_points.${index}.content`]} className="mt-1" />
                        </div>
                    </div>
                );
            })}

            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
                <button
                    type="button"
                    onClick={handleAddPoint}
                    className="inline-flex items-center justify-center rounded-xl border border-dashed border-emerald-600/60 bg-emerald-50/60 px-4 py-2.5 text-xs font-bold text-[#194f2b] hover:bg-emerald-100/80 transition"
                >
                    <PlusCircle className="h-4 w-4 me-2" />
                    Tambah Poin Pembahasan (Poin {7 + safePoints.length})
                </button>
                <span className="text-[11px] text-gray-500">
                    Opsional apabila terdapat agenda/catatan rapat tambahan di luar Poin 1–6.
                </span>
            </div>
            <InputError message={errors.additional_minutes_points} className="mt-1" />
        </div>
    );
}
