import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';

export default function EmployeeLinkSelector({ employees = [], value = '', onChange, error }) {
    if (!employees || employees.length === 0) return null;

    return (
        <div className="bg-emerald-50/70 p-3 rounded-xl border border-emerald-200">
            <InputLabel htmlFor="employee_id" value="Pilih Pegawai dari Master Data (Rekomendasi)" />
            <select
                id="employee_id"
                value={value}
                onChange={(e) => onChange(e.target.value)}
                className="mt-1 block w-full rounded-md border-emerald-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
            >
                <option value="">-- Buat Manual / Tanpa Tautan Pegawai --</option>
                {employees.map((emp) => (
                    <option key={emp.id} value={emp.id}>
                        {emp.name} ({emp.position ? `${emp.position} - ` : ''}{emp.department?.code || 'Non-Dept'})
                    </option>
                ))}
            </select>
            <p className="text-[11px] text-emerald-700 mt-1">
                Memilih pegawai akan otomatis mengisi nama, email, jabatan, dan departemen akun.
            </p>
            <InputError message={error} className="mt-1" />
        </div>
    );
}
