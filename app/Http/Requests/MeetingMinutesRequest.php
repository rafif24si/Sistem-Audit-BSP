<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MeetingMinutesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sub_agenda' => ['nullable', 'string', 'max:255'],
            'minutes_attendees' => ['required', 'string'],
            'minutes_basis' => ['required', 'string'],
            'minutes_opening' => ['required', 'string'],
            'minutes_directions' => ['required', 'string'],
            'minutes_responses' => ['required', 'string'],
            'minutes_decisions' => ['required', 'string'],
            'discussion_points' => ['nullable', 'string'],
            'decisions' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['Terjadwal', 'Selesai', 'Dibatalkan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'minutes_attendees.required' => 'Poin 1: Peserta Rapat wajib diisi.',
            'minutes_basis.required' => 'Poin 2: Dasar Pelaksanaan Rapat wajib diisi.',
            'minutes_opening.required' => 'Poin 3: Pembukaan rapat wajib diisi.',
            'minutes_directions.required' => 'Poin 4: Arahan Direktur/GM & Paparan Manajer wajib diisi.',
            'minutes_responses.required' => 'Poin 5: Tanggapan dan Arahan Dewan Komisaris wajib diisi.',
            'minutes_decisions.required' => 'Poin 6: Keputusan Rapat wajib diisi.',
            'status.required' => 'Status rapat wajib dipilih.',
        ];
    }
}
