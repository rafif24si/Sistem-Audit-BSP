<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $typeId = $this->route('document_type')?->id;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('document_types', 'code')->ignore($typeId)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode tipe dokumen wajib diisi.',
            'code.unique' => 'Kode tipe dokumen sudah digunakan.',
            'name.required' => 'Nama tipe dokumen wajib diisi.',
        ];
    }
}

