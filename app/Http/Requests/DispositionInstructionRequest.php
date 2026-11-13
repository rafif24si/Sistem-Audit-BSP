<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DispositionInstructionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('disposition_instruction')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('disposition_instructions', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama instruksi disposisi wajib diisi.',
            'name.unique' => 'Nama instruksi disposisi sudah terdaftar.',
            'name.max' => 'Nama instruksi disposisi maksimal 100 karakter.',
            'description.max' => 'Deskripsi maksimal 255 karakter.',
            'order_index.integer' => 'Urutan tampil harus berupa angka.',
        ];
    }
}

