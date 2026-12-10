<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'super_admin';
    }

    public function rules(): array
    {
        $targetUser = $this->route('user');
        $userId = $targetUser?->id;
        $isCreate = $this->isMethod('post');

        $roleRules = ['required', 'string', 'max:50'];
        $isKeepingCurrentRole = ! $isCreate && $targetUser && $this->input('role') === $targetUser->role;
        if (! $isKeepingCurrentRole) {
            $roleRules[] = Rule::exists('master_roles', 'code')->where('is_active', true)->whereNull('deleted_at');
        }

        $emailRules = [
            'required',
            'string',
            'email',
            'max:255',
            Rule::unique('users', 'email')->ignore($userId),
        ];

        $linkedEmployeeId = ! empty($this->input('employee_id'))
            ? (int) $this->input('employee_id')
            : ($targetUser?->employee_id ? (int) $targetUser->employee_id : null);
        if ($linkedEmployeeId) {
            $emailRules[] = Rule::unique('employees', 'email')->ignore($linkedEmployeeId);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRules,
            'password' => $isCreate
                ? ['nullable', 'string']
                : ['nullable', 'string', Password::defaults()],
            'role' => $roleRules,
            'employee_id' => [
                'nullable',
                'exists:employees,id',
                Rule::unique('users', 'employee_id')->ignore($userId),
            ],
            'department_id' => ['nullable', 'exists:departments,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar oleh pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'role.required' => 'Peran (Role) pengguna wajib dipilih.',
            'role.exists' => 'Peran yang dipilih tidak valid atau sudah dinonaktifkan.',
            'role.in' => 'Peran yang dipilih tidak valid.',
            'employee_id.exists' => 'Pegawai yang dipilih tidak terdaftar.',
            'employee_id.unique' => 'Pegawai ini sudah tertaut dengan akun pengguna lain.',
            'department_id.exists' => 'Departemen yang dipilih tidak terdaftar.',
        ];
    }
}
