<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $roleId = $this->route('master_role')?->id;

        return [
            'code' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('master_roles')->ignore($roleId)->whereNull('deleted_at'),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('master_roles')->ignore($roleId)->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'access_scope' => ['nullable', 'string', Rule::in(['internal', 'department_only'])],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode peran (identifier) wajib diisi.',
            'code.regex' => 'Kode peran hanya boleh menggunakan huruf kecil, angka, dan garis bawah (underscore), contoh: komite_audit.',
            'code.unique' => 'Kode peran ini sudah terdaftar.',
            'name.required' => 'Nama peran wajib diisi.',
            'name.unique' => 'Nama peran ini sudah terdaftar.',
        ];
    }
}
