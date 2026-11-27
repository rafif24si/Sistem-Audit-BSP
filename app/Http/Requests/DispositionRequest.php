<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'letter_id' => ['required', 'exists:letters,id'],
            'to_user_id' => ['nullable', 'exists:users,id'],
            'recipient_ids' => ['required_without:to_user_id', 'array', 'min:1'],
            'recipient_ids.*' => ['integer', 'exists:users,id'],
            'urgency' => ['required', Rule::in(['Biasa', 'Segera', 'Rahasia'])],
            'instruction' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'due_date' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'letter_id.required' => 'Surat yang akan didisposisikan wajib dipilih.',
            'recipient_ids.required_without' => 'Minimal satu penerima disposisi wajib dipilih.',
            'recipient_ids.min' => 'Minimal satu penerima disposisi wajib dipilih.',
            'urgency.required' => 'Sifat surat disposisi wajib dipilih.',
            'urgency.in' => 'Sifat surat harus salah satu dari: Biasa, Segera, atau Rahasia.',
            'instruction.required' => 'Instruksi pimpinan wajib dipilih.',
            'due_date.required' => 'Tenggat waktu penyelesaian disposisi wajib diisi.',
        ];
    }
}
