<?php

namespace App\Http\Requests;

use App\Models\MasterDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $documentId = $this->route('master_document')?->id ?? $this->route('document')?->id;

        $documentNumberRules = [
            'required',
            'string',
            'max:100',
        ];
        if ($documentId) {
            $documentNumberRules[] = Rule::unique('master_documents', 'document_number')->ignore($documentId);
        }

        return [
            'document_number' => $documentNumberRules,
            'title' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'document_type_id' => ['required', 'exists:document_types,id'],
            'version' => ['nullable', 'string', 'max:10'],
            'effective_date' => ['required', 'date'],
            'expired_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'control_status' => ['required', Rule::in(['TERKENDALI', 'TIDAK_TERKENDALI', 'KADALUARSA'])],
            'confidentiality' => ['required', Rule::in(['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia'])],
            'file' => [
                $this->isMethod('POST') ? 'required' : 'nullable',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,png',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'document_number.required' => 'Nomor dokumen wajib diisi.',
            'document_number.unique' => 'Nomor dokumen sudah digunakan oleh dokumen lain.',
            'title.required' => 'Judul dokumen wajib diisi.',
            'department_id.required' => 'Departemen pemilik dokumen wajib dipilih.',
            'document_type_id.required' => 'Tipe dokumen master wajib dipilih.',
            'effective_date.required' => 'Tanggal berlaku dokumen wajib diisi.',
            'file.required' => 'File lampiran dokumen wajib diunggah.',
            'file.mimes' => 'Format file harus berupa: pdf, doc, docx, xls, xlsx, jpg, atau png.',
            'file.max' => 'Ukuran file dokumen maksimal 10MB.',
        ];
    }
}
