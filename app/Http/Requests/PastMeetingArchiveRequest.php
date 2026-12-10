<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PastMeetingArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasPermission('create_minutes');
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'letter_number' => ['nullable', 'string', 'max:100'],
            'sub_agenda' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_date_start' => ['required', 'date'],
            'meeting_date_end' => ['nullable', 'date', 'after_or_equal:meeting_date_start'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'meeting_type' => ['required', 'string', 'max:255'],
            'meeting_mode' => ['nullable', Rule::in(['Offline', 'Online'])],
            'platform' => ['nullable', 'string', 'max:255'],
            'confidentiality' => ['required', Rule::in(['Biasa', 'Terbatas', 'Rahasia'])],
            'input_mode' => ['required', Rule::in(['upload', 'manual'])],
            'minutes_attachment' => [
                'required_if:input_mode,upload',
                'nullable',
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul atau agenda rapat lampau wajib diisi.',
            'meeting_date_start.required' => 'Tanggal pelaksanaan rapat wajib diisi.',
            'meeting_date_end.after_or_equal' => 'Tanggal selesai rapat tidak boleh mendahului tanggal mulai.',
            'start_time.regex' => 'Format waktu mulai rapat tidak valid.',
            'end_time.regex' => 'Format waktu selesai rapat tidak valid.',
            'meeting_type.required' => 'Jenis rapat wajib dipilih.',
            'confidentiality.required' => 'Klasifikasi kerahasiaan rapat wajib dipilih.',
            'input_mode.required' => 'Metode pengisian notulen wajib dipilih.',
            'minutes_attachment.required_if' => 'File notulen (PDF/Word) wajib diunggah jika memilih metode Unggah File.',
            'minutes_attachment.mimes' => 'Format file notulen harus berupa: pdf, doc, atau docx.',
            'minutes_attachment.max' => 'Ukuran file notulen maksimal 10MB.',
        ];
    }
}
