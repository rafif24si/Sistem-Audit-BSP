import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { Sparkles, Users } from 'lucide-react';

export default function LetterMainFields({
    data,
    setData,
    errors,
    departments = [],
    employees = [],
    isEdit,
    onAutoGenerateNumber,
}) {
    const handleSelectEmployee = (employeeId) => {
        const emp = employees.find((e) => String(e.id) === String(employeeId));
        if (emp) {
            const recipientText = emp.position && !emp.name.includes(emp.position) && !emp.name.includes('(')
                ? `${emp.name} (${emp.position})`
                : emp.name;
            setData({
                ...data,
                recipient: recipientText,
                recipient_department_id: emp.department_id || data.recipient_department_id,
            });
        }
    };

    return (
        <div className="space-y-4">
            {/* 1. Klasifikasi & Alur Surat */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="direction" value="Arah Alur Surat" />
                    <select
                        id="direction"
                        value={data.direction}
                        onChange={(e) => setData('direction', e.target.value)}
                        className="mt-1 block w-full rounded-lg border-gray-300 shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        <option value="incoming">Surat Masuk</option>
                        <option value="outgoing">Surat Keluar</option>
                        <option value="cc">Surat Tembusan (CC)</option>
                    </select>
                    <InputError message={errors.direction} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="letter_type_code" value="Kode Jenis Surat" />
                    <select
                        id="letter_type_code"
                        value={data.letter_type_code}
                        onChange={(e) => setData('letter_type_code', e.target.value)}
                        className="mt-1 block w-full rounded-lg border-gray-300 shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        {[
                            ['ST', 'ST - Surat Tugas'], ['PA', 'PA - Pemberitahuan Audit / Undangan'],
                            ['DT', 'DT - Permintaan Data'], ['KF', 'KF - Konfirmasi'],
                            ['TL', 'TL - Tindak Lanjut'], ['KS', 'KS - Konsultasi'],
                            ['KP', 'KP - Korespondensi Eksternal'], ['UM', 'UM - Umum'],
                            ['LHA', 'LHA - Laporan Hasil Audit'], ['LAP', 'LAP - Laporan'],
                        ].map(([code, label]) => (
                            <option key={code} value={code}>{label}</option>
                        ))}
                    </select>
                    <InputError message={errors.letter_type_code} className="mt-1" />
                </div>
            </div>

            {/* 2. Nomor Surat Resmi */}
            <div>
                <div className="flex items-center justify-between">
                    <InputLabel htmlFor="letter_number" value="Nomor Surat Resmi" />
                    {data.direction === 'outgoing' && !isEdit && (
                        <button
                            type="button"
                            onClick={onAutoGenerateNumber}
                            className="inline-flex items-center text-xs font-semibold text-emerald-700 hover:text-emerald-900 transition"
                        >
                            <Sparkles className="w-3.5 h-3.5 me-1 text-emerald-600" />
                            Generate Nomor Otomatis
                        </button>
                    )}
                </div>
                <TextInput
                    id="letter_number"
                    value={data.letter_number}
                    placeholder={data.direction === 'outgoing' ? 'Kosongkan untuk nomor DRAFT otomatis, atau klik Generate' : 'Contoh: 001/KOM-BSP/UM/X/2026'}
                    className="mt-1 block w-full font-mono text-sm"
                    onChange={(e) => setData('letter_number', e.target.value)}
                    required={data.direction !== 'outgoing'}
                />
                <InputError message={errors.letter_number} className="mt-1" />
            </div>

            {/* 3. Perihal Surat */}
            <div>
                <InputLabel htmlFor="subject" value="Perihal Surat" />
                <TextInput
                    id="subject"
                    value={data.subject}
                    placeholder="Ringkasan perihal atau pokok isi surat"
                    className="mt-1 block w-full"
                    onChange={(e) => setData('subject', e.target.value)}
                    required
                />
                <InputError message={errors.subject} className="mt-1" />
            </div>

            {/* 4. Panel Korespondensi (Pengirim, Penerima & Departemen) */}
            <div className="bg-slate-50/80 p-4 rounded-xl border border-slate-200 space-y-3.5">
                <div className="flex items-center justify-between border-b border-slate-200/80 pb-2">
                    <div className="flex items-center space-x-1.5 text-xs font-bold text-slate-800">
                        <Users className="w-3.5 h-3.5 text-emerald-700" />
                        <span>Pihak Korespondensi (Pengirim & Penerima)</span>
                    </div>
                    {data.direction === 'outgoing' && (
                        <button
                            type="button"
                            onClick={() => setData('sender', 'Komisaris PT Bumi Siak Pusako')}
                            className="text-[11px] font-semibold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded shadow-2xs transition"
                            title="Set pengirim otomatis ke Komisaris PT BSP"
                        >
                            + Set: Komisaris PT BSP
                        </button>
                    )}
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <InputLabel htmlFor="sender" value="Asal Surat / Pengirim" />
                        <TextInput
                            id="sender"
                            value={data.sender}
                            placeholder="Nama instansi atau pengirim asal"
                            className="mt-1 block w-full bg-white text-xs sm:text-sm"
                            onChange={(e) => setData('sender', e.target.value)}
                            required
                        />
                        <InputError message={errors.sender} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="recipient_department_id" value="Departemen Tujuan" />
                        <select
                            id="recipient_department_id"
                            value={data.recipient_department_id}
                            onChange={(e) => setData('recipient_department_id', e.target.value)}
                            className="mt-1 block w-full rounded-lg border-gray-300 bg-white shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 text-xs sm:text-sm"
                        >
                            <option value="">-- Pilih Departemen Tujuan --</option>
                            {departments.map((dept) => (
                                <option key={dept.id} value={dept.id}>{dept.code} - {dept.name}</option>
                            ))}
                        </select>
                        <InputError message={errors.recipient_department_id} className="mt-1" />
                    </div>
                </div>

                <div>
                    <div className="flex flex-wrap items-center justify-between gap-1 mb-1">
                        <InputLabel htmlFor="recipient" value="Pejabat / PIC Penerima (Nama atau Jabatan)" />
                        {employees.length > 0 && (
                            <select
                                onChange={(e) => {
                                    handleSelectEmployee(e.target.value);
                                    e.target.value = '';
                                }}
                                defaultValue=""
                                className="text-[11px] text-emerald-800 bg-white border border-emerald-200 rounded px-2 py-0.5 shadow-2xs focus:ring-emerald-500 focus:border-emerald-500"
                                title="Pilih nama pegawai dari Master Data"
                            >
                                <option value="" disabled>Pilih dari Master Pegawai...</option>
                                {employees.map((emp) => (
                                    <option key={emp.id} value={emp.id}>{emp.name}</option>
                                ))}
                            </select>
                        )}
                    </div>
                    <TextInput
                        id="recipient"
                        value={data.recipient}
                        placeholder="Contoh: Kepala Departemen QHSE PT BSP / Nama Pejabat Penerima"
                        className="mt-1 block w-full bg-white text-xs sm:text-sm"
                        onChange={(e) => setData('recipient', e.target.value)}
                        required
                    />
                    <InputError message={errors.recipient} className="mt-1" />
                </div>
            </div>

            {/* 5. Tanggal & Kerahasiaan */}
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <InputLabel htmlFor="letter_date" value="Tanggal Surat" />
                    <TextInput
                        id="letter_date"
                        type="date"
                        value={data.letter_date}
                        className="mt-1 block w-full"
                        onChange={(e) => setData('letter_date', e.target.value)}
                        required
                    />
                    <InputError message={errors.letter_date} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="received_date" value="Tanggal Diterima" />
                    <TextInput
                        id="received_date"
                        type="date"
                        value={data.received_date}
                        className="mt-1 block w-full"
                        onChange={(e) => setData('received_date', e.target.value)}
                    />
                    <InputError message={errors.received_date} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="confidentiality" value="Kerahasiaan" />
                    <select
                        id="confidentiality"
                        value={data.confidentiality}
                        onChange={(e) => setData('confidentiality', e.target.value)}
                        className="mt-1 block w-full rounded-lg border-gray-300 shadow-2xs focus:border-emerald-600 focus:ring-emerald-600 sm:text-sm"
                    >
                        {['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'].map((c) => (
                            <option key={c} value={c}>{c}</option>
                        ))}
                    </select>
                    <InputError message={errors.confidentiality} className="mt-1" />
                </div>
            </div>
        </div>
    );
}
