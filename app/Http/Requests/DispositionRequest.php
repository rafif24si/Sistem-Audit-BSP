<?php

namespace App\Http\Requests;

use App\Models\Disposition;
use App\Models\User;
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $rawIds = $this->input('recipient_ids', []);
            $ids = is_array($rawIds) ? array_map('intval', $rawIds) : [];
            if (empty($ids) && $this->filled('to_user_id')) {
                $ids = [(int) $this->input('to_user_id')];
            }
            if (empty($ids)) {
                return;
            }

            /** @var Disposition|null $existingDisposition */
            $existingDisposition = $this->route('disposition');
            $previouslyAssignedIds = $existingDisposition instanceof Disposition
                ? $existingDisposition->recipients()->pluck('user_id')->map(fn ($id) => (int) $id)->all()
                : [];

            $users = User::with('permissions')
                ->whereIn('id', $ids)
                ->get(['id', 'role', 'has_custom_permissions', 'is_pjs', 'pjs_role', 'pjs_start_date', 'pjs_end_date'])
                ->keyBy('id');

            foreach ($ids as $uid) {
                if (in_array($uid, $previouslyAssignedIds, true)) {
                    continue;
                }
                $targetUser = $users->get($uid);
                if (! $targetUser || ! $targetUser->hasPermission('read_disposition')) {
                    $validator->errors()->add(
                        'recipient_ids',
                        'Salah satu akun penerima yang dipilih tidak aktif atau tidak memiliki hak akses RBAC pada Lembar Disposisi.'
                    );
                    break;
                }
            }
        });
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
