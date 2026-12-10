<?php

namespace App\Http\Requests;

use App\Models\Meeting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MeetingMinutesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->hasPermission('update_minutes')) {
            return false;
        }

        $meeting = $this->route('meeting');
        if ($meeting instanceof Meeting) {
            if ($meeting->status !== 'Selesai' || ! $meeting->canBeAccessedBy($user)) {
                return false;
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'letter_number' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'sub_agenda' => ['nullable', 'string', 'max:255'],
            'minutes_attendees' => ['nullable', 'string'],
            'minutes_basis' => ['nullable', 'string'],
            'minutes_opening' => ['nullable', 'string'],
            'minutes_directions' => ['nullable', 'string'],
            'minutes_responses' => ['nullable', 'string'],
            'minutes_decisions' => ['nullable', 'string'],
            'minutes_point_titles' => ['nullable', 'array'],
            'minutes_point_titles.attendees' => ['nullable', 'string', 'max:255'],
            'minutes_point_titles.basis' => ['nullable', 'string', 'max:255'],
            'minutes_point_titles.opening' => ['nullable', 'string', 'max:255'],
            'minutes_point_titles.directions' => ['nullable', 'string', 'max:255'],
            'minutes_point_titles.responses' => ['nullable', 'string', 'max:255'],
            'minutes_point_titles.decisions' => ['nullable', 'string', 'max:255'],
            'additional_minutes_points' => ['nullable', 'array', 'max:20'],
            'additional_minutes_points.*.title' => ['required', 'string', 'max:255'],
            'additional_minutes_points.*.content' => ['required', 'string'],
            'sync_additional_points' => ['nullable', 'boolean'],
            'discussion_points' => ['nullable', 'string'],
            'decisions' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['Terjadwal', 'Selesai', 'Dibatalkan'])],
            'minutes_attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'remove_minutes_attachment' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Meeting|null $meeting */
            $meeting = $this->route('meeting');
            $isPastArchive = (bool) ($meeting?->is_past_archive ?? false);

            if ($isPastArchive && $this->input('status') === 'Dibatalkan') {
                $validator->errors()->add(
                    'status',
                    'Status arsip rapat lampau tidak dapat diubah menjadi Dibatalkan karena merupakan catatan historis rapat yang telah terlaksana.'
                );
            }

            $hasNewFile = $this->hasFile('minutes_attachment');
            $hasExistingFile = ! empty($meeting?->minutes_attachment_path)
                && ! $this->boolean('remove_minutes_attachment');

            $manualFields = [
                'minutes_attendees',
                'minutes_basis',
                'minutes_opening',
                'minutes_directions',
                'minutes_responses',
                'minutes_decisions',
            ];

            $hasManualContent = false;
            foreach ($manualFields as $field) {
                if (trim((string) $this->input($field, '')) !== '') {
                    $hasManualContent = true;
                    break;
                }
            }

            if (! $hasManualContent && is_array($this->input('additional_minutes_points'))) {
                foreach ($this->input('additional_minutes_points') as $extraPoint) {
                    if (is_array($extraPoint) && trim((string) ($extraPoint['content'] ?? '')) !== '') {
                        $hasManualContent = true;
                        break;
                    }
                }
            }

            if (! $isPastArchive) {
                if ($hasNewFile) {
                    $validator->errors()->add(
                        'minutes_attendees',
                        'Pengunggahan file notulen fisik hanya diperuntukkan bagi Arsip Rapat Lampau.'
                    );
                } elseif (! $hasManualContent) {
                    $validator->errors()->add(
                        'minutes_attendees',
                        'Wajib mengisi minimal salah satu dari 6 poin catatan E-Notulen rapat.'
                    );
                }
            } elseif (! $hasNewFile && ! $hasExistingFile && ! $hasManualContent) {
                $validator->errors()->add(
                    'minutes_attachment',
                    'Wajib mengunggah dokumen file notulen (PDF/Word) atau mengisi catatan 6 poin E-Notulen manual.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'minutes_attachment.mimes' => 'Format file notulen harus berupa: pdf, doc, atau docx.',
            'minutes_attachment.max' => 'Ukuran file notulen maksimal 10MB.',
            'minutes_point_titles.*.max' => 'Judul poin notulen maksimal 255 karakter.',
            'additional_minutes_points.max' => 'Maksimal 20 poin pembahasan tambahan yang dapat ditambahkan.',
            'additional_minutes_points.*.title.required' => 'Judul poin tambahan wajib diisi.',
            'additional_minutes_points.*.title.max' => 'Judul poin tambahan maksimal 255 karakter.',
            'additional_minutes_points.*.content.required' => 'Isi pembahasan poin tambahan wajib diisi.',
            'status.in' => 'Status rapat tidak valid.',
        ];
    }
}
