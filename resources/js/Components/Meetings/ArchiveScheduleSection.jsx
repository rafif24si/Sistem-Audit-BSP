import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';

export default function ArchiveScheduleSection({ data, setData, errors }) {
    return (
        <>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_date_start" value="Tanggal Pelaksanaan (Mulai)" />
                    <TextInput
                        id="archive_date_start"
                        type="date"
                        value={data.meeting_date_start}
                        onChange={(e) => setData('meeting_date_start', e.target.value)}
                        className="mt-1 block w-full"
                        required
                    />
                    <InputError message={errors.meeting_date_start} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="archive_date_end" value="Tanggal Selesai (Opsional)" />
                    <TextInput
                        id="archive_date_end"
                        type="date"
                        value={data.meeting_date_end}
                        min={data.meeting_date_start || undefined}
                        onChange={(e) => setData('meeting_date_end', e.target.value)}
                        className="mt-1 block w-full"
                    />
                    <InputError message={errors.meeting_date_end} className="mt-1" />
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel htmlFor="archive_start_time" value="Waktu Mulai (Opsional)" />
                    <TextInput
                        id="archive_start_time"
                        type="time"
                        value={data.start_time}
                        onChange={(e) => setData('start_time', e.target.value)}
                        className="mt-1 block w-full"
                    />
                    <InputError message={errors.start_time} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor="archive_end_time" value="Waktu Selesai (Opsional)" />
                    <TextInput
                        id="archive_end_time"
                        type="time"
                        value={data.end_time}
                        onChange={(e) => setData('end_time', e.target.value)}
                        className="mt-1 block w-full"
                    />
                    <InputError message={errors.end_time} className="mt-1" />
                </div>
            </div>
        </>
    );
}
